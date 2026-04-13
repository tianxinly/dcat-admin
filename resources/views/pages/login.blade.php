@php
$security = array_replace_recursive(
config('admin.security', []),
admin_setting_array('security')
);
$recaptcha = data_get($security, 'recaptcha', []);
$google2fa = data_get($security, 'google2fa', []);
$backgroundImage = data_get($security, 'login.background.image', '@admin/images/login-bg.png');
@endphp

@include('admin::pages._auth-style', ['backgroundImage' => $backgroundImage])

<div class="login-page auth-page">
    <div class="auth-mask"></div>
    <div class="auth-shell">
        <div class="auth-branding">
            <div class="auth-tag">
                <i class="feather icon-shield"></i>
                Secure Console
            </div>
            <h1 class="auth-title">{{ config('admin.name') }}</h1>
            <div class="auth-points">
                <span>更干净的深色表单面板</span>
                <span>统一边距和更稳定的对齐节奏</span>
                <span>验证码与双因子场景保持兼容</span>
            </div>
            <div class="auth-footer">{{ now()->format('Y') }} · {{ config('admin.title') }}</div>
        </div>

        <div class="auth-form">
            <div class="login-box auth-card">
                <div class="auth-card-header">
                    <div class="auth-brand">{{ config('admin.name') }}</div>
                    <div class="auth-meta">Admin Gate</div>
                </div>
                <div class="card-body login-card-body">
                    <div class="auth-form-panel">
                        <p class="login-box-msg">{{ __('admin.welcome_back') }}</p>

                        <form id="login-form" method="POST" action="{{ admin_url('auth/login') }}" autocomplete="on">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}" />

                            <fieldset class="form-label-group form-group position-relative has-icon-left">
                                <input
                                    type="text"
                                    id="username"
                                    class="form-control {{ $errors->has('username') ? 'is-invalid' : '' }}"
                                    name="username"
                                    placeholder="{{ trans('admin.username') }}"
                                    value="{{ old('username', request()->cookie('admin_remember_username')) }}"
                                    autocomplete="username"
                                    required
                                    autofocus>

                                <div class="form-control-position">
                                    <i class="feather icon-user"></i>
                                </div>

                                <label for="username">{{ trans('admin.username') }}</label>

                                <div class="help-block with-errors"></div>
                                @if($errors->has('username'))
                                    @foreach($errors->get('username') as $message)
                                    <span class="invalid-feedback text-danger" role="alert">
                                        <i class="feather icon-x-circle"></i>
                                        <span>{{$message}}</span>
                                    </span>
                                    @endforeach
                                @endif
                            </fieldset>

                            <fieldset class="form-label-group form-group position-relative has-icon-left">
                                <input
                                    minlength="5"
                                    maxlength="20"
                                    id="password"
                                    type="password"
                                    class="form-control {{ $errors->has('password') ? 'is-invalid' : '' }}"
                                    name="password"
                                    placeholder="{{ trans('admin.password') }}"
                                    required
                                    autocomplete="current-password">

                                <div class="form-control-position">
                                    <i class="feather icon-lock"></i>
                                </div>
                                <label for="password">{{ trans('admin.password') }}</label>

                                <div class="help-block with-errors"></div>
                                @if($errors->has('password'))
                                    @foreach($errors->get('password') as $message)
                                    <span class="invalid-feedback text-danger" role="alert">
                                        <i class="feather icon-x-circle"></i>
                                        <span>{{$message}}</span>
                                    </span>
                                    @endforeach
                                @endif
                            </fieldset>

                            @if(data_get($google2fa, 'enabled'))
                            <fieldset class="form-label-group form-group position-relative has-icon-left">
                                <input
                                    type="text"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    maxlength="6"
                                    class="form-control {{ $errors->has('google_2fa_code') ? 'is-invalid' : '' }}"
                                    name="google_2fa_code"
                                    placeholder="{{ trans('admin.google_2fa_code') }}"
                                    value="{{ old('google_2fa_code') }}">

                                <div class="form-control-position">
                                    <i class="feather icon-shield"></i>
                                </div>
                                <label for="google_2fa_code">{{ trans('admin.google_2fa_code') }}</label>

                                <div class="help-block with-errors"></div>
                                @if($errors->has('google_2fa_code'))
                                    @foreach($errors->get('google_2fa_code') as $message)
                                    <span class="invalid-feedback text-danger" role="alert">
                                        <i class="feather icon-x-circle"></i>
                                        <span>{{$message}}</span>
                                    </span>
                                    @endforeach
                                @endif
                            </fieldset>
                            @endif

                            @if(data_get($recaptcha, 'enabled') && data_get($recaptcha, 'site_key'))
                            <div class="form-group recaptcha-group">
                                <div class="recaptcha-wrap">
                                    <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response" value="">
                                    <div class="auth-recaptcha-note">
                                        已启用 Google reCAPTCHA v3，登录时将自动进行安全校验。
                                    </div>
                                </div>
                                <div class="help-block with-errors"></div>

                                @if($errors->has('g-recaptcha-response'))
                                    @foreach($errors->get('g-recaptcha-response') as $message)
                                    <span class="invalid-feedback text-danger" role="alert">
                                        <i class="feather icon-x-circle"></i>
                                        <span>{{$message}}</span>
                                    </span>
                                    @endforeach
                                @endif
                            </div>
                            @endif

                            @if(config('admin.auth.remember'))
                            <div class="auth-remember">
                                <input id="remember" name="remember" value="1" type="checkbox" {{ old('remember', request()->cookie('admin_remember_username')) ? 'checked' : '' }}>
                                <label for="remember">{{ trans('admin.remember_me') }}</label>
                            </div>
                            @endif

                            <div class="auth-divider"></div>

                            <button type="submit" class="btn btn-primary login-btn">
                                {{ __('admin.login') }}
                                <i class="feather icon-arrow-right"></i>
                            </button>

                            <div class="auth-hint">登录即表示你接受平台安全策略与合规审计规则。</div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if(data_get($recaptcha, 'enabled') && data_get($recaptcha, 'site_key'))
<script src="https://www.google.com/recaptcha/api.js?render={{ urlencode(data_get($recaptcha, 'site_key')) }}" async defer></script>
@endif

<script>
    Dcat.ready(function() {
        var $form = $('#login-form');
        var recaptchaEnabled = @json((bool) data_get($recaptcha, 'enabled') && (bool) data_get($recaptcha, 'site_key'));
        var recaptchaSiteKey = @json(data_get($recaptcha, 'site_key'));
        var recaptchaAction = 'login';
        var recaptchaPending = false;
        var tokenField = document.getElementById('g-recaptcha-response');
        var recaptchaAllowSubmitOnce = false;

        $form.form({
            validate: true,
            errorTemplate: '<span class="invalid-feedback text-danger" role="alert"><i class="feather icon-x-circle"></i><span>{message}</span></span>',
            before: function (fields, form, _opt, formInstance) {
                if (! recaptchaEnabled) {
                    return;
                }

                if (! tokenField) {
                    return;
                }

                // token 已就绪：允许提交一次，然后在 after() 中清空，避免循环触发
                if (tokenField.value && recaptchaAllowSubmitOnce) {
                    recaptchaAllowSubmitOnce = false;
                    return;
                }

                if (recaptchaPending) {
                    return false;
                }

                if (typeof grecaptcha === 'undefined' || ! grecaptcha.execute) {
                    Dcat.error('reCAPTCHA 加载失败，请刷新页面后重试。');
                    return false;
                }

                recaptchaPending = true;

                grecaptcha.ready(function () {
                    grecaptcha.execute(recaptchaSiteKey, {action: recaptchaAction}).then(function (token) {
                        token = token || '';
                        if (! token) {
                            recaptchaPending = false;
                            recaptchaAllowSubmitOnce = false;
                            Dcat.error('reCAPTCHA 校验失败，请稍后重试。');
                            return;
                        }

                        tokenField.value = token;
                        recaptchaPending = false;
                        recaptchaAllowSubmitOnce = true;

                        // 本次提交已被 before() 中止，这里重新触发表单提交（走 Dcat.Form AJAX 流程）
                        formInstance.submit();
                    }).catch(function () {
                        recaptchaPending = false;
                        Dcat.error('reCAPTCHA 校验失败，请稍后重试。');
                    });
                });

                // 等待 token 获取完成后再提交
                return false;
            },
            success: function (response, formInstance) {
                if (! response || typeof response !== 'object') {
                    return;
                }

                // 兼容后端返回 200(status=false)+errors 的场景：需要手动渲染字段错误
                if (response.status === false && response.errors) {
                    var errors = response.errors;
                    var hasRendered = false;

                    if (typeof errors === 'object') {
                        for (var key in errors) {
                            if (! Object.prototype.hasOwnProperty.call(errors, key)) continue;
                            hasRendered = true;
                            formInstance.showError($form, key, errors[key]);
                        }
                    } else if (typeof errors === 'string') {
                        Dcat.error(errors);
                        return false;
                    }

                    if (! hasRendered) {
                        Dcat.error(response.message || '登录失败，请检查输入。');
                    }

                    // 阻止默认的 handleJsonResponse（否则可能“无提示”）
                    return false;
                }
            },
            after: function () {
                if (tokenField) {
                    tokenField.value = '';
                }
                recaptchaAllowSubmitOnce = false;
            }
        });

        // 支持回车提交（避免 submit 被 form() 插件直接拦截导致“无反应”）
        $form.on('submit.login', function (event) {
            event.preventDefault();
            $form.find('[type="submit"],.submit').first().trigger('click');
            return false;
        });
    });
</script>
