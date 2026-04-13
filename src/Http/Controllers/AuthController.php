<?php

namespace Dcat\Admin\Http\Controllers;

use Dcat\Admin\Admin;
use Dcat\Admin\Form;
use Dcat\Admin\Http\Forms\SecuritySettingForm;
use Dcat\Admin\Http\Repositories\Administrator;
use Dcat\Admin\Layout\Content;
use Dcat\Admin\Traits\HasFormResponse;
use Illuminate\Auth\GuardHelpers;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

class AuthController extends Controller
{
    use HasFormResponse;

    const SESSION_2FA_USER = 'admin.2fa.user_id';
    const SESSION_2FA_REMEMBER = 'admin.2fa.remember';
    const SESSION_2FA_INTENDED = 'admin.2fa.intended';
    const SESSION_2FA_SECRET = 'admin.2fa.secret';

    /**
     * @var string
     */
    protected $view = 'admin::pages.login';

    /**
     * @var string
     */
    protected $redirectTo;

    /**
     * Show the login page.
     *
     * @return Content|\Illuminate\Http\RedirectResponse
     */
    public function getLogin(Content $content)
    {
        if ($this->guard()->check()) {
            return redirect($this->getRedirectPath());
        }

        return $content->full()->body(view($this->view));
    }

    /**
     * Handle a login request.
     *
     * @param  Request  $request
     * @return mixed
     */
    public function postLogin(Request $request)
    {
        $security = $this->securityConfig();
        $recaptchaEnabled = (bool) Arr::get($security, 'recaptcha.enabled', false);
        $google2faEnabled = (bool) Arr::get($security, 'google2fa.enabled', false);

        $credentials = $request->only([$this->username(), 'password']);
        $remember = (bool) $request->input('remember', false);

        /** @var \Illuminate\Validation\Validator $validator */
        $validator = Validator::make($request->all(), array_filter([
            $this->username() => 'required',
            'password' => 'required',
            'g-recaptcha-response' => $recaptchaEnabled ? 'required' : null,
        ]), [
            'g-recaptcha-response.required' => trans('admin.recaptcha_required'),
        ]);

        if ($validator->fails()) {
            return $this->validationErrorsResponse($validator);
        }

        if ($recaptchaEnabled && ! $this->verifyRecaptcha($request, $security)) {
            return $this->validationErrorsResponse(new MessageBag([
                'g-recaptcha-response' => [trans('admin.recaptcha_invalid')],
            ]));
        }

        $provider = $this->guard()->getProvider();
        $user = $provider->retrieveByCredentials($credentials);

        if (! $user || ! $provider->validateCredentials($user, $credentials)) {
            return $this->validationErrorsResponse([
                $this->username() => $this->getFailedLoginMessage(),
            ]);
        }

        if ($google2faEnabled && ! $this->isGoogle2faBound($user)) {
            $this->startTwoFactorBinding($request, $user, $remember);

            return $this->response()->location(admin_url('auth/2fa'))->send();
        }

        if ($this->shouldCheckGoogle2fa($user, $google2faEnabled)) {
            $code = (string) $request->input('google_2fa_code');

            if (! $code) {
                return $this->validationErrorsResponse(new MessageBag([
                    'google_2fa_code' => [trans('admin.google_2fa_required')],
                ]));
            }

            $window = (int) Arr::get($security, 'google2fa.window', 1);
            if (! $this->verifyGoogle2faCode($user->google2fa_secret, $code, $window)) {
                return $this->validationErrorsResponse(new MessageBag([
                    'google_2fa_code' => [trans('admin.google_2fa_invalid')],
                ]));
            }
        }

        $this->guard()->login($user, $remember);

        return $this->sendLoginResponse($request);
    }

    /**
     * User logout.
     *
     * @return Redirect|string
     */
    public function getLogout(Request $request)
    {
        $this->guard()->logout();

        $request->session()->invalidate();

        $path = admin_url('auth/login');
        if ($request->pjax()) {
            return "<script>location.href = '$path';</script>";
        }

        return redirect($path);
    }

    /**
     * User setting page.
     *
     * @param  Content  $content
     * @return Content
     */
    public function getSetting(Content $content)
    {
        $form = $this->settingForm();
        $form->tools(
            function (Form\Tools $tools) {
                $tools->disableList();
            }
        );

        return $content
            ->title(trans('admin.user_setting'))
            ->body($form->edit(Admin::user()->getKey()));
    }

    /**
     * Security settings page.
     *
     * @param  Content  $content
     * @return Content
     */
    public function getSecuritySetting(Content $content)
    {
        return $content
            ->title(trans('admin.security_settings'))
            ->body(new SecuritySettingForm());
    }

    /**
     * Two-factor binding page.
     *
     * @param  Content  $content
     * @param  Request  $request
     * @return Content|\Illuminate\Http\RedirectResponse
     */
    public function getTwoFactorBind(Content $content, Request $request)
    {
        $user = $this->getPendingTwoFactorUser($request);

        if (! $user) {
            return redirect(admin_url('auth/login'));
        }

        $security = $this->securityConfig();
        $issuer = Arr::get($security, 'google2fa.issuer', config('app.name', 'Admin'));
        $secret = $this->getTwoFactorSecret($request, $user);
        $account = $user->username ?? $user->email ?? (string) $user->getKey();
        $qrUri = $this->buildOtpAuthUri($issuer, $account, $secret);

        return $content->full()->body(view('admin::pages.2fa-bind', [
            'user' => $user,
            'issuer' => $issuer,
            'secret' => $secret,
            'account' => $account,
            'qrUri' => $qrUri,
        ]));
    }

    /**
     * Handle two-factor binding.
     *
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function postTwoFactorBind(Request $request)
    {
        $user = $this->getPendingTwoFactorUser($request);

        if (! $user) {
            return $this->response()->location(admin_url('auth/login'))->send();
        }

        $secret = $this->getTwoFactorSecret($request, $user);
        $code = (string) $request->input('google_2fa_code');

        if (! $code) {
            return $this->validationErrorsResponse(new MessageBag([
                'google_2fa_code' => [trans('admin.google_2fa_required')],
            ]));
        }

        $security = $this->securityConfig();
        $window = (int) Arr::get($security, 'google2fa.window', 1);

        if (! $this->verifyGoogle2faCode($secret, $code, $window)) {
            return $this->validationErrorsResponse(new MessageBag([
                'google_2fa_code' => [trans('admin.google_2fa_invalid')],
            ]));
        }

        $user->google2fa_secret = $secret;
        $user->google2fa_enabled = true;
        $user->save();

        $remember = (bool) $request->session()->pull(self::SESSION_2FA_REMEMBER, false);
        $intended = $request->session()->pull(self::SESSION_2FA_INTENDED, $this->getRedirectPath());
        $request->session()->forget(self::SESSION_2FA_USER);
        $request->session()->forget(self::SESSION_2FA_SECRET);

        $request->session()->regenerate();
        $this->guard()->login($user, $remember);

        return $this->response()->location($intended)->send();
    }

    /**
     * Start two-factor binding flow for current logged-in user (from settings page).
     *
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function postTwoFactorStart(Request $request)
    {
        $user = Admin::user();

        if (! $user) {
            return $this->response()->error(trans('admin.deny'))->send();
        }

        // Do not expose existing secret via bind page.
        if ($this->isGoogle2faBound($user)) {
            return $this->response()->error(trans('admin.google_2fa_already_bound'))->send();
        }

        $request->session()->forget(self::SESSION_2FA_SECRET);
        $request->session()->put(self::SESSION_2FA_USER, $user->getKey());
        $request->session()->put(self::SESSION_2FA_REMEMBER, false);
        $request->session()->put(self::SESSION_2FA_INTENDED, admin_url('auth/setting#tab-2fa'));

        return $this->response()->location(admin_url('auth/2fa'))->send();
    }

    /**
     * Unbind Google 2FA for current user.
     *
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function postTwoFactorUnbind(Request $request)
    {
        $user = Admin::user();

        if (! $user) {
            return $this->response()->error(trans('admin.deny'))->send();
        }

        if (! $this->isGoogle2faBound($user)) {
            return $this->response()->error(trans('admin.google_2fa_not_bound'))->send();
        }

        $code = (string) $request->input('google_2fa_code');
        if (! $code) {
            return $this->response()->error(trans('admin.google_2fa_required'))->send();
        }

        $security = $this->securityConfig();
        $window = (int) Arr::get($security, 'google2fa.window', 1);
        if (! $this->verifyGoogle2faCode($user->google2fa_secret, $code, $window)) {
            return $this->response()->error(trans('admin.google_2fa_invalid'))->send();
        }

        $user->google2fa_secret = null;
        $user->google2fa_enabled = false;
        $user->save();

        return $this->response()->success(trans('admin.google_2fa_unbind_success'))->refresh();
    }

    /**
     * Update user setting.
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function putSetting()
    {
        $form = $this->settingForm();

        if (! $this->validateCredentialsWhenUpdatingPassword()) {
            $form->responseValidationMessages('old_password', trans('admin.old_password_error'));
        }

        return $form->update(Admin::user()->getKey());
    }

    protected function validateCredentialsWhenUpdatingPassword()
    {
        $user = Admin::user();

        $oldPassword = \request('old_password');
        $newPassword = \request('password');

        if (
            (! $newPassword)
            || ($newPassword === $user->getAuthPassword())
        ) {
            return true;
        }

        if (! $oldPassword) {
            return false;
        }

        return $this->guard()
            ->getProvider()
            ->validateCredentials($user, ['password' => $oldPassword]);
    }

    /**
     * Model-form for user setting.
     *
     * @return Form
     */
    protected function settingForm()
    {
        return new Form(new Administrator(), function (Form $form) {
            $security = $this->securityConfig();
            $global2faEnabled = (bool) Arr::get($security, 'google2fa.enabled', false);

            $form->action(admin_url('auth/setting'));

            $form->disableCreatingCheck();
            $form->disableEditingCheck();
            $form->disableViewCheck();

            $form->tools(function (Form\Tools $tools) {
                $tools->disableView();
                $tools->disableDelete();
            });

            $form->tab(trans('admin.profile_section_basic'), function (Form $form) {
                $form->html('<div class="text-muted mb-1">'.trans('admin.profile_basic_help').'</div>');
                $form->display('username', trans('admin.username'));
                $form->text('name', trans('admin.name'))->required();
                $form->image('avatar', trans('admin.avatar'))->autoUpload();
            }, true, 'tab-basic');

            $form->tab(trans('admin.profile_section_password'), function (Form $form) {
                $form->html('<div class="text-muted mb-1">'.trans('admin.profile_password_help').'</div>');

                $form->password('old_password', trans('admin.old_password'));

                $form->password('password', trans('admin.password'))
                    ->minLength(5)
                    ->maxLength(20)
                    ->customFormat(function ($v) {
                        if ($v == $this->password) {
                            return;
                        }

                        return $v;
                    });
                $form->password('password_confirmation', trans('admin.password_confirmation'))->same('password');
            }, false, 'tab-password');

            $form->tab(trans('admin.profile_section_2fa'), function (Form $form) use ($global2faEnabled) {
                $user = $form->model();
                $isBound = ! empty($user->google2fa_secret);

                $form->html(Admin::view('admin::pages.setting-2fa', [
                    'global2faEnabled' => $global2faEnabled,
                    'isBound' => $isBound,
                    'bindUrl' => admin_url('auth/2fa'),
                    'startUrl' => admin_url('auth/2fa/start'),
                    'unbindUrl' => admin_url('auth/2fa/unbind'),
                ]));
            }, false, 'tab-2fa');

            // Do not allow editing 2FA secret/enabled directly from settings form.
            $form->ignore(['password_confirmation', 'old_password', 'google2fa_secret', 'google2fa_enabled']);

            $form->saving(function (Form $form) {
                if ($form->password && $form->model()->password != $form->password) {
                    $form->password = bcrypt($form->password);
                }

                if (! $form->password) {
                    $form->deleteInput('password');
                }
            });

            $form->saved(function (Form $form) {
                return $form
                    ->response()
                    ->success(trans('admin.update_succeeded'))
                    ->refresh();
            });
        });
    }

    /**
     * @return string|\Symfony\Component\Translation\TranslatorInterface
     */
    protected function getFailedLoginMessage()
    {
        return Lang::has('admin.auth_failed')
            ? trans('admin.auth_failed')
            : 'These credentials do not match our records.';
    }

    /**
     * @return array
     */
    protected function securityConfig(): array
    {
        return array_replace_recursive(
            config('admin.security', []),
            admin_setting_array('security')
        );
    }

    /**
     * @param  Request  $request
     * @param  array  $security
     * @return bool
     */
    protected function verifyRecaptcha(Request $request, array $security): bool
    {
        $secret = Arr::get($security, 'recaptcha.secret_key');
        $token = $request->input('g-recaptcha-response');
        $defaultVerifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
        $verifyUrl = Arr::get($security, 'recaptcha.verify_url', $defaultVerifyUrl);
        $allowedVerifyUrls = (array) Arr::get($security, 'recaptcha.allowed_verify_urls', [$defaultVerifyUrl]);
        $minScore = Arr::get($security, 'recaptcha.score_threshold');

        if (! $secret || ! $token) {
            return false;
        }

        if (! in_array($verifyUrl, $allowedVerifyUrls, true)) {
            return false;
        }

        $timeout = (int) Arr::get($security, 'recaptcha.timeout_seconds', 3);
        $connectTimeout = (int) Arr::get($security, 'recaptcha.connect_timeout_seconds', 3);

        try {
            $response = Http::asForm()
                ->withOptions([
                    'timeout' => max(1, $timeout),
                    'connect_timeout' => max(1, $connectTimeout),
                ])
                ->post($verifyUrl, [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);

            if (! $response->ok()) {
                return false;
            }

            $payload = $response->json() ?: [];

            if (! ($payload['success'] ?? false)) {
                return false;
            }

            if (isset($payload['score']) && $minScore !== null) {
                return (float) $payload['score'] >= (float) $minScore;
            }

            return true;
        } catch (\Throwable $e) {
            Admin::reportException($e);
        }

        return false;
    }

    /**
     * @param  mixed  $user
     * @return bool
     */
    /**
     * @param  mixed  $user
     * @param  bool  $globalEnabled
     * @return bool
     */
    protected function shouldCheckGoogle2fa($user, bool $globalEnabled = false): bool
    {
        if ($globalEnabled) {
            return $this->isGoogle2faBound($user);
        }

        return (bool) ($user->google2fa_enabled ?? false)
            && ! empty($user->google2fa_secret);
    }

    /**
     * @param  mixed  $user
     * @return bool
     */
    protected function isGoogle2faBound($user): bool
    {
        return ! empty($user->google2fa_secret);
    }

    /**
     * @param  Request  $request
     * @param  mixed  $user
     * @param  bool  $remember
     * @return void
     */
    protected function startTwoFactorBinding(Request $request, $user, bool $remember): void
    {
        $request->session()->put(self::SESSION_2FA_USER, $user->getKey());
        $request->session()->put(self::SESSION_2FA_REMEMBER, $remember);
        $request->session()->put(self::SESSION_2FA_INTENDED, $this->getRedirectPath());
    }

    /**
     * @param  Request  $request
     * @return mixed|null
     */
    protected function getPendingTwoFactorUser(Request $request)
    {
        $userId = $request->session()->get(self::SESSION_2FA_USER);

        if (! $userId) {
            return null;
        }

        $userModel = config('admin.database.users_model');

        return $userModel::find($userId);
    }

    /**
     * @param  Request  $request
     * @param  mixed  $user
     * @return string
     */
    protected function getTwoFactorSecret(Request $request, $user): string
    {
        if (! empty($user->google2fa_secret)) {
            return (string) $user->google2fa_secret;
        }

        $secret = $request->session()->get(self::SESSION_2FA_SECRET);

        if (! $secret) {
            $secret = $this->generateGoogle2faSecret();
            $request->session()->put(self::SESSION_2FA_SECRET, $secret);
        }

        return $secret;
    }

    /**
     * @param  string  $issuer
     * @param  string  $account
     * @param  string  $secret
     * @return string
     */
    protected function buildOtpAuthUri(string $issuer, string $account, string $secret): string
    {
        $label = rawurlencode($issuer.':'.$account);
        $issuerEncoded = rawurlencode($issuer);

        return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuerEncoded}&algorithm=SHA1&digits=6&period=30";
    }

    /**
     * @param  int  $bytes
     * @return string
     */
    protected function generateGoogle2faSecret(int $bytes = 20): string
    {
        $random = random_bytes($bytes);

        return $this->base32Encode($random);
    }

    /**
     * @param  string|null  $secret
     * @param  string  $code
     * @param  int  $window
     * @return bool
     */
    protected function verifyGoogle2faCode(?string $secret, string $code, int $window = 1): bool
    {
        $secret = $this->normalizeGoogle2faSecret($secret);

        if (! $secret || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $window = max(0, min(8, $window));
        $timeSlice = (int) floor(time() / 30);

        for ($i = -$window; $i <= $window; $i++) {
            if ($this->totp($secret, $timeSlice + $i) === $code) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string|null  $secret
     * @return string
     */
    protected function normalizeGoogle2faSecret(?string $secret): string
    {
        $secret = strtoupper((string) $secret);
        $secret = preg_replace('/[^A-Z2-7]/', '', $secret);

        return $secret ?: '';
    }

    /**
     * @param  string  $secret
     * @param  int  $timeSlice
     * @return string
     */
    protected function totp(string $secret, int $timeSlice): string
    {
        $key = $this->base32Decode($secret);

        if ($key === '') {
            return '';
        }

        $time = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $time, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0f;
        $binary = ((ord($hash[$offset]) & 0x7f) << 24)
            | ((ord($hash[$offset + 1]) & 0xff) << 16)
            | ((ord($hash[$offset + 2]) & 0xff) << 8)
            | (ord($hash[$offset + 3]) & 0xff);

        $otp = $binary % 1000000;

        return str_pad((string) $otp, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @param  string  $secret
     * @return string
     */
    protected function base32Decode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = $this->normalizeGoogle2faSecret($secret);

        if ($secret === '') {
            return '';
        }

        $buffer = 0;
        $bitsLeft = 0;
        $result = '';

        for ($i = 0, $len = strlen($secret); $i < $len; $i++) {
            $value = strpos($alphabet, $secret[$i]);
            if ($value === false) {
                return '';
            }

            $buffer = ($buffer << 5) | $value;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $result .= chr(($buffer >> $bitsLeft) & 0xff);
            }
        }

        return $result;
    }

    /**
     * @param  string  $data
     * @return string
     */
    protected function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $encoded = '';
        $buffer = 0;
        $bitsLeft = 0;

        for ($i = 0, $len = strlen($data); $i < $len; $i++) {
            $buffer = ($buffer << 8) | ord($data[$i]);
            $bitsLeft += 8;

            while ($bitsLeft >= 5) {
                $bitsLeft -= 5;
                $encoded .= $alphabet[($buffer >> $bitsLeft) & 0x1f];
            }
        }

        if ($bitsLeft > 0) {
            $encoded .= $alphabet[($buffer << (5 - $bitsLeft)) & 0x1f];
        }

        return $encoded;
    }

    /**
     * Get the post login redirect path.
     *
     * @return string
     */
    protected function getRedirectPath()
    {
        return $this->redirectTo ?: admin_url('/');
    }

    /**
     * Send the response after the user was authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function sendLoginResponse(Request $request)
    {
        $request->session()->regenerate();

        $path = $this->getRedirectPath();

        return $this->response()
            ->success(trans('admin.login_successful'))
            ->locationToIntended($path)
            ->locationIf(Admin::app()->getEnabledApps(), $path)
            ->send();
    }

    /**
     * Get the login username to be used by the controller.
     *
     * @return string
     */
    protected function username()
    {
        return 'username';
    }

    /**
     * Get the guard to be used during authentication.
     *
     * @return \Illuminate\Contracts\Auth\StatefulGuard|GuardHelpers
     */
    protected function guard()
    {
        return Admin::guard();
    }
}
