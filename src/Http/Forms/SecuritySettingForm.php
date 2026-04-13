<?php

namespace Dcat\Admin\Http\Forms;

use Dcat\Admin\Admin;
use Dcat\Admin\Widgets\Form;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

class SecuritySettingForm extends Form
{
    public function form()
    {
        $this->disableResetButton();

        $this->divider('reCAPTCHA');
        $this->switch('recaptcha.enabled', '启用 reCAPTCHA');
        $this->text('recaptcha.site_key', 'Site Key')
            ->help('从 Google reCAPTCHA 控制台获取。');
        $this->password('recaptcha.secret_key', 'Secret Key')
            ->help('留空表示保持当前密钥。');
        $this->text('recaptcha.verify_url', '校验地址')
            ->help('默认使用官方校验接口。');
        $this->number('recaptcha.score_threshold', '评分阈值')
            ->min(0)
            ->max(1)
            ->attribute('step', '0.1')
            ->help('仅当 reCAPTCHA 返回 score 时生效。');

        $this->divider('Google 2FA');
        $this->switch('google2fa.enabled', '启用 Google 2FA');
        $this->text('google2fa.issuer', 'Issuer')
            ->help('显示在验证器 App 中的签发方名称。');
        $this->number('google2fa.window', '时间窗口')
            ->min(0)
            ->max(8)
            ->help('允许的时间漂移窗口，0-8。');

        $this->divider('登录页外观');
        $this->text('login.background.image', '背景图片')
            ->help('示例：@admin/images/login-bg.png');
    }

    public function handle(array $input)
    {
        $input = $this->normalizeInput($input);

        $validator = Validator::make($input, [
            'recaptcha.enabled' => 'boolean',
            'recaptcha.site_key' => 'required_if:recaptcha.enabled,1',
            'recaptcha.secret_key' => 'nullable',
            'recaptcha.verify_url' => 'nullable|url',
            'recaptcha.score_threshold' => 'nullable|numeric|min:0|max:1',
            'google2fa.enabled' => 'boolean',
            'google2fa.issuer' => 'required_if:google2fa.enabled,1',
            'google2fa.window' => 'nullable|integer|min:0|max:8',
            'login.background.image' => 'nullable|string',
        ], [
            'recaptcha.site_key.required_if' => '启用 reCAPTCHA 后必须填写 Site Key。',
            'google2fa.issuer.required_if' => '启用 Google 2FA 后必须填写 Issuer。',
            'recaptcha.verify_url.url' => 'reCAPTCHA 校验地址格式不正确。',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorsResponse($validator);
        }

        Admin::setting()->save(['security' => $input]);

        return $this->response()->success(trans('admin.save_succeeded'))->refresh();
    }

    public function default()
    {
        return $this->mergedConfig();
    }

    protected function mergedConfig(): array
    {
        return array_replace_recursive(
            config('admin.security', []),
            admin_setting_array('security')
        );
    }

    protected function normalizeInput(array $input): array
    {
        $config = $this->mergedConfig();

        $input['recaptcha'] = $input['recaptcha'] ?? [];
        $input['google2fa'] = $input['google2fa'] ?? [];
        $input['login'] = $input['login'] ?? [];

        Arr::set($input, 'recaptcha.enabled', (bool) Arr::get($input, 'recaptcha.enabled', false));
        Arr::set($input, 'google2fa.enabled', (bool) Arr::get($input, 'google2fa.enabled', false));

        if (! Arr::get($input, 'recaptcha.secret_key')) {
            Arr::set($input, 'recaptcha.secret_key', Arr::get($config, 'recaptcha.secret_key'));
        }

        if (! Arr::get($input, 'recaptcha.verify_url')) {
            Arr::set($input, 'recaptcha.verify_url', Arr::get($config, 'recaptcha.verify_url'));
        }

        if (! Arr::get($input, 'login.background.image')) {
            Arr::set($input, 'login.background.image', Arr::get($config, 'login.background.image'));
        }

        return $input;
    }
}
