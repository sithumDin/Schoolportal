<?php

namespace App\Services;

use App\Models\Setting;

/** School-wide settings with their defaults. Bound as a scoped singleton. */
class SchoolSettings
{
    public const DEFAULTS = [
        'school_name_si' => 'සඳලංකා මධ්‍ය විද්‍යාලය',
        'school_name_en' => 'Sandalanka Central College',
        'school_address' => 'ගොනුල්ල පාර, සඳලංකාව',
        'logo_path' => '',
        'pass_mark' => '35',
        'grade_a' => '75',
        'grade_b' => '65',
        'grade_c' => '50',
        'grade_s' => '35',
        'range1_min' => '20',
        'range1_max' => '30',
        'range2_min' => '20',
        'range2_max' => '40',
    ];

    private ?array $values = null;

    public function all(): array
    {
        return $this->values ??= array_merge(self::DEFAULTS, Setting::pluck('value', 'key')->map(fn ($v) => (string) $v)->all());
    }

    public function get(string $key): string
    {
        return $this->all()[$key] ?? '';
    }

    public function set(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        $this->values = null;
    }

    public function schoolName(): string
    {
        return $this->get(app()->getLocale() === 'si' ? 'school_name_si' : 'school_name_en');
    }

    public function passMark(): float
    {
        return (float) $this->get('pass_mark');
    }

    /** Grade letter => minimum mark, highest first. Anything lower is W. */
    public function gradeBands(): array
    {
        return [
            'A' => (float) $this->get('grade_a'),
            'B' => (float) $this->get('grade_b'),
            'C' => (float) $this->get('grade_c'),
            'S' => (float) $this->get('grade_s'),
        ];
    }

    public function gradeFor(float $mark): string
    {
        foreach ($this->gradeBands() as $letter => $minimum) {
            if ($mark >= $minimum) {
                return $letter;
            }
        }

        return 'W';
    }

    /** @return array{0: float, 1: float} inclusive [min, max] of low-mark report 1 or 2 */
    public function range(int $report): array
    {
        return [(float) $this->get("range{$report}_min"), (float) $this->get("range{$report}_max")];
    }

    /** A logo uploaded in Settings wins over the crest shipped with the app. */
    public function logoUrl(): ?string
    {
        if ($this->get('logo_path') !== '') {
            return route('logo', ['v' => md5($this->get('logo_path'))]);
        }

        return is_file(public_path('images/school-logo.png')) ? '/images/school-logo.png' : null;
    }
}
