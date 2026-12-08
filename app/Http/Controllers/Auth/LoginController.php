<?php

namespace App\Http\Controllers\Auth;

use App\Enums\TeacherStatus;
use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Services\AuditLogger;
use App\Support\Nic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $login = trim($data['login']);
        $key = 'login:'.mb_strtolower($login).'|'.$request->ip();
        $ipKey = 'login-ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            $seconds = max(RateLimiter::availableIn($key), RateLimiter::availableIn($ipKey));

            throw ValidationException::withMessages(['login' => __('auth.throttle', ['seconds' => $seconds])]);
        }

        $teacher = Teacher::where('teacher_no', $login)->first()
            ?? Teacher::where('nic', Nic::normalise($login))->first();

        if (! $teacher?->password || ! Hash::check($data['password'], $teacher->password)) {
            RateLimiter::hit($key);
            RateLimiter::hit($ipKey);

            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        // Only someone who knows the password learns the account's status.
        if ($teacher->status !== TeacherStatus::Active) {
            throw ValidationException::withMessages([
                'login' => __($teacher->status === TeacherStatus::Pending ? 'auth.already_pending' : 'auth.disabled'),
            ]);
        }

        RateLimiter::clear($key);

        $locale = $request->session()->get('locale');
        Auth::login($teacher, $request->boolean('remember'));
        $request->session()->regenerate();
        app(AuditLogger::class)->log('login', $teacher);

        // A language picked on the login page wins over the saved one.
        if ($locale) {
            $teacher->update(['locale' => $locale]);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        $locale = app()->getLocale();
        app(AuditLogger::class)->log('logout', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);

        return redirect()->route('login');
    }
}
