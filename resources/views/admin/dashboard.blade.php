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

    <!--begin::Thndr token control-->
    <div class="card">
        <!--begin::Header-->
        <div class="card-header align-items-center py-5 gap-2 gap-md-5">
            <div class="card-title align-items-start flex-column">
                <div class="d-flex align-items-center">
                    <i class="bi bi-droplet-half text-primary fs-2 me-3"></i>
                    <h3 class="fw-bold my-0">{{ __('lang.thndr_title') }}</h3>
                </div>
                <span class="text-muted mt-2 ms-8">{{ __('lang.thndr_subtitle') }}</span>
            </div>
            <div class="card-toolbar">
                <button type="button" class="btn btn-success fw-bold me-2" id="btn_thndr_start" data-token="{{ csrf_token() }}">
                    <i class="bi bi-play-fill fs-4 me-1"></i>{{ __('lang.thndr_start') }}
                </button>
                <button type="button" class="btn btn-danger fw-bold" id="btn_thndr_stop" data-token="{{ csrf_token() }}">
                    <i class="bi bi-stop-fill fs-4 me-1"></i>{{ __('lang.thndr_stop') }}
                </button>
            </div>
        </div>
        <!--end::Header-->
        <!--begin::Body-->
        <div class="card-body pt-4">
            <div class="row g-7">
                <div class="col-md-6">

                </div>
                <div class="col-md-6 d-flex flex-column justify-content-center align-items-md-end">
                    
                </div>
            </div>
        </div>
        <!--end::Body-->
    </div>


</div>{{-- end kt_content --}}
@endsection

@section('script')


@endsection