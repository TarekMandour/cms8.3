/**
 * Shared behaviour of every list screen (DataTable, search, filters, export,
 * bulk delete) and of the modal-style create/edit forms.
 *
 * Usage (from a Blade view):
 *   var table = initCrudList({ url, columns, deleteUrl, exportUrl, filters, messages });
 *   bindCrudModalForm('#kt_modal_add_form', '#kt_modal_add', table);
 */
(function (window, $) {
    'use strict';

    function csrfToken() {
        return $('meta[name="csrf-token"]').attr('content');
    }

    window.initCrudList = function (cfg) {
        var tableSelector = cfg.table || '#kt_table_list';
        var filters = cfg.filters || [];
        var messages = cfg.messages || {};

        var table = $(tableSelector).DataTable({
            processing: false,
            searching: false,
            serverSide: true,
            pageLength: 10,
            sort: false,
            language: { loadingRecords: messages.loading || '' },
            ajax: {
                url: cfg.url,
                data: function (d) {
                    d.search = $('#search').val();
                    filters.forEach(function (selector) {
                        d[$(selector).attr('id')] = $(selector).val();
                    });
                }
            },
            lengthMenu: [[10, 25, 50, 100], ['10', '25', '50', '100']],
            columns: cfg.columns
        });

        var searchTimer = null;
        $('[data-kt-db-table-filter="search"]').on('keyup', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () { table.draw(); }, 300);
        });

        $('#filter-form').on('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        }).on('reset', function (e) {
            e.preventDefault();
            $(this).find('input, select').val('').trigger('change');
            table.ajax.reload();
        });

        $('#btn_export').on('click', function (e) {
            e.preventDefault();
            var params = {};
            filters.forEach(function (selector) {
                params[$(selector).attr('id')] = $(selector).val();
            });
            window.location = cfg.exportUrl + '?' + $.param(params);
        });

        $('#btn_delete').on('click', function (e) {
            e.preventDefault();

            // Only the row checkboxes (never the "select all" box in the header).
            var ids = $(tableSelector + ' tbody input:checkbox:checked').map(function () {
                return $(this).val();
            }).get();

            if (ids.length === 0) {
                toastr.error('', messages.selectFirst);
                return;
            }

            Swal.fire({
                title: messages.confirmDelete,
                text: messages.cannotRestore,
                icon: 'info',
                buttonsStyling: false,
                showCancelButton: true,
                confirmButtonText: messages.confirm,
                cancelButtonText: messages.cancel,
                customClass: { confirmButton: 'btn btn-primary', cancelButton: 'btn btn-danger' }
            }).then(function (result) {
                if (!result.value) {
                    toastr.error('', messages.deleteCancelled);
                    return;
                }

                $.ajax({
                    url: cfg.deleteUrl,
                    type: 'POST',
                    dataType: 'json',
                    data: { id: ids, _token: csrfToken() }
                }).done(function (data) {
                    if (data.message === 'success') {
                        table.draw(false);
                        $(tableSelector + ' thead input:checkbox').prop('checked', false);
                        toastr.success('', messages.deleted);
                    } else {
                        toastr.error('', messages.deleteFailed);
                    }
                }).fail(function () {
                    toastr.error('', messages.deleteFailed);
                });
            });
        });

        return table;
    };

    /**
     * Submit a modal form with AJAX: close the modal and reload the table on
     * success, or show the validation errors without leaving the page.
     */
    window.bindCrudModalForm = function (formSelector, modalSelector, table) {
        $(document).on('submit', formSelector, function (e) {
            e.preventDefault();

            var form = $(this);
            var button = form.find('button[type="submit"]').prop('disabled', true);

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                dataType: 'json',
                data: new FormData(this),
                processData: false,
                contentType: false
            }).done(function (data) {
                $(modalSelector).modal('hide');
                form[0].reset();
                table.draw(false);
                toastr.success('', data.message);
            }).fail(function (xhr) {
                var errors = (xhr.responseJSON && xhr.responseJSON.errors) || {};
                var shown = false;

                $.each(errors, function (field, list) {
                    $.each(list, function (i, message) {
                        toastr.error(message);
                        shown = true;
                    });
                });

                if (!shown) {
                    toastr.error((xhr.responseJSON && xhr.responseJSON.message) || 'Error');
                }
            }).always(function () {
                button.prop('disabled', false);
            });
        });
    };

    /** Load the edit form (server-rendered partial) into the edit modal. */
    window.loadCrudEditModal = function (urlTemplate, id, modalSelector) {
        $.get(urlTemplate.replace('__ID__', id), function (html) {
            $(modalSelector + ' .datae').html(html);
            $(modalSelector).modal('show');
        });
    };
})(window, jQuery);
