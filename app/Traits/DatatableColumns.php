<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

/**
 * HTML snippets shared by the DataTable columns of every list screen.
 *
 * The using controller must define $route (e.g. "admin.users").
 */
trait DatatableColumns
{
    protected function checkboxColumn(Model $row): string
    {
        return '<div class="form-check form-check-sm form-check-custom form-check-solid">'
            .'<input class="form-check-input" type="checkbox" value="'.e($row->getKey()).'" />'
            .'</div>';
    }

    /** Edit button that opens the edit page. */
    protected function editLinkColumn(Model $row): string
    {
        return '<a href="'.route($this->route.'.edit', $row->getKey()).'" class="btn btn-xs btn-icon btn-primary me-2">'
            .'<i class="bi bi-pencil-square fs-4"></i></a>';
    }

    /** Edit button that opens the edit modal (calls edit_item(id) in the list view). */
    protected function editModalColumn(Model $row): string
    {
        return '<a href="javascript:;" onclick="edit_item('.e($row->getKey()).')" class="btn btn-xs btn-icon btn-primary me-2">'
            .'<i class="bi bi-pencil-square fs-4"></i></a>';
    }

    protected function statusBadgeColumn(?string $status): string
    {
        $class = $status === 'active' ? 'badge-light-success' : 'badge-light-danger';

        return '<div class="badge '.$class.' fw-bold">'.e(__('lang.'.($status ?: 'inactive'))).'</div>';
    }
}
