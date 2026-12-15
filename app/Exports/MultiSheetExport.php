<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MultiSheetExport implements WithMultipleSheets
{
    /** @param ArrayExport[] $sheets */
    public function __construct(protected array $sheets)
    {
    }

    public function sheets(): array
    {
        return $this->sheets;
    }
}
