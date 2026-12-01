<?php

namespace App\Imports;

use App\Models\Category;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Expected columns: name, description (optional).
 */
class CategoryImport implements SkipsOnError, ToModel, WithHeadingRow
{
    use SkipsErrors;

    public function model(array $row): Model|array|null
    {
        if (empty($row['name'])) {
            return null;
        }

        return new Category([
            'name' => $row['name'],
            'description' => $row['description'] ?? null,
        ]);
    }
}
