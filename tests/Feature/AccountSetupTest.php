<?php

use App\Enums\TeacherStatus;
use App\Livewire\Admin\Teachers;
use App\Models\Teacher;
use Livewire\Livewire;

beforeEach(function () {
    $this->teacher = Teacher::factory()->notRegistered()->create(['nic' => '851234567V', 'teacher_no' => 'T100']);
    $this->details = [
        'name_with_initials' => 'ඒ. බී. පෙරේරා', 'phone' => '0712345678', 'email' => 'abp@example.com',
        'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
    ];
});

it('says "not a member" unless both numbers match', function () {
    $this->post('/setup', ['nic' => '851234567V', 'teacher_no' => 'WRONG'])->assertSessionHas('setup_error', 'not_member');
    $this->followingRedirects()->post('/setup', ['nic' => '999999999V', 'teacher_no' => 'T100'])->assertSee('ඔබ මෙම සේවයේ සාමාජිකයෙක් නොවේ');
    $this->get('/setup/details')->assertRedirect('/setup');
});

it('goes from setup to pending to approved to logged in', function () {
    $this->post('/setup', ['nic' => ' 851234567v ', 'teacher_no' => 'T100'])->assertRedirect('/setup/details');
    $this->get('/setup/details')->assertSee('ඔබ මෙම සේවයේ සාමාජිකයෙකි');
    $this->post('/setup/details', $this->details)->assertRedirect('/setup/done');

    expect($this->teacher->refresh()->status)->toBe(TeacherStatus::Pending);

    $this->post('/login', ['login' => 'T100', 'password' => 'secret-pass'])->assertSessionHasErrors('login');
    $this->assertGuest();

    $admin = Teacher::factory()->admin()->create();
    Livewire::actingAs($admin)->test(Teachers::class)->call('approve', $this->teacher->id);
    $this->assertDatabaseHas('audit_logs', ['action' => 'account.approved', 'teacher_id' => $admin->id]);
    auth()->logout();

    $this->post('/login', ['login' => '851234567v', 'password' => 'secret-pass'])->assertRedirect('/');
    $this->assertAuthenticatedAs($this->teacher->refresh());
});

it('validates the phone number and password', function () {
    $this->post('/setup', ['nic' => '851234567V', 'teacher_no' => 'T100']);
    $this->post('/setup/details', array_merge($this->details, ['phone' => '0112345678', 'password' => 'short', 'password_confirmation' => 'short']))
        ->assertSessionHasErrors(['phone', 'password']);
});

it('sends an active teacher to the login page', function () {
    $this->teacher->update(['status' => TeacherStatus::Active, 'password' => 'whatever-1']);

    $this->post('/setup', ['nic' => '851234567V', 'teacher_no' => 'T100'])->assertRedirect('/login');
});

it('lets a rejected teacher set up again', function () {
    $this->teacher->update(['status' => TeacherStatus::Pending, 'password' => 'whatever-1']);
    Livewire::actingAs(Teacher::factory()->admin()->create())->test(Teachers::class)->call('reject', $this->teacher->id);

    expect($this->teacher->refresh()->status)->toBe(TeacherStatus::NotRegistered)->and($this->teacher->password)->toBeNull();
});

it('rate limits account setup and login', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/setup', ['nic' => '999999999V', 'teacher_no' => "X$i"]);
        $this->post('/login', ['login' => 'T100', 'password' => 'wrong']);
    }

    $this->post('/setup', ['nic' => '999999999V', 'teacher_no' => 'X'])->assertStatus(429);
    $this->post('/login', ['login' => 'T100', 'password' => 'wrong'])->assertSessionHasErrors('login');
    expect(session('errors')->first('login'))->toContain('තත්පර');
});

it('forces a password change after an admin reset', function () {
    $teacher = Teacher::factory()->create();
    $component = Livewire::actingAs(Teacher::factory()->admin()->create())->test(Teachers::class)->call('resetPassword', $teacher->id);
    $temporary = $component->get('newPassword')['password'];
    expect($temporary)->toMatch('/^\d{8}$/');
    $component->assertSee($temporary)->call('closeNewPassword')->assertDontSee($temporary);
    auth()->logout();

    $this->post('/login', ['login' => $teacher->teacher_no, 'password' => $temporary]);
    $this->get('/')->assertRedirect('/password');
    $this->put('/password', ['current_password' => $temporary, 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertRedirect('/');
    $this->get('/')->assertOk();
});

it('signs out a disabled teacher on the next request', function () {
    $teacher = Teacher::factory()->create(['status' => TeacherStatus::Disabled]);

    $this->actingAs($teacher)->get('/')->assertRedirect('/login');
    $this->assertGuest();
});

it('switches language before and after login', function () {
    $this->get('/login')->assertSee('පිවිසෙන්න');
    $this->post('/locale/en');
    $this->get('/login')->assertSee('Log in');

    $teacher = Teacher::factory()->create();
    $this->actingAs($teacher)->post('/locale/en');
    expect($teacher->refresh()->locale)->toBe('en');
});
