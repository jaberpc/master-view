<?php

namespace App\Http\Controllers;

use App\Models\Province;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProvinceController extends Controller
{
    private function authorizeManagement(): void
    {
        abort_unless(auth()->user()->isSystemAdmin(), 403, 'فقط مدیر کل سامانه مجاز به مدیریت استان‌ها است.');
    }

    public function index()
    {
        $this->authorizeManagement();
        $provinces = Province::query()->withCount('visitors')->orderBy('sort_order')->orderBy('name')->get();
        return view('provinces.index', compact('provinces'));
    }

    public function store(Request $request)
    {
        $this->authorizeManagement();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:provinces,name'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], ['name.unique' => 'این استان قبلاً ثبت شده است.']);
        Province::create(['name' => trim($data['name']), 'sort_order' => $data['sort_order'] ?? 0, 'is_active' => true]);
        return back()->with('success', 'استان جدید ثبت شد.');
    }

    public function update(Request $request, Province $province)
    {
        $this->authorizeManagement();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('provinces', 'name')->ignore($province->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], ['name.unique' => 'استان دیگری با این نام وجود دارد.']);
        $province->update(['name' => trim($data['name']), 'sort_order' => $data['sort_order'] ?? 0]);
        return back()->with('success', 'اطلاعات استان به‌روزرسانی شد.');
    }

    public function toggleStatus(Province $province)
    {
        $this->authorizeManagement();
        if ($province->is_active && ! $province->visitors()->withTrashed()->exists()) {
            // Provinces with no visitors can still be deactivated; existing records are never deleted.
        }
        $province->update(['is_active' => ! $province->is_active]);
        return back()->with('success', $province->is_active ? 'استان فعال شد.' : 'استان غیرفعال شد؛ سوابق ویزیتورها حفظ شده‌اند.');
    }
}
