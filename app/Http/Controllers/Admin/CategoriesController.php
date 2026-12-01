<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Imports\CategoryImport;
use App\Models\Category;
use App\Traits\BulkDestroy;
use App\Traits\CrudResponses;
use App\Traits\DatatableColumns;
use App\Traits\ExportsToExcel;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

/**
 * Reference controller for the "modal" style: the list screen creates and edits
 * records in pop-ups, so there are no create/edit pages (edit returns only the form).
 */
class CategoriesController extends Controller
{
    use BulkDestroy, CrudResponses, DatatableColumns, ExportsToExcel;

    protected $viewPath = 'admin.categories';

    private $route = 'admin.categories';

    private $objectModel = Category::class;

    public function __construct(Category $model)
    {
        $this->objectModel = $model;
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = $this->filteredQuery($request)->orderBy('id', 'DESC');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('checkbox', fn ($row) => $this->checkboxColumn($row))
                ->addColumn('is_active', fn ($row) => $this->statusBadgeColumn($row->is_active))
                ->addColumn('action', fn ($row) => $this->editModalColumn($row))
                ->rawColumns(['action', 'checkbox', 'is_active'])
                ->make(true);
        }

        return view($this->viewPath.'.index');
    }

    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)->get()->map(fn ($category) => [
            $category->id, $category->name, $category->description, $category->is_active,
        ]);

        return $this->downloadExcel('categories.xlsx', ['ID', 'Name', 'Description', 'Status'], $rows);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
        ]);

        Excel::import(new CategoryImport, $request->file('file'));

        return redirect(route($this->route.'.index'))->with('message', __('lang.import_success'))->with('status', 'success');
    }

    public function store(CategoryRequest $request)
    {
        $this->objectModel::create($request->validated());

        return $this->savedResponse($request, 'lang.add_success');
    }

    /** Returns only the form, which is loaded into the edit modal. */
    public function edit($id)
    {
        $data = $this->objectModel::findOrFail($id);

        return view($this->viewPath.'.form', compact('data'));
    }

    public function update(CategoryRequest $request)
    {
        $this->objectModel::findOrFail($request->id)->update($request->validated());

        return $this->savedResponse($request, 'lang.update_success');
    }

    private function filteredQuery(Request $request)
    {
        return $this->objectModel::query()
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'LIKE', "%{$request->search}%"))
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->is_active));
    }
}
