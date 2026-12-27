<?php

namespace Tests\Feature;

use App\Models\DistributionCompany;
use App\Models\Province;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VisitorManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'مدیر کل', 'email' => 'visitor-admin@example.test', 'password' => 'temporary-password', 'role' => User::ROLE_SYSTEM_ADMIN, 'is_active' => true]);
    }

    private function company(string $code): DistributionCompany
    {
        return DistributionCompany::create(['code' => $code, 'name' => 'شرکت ' . $code]);
    }

    public function test_system_admin_can_create_visitor_with_encrypted_personal_data(): void
    {
        $company = $this->company('VIS-A');
        $province = Province::firstOrCreate(['name' => 'تهران'], ['is_active' => true, 'sort_order' => 1]);

        $this->actingAs($this->admin())
            ->from(route('visitors.index'))
            ->post(route('visitors.store'), [
                'distribution_company_id' => $company->id,
                'province_id' => $province->id,
                'visitor_code' => '370',
                'report_visitor_code' => '662',
                'first_name' => 'علی',
                'last_name' => 'رضایی',
                'national_id' => '1234567890',
                'mobile_number' => '09123456789',
            ])->assertRedirect(route('visitors.index'))->assertSessionHas('success');

        $visitor = Visitor::firstOrFail();
        $this->assertSame('1234567890', $visitor->national_id);
        $this->assertSame('09123456789', $visitor->mobile_number);
        $this->assertDatabaseHas('visitors', ['id' => $visitor->id, 'visitor_code' => '370', 'province_id' => $province->id]);
        $this->assertNotSame('1234567890', $visitor->getRawOriginal('national_id'));
        $this->assertDatabaseHas('users', ['visitor_id' => $visitor->id, 'role' => User::ROLE_VISITOR, 'email' => null]);
        $this->assertFalse(Hash::check('1234567890', $visitor->user->password));
        $this->assertNotEmpty($visitor->user->password);
    }

    public function test_system_admin_can_create_visitor_without_national_id_or_mobile(): void
    {
        $company = $this->company('VIS-OPTIONAL');

        $this->actingAs($this->admin())
            ->from(route('visitors.index'))
            ->post(route('visitors.store'), [
                'distribution_company_id' => $company->id,
                'visitor_code' => 'OPTIONAL-1',
                'report_visitor_code' => 'OPTIONAL-1',
                'first_name' => 'مینا',
                'last_name' => 'محمدی',
                'national_id' => '',
                'mobile_number' => '',
            ])
            ->assertRedirect(route('visitors.index'))
            ->assertSessionHas('success');

        $visitor = Visitor::where('visitor_code', 'OPTIONAL-1')->firstOrFail();
        $this->assertNull($visitor->national_id);
        $this->assertNull($visitor->mobile_number);
        $this->assertNull($visitor->mobile_login_hash);
        $this->assertNull($visitor->national_id_login_hash);
        $this->assertNotEmpty($visitor->user->password);
        $this->assertDatabaseHas('users', ['visitor_id' => $visitor->id, 'role' => User::ROLE_VISITOR]);
    }

    public function test_visitor_code_must_be_unique_within_company_only(): void
    {
        $first = $this->company('VIS-B');
        $second = $this->company('VIS-C');
        Visitor::create(['distribution_company_id' => $first->id, 'visitor_code' => '100', 'report_visitor_code' => '100', 'first_name' => 'الف', 'last_name' => 'ب']);
        $payload = ['distribution_company_id' => $first->id, 'visitor_code' => '100', 'report_visitor_code' => '100', 'first_name' => 'ج', 'last_name' => 'د'];

        $this->actingAs($this->admin())->from(route('visitors.index'))->post(route('visitors.store'), $payload)->assertSessionHasErrors('visitor_code');
        $payload['distribution_company_id'] = $second->id;
        $payload['national_id'] = '1234567890';
        $payload['mobile_number'] = '09123456780';
        $this->actingAs(auth()->user())->post(route('visitors.store'), $payload)->assertSessionHas('success');
    }

    public function test_national_id_must_be_unique_across_all_distribution_companies(): void
    {
        $first = $this->company('VIS-NID-A');
        $second = $this->company('VIS-NID-B');
        Visitor::create([
            'distribution_company_id' => $first->id,
            'visitor_code' => 'NID-1',
            'report_visitor_code' => 'NID-1',
            'first_name' => 'علی',
            'last_name' => 'رضایی',
            'national_id' => '1234567890',
            'mobile_number' => '09123456789',
            'mobile_login_hash' => \App\Services\VisitorLoginIdentity::hash('09123456789'),
            'national_id_login_hash' => \App\Services\VisitorLoginIdentity::nationalIdHash('1234567890'),
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())
            ->from(route('visitors.index'))
            ->post(route('visitors.store'), [
                'distribution_company_id' => $second->id,
                'visitor_code' => 'NID-2',
                'report_visitor_code' => 'NID-2',
                'first_name' => 'مینا',
                'last_name' => 'محمدی',
                'national_id' => '۱۲۳۴۵۶۷۸۹۰',
                'mobile_number' => '09123456780',
            ])
            ->assertSessionHasErrors('national_id_login_hash');

        $this->assertDatabaseCount('visitors', 1);
    }

    public function test_company_admin_can_only_manage_linked_companies(): void
    {
        $allowed = $this->company('VIS-D');
        $blocked = $this->company('VIS-E');
        $companyAdmin = User::create(['name' => 'مدیر شرکت', 'email' => 'visitor-company@example.test', 'password' => 'temporary-password', 'role' => User::ROLE_COMPANY_ADMIN, 'is_active' => true]);
        $companyAdmin->distributionCompanies()->attach($allowed->id);
        $visitor = Visitor::create(['distribution_company_id' => $blocked->id, 'visitor_code' => '9', 'first_name' => 'الف', 'last_name' => 'ب']);

        $this->actingAs($companyAdmin)->get(route('visitors.index'))->assertOk()->assertDontSee('VIS-E');
        $this->actingAs($companyAdmin)->post(route('visitors.store'), ['distribution_company_id' => $blocked->id, 'visitor_code' => '10', 'first_name' => 'ج', 'last_name' => 'د'])->assertSessionHasErrors('distribution_company_id');
        $this->actingAs($companyAdmin)->post(route('visitors.toggle-status', $visitor))->assertForbidden();
    }

    public function test_duplicate_code_in_same_company_is_rejected(): void
    {
        $company = $this->company('VIS-F');
        Visitor::create(['distribution_company_id' => $company->id, 'visitor_code' => '11', 'report_visitor_code' => '11', 'first_name' => 'الف', 'last_name' => 'ب']);

        $this->actingAs($this->admin())->from(route('visitors.index'))
            ->post(route('visitors.store'), ['distribution_company_id' => $company->id, 'visitor_code' => '11', 'report_visitor_code' => '11', 'first_name' => 'ج', 'last_name' => 'د'])
            ->assertSessionHasErrors('visitor_code');
    }

    public function test_visitor_list_supports_report_code_search_and_page_size_selection(): void
    {
        $company = $this->company('VIS-SEARCH');
        Visitor::create([
            'distribution_company_id' => $company->id,
            'visitor_code' => '370',
            'report_visitor_code' => '662-TEST',
            'first_name' => 'علی',
            'last_name' => 'رضایی',
        ]);

        $this->actingAs($this->admin())
            ->get(route('visitors.index', ['q' => '662-TEST', 'per_page' => 50]))
            ->assertOk()
            ->assertSee('662-TEST')
            ->assertSee('علی رضایی')
            ->assertViewHas('visitors', fn ($visitors) => $visitors->total() === 1 && $visitors->perPage() === 50);
    }

    public function test_visitor_list_rejects_unsupported_page_sizes(): void
    {
        $this->actingAs($this->admin())
            ->get(route('visitors.index', ['per_page' => 1000]))
            ->assertOk()
            ->assertViewHas('visitors', fn ($visitors) => $visitors->perPage() === 25);
    }

    public function test_non_admin_role_cannot_access_visitor_management(): void
    {
        $user = User::create(['name' => 'ویزیتور', 'email' => 'visitor-role@example.test', 'password' => 'temporary-password', 'role' => User::ROLE_VISITOR, 'is_active' => true]);
        $this->actingAs($user)->get(route('visitors.index'))->assertForbidden();
    }

    public function test_system_admin_can_download_bulk_visitor_template(): void
    {
        $response = $this->actingAs($this->admin())->get(route('visitors.import-sample'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertDownload('visitors-import-sample.xlsx');
    }

    public function test_system_admin_can_import_multiple_visitors_and_create_login_accounts(): void
    {
        $company = $this->company('DIST001');
        Province::firstOrCreate(['name' => 'تهران'], ['is_active' => true, 'sort_order' => 1]);
        $csv = "\xEF\xBB\xBF"
            ."کد شرکت پخش,نام استان,کد پرسنلی ویزیتور,کد ویزیتور در گزارش,نام,نام خانوادگی,کد ملی,شماره موبایل\r\n"
            ."DIST001,تهران,370,453-نيما اصغري_R,علی,رضایی,1234567890,09123456789\r\n"
            ."DIST001,,371,663,مینا,محمدی,1234567891,09123456780\r\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('visitors.csv', $csv);

        $this->actingAs($this->admin())
            ->from(route('visitors.index'))
            ->post(route('visitors.import'), ['file' => $file])
            ->assertRedirect(route('visitors.index'))
            ->assertSessionHas('success', '2 ویزیتور با موفقیت ثبت شد و حساب ورود آن‌ها ایجاد شد.');

        $this->assertDatabaseCount('visitors', 2);
        $this->assertDatabaseCount('users', 3);
        $visitor = Visitor::where('visitor_code', '370')->firstOrFail();
        $this->assertSame('1234567890', $visitor->national_id);
        $this->assertSame('09123456789', $visitor->mobile_number);
        $this->assertSame('تهران', $visitor->province->name);
        $this->assertSame('453-نیما اصغری_r', $visitor->report_visitor_code);
        $this->assertFalse(Hash::check('1234567890', $visitor->user->password));
        $this->assertNotEmpty($visitor->user->password);
        $this->assertSame($company->id, $visitor->distribution_company_id);
    }

    public function test_bulk_visitor_import_accepts_blank_national_id_and_mobile(): void
    {
        $this->company('DIST-OPTIONAL');
        $csv = "\xEF\xBB\xBF"
            ."کد شرکت پخش,نام استان,کد پرسنلی ویزیتور,کد ویزیتور در گزارش,نام,نام خانوادگی,کد ملی,شماره موبایل\r\n"
            ."DIST-OPTIONAL,,OPT-370,OPT-370,علی,رضایی,,\r\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('visitors.csv', $csv);

        $this->actingAs($this->admin())
            ->from(route('visitors.index'))
            ->post(route('visitors.import'), ['file' => $file])
            ->assertRedirect(route('visitors.index'))
            ->assertSessionHas('success', '1 ویزیتور با موفقیت ثبت شد و حساب ورود آن‌ها ایجاد شد.');

        $visitor = Visitor::where('visitor_code', 'OPT-370')->firstOrFail();
        $this->assertNull($visitor->national_id);
        $this->assertNull($visitor->mobile_number);
        $this->assertNull($visitor->mobile_login_hash);
        $this->assertNull($visitor->national_id_login_hash);
    }

    public function test_bulk_visitor_import_is_all_or_nothing_when_a_row_is_invalid(): void
    {
        $this->company('DIST002');
        $csv = "\xEF\xBB\xBF"
            ."کد شرکت پخش,نام استان,کد پرسنلی ویزیتور,کد ویزیتور در گزارش,نام,نام خانوادگی,کد ملی,شماره موبایل\r\n"
            ."DIST002,,380,680,علی,رضایی,1234567890,09123456789\r\n"
            ."UNKNOWN,,381,681,مینا,محمدی,1234567891,09123456780\r\n";

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('visitors.csv', $csv);

        $this->actingAs($this->admin())
            ->from(route('visitors.index'))
            ->post(route('visitors.import'), ['file' => $file])
            ->assertRedirect(route('visitors.index'))
            ->assertSessionHasErrors('row_3');

        $this->assertDatabaseCount('visitors', 0);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_updating_visitor_profile_does_not_reset_a_changed_login_password(): void
    {
        $company = $this->company('VIS-PASSWORD');
        $visitor = Visitor::create([
            'distribution_company_id' => $company->id,
            'visitor_code' => 'PASS-1',
            'report_visitor_code' => 'PASS-1',
            'first_name' => 'علی',
            'last_name' => 'رضایی',
            'national_id' => '1234567890',
            'mobile_number' => '09123456789',
            'mobile_login_hash' => \App\Services\VisitorLoginIdentity::hash('09123456789'),
            'is_active' => true,
        ]);
        $user = $visitor->user()->create([
            'name' => 'علی رضایی',
            'email' => null,
            'password' => 'changed-password',
            'role' => User::ROLE_VISITOR,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())
            ->from(route('visitors.index'))
            ->put(route('visitors.update', $visitor), [
                'distribution_company_id' => $company->id,
                'visitor_code' => 'PASS-1',
                'report_visitor_code' => 'PASS-1',
                'first_name' => 'علی',
                'last_name' => 'رضایی جدید',
                'national_id' => '1234567890',
                'mobile_number' => '09123456789',
            ])
            ->assertRedirect(route('visitors.index'))
            ->assertSessionHas('success');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('changed-password', $user->fresh()->password));
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('1234567890', $user->fresh()->password));
    }

}
