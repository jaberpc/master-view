<?php
use App\Models\User;
use App\Models\Visitor;
use App\Services\VisitorLoginIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('users',fn(Blueprint $t)=>$t->string('email')->nullable()->change());
  Schema::table('visitors',fn(Blueprint $t)=>$t->char('mobile_login_hash',64)->nullable()->index());
  $all=Visitor::whereNotNull('mobile_number')->whereNotNull('national_id')->get();$counts=[];
  foreach($all as $v){$m=VisitorLoginIdentity::mobile((string)$v->mobile_number);if(preg_match('/^09[0-9]{9}$/',$m)){$h=VisitorLoginIdentity::hash($m);$counts[$h]=($counts[$h]??0)+1;}}
  foreach($all as $v){$m=VisitorLoginIdentity::mobile((string)$v->mobile_number);if(!preg_match('/^09[0-9]{9}$/',$m))continue;$h=VisitorLoginIdentity::hash($m);$v->forceFill(['mobile_login_hash'=>$h])->save();if(($counts[$h]??0)!==1)continue;$a=['name'=>trim($v->first_name.' '.$v->last_name),'email'=>null,'password'=>(string)$v->national_id,'role'=>User::ROLE_VISITOR,'is_active'=>$v->is_active];$u=$v->user()->first();$u?$u->update($a):$v->user()->create($a);}
 }
 public function down():void {
  Schema::table('visitors',function(Blueprint $t){$t->dropIndex(['mobile_login_hash']);$t->dropColumn('mobile_login_hash');});
  Schema::table('users',fn(Blueprint $t)=>$t->string('email')->nullable(false)->change());
 }
};