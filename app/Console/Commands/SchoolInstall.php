<?php

namespace App\Console\Commands;

use App\Models\Teacher;
use App\Services\AuditLogger;
use App\Services\SchoolSettings;
use App\Support\Nic;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class SchoolInstall extends Command
{
    protected $signature = 'school:install';

    protected $description = 'First-run setup: school details, subject list and the first admin account';

    public function handle(SchoolSettings $settings, AuditLogger $audit): int
    {
        $settings->set([
            'school_name_si' => text('School name in Sinhala', required: true, default: $settings->get('school_name_si')),
            'school_name_en' => text('School name in English', required: true, default: $settings->get('school_name_en')),
            'school_address' => text('School address', default: $settings->get('school_address')),
        ]);

        if (confirm('Load the standard grades and subject list? (You can edit them later)', true)) {
            $this->callSilent('db:seed', ['--class' => CurriculumSeeder::class, '--force' => true]);
        }

        $this->info('Now create the first admin account.');

        $name = text('Admin name with initials', required: true);
        $nic = Nic::normalise(text('Admin NIC', required: true, validate: fn ($v) => Nic::isValid($v) ? null : 'Enter 9 digits + V/X, or 12 digits.'));
        $teacherNo = trim(text('Admin teacher number', required: true));
        $secret = password('Password (at least 8 characters)', required: true, validate: fn ($v) => strlen($v) >= 8 ? null : 'At least 8 characters.');

        if (password('Type the password again', required: true) !== $secret) {
            $this->error('The passwords do not match. Run the command again.');

            return self::FAILURE;
        }

        $check = Validator::make(
            ['nic' => $nic, 'teacher_no' => $teacherNo],
            ['nic' => 'unique:teachers', 'teacher_no' => 'unique:teachers|max:30'],
        );

        if ($check->fails()) {
            $this->error(implode(' ', $check->errors()->all()));

            return self::FAILURE;
        }

        $admin = Teacher::create([
            'name' => $name, 'name_with_initials' => $name, 'nic' => $nic, 'teacher_no' => $teacherNo,
            'password' => $secret, 'role' => 'admin', 'status' => 'active',
        ]);
        $audit->log('admin.installed', $admin, null, ['teacher_no' => $teacherNo], $admin->id);

        $this->info('Done. Log in at '.config('app.url').' with the NIC or teacher number.');
        $this->line('Next: Administration → Academic years, then Classes, Teachers and Excel import.');

        return self::SUCCESS;
    }
}
