@extends('admin.layout.master')

@php
    $route = 'admin.categories';
    $viewPath = 'admin.categories';
@endphp

@section('css')
<link href="{{asset('dash/assets/plugins/custom/datatables/datatables.bundle'.(isArabic() ? '.rtl' : '').'.css')}}" rel="stylesheet" type="text/css" />
@endsection

@section('breadcrumb')
<div class="toolbar mb-5 mb-lg-7" id="kt_toolbar">
    <div class="page-title d-flex flex-column me-3">
        <h1 class="d-flex text-gray-900 fw-bold my-1 fs-3">{{ __('lang.categories') }}</h1>
        <ul class="breadcrumb breadcrumb-dot fw-semibold text-gray-600 fs-6 my-1">
            <li class="breadcrumb-item text-gray-600">
                <a href="{{route('admin.dashboard')}}" class="text-gray-600 text-hover-primary">{{ __('lang.home') }}</a>
            </li>
            <li class="breadcrumb-item text-gray-600">{{ __('lang.categories') }}</li>
            <li class="breadcrumb-item text-gray-600">{{ __('lang.list') }}</li>
        </ul>
    </div>
    <div class="d-flex align-items-center py-2 py-md-1">
        <div class="me-3">
            <a href="#" class="btn btn-light fw-bold" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                <i class="ki-duotone ki-filter fs-5 text-gray-500 me-1"><span class="path1"></span><span class="path2"></span></i>{{ __('lang.filter') }}
            </a>
            <div class="menu menu-sub menu-sub-dropdown w-250px w-md-300px" data-kt-menu="true" id="kt_menu_filter">
                <div class="px-7 py-5"><div class="fs-5 text-gray-900 fw-bold">{{ __('lang.filter') }}</div></div>
                <div class="separator border-gray-200"></div>
                <div class="px-7 py-5">
                    <form id="filter-form">
                        <div class="mb-10">
                            <label class="form-label fw-semibold">{{ __('lang.account_status') }}:</label>
                            <select class="form-select form-select-solid" id="is_active" data-kt-select2="true" data-close-on-select="true" data-placeholder="{{ __('lang.choose') }} ..." data-dropdown-parent="#kt_menu_filter" data-allow-clear="false">
                                <option></option>
                                <option value="active">{{ __('lang.active') }}</option>
                                <option value="inactive">{{ __('lang.inactive') }}</option>
                            </select>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button type="reset" class="btn btn-sm btn-light btn-active-light-primary me-2" data-kt-menu-dismiss="true">{{ __('lang.cancel') }}</button>
                            <button type="submit" class="btn btn-sm btn-primary" data-kt-menu-dismiss="true">{{ __('lang.save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @can('categories create')
        <a href="javascript:;" class="btn btn-dark fw-bold" data-bs-toggle="modal" data-bs-target="#kt_modal_add"><i class="ki-duotone ki-plus fs-2"></i> {{ __('lang.add_new') }}</a>
        @endcan
    </div>
</div>
@endsection

@section('content')
<div class="content flex-column-fluid" id="kt_content">
    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title">
                <div class="d-flex align-items-center position-relative my-1">
                    <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5"><span class="path1"></span><span class="path2"></span></i>
                    <input type="text" data-kt-db-table-filter="search" id="search" class="form-control form-control-solid w-250px ps-13" placeholder="{{ __('lang.search') }} ..." />
                </div>
            </div>
            <div class="card-toolbar">
                <div class="d-flex justify-content-end">
                    <a href="javascript:;" class="btn btn-icon btn-success me-2" id="btn_export"><i class="bi bi-file-earmark-arrow-down-fill fs-4"></i></a>
                    @can('categories create')
                    <a href="javascript:;" class="btn btn-icon btn-info me-2" data-bs-toggle="modal" data-bs-target="#kt_modal_import"><i class="bi bi-file-earmark-arrow-up-fill fs-4"></i></a>
                    @endcan
                    @can('categories delete')
                    <a href="javascript:;" class="btn btn-icon btn-danger me-2" id="btn_delete"><i class="bi bi-trash-fill fs-4"></i></a>
                    @endcan
                </div>
            </div>
        </div>
        <div class="card-body py-4">
            <div class="table-responsive">
                <table class="table align-middle table-hover table-row-dashed text-start fs-6 gy-5" id="kt_table_list">
                    <thead>
                        <tr class="text-start text-dark bg-light-dark fw-bold fs-5 text-uppercase gs-0">
                            <th class="text-start w-60px">#</th>
                            <th class="text-start w-60px">
                                <div class="form-check form-check-sm form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#kt_table_list .form-check-input" value="1" />
                                </div>
                            </th>
                            <th class="text-start">{{ __('lang.name') }}</th>
                            <th class="text-start">{{ __('lang.account_status') }}</th>
                            <th class="text-start min-w-100px">{{ __('lang.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-800 fw-semibold"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add modal --}}
<div class="modal fade" id="kt_modal_add" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">{{ __('lang.add_new') }}</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal"><i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i></div>
            </div>
            <div class="modal-body px-5 my-7">
                <form id="kt_modal_add_form" class="form" action="{{route($route.'.store')}}" method="POST">
                    @csrf
                    @include($viewPath.'.form')
                    <div class="text-center pt-10">
                        <button type="reset" class="btn btn-light me-3">{{ __('lang.cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('lang.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Edit modal: the form is loaded with AJAX into .datae --}}
<div class="modal fade" id="kt_modal_update" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-650px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">{{ __('lang.edit') }}</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal"><i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i></div>
            </div>
            <div class="modal-body px-5 my-7">
                <form id="kt_modal_update_form" class="form" action="{{route($route.'.update')}}" method="POST">
                    @csrf
                    <div class="datae"></div>
                    <div class="text-center pt-10">
                        <button type="reset" class="btn btn-light me-3">{{ __('lang.cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('lang.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Import modal --}}
<div class="modal fade" id="kt_modal_import" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-500px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">{{ __('lang.import') }}</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal"><i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i></div>
            </div>
            <div class="modal-body px-5 my-7">
                <form class="form" action="{{route($route.'.import')}}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="fv-row mb-7">
                        <label class="fs-6 fw-semibold form-label mb-2"><span class="required">{{ __('lang.import_file') }}</span></label>
                        <input type="file" class="form-control form-control-solid" name="file" accept=".xlsx,.xls,.csv" required />
                        <div class="form-text text-muted">{{ __('lang.import_file_hint_columns') }}: name, description</div>
                    </div>
                    <div class="text-center pt-5">
                        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('lang.cancel') }}</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-upload fs-4 me-2"></i>{{ __('lang.import') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{asset('dash/assets/plugins/custom/datatables/datatables.bundle.js')}}"></script>
<script src="{{asset('dash/assets/js/crud-list.js')}}"></script>
@include('admin.layout.crud-messages')

<script>
$(function () {
    var table = initCrudList({
        url: "{{ route($route.'.index') }}",
        exportUrl: "{{ route($route.'.export') }}",
        deleteUrl: "{{ route($route.'.delete') }}",
        filters: ['#is_active'],
        messages: window.crudMessages,
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'checkbox', name: 'checkbox', orderable: false, searchable: false},
            {data: 'name', name: 'name'},
            {data: 'is_active', name: 'is_active'},
            {data: 'action', name: 'action', orderable: false, searchable: false}
        ]
    });

    bindCrudModalForm('#kt_modal_add_form', '#kt_modal_add', table);
    bindCrudModalForm('#kt_modal_update_form', '#kt_modal_update', table);
});

function edit_item(id) {
    loadCrudEditModal("{{ route($route.'.edit', '__ID__') }}", id, '#kt_modal_update');
}
</script>
@endsection
