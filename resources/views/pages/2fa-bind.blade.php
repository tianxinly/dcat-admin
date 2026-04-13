@php
    $security = array_replace_recursive(
        config('admin.security', []),
        admin_setting_array('security')
    );
    $backgroundImage = data_get($security, 'login.background.image', '@admin/images/login-bg.png');
@endphp

@include('admin::pages._auth-style', ['backgroundImage' => $backgroundImage])

<div class="twofactor-page auth-page">
    <div class="auth-mask"></div>
    <div class="auth-shell">
        <div class="auth-branding">
            <div class="auth-tag">
                <i class="feather icon-shield"></i>
                Two-Factor Setup
            </div>
            <h1 class="auth-title">{{ trans('admin.google_2fa_bind_title') }}</h1>
            <p class="auth-subtitle">{{ trans('admin.google_2fa_bind_subtitle') }}</p>
            <div class="auth-points">
                <span>{{ trans('admin.google_2fa_step_qr') }}</span>
                <span>{{ trans('admin.google_2fa_step_code') }}</span>
                <span>{{ trans('admin.google_2fa_step_ready') }}</span>
            </div>
            <div class="auth-footer">{{ now()->format('Y') }} · {{ config('admin.title') }}</div>
        </div>

        <div class="auth-form">
            <div class="auth-card">
                <div class="auth-card-header">
                    <div class="auth-brand">{{ config('admin.name') }}</div>
                    <div class="auth-meta">2FA Bind</div>
                </div>

                <div class="auth-form-panel">
                    <p>{{ trans('admin.google_2fa_bind_card_desc') }}</p>

                    <div class="twofactor-qr">
                        <div id="qr-code" aria-label="Google 2FA QR"></div>
                    </div>

                    <div class="twofactor-secret">{{ $secret }}</div>

                    <form id="bind-form" method="POST" action="{{ admin_url('auth/2fa') }}" autocomplete="one-time-code">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}"/>

                        <fieldset class="form-label-group form-group position-relative has-icon-left" style="margin-top: 0.9rem;">
                            <input
                                type="text"
                                id="google_2fa_code"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="6"
                                class="form-control {{ $errors->has('google_2fa_code') ? 'is-invalid' : '' }}"
                                name="google_2fa_code"
                                placeholder="{{ trans('admin.google_2fa_code') }}"
                                value="{{ old('google_2fa_code') }}"
                                required
                            >
                            <div class="form-control-position">
                                <i class="feather icon-key"></i>
                            </div>
                            <label for="google_2fa_code">{{ trans('admin.google_2fa_code') }}</label>

                            <div class="help-block with-errors"></div>
                            <span class="invalid-feedback text-danger d-none" role="alert" id="twofactor-ajax-error">
                                <i class="feather icon-x-circle"></i>
                                <span></span>
                            </span>
                            @if($errors->has('google_2fa_code'))
                                @foreach($errors->get('google_2fa_code') as $message)
                                    <span class="invalid-feedback text-danger" role="alert">
                                        <i class="feather icon-x-circle"></i>
                                        <span>{{$message}}</span>
                                    </span>
                                @endforeach
                            @endif
                        </fieldset>

                        <button type="submit" class="btn btn-primary">
                            {{ trans('admin.google_2fa_verify_button') }}
                            <i class="feather icon-arrow-right"></i>
                        </button>

                        <div class="twofactor-footer">{{ trans('admin.google_2fa_manual_tip') }}</div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ admin_asset('@admin/dcat/plugins/jquery-qrcode/dist/jquery-qrcode.min.js') }}"></script>
<script>
    Dcat.ready(function () {
        $('#qr-code').qrcode({
            width: 180,
            height: 180,
            text: @json($qrUri)
        });

        var $form = $('#bind-form');
        var $input = $form.find('input[name="google_2fa_code"]');
        var $ajaxError = $('#twofactor-ajax-error');
        var $ajaxErrorText = $ajaxError.find('span').last();
        var submitting = false;

        function showError(message) {
            $input.addClass('is-invalid');
            $ajaxErrorText.text(message || 'Error');
            $ajaxError.removeClass('d-none');
        }

        function clearError() {
            $input.removeClass('is-invalid');
            $ajaxError.addClass('d-none');
            $ajaxErrorText.text('');
        }

        $input.on('input.twofactor', function () {
            if (! $ajaxError.hasClass('d-none')) {
                clearError();
            }
        });

        $form.on('submit.twofactor', function (event) {
            event.preventDefault();
            if (submitting) return false;

            clearError();

            var code = ($input.val() || '').trim();
            if (!/^[0-9]{6}$/.test(code)) {
                showError(@json(trans('admin.google_2fa_required')));
                return false;
            }

            submitting = true;
            Dcat.loading();

            $.ajax({
                method: 'POST',
                url: $form.attr('action'),
                data: {_token: Dcat.token, google_2fa_code: code},
                success: function (res) {
                    Dcat.loading(false);
                    submitting = false;

                    if (res && res.status) {
                        var then = res.data && res.data.then ? res.data.then : null;
                        if (then && then.action === 'location') {
                            location.href = then.value || location.href;
                            return;
                        }
                        if (then && then.action === 'redirect') {
                            location.href = then.value || location.href;
                            return;
                        }

                        Dcat.success((res.data && res.data.message) ? res.data.message : 'OK');
                        return;
                    }

                    if (res && res.errors && res.errors.google_2fa_code && res.errors.google_2fa_code.length) {
                        showError(res.errors.google_2fa_code[0]);
                        return;
                    }

                    showError((res && res.data && res.data.message) ? res.data.message : 'Error');
                },
                error: function (xhr) {
                    Dcat.loading(false);
                    submitting = false;

                    var payload = xhr && xhr.responseJSON ? xhr.responseJSON : null;
                    if (payload && payload.errors && payload.errors.google_2fa_code && payload.errors.google_2fa_code.length) {
                        showError(payload.errors.google_2fa_code[0]);
                        return;
                    }
                    if (payload && payload.data && payload.data.message) {
                        showError(payload.data.message);
                        return;
                    }

                    showError('Error');
                }
            });

            return false;
        });
    });
</script>
