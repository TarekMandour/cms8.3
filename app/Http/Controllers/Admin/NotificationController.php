<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\NotificationRequest;
use App\Models\Notification;
use App\Traits\BulkDestroy;
use App\Traits\DatatableColumns;
use App\Traits\ExportsToExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class NotificationController extends Controller
{
    use BulkDestroy, DatatableColumns, ExportsToExcel;

    protected $viewPath = 'admin.notifications';

    private $route = 'admin.notifications';

    private $objectModel = Notification::class;

    public function __construct(Notification $model)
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
                ->addColumn('action', fn ($row) => '')
                ->rawColumns(['action', 'checkbox'])
                ->make(true);
        }

        return view($this->viewPath.'.index');
    }

    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)->get()->map(fn ($notification) => [
            $notification->id, $notification->title, $notification->type, $notification->created_at,
        ]);

        return $this->downloadExcel('notifications.xlsx', ['ID', 'Title', 'Type', 'Date'], $rows);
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

    public function store(NotificationRequest $request)
    {
        $this->objectModel::create($request->validated() + [
            'type' => 'general',
            'admin_id' => Auth::guard('admin')->id(),
        ]);

        return redirect(route($this->route.'.index'))->with('message', __('lang.add_success'))->with('status', 'success');
    }

    private function filteredQuery(Request $request)
    {
        return $this->objectModel::query()
            ->when($request->filled('search'), fn ($query) => $query->where('title', 'LIKE', "%{$request->search}%"))
            ->when(
                $request->filled('from_date') && $request->filled('to_date'),
                fn ($query) => $query->whereBetween('created_at', [$request->from_date, $request->to_date])
            );
    }
}
