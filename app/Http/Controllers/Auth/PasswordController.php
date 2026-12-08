<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], ['password.different' => __('auth.password_must_differ')]);

        $teacher = $request->user();
        $teacher->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
            'remember_token' => Str::random(60), // signs out other devices
        ])->save();

        Auth::login($teacher);
        app(AuditLogger::class)->log('password.changed', $teacher);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('big', [__('auth.password_changed'), __('auth.password_changed_hint')]);
    }
}
