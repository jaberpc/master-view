<?php

namespace App\Http\Controllers;

use App\Services\VisitorLoginIdentity;
use App\Services\VisitorOtpSender;
use Illuminate\Validation\ValidationException;
use Throwable;

use App\Models\GeneralTarget;
use App\Models\GeneralTargetSale;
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
        abort_unless($user->first_login_completed_at || request()->routeIs('visitor.profile') || request()->routeIs('visitor.profile.complete'), 403);
        $visitor = $user->visitor;
        abort_unless($visitor && $visitor->is_active, 403);
        return $visitor;
    }

    private function targetsFor(Visitor $visitor, bool $currentOnly = false)
    {
        $query = ProductTarget::query()
            ->with(['product.brand', 'allocations' => fn ($q) => $q->where('visitor_id', $visitor->id), 'imports' => function ($imports) use ($visitor) {
                $imports->where('status', 'completed')
                    ->with(['sales' => fn ($sales) => $sales->where('visitor_id', $visitor->id)]);
            }])
            ->where('distribution_company_id', $visitor->distribution_company_id)
            ->where('is_active', true)
            ->where(function ($q) use ($visitor) { $q->where('target_quantity', '>', 0)->orWhereHas('allocations', fn ($a) => $a->where('visitor_id', $visitor->id)); })
            ->orderBy('end_date')
            ->orderBy('title');

        if ($currentOnly) {
            $today = now()->toDateString();
            $query->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today);
        }

        return $query->get()->map(function ($target) {
            $target->target_quantity = (float) ($target->allocations->first()?->target_quantity ?? $target->target_quantity);
            $target->achieved_quantity = $target->imports->sum(
                fn ($import) => $import->sales->sum('quantity')
            );
            $target->reward_earned = $target->target_quantity > 0 && $target->achieved_quantity >= $target->target_quantity;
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
            ->with(['brand', 'allocations' => fn ($q) => $q->where('visitor_id', $visitor->id)->where('is_active', true),
                'imports' => fn ($q) => $q->where('status', 'completed')])
            ->where('distribution_company_id', $visitor->distribution_company_id)
            ->where('status', 'active')
            ->whereHas('allocations', fn (Builder $q) => $q->where('visitor_id', $visitor->id)->where('is_active', true))
            ->orderBy('end_date')->orderBy('title')->get();

        return $targets->map(function ($target) use ($visitor) {
            $allocation = $target->allocations->first();
            $target->target_quantity = (float) ($allocation?->target_cartons ?? 0);
            // Use the latest completed import already eager-loaded above.
            // Avoid LIMIT inside an IN subquery: older MySQL/MariaDB versions reject it.
            $latestImport = $target->imports
                ->sort(function ($a, $b) {
                    $dateComparison = ($b->imported_at?->getTimestamp() ?? 0)
                        <=> ($a->imported_at?->getTimestamp() ?? 0);

                    return $dateComparison ?: ($b->id <=> $a->id);
                })
                ->first();

            $startDate = $target->start_date;
            $endDate = $target->end_date;
            $latestImportIsInPeriod = $startDate && $endDate
                && $latestImport
                && $latestImport->imported_at
                && $latestImport->imported_at->between(
                    $startDate->copy()->startOfDay(),
                    $endDate->copy()->endOfDay()
                );

            $target->achieved_quantity = $latestImportIsInPeriod
                ? (float) GeneralTargetSale::query()
                    ->where('general_target_import_id', $latestImport->id)
                    ->where('visitor_id', $visitor->id)
                    ->sum('quantity')
                : 0.0;
            $target->last_sales_imported_at = $target->imports->max('imported_at');
            $target->progress_percent = $target->target_quantity > 0 ? min(100, (int) round(($target->achieved_quantity / $target->target_quantity) * 100)) : 0;
            $today = now()->toDateString();
            $target->is_current = $startDate && $endDate
                && $startDate->toDateString() <= $today
                && $endDate->toDateString() >= $today;
            $target->is_expired = $endDate && $endDate->toDateString() < $today;
            $target->remaining_days = $endDate
                ? max(0, now()->startOfDay()->diffInDays($endDate->copy()->startOfDay(), false))
                : 0;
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

    public function home()
    {
        $visitor = $this->visitor();
        $targets = $this->targetsFor($visitor, true);
        $allGeneralTargets = $this->generalTargetsFor($visitor);
        $generalTargets = $allGeneralTargets->where('is_current')->values();
        $expiredGeneralTargets = $allGeneralTargets->where('is_expired')->values();
        $reward = $this->earnedRewardSummary($allGeneralTargets);
        $productRewardTargets = $targets->where('reward_earned', true);
        $reward['amount'] += $productRewardTargets->sum('reward_amount');
        $reward['count'] += $productRewardTargets->count();
        $targetCount = $generalTargets->count() + $targets->count();
        $totalTarget = $targets->sum('target_quantity');
        $totalAchieved = $targets->sum('achieved_quantity');
        $progress = $totalTarget > 0 ? min(100, (int) round(($totalAchieved / $totalTarget) * 100)) : 0;

        // Show the latest successful sales refresh across both general and product targets.
        $productLastSalesImportedAt = $targets
            ->flatMap(fn ($target) => $target->imports)
            ->max('imported_at');
        $generalLastSalesImportedAt = $allGeneralTargets
            ->flatMap(fn ($target) => $target->imports)
            ->max('imported_at');
        $lastSalesUpdatedAt = collect([$productLastSalesImportedAt, $generalLastSalesImportedAt])
            ->filter()
            ->sortBy(fn ($date) => $date->getTimestamp())
            ->last();

        return view('visitor.home', compact('visitor', 'targets', 'generalTargets', 'expiredGeneralTargets', 'reward', 'targetCount', 'progress', 'lastSalesUpdatedAt'));
    }

    public function profile()
    {
        $visitor = $this->visitor()->load(['distributionCompany', 'province']);
        $authProfileComplete = (bool) auth()->user()->first_login_completed_at;
        return view('visitor.profile', compact('visitor', 'authProfileComplete'));
    }

    public function completeProfile(Request $request, VisitorOtpSender $sms)
    {
        $visitor = $this->visitor();
        $user = auth()->user();
        abort_unless($user->mobile_verified_at && ! $user->first_login_completed_at, 403);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'national_id' => ['required', 'string', 'max:20'],
        ]);
        $nationalId = VisitorLoginIdentity::digits($data['national_id']);
        if (! preg_match('/^[0-9]{10}$/', $nationalId)) {
            throw ValidationException::withMessages(['national_id' => 'کد ملی باید ۱۰ رقم باشد.']);
        }
        $hash = VisitorLoginIdentity::nationalIdHash($nationalId);
        if (Visitor::query()->where('national_id_login_hash', $hash)->where('id', '!=', $visitor->id)->exists()) {
            throw ValidationException::withMessages(['national_id' => 'این کد ملی قبلاً برای ویزیتور دیگری ثبت شده است.']);
        }
        $visitor->forceFill(['first_name'=>trim($data['first_name']), 'last_name'=>trim($data['last_name']), 'national_id'=>$nationalId, 'national_id_login_hash'=>$hash])->save();
        $user->forceFill(['name'=>trim($data['first_name'].' '.$data['last_name']), 'first_login_completed_at'=>now()])->save();

        try {
            $sms->sendWelcome((string) $visitor->mobile_number, (string) $visitor->visitor_code, $nationalId);
            return redirect()->route('visitor.home')->with('success', 'پروفایل تکمیل شد و پیامک اطلاع‌رسانی ارسال شد. از این پس با شماره موبایل و کد ملی وارد شوید.');
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('visitor.home')->with('warning', 'پروفایل تکمیل شد، اما پیامک اطلاع‌رسانی ارسال نشد: '.$exception->getMessage());
        }
    }

    public function reports(Request $request)
    {
        $visitor = $this->visitor();
        $targets = $this->targetsFor($visitor);
        // General targets contain both carton and customer-coverage metrics.
        // generalTargetsFor uses only the latest completed snapshot per target.
        $generalTargets = $this->generalTargetsFor($visitor);
        $coverageTargets = $generalTargets->where('target_type', 'coverage')->values();
        $cartonTargets = $generalTargets->where('target_type', 'carton')->values();
        $coverageTargetTotal = $coverageTargets->sum('target_quantity');
        $coverageAchievedTotal = $coverageTargets->sum('achieved_quantity');
        $generalCartonTargetTotal = $cartonTargets->sum('target_quantity');
        $generalCartonAchievedTotal = $cartonTargets->sum('achieved_quantity');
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

        $combinedTargetCount = $targets->count() + $generalTargets->count();
        $completedTargetCount = $targets->where('progress_percent', 100)->count()
            + $generalTargets->where('progress_percent', 100)->count();

        return view('visitor.reports', compact(
            'visitor', 'targets', 'generalTargets', 'coverageTargets', 'cartonTargets',
            'coverageTargetTotal', 'coverageAchievedTotal', 'generalCartonTargetTotal',
            'generalCartonAchievedTotal', 'combinedTargetCount', 'completedTargetCount',
            'daily', 'totalSales', 'targetTotal', 'achievedTotal', 'period'
        ));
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

        abort_unless($target->allocations()->where('visitor_id', $visitor->id)->exists() || (float) $target->target_quantity > 0, 404);
        $target->load(['product.brand', 'allocations' => fn ($q) => $q->where('visitor_id', $visitor->id), 'imports' => function ($imports) use ($visitor) {
            $imports->where('status', 'completed')->with(['sales' => fn ($sales) => $sales->where('visitor_id', $visitor->id)]);
        }]);
        $target->target_quantity = (float) ($target->allocations->first()?->target_quantity ?? 0);
        $target->achieved_quantity = $target->imports->sum(fn ($import) => $import->sales->sum('quantity'));
        $target->reward_earned = $target->target_quantity > 0 && $target->achieved_quantity >= $target->target_quantity;
        $target->progress_percent = $target->target_quantity > 0
            ? min(100, (int) round(($target->achieved_quantity / $target->target_quantity) * 100))
            : 0;
        $daily = $target->imports->groupBy(fn ($import) => $import->imported_at?->toDateString())
            ->map(fn ($items, $date) => ['date' => $date, 'quantity' => $items->sum(fn ($item) => $item->sales->sum('quantity'))])
            ->values();

        return view('visitor.target', compact('visitor', 'target', 'daily'));
    }
}
