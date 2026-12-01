<?php

namespace App\Traits;

use App\Exports\ArrayExport;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

trait ExportsToExcel
{
    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    protected function downloadExcel(string $fileName, array $headings, iterable $rows): BinaryFileResponse
    {
        return Excel::download(new ArrayExport($headings, collect($rows)->values()->all()), $fileName);
    }
}
