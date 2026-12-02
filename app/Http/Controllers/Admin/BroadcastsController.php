<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BroadcastRequest;
use App\Jobs\SendBroadcast;
use App\Models\Broadcast;
use App\Traits\BulkDestroy;
use App\Traits\DatatableColumns;
use App\Traits\ExportsToExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class BroadcastsController extends Controller
{
    use BulkDestroy, DatatableColumns, ExportsToExcel;

    protected $viewPath = 'admin.notifications';

    private $route = 'admin.notifications';

    private $objectModel = Broadcast::class;

    public function __construct(Broadcast $model)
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
                ->addColumn('audience_label', fn ($row) => __('lang.audience_'.$row->audience))
                ->addColumn('sent', fn ($row) => $row->sent_at?->format('Y-m-d H:i') ?? '—')
                ->addColumn('action', fn ($row) => '')
                ->rawColumns(['action', 'checkbox'])
                ->make(true);
        }

        return view($this->viewPath.'.index');
    }

    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)->get()->map(fn ($notification) => [
            $notification->id, $notification->title, $notification->audience, $notification->recipients_count, $notification->sent_at,
        ]);

        return $this->downloadExcel('notifications.xlsx', ['ID', 'Title', 'Audience', 'Recipients', 'Sent at'], $rows);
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

    public function store(BroadcastRequest $request)
    {
        $broadcast = $this->objectModel::create([
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'audience' => $request->validated('audience'),
            'audience_filter' => match ($request->validated('audience')) {
                Broadcast::AUDIENCE_ADMIN_ROLES => $request->validated('role_names'),
                Broadcast::AUDIENCE_ADMIN_PERMISSIONS => $request->validated('permission_names'),
                default => null,
            },
            'channels' => $request->validated('channels', []),
            'admin_id' => Auth::guard('admin')->id(),
        ]);

        SendBroadcast::dispatch($broadcast);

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
