<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UsersRequest;
use App\Models\User;
use App\Traits\BulkDestroy;
use App\Traits\DatatableColumns;
use App\Traits\ExportsToExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;

class UsersController extends Controller
{
    use BulkDestroy, DatatableColumns, ExportsToExcel;

    protected $viewPath = 'admin.users';

    private $route = 'admin.users';

    private $objectModel = User::class;

    public function __construct(User $model)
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
                ->addColumn('action', fn ($row) => $this->editLinkColumn($row))
                ->rawColumns(['action', 'checkbox', 'is_active'])
                ->make(true);
        }

        return view($this->viewPath.'.index');
    }

    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)->get()->map(fn ($user) => [
            $user->id, $user->name, $user->phone, $user->email,
        ]);

        return $this->downloadExcel('users.xlsx', ['ID', 'Name', 'Phone', 'Email'], $rows);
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

    public function store(UsersRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($request->password);

        // An administrator vouches for the identities they enter, so no OTP is needed.
        $user = new User($data);
        $user->forceFill([
            'phone_verified_at' => filled($data['phone'] ?? null) ? now() : null,
            'email_verified_at' => filled($data['email'] ?? null) ? now() : null,
        ])->save();

        return redirect()->route($this->route.'.index')->with('message', __('lang.add_success'))->with('status', 'success');
    }

    public function edit($id)
    {
        $data = $this->objectModel::findOrFail($id);

        return view($this->viewPath.'.edit', compact('data'));
    }

    public function update(UsersRequest $request)
    {
        $result = $this->objectModel::findOrFail($request->id);

        $data = $request->validated();

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        } else {
            unset($data['password']);
        }

        $result->update($data);

        return redirect()->route($this->route.'.index')->with('message', __('lang.update_success'))->with('status', 'success');
    }

    private function filteredQuery(Request $request)
    {
        return $this->objectModel::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%")
                        ->orWhere('email', 'LIKE', "%{$request->search}%");
                });
            })
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->is_active));
    }
}
