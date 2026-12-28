<?php
namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class FoundationAuthController extends Controller
{
    public function show()
    {
        return Auth::guard('web')->check()
            ? redirect()->route('biscuit.dashboard') : view('biscuit.foundation.login');
    }
    public function login(Request $request)
    {
        $v=$request->validate(['email'=>'required|email|max:255','password'=>'required|string|max:200'],[
            'email.required'=>'请填写登录邮箱。','email.email'=>'请输入有效邮箱。','password.required'=>'请填写密码。',
        ]);
        if (!Auth::guard('web')->attempt($v)) throw ValidationException::withMessages(['email'=>'邮箱或密码错误。']);
        $request->session()->regenerate();
        return redirect()->intended(route('biscuit.dashboard'));
    }
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('biscuit.login');
    }
}
