{{-- Shared by the "add" modal and by the edit modal (loaded with AJAX). --}}
<div class="d-flex flex-column px-5 px-lg-10">

    @isset($data)
        <input type="hidden" name="id" value="{{ $data->id }}" />
    @endisset

    <div class="row fv-row mb-7">
        <div class="col-md-3 text-md-end">
            <label class="fs-6 fw-semibold form-label mt-3">
                <span class="required">{{ __('lang.name') }}</span>
            </label>
        </div>
        <div class="col-md-9">
            <input type="text" class="form-control form-control-solid" name="name" value="{{ old('name', $data->name ?? '') }}" placeholder="{{ __('lang.name') }}" />
        </div>
    </div>

    <div class="row fv-row mb-7">
        <div class="col-md-3 text-md-end">
            <label class="fs-6 fw-semibold form-label mt-3">
                <span>{{ __('lang.description') }}</span>
            </label>
        </div>
        <div class="col-md-9">
            <textarea class="form-control form-control-solid" name="description" rows="3" placeholder="{{ __('lang.description') }}">{{ old('description', $data->description ?? '') }}</textarea>
        </div>
    </div>

    <div class="row fv-row mb-7">
        <div class="col-md-3 text-md-end">
            <label class="fs-6 fw-semibold form-label mt-3">
                <span class="required">{{ __('lang.account_status') }}</span>
            </label>
        </div>
        <div class="col-md-9">
            <select class="form-select form-select-solid" name="is_active">
                <option value="active" @selected(old('is_active', $data->is_active ?? 'active') === 'active')>{{ __('lang.active') }}</option>
                <option value="inactive" @selected(old('is_active', $data->is_active ?? 'active') === 'inactive')>{{ __('lang.inactive') }}</option>
            </select>
        </div>
    </div>

</div>
