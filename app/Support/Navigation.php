<?php

namespace App\Support;

use App\Models\Teacher;
use App\Models\TeachingAssignment;

/**
 * One list of destinations, used by the dashboard cards, the sidebar and the
 * menu page so that they always agree. Visibility only; access is enforced by
 * policies and middleware.
 */
class Navigation
{
    /** @return array<int, array{route: string, params: array, label: string, icon: string, active: string}> */
    public static function main(Teacher $teacher): array
    {
        $isClassTeacher = $teacher->currentClass() !== null;
        $teaches = $isClassTeacher || TeachingAssignment::where('teacher_id', $teacher->id)
            ->whereHas('schoolClass', fn ($q) => $q->inCurrentYear())->exists();
        $canEnter = $teacher->isAdmin() || $teaches;
        $canView = $teacher->isAdmin() || $teacher->isViewer() || $isClassTeacher;

        return array_values(array_filter([
            $canEnter ? self::item('marks.index', 'menu.enter_marks', 'pencil', 'marks.*') : null,
            $canEnter ? self::item('marks.index', 'menu.edit_marks', 'edit', 'none', ['edit' => 1]) : null,
            $canView ? self::item('reports.show', 'menu.view_marks', 'table', 'none', ['report' => 'marks']) : null,
            $canView ? self::item('reports.index', 'menu.print_reports', 'printer', 'reports.*') : null,
            $teacher->isAdmin() || $isClassTeacher ? self::item('attendance.index', 'menu.mark_attendance', 'check', 'attendance.index') : null,
            $canView ? self::item('attendance.monthly', 'menu.monthly', 'calendar', 'attendance.monthly') : null,
            $canView ? self::item('attendance.annual', 'menu.annual', 'chart', 'attendance.annual') : null,
            $canView ? self::item('students.index', $isClassTeacher && ! $teacher->isAdmin() ? 'menu.my_students' : 'menu.students', 'users', 'students.*') : null,
        ]));
    }

    /** Several items share a route, so the query string and report name matter too. */
    public static function isActive(array $item): bool
    {
        $editing = request()->boolean('edit');
        $markSheet = request()->routeIs('reports.show') && request()->route('report') === 'marks';

        return match ($item['label']) {
            'menu.enter_marks' => request()->routeIs('marks.*') && ! $editing,
            'menu.edit_marks' => request()->routeIs('marks.*') && $editing,
            'menu.view_marks' => $markSheet,
            'menu.print_reports' => request()->routeIs('reports.*') && ! $markSheet,
            default => request()->routeIs($item['active']),
        };
    }

    public static function admin(Teacher $teacher): array
    {
        if (! $teacher->isAdmin()) {
            return [];
        }

        return [
            self::item('admin.teachers', 'menu.teachers', 'user', 'admin.teachers'),
            self::item('admin.years', 'menu.years', 'calendar', 'admin.years'),
            self::item('admin.classes', 'menu.classes', 'home', 'admin.classes'),
            self::item('admin.subjects', 'menu.subjects', 'book', 'admin.subjects'),
            self::item('admin.assignments', 'menu.assignments', 'table', 'admin.assignments'),
            self::item('admin.import', 'menu.import', 'upload', 'admin.import'),
            self::item('admin.holidays', 'menu.holidays', 'sun', 'admin.holidays'),
            self::item('admin.settings', 'menu.settings', 'cog', 'admin.settings'),
            self::item('admin.audit', 'menu.audit', 'list', 'admin.audit'),
        ];
    }

    private static function item(string $route, string $label, string $icon, string $active, array $params = []): array
    {
        return ['route' => $route, 'params' => $params, 'label' => $label, 'icon' => $icon, 'active' => $active];
    }
}
