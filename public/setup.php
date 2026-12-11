<?php
// One-time installer for hosts without a terminal. Returns 404 unless SETUP_TOKEN is set in .env.
// After installing, delete the SETUP_TOKEN line from .env to disable it.
use App\Models\Teacher;
use App\Services\SchoolSettings;
use App\Support\Nic;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$expected = env('SETUP_TOKEN');
if (! $expected || ! hash_equals($expected, (string) ($_GET['token'] ?? ''))) { http_response_code(404); exit; }

$e = fn ($v) => htmlspecialchars((string) $v);
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nic = Nic::normalise(trim($_POST['nic'] ?? ''));
        if (! Nic::isValid($nic)) throw new Exception('Invalid NIC.');
        if (strlen($_POST['password'] ?? '') < 8) throw new Exception('Password needs 8+ characters.');
        if (($_POST['password'] ?? '') !== ($_POST['password2'] ?? '')) throw new Exception('Passwords do not match.');
        if (trim($_POST['name'] ?? '') === '' || trim($_POST['teacher_no'] ?? '') === '') throw new Exception('Fill in every field.');

        Artisan::call('migrate', ['--force' => true]);
        $out = Artisan::output();
        app(SchoolSettings::class)->set([
            'school_name_si' => trim($_POST['school_si']), 'school_name_en' => trim($_POST['school_en']),
            'school_address' => trim($_POST['address'] ?? ''),
        ]);
        Artisan::call('db:seed', ['--class' => CurriculumSeeder::class, '--force' => true]);
        if (Teacher::where('nic', $nic)->orWhere('teacher_no', trim($_POST['teacher_no']))->exists()) throw new Exception('That admin already exists.');
        Teacher::create([
            'name' => trim($_POST['name']), 'name_with_initials' => trim($_POST['name']), 'nic' => $nic,
            'teacher_no' => trim($_POST['teacher_no']), 'password' => $_POST['password'], 'role' => 'admin', 'status' => 'active',
        ]);
        Artisan::call('optimize');
        echo '<h2>Done.</h2><p>Now remove SETUP_TOKEN from .env to disable this installer. <a href="/">Log in</a> with your NIC or teacher number.</p>';
        echo '';
        exit;
    } catch (Throwable $x) { $msg = $x->getMessage(); }
}
?><!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Setup</title>
<body style="font-family:sans-serif;max-width:420px;margin:2em auto"><h2>School setup</h2>
<?php if ($msg) echo '<p style="color:red">'.$e($msg).'</p>'; ?>
<form method="post" style="display:grid;gap:8px">
<input name="school_si" placeholder="School name (Sinhala)" required>
<input name="school_en" placeholder="School name (English)" required>
<input name="address" placeholder="Address">
<input name="name" placeholder="Admin name with initials" required>
<input name="nic" placeholder="Admin NIC" required>
<input name="teacher_no" placeholder="Admin teacher number" required>
<input name="password" type="password" placeholder="Password (8+)" required>
<input name="password2" type="password" placeholder="Repeat password" required>
<button>Install</button></form></body>
