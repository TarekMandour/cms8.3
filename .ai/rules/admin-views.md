---
paths:
  - resources/views/admin/**
  - public/dash/assets/js/**
---

# Dashboard views (Blade + jQuery + DataTables, Metronic)

## Two UI styles per module
- **Modal style** (the generator default): `index.blade.php` holds the list **and** the add/edit modals; `form.blade.php` is the shared form fields. Example: `admin/categories`.
- **Pages style** (`make:module --pages`): separate `create.blade.php` / `edit.blade.php` that include `form.blade.php`. Example: `admin/pages`, `admin/admins`.
Pick modal for small records (1-5 fields), pages for rich forms (editors, uploads, many fields).

## Every list screen
- `@extends('admin.layout.master')` with sections `css`, `breadcrumb`, `content`, `script`.
- The table is `#kt_table_list`; initialise it only through `public/dash/assets/js/crud-list.js`:
  `initCrudList({url, exportUrl, deleteUrl, filters: ['#is_active'], messages: window.crudMessages, columns: [...]})`.
  It already handles server-side DataTables, debounce search (`#search`), the filter menu (`#filter-form`), export (`#btn_export`), bulk delete (`#btn_delete`) and select-all.
- Modal forms: `bindCrudModalForm(formSelector, modalSelector, table)` submits via AJAX and shows validation errors; `loadCrudEditModal` loads the `edit` response into the edit modal (`edit_item(id)` is the function the `editModalColumn` button calls).
- Always `@include('admin.layout.crud-messages')` in the `script` section: it exposes translated texts as `window.crudMessages` and flashes session `message`/`status`.
- Row actions and buttons are wrapped in `@can('<module> <action>')` so the UI mirrors the route permissions.

## Rules
- **Never** write raw strings: use `{{ __('lang.key') }}` and add the key to **both** `lang/ar/lang.php` and `lang/en/lang.php`.
- Use `route('admin.module.action')` (the locale prefix is injected by `URL::defaults`), never hard-coded URLs. Use `isArabic()` to pick the RTL asset variants (`datatables.bundle.rtl.css`).
- The CSRF token comes from `<meta name="csrf-token">` in `master.blade.php`; AJAX posts send it from there.
- Logout is a **POST** form (`#logout-form`), never a link.
- The header bell (`layout/bell.blade.php`) and language menu (`layout/header.blade.php`) are layout features; do not re-implement them inside modules. The language menu renders only when more than one language is enabled.
- Rich text fields use TinyMCE; their content is sanitised on save by the model (see `security.md`). Echo it with `{!! !!}` only for fields that go through that sanitising.
- A module's sidebar item goes in `layout/sidebar.blade.php` at the `{{-- <modules:sidebar> --}}` marker (the generator inserts it); wrap it in `@can('<module> view')`.
