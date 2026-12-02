---
paths:
  - app/Http/Controllers/Admin/**
  - app/Http/Requests/*.php
  - app/Traits/**
  - app/Imports/**
  - app/Exports/**
  - app/Models/*.php
---

# Dashboard CRUD controllers

The reference implementations are `CategoriesController` (modal style) and `PageController` (pages style). **Copy their shape; better, generate with `make:module`.**

## Controller shape
```php
class ThingsController extends Controller
{
    use BulkDestroy, CrudResponses, DatatableColumns, ExportsToExcel;

    protected $viewPath = 'admin.things';   // blade folder
    private $route = 'admin.things';        // route-name prefix (traits read this)
    private $objectModel = Thing::class;    // traits read this

    public function __construct(Thing $model) { $this->objectModel = $model; }
}
```
Methods: `index` (HTML view, or DataTables JSON when `$request->ajax()`), `export`, `store`, `edit`, `update`, plus `create` for the pages style, `import` when the module imports Excel. `destroy` comes from `BulkDestroy`.

## Traits (do not re-implement these)
- `BulkDestroy::destroy` - validates `id[]`, deletes via `$this->objectModel`, answers `{"message":"success"|"error"}`. Override `deletableIds(array $ids)` to protect records (see `AdminsController`: you cannot delete yourself; `RolesController`: the super admin role is protected).
- `DatatableColumns` - `checkboxColumn`, `editLinkColumn` (pages style), `editModalColumn` (modal style), `statusBadgeColumn`. Remember `->rawColumns([...])` for every HTML column.
- `CrudResponses::savedResponse($request, 'lang.add_success')` - redirect for page forms, JSON `{"message"}` for AJAX modal forms.
- `ExportsToExcel::downloadExcel($file, $headings, $rows)` - uses `App\Exports\ArrayExport`.

## Rules
- Validation lives in a `FormRequest`, never inline in the controller (small `validate()` for a single upload field is tolerated, as in `import`). Unique rules must `->ignore($this->id)` so the same request serves store and update.
- **Never** `$request->all()` into a model. Use `$request->validated()` / `safe()->except(...)`. Models use `$guarded = ['id', 'created_at', 'updated_at']` (or `#[Fillable]` on `User`: columns not listed there, e.g. `phone_verified_at`, need `forceFill`).
- Search/filter logic goes in one private `filteredQuery(Request $request)` used by both `index` and `export`.
- Update endpoints are `POST /update` with `id` in the body (not `PUT /{id}`); edit is `GET /edit/{id}`. Keep this uniform: the shared JS depends on it.
- Models that can be deleted use `SoftDeletes`, except where the data must really disappear (account deletion uses `forceDelete`).
- Status columns are the enum strings `active` / `inactive` (users and admins also have `suspended`). Only `active` accounts may sign in.
- Excel 4: `ToModel`/`WithHeadingRow` class methods need return types (see `app/Imports/CategoryImport.php`).
- A pages-style module needs `create.blade.php` and `edit.blade.php` that include the same `form.blade.php`; a modal-style one only needs `index` and `form` (the `edit` action returns the bare form).
