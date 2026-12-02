{{-- Dashboard bell: the signed-in admin's own notifications (database channel). --}}
<div class="d-flex align-items-center ms-1" id="admin_bell">
    <a href="#" class="btn btn-icon btn-color-white bg-hover-white bg-hover-opacity-10 w-30px h-30px h-40px w-40px position-relative" data-kt-menu-trigger="click" data-kt-menu-attach="parent" data-kt-menu-placement="bottom-end">
        <i class="ki-duotone ki-notification-bing fs-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
        <span class="badge badge-circle badge-danger position-absolute top-0 end-0 d-none" id="admin_bell_count">0</span>
    </a>
    <div class="menu menu-sub menu-sub-dropdown menu-column w-350px w-lg-375px" data-kt-menu="true">
        <div class="d-flex flex-column bgi-no-repeat rounded-top px-9 py-6 bg-dark">
            <h3 class="text-white fw-semibold">{{ __('lang.notifications') }}</h3>
        </div>
        <div class="scroll-y mh-325px" id="admin_bell_list"></div>
        <div class="py-3 text-center border-top">
            <a href="#" class="btn btn-color-gray-600 btn-active-color-primary" id="admin_bell_read_all">{{ __('lang.mark_all_read') }}</a>
        </div>
    </div>
</div>

<script>
window.addEventListener('load', function () {
    var feedUrl = "{{ route('admin.inbox.index') }}";
    var readUrl = "{{ route('admin.inbox.read', ['id' => '__ID__']) }}";
    var readAllUrl = "{{ route('admin.inbox.read-all') }}";
    var emptyText = @json(__('lang.no_notifications'));
    var token = $('meta[name="csrf-token"]').attr('content');

    function escapeHtml(text) {
        return $('<div>').text(text == null ? '' : text).html();
    }

    function render(data) {
        var $count = $('#admin_bell_count');
        $count.text(data.unread).toggleClass('d-none', data.unread === 0);

        if (!data.items.length) {
            $('#admin_bell_list').html('<div class="text-center text-muted p-8">' + escapeHtml(emptyText) + '</div>');
            return;
        }

        $('#admin_bell_list').html(data.items.map(function (item) {
            return '<a href="' + escapeHtml(item.url || '#') + '" class="d-block px-9 py-4 border-bottom text-hover-primary admin-bell-item" data-id="' + escapeHtml(item.id) + '">'
                + '<div class="' + (item.read ? 'fw-normal text-gray-600' : 'fw-bold text-gray-900') + '">' + escapeHtml(item.title) + '</div>'
                + '<div class="text-gray-600 fs-7">' + escapeHtml(item.body) + '</div>'
                + '<div class="text-muted fs-8">' + escapeHtml(item.time) + '</div></a>';
        }).join(''));
    }

    function load() {
        $.getJSON(feedUrl, render);
    }

    $('#admin_bell_list').on('click', '.admin-bell-item', function (event) {
        var $item = $(this);
        var target = $item.attr('href');
        event.preventDefault();
        $.post(readUrl.replace('__ID__', $item.data('id')), {_token: token}).always(function () {
            if (target && target !== '#') { window.location = target; } else { load(); }
        });
    });

    $('#admin_bell_read_all').on('click', function (event) {
        event.preventDefault();
        $.post(readAllUrl, {_token: token}, load);
    });

    load();
    setInterval(load, 60000);
});
</script>
