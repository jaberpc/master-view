<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\DistributionCompany;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    private function allowedCompanies(): Builder
    {
        $user = auth()->user();
        abort_unless($user->isSystemAdmin() || $user->isCompanyAdmin(), 403);

        return DistributionCompany::query()->when(
            $user->isCompanyAdmin(),
            fn (Builder $query) => $query->whereIn(
                'id',
                $user->distributionCompanies()->select('distribution_companies.id')
            )
        );
    }

    private function authorizeProduct(Product $product): void
    {
        abort_unless(
            $product->distribution_company_id !== null
            && $this->allowedCompanies()->whereKey($product->distribution_company_id)->exists()
            || ($product->distribution_company_id === null && auth()->user()->isSystemAdmin()),
            403
        );
    }

    public function index(Request $request)
    {
        $companies = $this->allowedCompanies()->orderBy('name')->get(['id', 'code', 'name', 'is_active']);
        $query = Product::query()
            ->whereNotNull('distribution_company_id')
            ->with(['brand:id,persian_name,english_name', 'distributionCompany:id,name'])
            ->when(
                auth()->user()->isCompanyAdmin(),
                fn (Builder $builder) => $builder->whereIn(
                    'distribution_company_id',
                    $companies->pluck('id')
                )
            );

        if ($request->filled('q')) {
            $term = trim($request->string('q')->toString());
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('code', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%")
                    ->orWhereHas('brand', fn (Builder $brand) => $brand
                        ->where('persian_name', 'like', "%{$term}%")
                        ->orWhere('english_name', 'like', "%{$term}%"))
                    ->orWhereHas('distributionCompany', fn (Builder $company) => $company
                        ->where('name', 'like', "%{$term}%"));
            });
        }

        if ($request->filled('distribution_company_id')) {
            $companyId = (int) $request->input('distribution_company_id');
            abort_unless($companies->contains('id', $companyId), 403);
            $query->where('distribution_company_id', $companyId);
        }

        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        }

        $perPage = (int) $request->input('per_page', 25);
        if (! in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 25;
        }

        $sortOptions = [
            'name' => ['name', 'asc'],
            'code' => ['code', 'asc'],
            'created_at' => ['created_at', 'desc'],
        ];
        $sort = (string) $request->input('sort', 'name');
        [$sortColumn, $defaultDirection] = $sortOptions[$sort] ?? $sortOptions['name'];
        $direction = $request->input('direction') === 'desc' ? 'desc' : $defaultDirection;

        $products = $query->orderBy($sortColumn, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $brands = Brand::query()->where('is_active', true)->orderBy('persian_name')->get(['id', 'persian_name', 'english_name']);

        // Unassigned legacy products are shown only to the system administrator for review.
        $legacyProducts = auth()->user()->isSystemAdmin()
            ? Product::query()->with('brand')->whereNull('distribution_company_id')->orderBy('name')->get()
            : collect();

        return view('products.index', compact('products', 'companies', 'brands', 'legacyProducts'));
    }

    public function store(Request $request)
    {
        $companies = $this->allowedCompanies();
        $companyIds = $companies->pluck('id')->all();
        $data = $request->validate([
            'distribution_company_id' => ['required', 'integer', Rule::in($companyIds)],
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')->where('is_active', true)],
            'code' => [
                'required', 'string', 'max:80',
                Rule::unique('products', 'code')->where(
                    fn ($query) => $query->where('distribution_company_id', $request->input('distribution_company_id'))
                ),
            ],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'code.unique' => 'این کد کالا قبلاً برای همین شرکت پخش ثبت شده است.',
        ]);

        abort_unless(Brand::query()->whereKey($data['brand_id'])->where('is_active', true)->exists(), 422, 'برند انتخاب‌شده فعال نیست.');

        Product::create($data);

        return redirect()->route('products.index')->with('success', 'محصول با موفقیت ثبت شد.');
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeProduct($product);
        $companies = $this->allowedCompanies();
        $companyIds = $companies->pluck('id')->all();

        $data = $request->validate([
            'distribution_company_id' => ['required', 'integer', Rule::in($companyIds)],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'code' => [
                'required', 'string', 'max:80',
                Rule::unique('products', 'code')
                    ->where(fn ($query) => $query->where('distribution_company_id', $request->input('distribution_company_id')))
                    ->ignore($product->id),
            ],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'code.unique' => 'این کد کالا قبلاً برای همین شرکت پخش ثبت شده است.',
        ]);

        if ($product->distribution_company_id === null) {
            $historicalCompanyIds = $product->targets()->distinct()->pluck('distribution_company_id')->all();
            if (count($historicalCompanyIds) > 1 || (count($historicalCompanyIds) === 1 && (int) $historicalCompanyIds[0] !== (int) $data['distribution_company_id'])) {
                return back()->withErrors([
                    'distribution_company_id' => 'این محصول در سوابق تارگت به چند شرکت یا به شرکت دیگری متصل است. برای حفظ سوابق، ابتدا باید تفکیک سوابق قدیمی بررسی شود.',
                ])->withInput();
            }
        }

        $product->update($data);

        return redirect()->route('products.index')->with('success', 'اطلاعات محصول به‌روزرسانی شد.');
    }

    public function toggleStatus(Product $product)
    {
        $this->authorizeProduct($product);
        $product->update(['is_active' => ! $product->is_active]);

        return redirect()->route('products.index')->with(
            'success',
            $product->is_active ? 'محصول فعال شد.' : 'محصول غیرفعال شد؛ سوابق تارگت و فروش حفظ می‌شوند.'
        );
    }
}
