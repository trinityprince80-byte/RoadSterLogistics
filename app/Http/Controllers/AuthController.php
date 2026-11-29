<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function showLogin(){ return view('auth.login'); }
    public function login(\Illuminate\Http\Request $request){
        $request->validate(['email'=>'required|email','password'=>'required']);
        $key='login:'.strtolower($request->email).'|'.$request->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key,5)) abort(429,'Too many login attempts.');
        if (\Illuminate\Support\Facades\Auth::attempt($request->only('email','password'),$request->boolean('remember'))) {
            \Illuminate\Support\Facades\RateLimiter::clear($key); $request->session()->regenerate();
            return redirect()->route('dashboard');
        }
        \Illuminate\Support\Facades\RateLimiter::hit($key,60);
        return back()->withErrors(['email'=>'The provided credentials do not match our records.'])->withInput();
    }
    public function showRegister(){ return view('auth.register'); }
    public function register(\Illuminate\Http\Request $request){
        $request->validate(['name'=>'required|string|max:100','email'=>'required|email|max:150|unique:users,email','phone'=>'required|string','country'=>'required|in:UG,KE,TZ,RW,ZM','password'=>'required|min:8|confirmed','privacy_consent'=>'accepted']);
        $phone=preg_replace('/\D/','',$request->phone);
        if (str_starts_with($phone,'07')) {
            $phone='+256'.substr($phone,1);
        } elseif (preg_match('/^(256|254|255)/',$phone)) {
            $phone='+'.$phone;
        } else {
            $prefix=['UG'=>'256','KE'=>'254','TZ'=>'255'][$request->country];
            $phone='+'.$prefix.ltrim($phone,'0');
        }
        $user=\App\Models\User::create(['name'=>$request->name,'email'=>$request->email,'password'=>\Illuminate\Support\Facades\Hash::make($request->password),'role'=>'buyer','phone'=>$phone,'country'=>$request->country,'status'=>'active','privacy_consent'=>true,'privacy_consent_at'=>now()]);
        \Illuminate\Support\Facades\Auth::login($user); $request->session()->regenerate();
        return redirect()->route('dashboard')->with('success','Welcome to RoadSter Logistics!');
    }
    public function logout(\Illuminate\Http\Request $request){ \Illuminate\Support\Facades\Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect()->route('home'); }
}
