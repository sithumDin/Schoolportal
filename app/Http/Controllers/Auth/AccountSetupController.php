<?php

namespace App\Http\Controllers\Auth;

use App\Enums\TeacherStatus;
use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Services\AuditLogger;
use App\Services\OtpVerifier;
use App\Support\Nic;
use App\Support\Rules;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * First-time setup: the admin creates the teacher record; the teacher proves
 * NIC + teacher number, fills in details and waits for approval.
 */
class AccountSetupController extends Controller
{
    private const SESSION_KEY = 'setup_teacher_id';

    public function create()
    {
        return view('auth.setup');
    }

    public function check(Request $request)
    {
        $data = $request->validate([
            'nic' => ['required', 'string', 'max:20'],
            'teacher_no' => ['required', 'string', 'max:30'],
        ]);

        $request->session()->forget(self::SESSION_KEY);

        $teacher = Teacher::where('nic', Nic::normalise($data['nic']))
            ->where('teacher_no', trim($data['teacher_no']))
            ->first();

        // A disabled record gets the same answer as no record.
        if (! $teacher || $teacher->status === TeacherStatus::Disabled) {
            return redirect()->route('setup')->withInput()->with('setup_error', 'not_member');
        }

        if ($teacher->status === TeacherStatus::Active) {
            return redirect()->route('login')->with('info', __('auth.already_active'));
        }

        if ($teacher->status === TeacherStatus::Pending) {
            return redirect()->route('setup')->withInput()->with('setup_error', 'pending');
        }

        $request->session()->put(self::SESSION_KEY, $teacher->id);

        return redirect()->route('setup.details');
    }

    public function details(Request $request)
    {
        $teacher = $this->teacher($request);

        return $teacher ? view('auth.setup-details', compact('teacher')) : redirect()->route('setup');
    }

    public function store(Request $request, AuditLogger $audit, OtpVerifier $otp)
    {
        $teacher = $this->teacher($request);

        if (! $teacher) {
            return redirect()->route('setup');
        }

        $data = $request->validate([
            'name_with_initials' => ['required', 'string', 'max:150'],
            'phone' => ['required', Rules::MOBILE],
            'email' => ['required', 'email', 'max:190', Rule::unique('teachers')->ignore($teacher->id)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $teacher->update($data + ['status' => TeacherStatus::Pending, 'locale' => app()->getLocale()]);
        $audit->log('account.requested', $teacher, null, ['name' => $data['name_with_initials'], 'phone' => $data['phone']], $teacher->id);

        if ($otp->required()) {
            $otp->send($teacher);
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('setup.done');
    }

    private function teacher(Request $request): ?Teacher
    {
        return Teacher::where('id', $request->session()->get(self::SESSION_KEY))
            ->where('status', TeacherStatus::NotRegistered->value)
            ->first();
    }
}
