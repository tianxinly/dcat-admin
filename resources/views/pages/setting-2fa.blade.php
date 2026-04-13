@php
    /** @var bool $global2faEnabled */
    /** @var bool $isBound */
    /** @var string $bindUrl */
    /** @var string $startUrl */
    /** @var string $unbindUrl */

    $statusText = $isBound ? trans('admin.google_2fa_status_bound') : trans('admin.google_2fa_status_unbound');
    $badgeStyle = $isBound ? 'success' : 'secondary';
    $modeText = $global2faEnabled ? trans('admin.google_2fa_mode_global_required') : trans('admin.google_2fa_mode_optional');
    $descText = $global2faEnabled
        ? ($isBound ? trans('admin.google_2fa_desc_bound_global') : trans('admin.google_2fa_desc_unbound_global'))
        : ($isBound ? trans('admin.google_2fa_desc_bound_optional') : trans('admin.google_2fa_desc_unbound_optional'));
    $footerText = $global2faEnabled ? trans('admin.google_2fa_global_enabled') : trans('admin.google_2fa_manage_help');
@endphp

<div id="dcat-2fa-setting">
    <div class="text-muted mb-1">{{ $modeText }}</div>

    <div class="mb-2">
        <span class="badge badge-{{ $badgeStyle }}">{{ $statusText }}</span>
        <span class="text-muted ml-2">{{ $descText }}</span>
    </div>

    <div class="mb-2">
        @if($isBound)
            <div class="form-group mb-2" style="max-width: 320px;">
                <label for="dcat-2fa-unbind-code" class="mb-1">{{ trans('admin.google_2fa_code') }}</label>
                <input
                    id="dcat-2fa-unbind-code"
                    type="text"
                    class="form-control"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="6"
                    autocomplete="one-time-code"
                    placeholder="{{ trans('admin.google_2fa_unbind_code_placeholder') }}"
                />
                <div class="text-danger mt-2 d-none" id="dcat-2fa-unbind-error"></div>
            </div>

            <button type="button" class="btn btn-danger" id="dcat-2fa-unbind-submit">
                {{ trans('admin.google_2fa_unbind') }}
            </button>
        @else
            <button type="button" class="btn btn-primary" id="dcat-2fa-bind-btn">
                {{ trans('admin.google_2fa_bind_action') }}
            </button>
        @endif
    </div>

    <div class="text-muted">{{ $footerText }}</div>
</div>

<script>
    Dcat.ready(function () {
        $(document)
            .off('click.dcat2fa', '#dcat-2fa-bind-btn')
            .on('click.dcat2fa', '#dcat-2fa-bind-btn', function (e) {
                e.preventDefault();

                Dcat.loading();
                $.ajax({
                    method: 'POST',
                    url: @json($startUrl),
                    data: {_token: Dcat.token},
                    success: function (res) {
                        Dcat.loading(false);

                        if (res && (res.status || res.code === 0)) {
                            location.href = @json($bindUrl);
                            return;
                        }

                        Dcat.error((res && res.message) ? res.message : 'Error');
                    },
                    error: function () {
                        Dcat.loading(false);
                        Dcat.error('Error');
                    }
                });
            });

        $(document)
            .off('click.dcat2fa', '#dcat-2fa-unbind-submit')
            .on('click.dcat2fa', '#dcat-2fa-unbind-submit', function (e) {
                e.preventDefault();

                var code = ($('#dcat-2fa-unbind-code').val() || '').trim();
                if (!/^[0-9]{6}$/.test(code)) {
                    $('#dcat-2fa-unbind-error')
                        .removeClass('d-none')
                        .text(@json(trans('admin.google_2fa_unbind_code_invalid')));
                    return;
                }

                $('#dcat-2fa-unbind-error').addClass('d-none').text('');

                Dcat.loading();
                $.ajax({
                    method: 'POST',
                    url: @json($unbindUrl),
                    data: {_token: Dcat.token, google_2fa_code: code},
                    success: function (res) {
                        Dcat.loading(false);

                        if (res && (res.status || res.code === 0)) {
                            Dcat.success(res.message || 'OK');
                            setTimeout(function () { location.reload(); }, 400);
                            return;
                        }

                        $('#dcat-2fa-unbind-error')
                            .removeClass('d-none')
                            .text((res && res.message) ? res.message : 'Error');
                    },
                    error: function () {
                        Dcat.loading(false);
                        $('#dcat-2fa-unbind-error').removeClass('d-none').text('Error');
                    }
                });
            });

        $(document)
            .off('keydown.dcat2fa', '#dcat-2fa-unbind-code')
            .on('keydown.dcat2fa', '#dcat-2fa-unbind-code', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#dcat-2fa-unbind-submit').trigger('click');
                }
            });
    });
</script>
