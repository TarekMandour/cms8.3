<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleRequest;
use App\Models\Admin;
use App\Traits\BulkDestroy;
use App\Traits\DatatableColumns;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class RolesController extends Controller
{
    use BulkDestroy, DatatableColumns;

    protected $viewPath = 'admin.role';

    private $route = 'admin.roles';

    private $objectModel = Role::class;

    public function __construct(Role $model)
    {
        $this->objectModel = $model;
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = $this->objectModel::query()
                ->where('guard_name', 'admin')
                ->when($request->filled('search'), fn ($query) => $query->where('name', 'LIKE', "%{$request->search}%"))
                ->orderBy('id', 'DESC');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('checkbox', fn ($row) => $this->checkboxColumn($row))
                ->addColumn('actions', fn ($row) => $row->name === Admin::SUPER_ADMIN_ROLE ? '' : $this->editLinkColumn($row))
                ->rawColumns(['checkbox', 'actions'])
                ->make(true);
        }

        return view($this->viewPath.'.index');
    }

    public function create()
    {
        return view($this->viewPath.'.create');
    }

    public function store(RoleRequest $request)
    {
        $role = $this->objectModel::create([
            'name' => $request->validated()['name'],
            'guard_name' => 'admin',
        ]);

        $role->syncPermissions($this->requestedPermissions($request));

        return redirect(route($this->route.'.index'))->with('message', __('lang.add_success'))->with('status', 'success');
    }

    public function edit($id)
    {
        $data = $this->editableRole($id);

        return view($this->viewPath.'.edit', compact('data'));
    }

    public function update(RoleRequest $request)
    {
        $role = $this->editableRole($request->id);

        $role->update(['name' => $request->validated()['name']]);
        $role->syncPermissions($this->requestedPermissions($request));

        return redirect(route($this->route.'.index'))->with('message', __('lang.update_success'))->with('status', 'success');
    }

    /**
     * The super admin role can never be deleted.
     */
    protected function deletableIds(array $ids): array
    {
        $protected = $this->objectModel::where('name', Admin::SUPER_ADMIN_ROLE)->pluck('id')->all();

        return array_values(array_diff($ids, $protected));
    }

    /**
     * The super admin role is managed by the system and cannot be edited.
     */
    private function editableRole($id): Role
    {
        $role = $this->objectModel::where('guard_name', 'admin')->findOrFail($id);

        abort_if($role->name === Admin::SUPER_ADMIN_ROLE, 403);

        return $role;
    }

    /**
     * @return Collection<int, Permission>
     */
    private function requestedPermissions(Request $request)
    {
        return Permission::where('guard_name', 'admin')
            ->whereIn('id', (array) $request->input('permissions', []))
            ->get();
    }
}
