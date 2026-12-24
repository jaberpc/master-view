<?php

namespace App\\Http\\Controllers;

use App\\Models\\Brand;
use App\\Models\\DistributionCompany;
use App\\Models\\GeneralTarget;
use App\\Models\\GeneralTargetImport;
use App\\Models\\Product;
use App\\Models\\ProductTarget;
use App\\Models\\ProductTargetImport;
use App\\Models\\Visitor;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        abort_unless($user && ($user->isSystemAdmin() || $user->isCompanyAdmin()), 403);

        $companyIds = $user->isCompanyAdmin()
            ? $user->distributionCompanies()->pluck('distribution_companies.id')
            : DistributionCompany::query()->pluck('id');

        $stats = [
            'companies' => DistributionCompany::query()->whereIn('id', $companyIds)->where('is_active', true)->count(),
            'visitors' => Visitor::query()->whereIn('distribution_company_id', $companyIds)->where('is_active', true)->count(),
            'brands' => Brand::query()->where('is_active', true)->count(),
            'products' => Product::query()->whereIn('distribution_company_id', $companyIds)->where('is_active', true)->count(),
            'general_targets' => GeneralTarget::query()->whereIn('distribution_company_id', $companyIds)->count(),
            'active_general_targets' => GeneralTarget::query()->whereIn('distribution_company_id', $companyIds)
                ->where('status', 'active')->whereDate('start_date', '<=', now()->toDateString())
                ->whereDate('end_date', '>=', now()->toDateString())->count(),
            'product_targets' => ProductTarget::query()->whereIn('distribution_company_id', $companyIds)->count(),
            'active_product_targets' => ProductTarget::query()->whereIn('distribution_company_id', $companyIds)
                ->where('is_active', true)->whereDate('start_date', '<=', now()->toDateString())
                ->whereDate('end_date', '>=', now()->toDateString())->count(),
        ];

        $generalImports = GeneralTargetImport::query()->where('status', 'completed')
            ->whereHas('target', fn ($q) => $q->whereIn('distribution_company_id', $companyIds));
        $productImports = ProductTargetImport::query()->where('status', 'completed')
            ->whereHas('target', fn ($q) => $q->whereIn('distribution_company_id', $companyIds));

        $stats['completed_imports'] = (clone $generalImports)->count() + (clone $productImports)->count();
        $lastGeneralImport = (clone $generalImports)->max('imported_at');
        $lastProductImport = (clone $productImports)->max('imported_at');
        $stats['last_import_at'] = collect([$lastGeneralImport, $lastProductImport])->filter()->max();

        $recentGeneralTargets = GeneralTarget::query()->with(['brand', 'distributionCompany'])
            ->whereIn('distribution_company_id', $companyIds)->latest()->limit(5)->get();
        $recentProductTargets = ProductTarget::query()->with(['product.brand', 'distributionCompany'])
            ->whereIn('distribution_company_id', $companyIds)->latest()->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'recentGeneralTargets', 'recentProductTargets'));
    }
}
