<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\StaffService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        $key = 'admin-login:'.strtolower($cred['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'बहुत अधिक प्रयास। '.RateLimiter::availableIn($key).' सेकंड बाद पुनः प्रयास करें।']);
        }

        $user = User::where('email', $cred['email'])->first();
        $ok = $user && \Illuminate\Support\Facades\Hash::check($cred['password'], $user->password);

        if (! $ok) {
            RateLimiter::hit($key, 300);
            AuditLog::create(['action' => 'admin.login_failed', 'ip_address' => $request->ip(), 'meta' => ['email' => $cred['email']]]);
            ActivityLogger::log('admin.login_failed', null, [], ['email' => $cred['email']], 'failed', $user, 'auth');
            throw ValidationException::withMessages(['email' => 'ईमेल अथवा पासवर्ड गलत है।']);
        }
        if (! $user->isActive()) {
            ActivityLogger::log('admin.login_blocked', $user, [], [], 'denied', $user, 'auth');
            throw ValidationException::withMessages(['email' => 'आपका खाता निष्क्रिय अथवा ब्लॉक है। कृपया Super Admin से संपर्क करें।']);
        }

        Auth::login($user, $request->boolean('remember'));
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        AuditLog::record('admin.login');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        AuditLog::record('admin.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function showForgot()
    {
        return view('admin.auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($request->only('email'));

        // Same answer either way (no account enumeration).
        return back()->with('success', 'यदि यह ईमेल पंजीकृत है, तो पासवर्ड रीसेट लिंक भेज दिया गया है।');
    }

    public function showReset(Request $request, string $token)
    {
        return view('admin.auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'], 'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(6)],
        ]);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function ($user, $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            AuditLog::create(['user_id' => $user->id, 'action' => 'admin.password_reset', 'ip_address' => request()->ip()]);
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('admin.login')->with('success', 'पासवर्ड बदल दिया गया है। कृपया लॉगिन करें।')
            : back()->withErrors(['email' => 'रीसेट लिंक अमान्य अथवा समाप्त हो चुका है।']);
    }

    public function profile()
    {
        return view('admin.profile', ['user' => auth()->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'unique:users,email,'.$user->id]]);
        $user->update($data);
        $user->forceFill(['full_name' => $data['name']])->save();
        AuditLog::record('admin.profile_updated', $user);

        return back()->with('success', 'प्रोफ़ाइल अपडेट हो गई।');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(6), 'different:current_password'],
        ], ['current_password.current_password' => 'वर्तमान पासवर्ड गलत है।']);

        $request->user()->update(['password' => $request->input('password')]);
        $request->user()->forceFill(['must_change_password' => false])->save();
        Auth::logoutOtherDevices($request->input('password'));
        AuditLog::record('admin.password_changed', $request->user());

        return back()->with('success', 'पासवर्ड बदल दिया गया है।');
    }

    public function showForcePassword()
    {
        return view('admin.auth.force-password');
    }

    public function forcePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(6), 'different:current_password'],
        ], ['current_password.current_password' => 'वर्तमान पासवर्ड गलत है।']);

        $user = $request->user();
        $user->forceFill(['password' => $request->input('password'), 'must_change_password' => false])->save();
        AuditLog::record('admin.password_changed', $user);

        return redirect()->route('admin.dashboard')->with('success', 'पासवर्ड बदल दिया गया है।');
    }
}
