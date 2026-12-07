<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** One worksheet from plain rows. Used by report downloads and import templates. */
class TableExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
     * @param  array<int, array>  $rows
     * @param  int[]  $boldRows  1-based row numbers to make bold
     */
    public function __construct(private array $rows, private string $title = 'Sheet1', private array $boldRows = [1]) {}

    public function array(): array
    {
        // The writer skips empty rows, which would shift everything below up.
        return array_map(fn (array $row) => $row === [] ? [''] : $row, $this->rows);
    }

    public function title(): string
    {
        return mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], '-', $this->title), 0, 31);
    }

    public function styles(Worksheet $sheet): ?array
    {
        $styles = [];

        foreach ($this->boldRows as $row) {
            $styles[$row] = ['font' => ['bold' => true]];
        }

        return $styles;
    }

    /**
     * Text is always written as text: a name starting with "=" must never become
     * a formula, and NIC or phone numbers must keep leading zeros.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
