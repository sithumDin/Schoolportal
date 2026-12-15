<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use Database\Seeders\DemoSeeder;

// Opens every screen with the demo data, in both languages.
it('renders every page for every role', function (string $locale) {
    $this->seed(DemoSeeder::class);

    $admin = Teacher::where('role', 'admin')->first();
    $viewer = Teacher::where('role', 'viewer')->first();

    foreach (SchoolClass::with('classTeacher')->get() as $class) {
        foreach ([$class->classTeacher, $admin, $viewer] as $user) {
            $user->update(['locale' => $locale]);
            $this->actingAs($user);

            $urls = ['/', '/menu', '/marks', '/attendance', '/reports', "/students?class={$class->id}", "/attendance/monthly?class={$class->id}", "/attendance/annual?class={$class->id}"];

            foreach (['marks', 'progress', 'range1', 'range2', 'office', 'register'] as $report) {
                $urls[] = "/reports/$report?class={$class->id}";
            }

            foreach ($urls as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    $class = SchoolClass::where('display_name', '10-A')->with('classTeacher')->first();
    $this->actingAs($admin);

    foreach (['teachers', 'years', 'classes', 'subjects', 'assignments', 'import', 'holidays', 'settings', 'audit'] as $page) {
        $this->get("/admin/$page")->assertOk();
    }

    foreach (['teachers', 'students', 'assignments'] as $type) {
        $this->get("/admin/import/template/$type")->assertOk()->assertDownload("$type-template.xlsx");
    }

    $term = $class->academicYear()->first()->defaultTerm();
    $subject = $class->assignments()->first()->subject_id;
    $this->get("/marks?class={$class->id}")->assertOk();
    $this->get("/marks/{$class->id}/{$subject}/{$term->id}")->assertOk();
    $this->get('/students?class=0')->assertOk();
    $this->get('/students/create')->assertOk();
    $this->get('/students/'.Student::first()->id.'/edit')->assertOk();
    $this->get('/password')->assertOk();

    foreach (['marks', 'progress', 'range1', 'range2', 'office', 'register'] as $report) {
        $this->get("/reports/$report?class={$class->id}&export=1")->assertOk()->assertDownload();
    }

    $this->get("/reports/workbook?class={$class->id}")->assertOk()->assertDownload();
    $this->get('/reports/workbooks')->assertOk()->assertDownload();
    $this->get("/attendance/monthly?class={$class->id}&export=1")->assertDownload();
    $this->get("/attendance/annual?class={$class->id}&export=1")->assertDownload();
})->with(['si', 'en']);
