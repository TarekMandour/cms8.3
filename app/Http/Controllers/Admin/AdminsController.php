<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminsRequest;
use App\Models\Admin;
use App\Traits\BulkDestroy;
use App\Traits\DatatableColumns;
use App\Traits\ExportsToExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class AdminsController extends Controller
{
    use BulkDestroy, DatatableColumns, ExportsToExcel;

    protected $viewPath = 'admin.admins';

    private $route = 'admin.admins';

    private $objectModel = Admin::class;

    public function __construct(Admin $model)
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
                ->addColumn('action', fn ($row) => $this->editLinkColumn($row))
                ->rawColumns(['action', 'checkbox'])
                ->make(true);
        }

        return view($this->viewPath.'.index');
    }

    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)->get()->map(fn ($admin) => [
            $admin->id, $admin->name, $admin->job_title, $admin->phone, $admin->email,
        ]);

        return $this->downloadExcel('admins.xlsx', ['ID', 'Name', 'Job title', 'Phone', 'Email'], $rows);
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

    public function store(AdminsRequest $request)
    {
        $role = $this->assignableRole($request->role);

        $data = $request->safe()->except('image', 'role');
        $data['password'] = Hash::make($request->password);

        $result = $this->objectModel::create($data);
        $this->storeImage($request, $result);
        $result->syncRoles([$role]);

        return redirect()->route($this->route.'.index')->with('message', __('lang.add_success'))->with('status', 'success');
    }

    public function edit($id)
    {
        $data = $this->editableAdmin($id);

        return view($this->viewPath.'.edit', compact('data'));
    }

    public function update(AdminsRequest $request)
    {
        $result = $this->editableAdmin($request->id);
        $role = $this->assignableRole($request->role);

        $data = $request->safe()->except('image', 'role');

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        } else {
            unset($data['password']);
        }

        $result->update($data);
        $this->storeImage($request, $result);
        $result->syncRoles([$role]);

        return redirect()->route($this->route.'.index')->with('message', __('lang.update_success'))->with('status', 'success');
    }

    /**
     * An admin can never delete their own account.
     */
    protected function deletableIds(array $ids): array
    {
        return array_values(array_diff($ids, [Auth::guard('admin')->id()]));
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

    private function storeImage(Request $request, Admin $admin): void
    {
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $admin->clearMediaCollection('image');
            $admin->addMediaFromRequest('image')->toMediaCollection('image');
        }
    }

    /**
     * Only a super admin may grant the super admin role.
     */
    private function assignableRole($roleId): Role
    {
        $role = Role::where('guard_name', 'admin')->findOrFail($roleId);

        abort_if(
            $role->name === Admin::SUPER_ADMIN_ROLE && ! Auth::guard('admin')->user()->isSuperAdmin(),
            403
        );

        return $role;
    }

    /**
     * Only a super admin may edit another super admin.
     */
    private function editableAdmin($id): Admin
    {
        $admin = $this->objectModel::findOrFail($id);

        abort_if($admin->isSuperAdmin() && ! Auth::guard('admin')->user()->isSuperAdmin(), 403);

        return $admin;
    }
}
