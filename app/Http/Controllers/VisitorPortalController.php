<?php

namespace App\Http\Controllers;

use App\Models\GeneralTarget;
use App\Models\ProductTarget;
use App\Models\ProductTargetImport;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class VisitorPortalController extends Controller
{
    private function visitor(): Visitor
    {
        $user = auth()->user();
        abort_unless($user && $user->isVisitor() && $user->is_active, 403);
        $visitor = $user->visitor;
        abort_unless($visitor && $visitor->is_active, 403);
        return $visitor;
    }

    private function targetsFor(Visitor $visitor, bool $currentOnly = false)
    {
        $query = ProductTarget::query()
            ->with(['product.brand', 'imports' => function ($imports) use ($visitor) {
                $imports->where('status', 'completed')
                    ->with(['sales' => fn ($sales) => $sales->where('visitor_id', $visitor->id)]);
            }])
            ->where('distribution_company_id', $visitor->distribution_company_id)
            ->where('is_active', true)
            ->orderBy('end_date')
            ->orderBy('title');

        if ($currentOnly) {
            $today = now()->toDateString();
            $query->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today);
        }

        return $query->get()->map(function ($target) {
            $target->achieved_quantity = $target->imports->sum(
                fn ($import) => $import->sales->sum('quantity')
            );
            $target->progress_percent = $target->target_quantity > 0
                ? min(100, (int) round(($target->achieved_quantity / $target->target_quantity) * 100))
                : 0;
            $target->remaining_days = max(0, now()->startOfDay()->diffInDays($target->end_date->copy()->startOfDay(), false));
            return $target;
        });
    }

    /**
     * Active general targets allocated to this visitor, with sales progress
     * calculated from completed product-sales imports in each target period.
     */
    private function generalTargetsFor(Visitor $visitor)
    {
        $targets = GeneralTarget::query()
            ->with(['allocations' => fn ($q) => $q->where('visitor_id', $visitor->id)->where('is_active', true)])
            ->where('distribution_company_id', $visitor->distribution_company_id)
            ->where('status', 'active')
            ->whereDate('start_date', '<=', now()->toDateString())
            ->whereDate('end_date', '>=', now()->toDateString())
            ->whereHas('allocations', fn (Builder $q) => $q->where('visitor_id', $visitor->id)->where('is_active', true))
            ->orderBy('end_date')
            ->orderBy('title')
            ->get();

        return $targets->map(function ($target) use ($visitor) {
            $allocation = $target->allocations->first();
            $target->target_quantity = (float) ($allocation?->target_cartons ?? 0);
            $target->achieved_quantity = (float) ProductTargetImport::query()
                ->join('product_targets', 'product_targets.id', '=', 'product_target_imports.product_target_id')
                ->join('product_target_sales', 'product_target_sales.product_target_import_id', '=', 'product_target_imports.id')
                ->where('product_target_imports.status', 'completed')
                ->where('product_targets.distribution_company_id', $visitor->distribution_company_id)
                ->where('product_target_sales.visitor_id', $visitor->id)
                ->whereBetween('product_target_imports.imported_at', [
                    $target->start_date->copy()->startOfDay(),
                    $target->end_date->copy()->endOfDay(),
                ])
                ->sum('product_target_sales.quantity');
            $target->progress_percent = $target->target_quantity > 0
                ? min(100, (int) round(($target->achieved_quantity / $target->target_quantity) * 100))
                : 0;
            $target->remaining_days = max(0, now()->startOfDay()->diffInDays($target->end_date->copy()->startOfDay(), false));
            $target->reward_earned = $target->achieved_quantity >= $target->target_quantity && $target->target_quantity > 0;
            return $target;
        });
    }

    private function earnedRewardSummary($generalTargets): array
    {
        return [
            'count' => $generalTargets->where('reward_earned', true)->count(),
            'amount' => $generalTargets->where('reward_earned', true)->sum('reward_amount'),
        ];
    }

    private function rewardSummary(Visitor $visitor): array
    {
        $targets = GeneralTarget::query()
            ->where('status', 'active')
            ->whereDate('start_date', '<=', now()->toDateString())
            ->whereDate('end_date', '>=', now()->toDateString())
            ->whereHas('allocations', fn (Builder $q) => $q->where('visitor_id', $visitor->id)->where('is_active', true));

        return [
            'count' => (clone $targets)->count(),
            'amount' => (clone $targets)->sum('reward_amount'),
        ];
    }

    public function home()
    {
        $visitor = $this->visitor();
        $targets = $this->targetsFor($visitor, true);
        $generalTargets = $this->generalTargetsFor($visitor);
        $reward = $this->earnedRewardSummary($generalTargets);
        $targetCount = $generalTargets->count();
        $totalTarget = $targets->sum('target_quantity');
        $totalAchieved = $targets->sum('achieved_quantity');
        $progress = $totalTarget > 0 ? min(100, (int) round(($totalAchieved / $totalTarget) * 100)) : 0;

        return view('visitor.home', compact('visitor', 'targets', 'generalTargets', 'reward', 'targetCount', 'progress'));
    }

    public function profile()
    {
        $visitor = $this->visitor()->load(['distributionCompany', 'province']);
        return view('visitor.profile', compact('visitor'));
    }

    public function reports(Request $request)
    {
        $visitor = $this->visitor();
        $targets = $this->targetsFor($visitor);
        $period = in_array($request->query('period'), ['month', 'season', 'year'], true) ? $request->query('period') : 'month';
        $start = match ($period) {
            'season' => now()->subMonths(2)->startOfMonth(),
            'year' => now()->startOfYear(),
            default => now()->startOfMonth(),
        };

        $imports = ProductTargetImport::query()
            ->where('status', 'completed')
            ->whereHas('target', fn (Builder $q) => $q->where('distribution_company_id', $visitor->distribution_company_id))
            ->whereHas('sales', fn (Builder $q) => $q->where('visitor_id', $visitor->id))
            ->with(['sales' => fn ($q) => $q->where('visitor_id', $visitor->id)])
            ->where('imported_at', '>=', $start)
            ->orderBy('imported_at')
            ->get();

        $daily = $imports->groupBy(fn ($import) => $import->imported_at?->toDateString())
            ->map(fn ($items, $date) => ['date' => $date, 'quantity' => $items->sum(fn ($item) => $item->sales->sum('quantity'))])
            ->values();

        $totalSales = $daily->sum('quantity');
        $targetTotal = $targets->sum('target_quantity');
        $achievedTotal = $targets->sum('achieved_quantity');

        return view('visitor.reports', compact('visitor', 'targets', 'daily', 'totalSales', 'targetTotal', 'achievedTotal', 'period'));
    }

    public function notifications()
    {
        $visitor = $this->visitor();
        return view('visitor.notifications', compact('visitor'));
    }

    public function target(ProductTarget $target)
    {
        $visitor = $this->visitor();
        abort_unless((int) $target->distribution_company_id === (int) $visitor->distribution_company_id && $target->is_active, 404);

        $target->load(['product.brand', 'imports' => function ($imports) use ($visitor) {
            $imports->where('status', 'completed')->with(['sales' => fn ($sales) => $sales->where('visitor_id', $visitor->id)]);
        }]);
        $target->achieved_quantity = $target->imports->sum(fn ($import) => $import->sales->sum('quantity'));
        $target->progress_percent = $target->target_quantity > 0
            ? min(100, (int) round(($target->achieved_quantity / $target->target_quantity) * 100))
            : 0;
        $daily = $target->imports->groupBy(fn ($import) => $import->imported_at?->toDateString())
            ->map(fn ($items, $date) => ['date' => $date, 'quantity' => $items->sum(fn ($item) => $item->sales->sum('quantity'))])
            ->values();

        return view('visitor.target', compact('visitor', 'target', 'daily'));
    }
}
