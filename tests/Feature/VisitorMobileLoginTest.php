<?php
namespace Tests\Feature;
use App\Models\DistributionCompany;
use App\Models\User;
use App\Models\Visitor;
use App\Services\VisitorLoginIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class VisitorMobileLoginTest extends TestCase {
 use RefreshDatabase;
 public function test_visitor_can_login_with_mobile_and_national_id():void {
  $company=DistributionCompany::create(['code'=>'LOGIN-1','name'=>'شرکت ورود']);
  $visitor=Visitor::create(['distribution_company_id'=>$company->id,'visitor_code'=>'V-1','first_name'=>'علی','last_name'=>'رضایی','national_id'=>'1234567890','mobile_number'=>'09123456789','mobile_login_hash'=>VisitorLoginIdentity::hash('09123456789'),'is_active'=>true]);
  $visitor->user()->create(['name'=>'علی رضایی','email'=>null,'password'=>'1234567890','role'=>User::ROLE_VISITOR,'is_active'=>true]);
  $this->post(route('login.store'),['identifier'=>'۰۹۱۲۳۴۵۶۷۸۹','password'=>'1234567890'])->assertRedirect(route('visitor.home'));
  $this->assertAuthenticatedAs($visitor->user);
 }
 public function test_inactive_visitor_cannot_login():void {
  $company=DistributionCompany::create(['code'=>'LOGIN-2','name'=>'شرکت غیرفعال']);
  $visitor=Visitor::create(['distribution_company_id'=>$company->id,'visitor_code'=>'V-2','first_name'=>'علی','last_name'=>'رضایی','national_id'=>'1234567890','mobile_number'=>'09123456780','mobile_login_hash'=>VisitorLoginIdentity::hash('09123456780'),'is_active'=>false]);
  $visitor->user()->create(['name'=>'علی رضایی','email'=>null,'password'=>'1234567890','role'=>User::ROLE_VISITOR,'is_active'=>false]);
  $this->from(route('login'))->post(route('login.store'),['identifier'=>'09123456780','password'=>'1234567890'])->assertSessionHasErrors('identifier');
  $this->assertGuest();
 }
 public function test_admin_email_login_remains_supported():void {
  $admin=User::create(['name'=>'مدیر','email'=>'admin-login@example.test','password'=>'admin-secret','role'=>User::ROLE_SYSTEM_ADMIN,'is_active'=>true]);
  $this->post(route('admin.login.store'),['email'=>'admin-login@example.test','password'=>'admin-secret'])->assertRedirect(route('product-targets.index'));
  $this->assertAuthenticatedAs($admin);
 }
}