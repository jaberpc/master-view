<?php
namespace App\Http\Controllers;
use App\Models\User;use App\Models\Visitor;use App\Services\VisitorLoginIdentity;use Illuminate\Http\Request;use Illuminate\Support\Facades\Auth;use Illuminate\Validation\ValidationException;
class AuthController extends Controller {
 public function create(){return view('auth.login');}
 public function visitorHome(){abort_unless(auth()->user()->isVisitor(),403);return view('visitor.home');}
 public function store(Request $r){$d=$r->validate(['identifier'=>['required','string','max:255'],'password'=>['required','string','max:255']]);$id=trim($d['identifier']);$ok=false;
 if(filter_var($id,FILTER_VALIDATE_EMAIL)){$u=User::where('email',$id)->first();if($u&&!$u->isVisitor())$ok=Auth::attempt(['email'=>$id,'password'=>$d['password'],'is_active'=>true],$r->boolean('remember'));}
 else{$m=VisitorLoginIdentity::mobile($id);if(preg_match('/^09[0-9]{9}$/',$m)){$v=Visitor::where('mobile_login_hash',VisitorLoginIdentity::hash($m))->where('is_active',true)->first();$u=$v?->user;if($u&&$u->isVisitor()&&$u->is_active)$ok=Auth::attempt(['id'=>$u->id,'password'=>$d['password'],'is_active'=>true],$r->boolean('remember'));}}
 if(!$ok)throw ValidationException::withMessages(['identifier'=>'اطلاعات ورود صحیح نیست یا حساب غیرفعال است.']);$r->session()->regenerate();return redirect()->intended(auth()->user()->isVisitor()?route('visitor.home'):route('product-targets.index'));}
 public function destroy(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('login');}
}