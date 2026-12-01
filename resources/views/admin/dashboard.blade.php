@extends('admin.layout.master')

@section('css')
@endsection

@section('breadcrumb')
<div class="toolbar mb-5 mb-lg-7" id="kt_toolbar">
    <div class="page-title d-flex flex-column me-3">
        <h1 class="d-flex text-gray-900 fw-bold my-1 fs-3">{{ __('lang.home') }}</h1>
        <ul class="breadcrumb breadcrumb-dot fw-semibold text-gray-600 fs-6 my-1">
            <li class="breadcrumb-item text-gray-600">{{ __('lang.home') }}</li>
        </ul>
    </div>
    <div class="d-flex align-items-center fs-7 text-gray-500 py-2">
        <i class="bi bi-calendar3 me-2"></i>{{ now()->format('l, d M Y') }}
    </div>
</div>
@endsection

@section('content')
<div class="content flex-column-fluid" id="kt_content">

    <div class="card">
        <div class="card-body py-10 text-center">
            <h3 class="fw-bold mb-2">{{ __("lang.welcome") }}, {{ Auth::guard("admin")->user()->name }}</h3>
            <span class="text-muted">{{ setting(app()->getLocale() == "ar" ? "name_ar" : "name_en") }}</span>
        </div>
    </div>

</div>{{-- end kt_content --}}
@endsection

@section('script')


@endsection