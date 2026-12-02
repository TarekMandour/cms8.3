<div class="row">
    <div class="col-lg-12">

        <div class="row fv-row mb-7">
            <label class="col-lg-3 col-form-label required fw-semibold fs-6">{{__('lang.title')}}</label>
            <div class="col-lg-9 fv-row">
                <input type="text" name="title" placeholder="{{__('lang.title')}}" value="{{old('title',$data->title ?? '')}}" class="form-control form-control-lg form-control-solid mb-3 mb-lg-0" />
            </div>
        </div>

        <div class="row fv-row mb-7">
            <label class="col-lg-3 col-form-label required fw-semibold fs-6">{{__('lang.audience')}}</label>
            <div class="col-lg-9 fv-row">
                <select name="audience" class="form-select form-select-solid">
                    @foreach (\App\Models\Broadcast::AUDIENCES as $audience)
                        <option value="{{ $audience }}" @selected(old('audience', 'users') === $audience)>{{ __('lang.audience_'.$audience) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row fv-row mb-7">
            <label class="col-lg-3 col-form-label fw-semibold fs-6">{{__('lang.channels')}}</label>
            <div class="col-lg-9 d-flex align-items-center flex-wrap gap-5">
                <label class="form-check form-check-custom form-check-solid">
                    <input class="form-check-input" type="checkbox" checked disabled />
                    <span class="form-check-label">{{ __('lang.channel_dashboard') }}</span>
                </label>
                @if (config('notifications.mail_enabled'))
                    <label class="form-check form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="channels[]" value="mail" @checked(in_array('mail', old('channels', []))) />
                        <span class="form-check-label">{{ __('lang.channel_mail') }}</span>
                    </label>
                @endif
                @if (config('notifications.fcm_enabled'))
                    <label class="form-check form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="channels[]" value="fcm" @checked(in_array('fcm', old('channels', []))) />
                        <span class="form-check-label">{{ __('lang.channel_push') }}</span>
                    </label>
                @endif
            </div>
        </div>

        <div class="row fv-row mb-7">
            <label class="col-lg-3 col-form-label required fw-semibold fs-6">{{__('lang.description')}}</label>
            <div class="col-lg-9 fv-row">
                <textarea name="body" id="kt_docs_tinymce_basic">
                    {{old('body',$data->body ?? '')}}
                </textarea>
            </div>
        </div>      

        
    </div>
</div>


<script src="{{ URL::asset('dash/assets/plugins/custom/tinymce/tinymce.bundle.js')}}"></script>

<script>
    var options = {selector: "#kt_docs_tinymce_basic, #kt_docs_tinymce_basic2"};

    tinymce.init(options);

</script>
