<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PageRequest;
use App\Models\Page;
use App\Traits\BulkDestroy;
use App\Traits\DatatableColumns;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class PageController extends Controller
{
    use BulkDestroy, DatatableColumns;

    protected $viewPath = 'admin.pages';

    private $route = 'admin.pages';

    private $objectModel = Page::class;

    public function __construct(Page $model)
    {
        $this->objectModel = $model;
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = $this->objectModel::query()
                ->when($request->filled('search'), fn ($query) => $query->where('name', 'LIKE', "%{$request->search}%"))
                ->orderBy('id', 'DESC');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('checkbox', fn ($row) => $this->checkboxColumn($row))
                ->addColumn('date', fn ($row) => $row->created_at->format('F j, Y'))
                ->addColumn('action', fn ($row) => $this->editLinkColumn($row))
                ->rawColumns(['date', 'action', 'checkbox'])
                ->make(true);
        }

        return view($this->viewPath.'.index');
    }

    public function show($id)
    {
        $data = $this->objectModel::findOrFail($id);

        return view($this->viewPath.'.show', compact('data'));
    }

    public function create()
    {
        return view($this->viewPath.'.create');
    }

    public function store(PageRequest $request)
    {
        $this->objectModel::create($request->validated());

        return redirect(route($this->route.'.index'))->with('message', __('lang.add_success'))->with('status', 'success');
    }

    public function edit($id)
    {
        $data = $this->objectModel::findOrFail($id);

        return view($this->viewPath.'.edit', compact('data'));
    }

    public function update(PageRequest $request)
    {
        $this->objectModel::findOrFail($request->id)->update($request->validated());

        return redirect(route($this->route.'.index'))->with('message', __('lang.update_success'))->with('status', 'success');
    }
}
