<?php

namespace Dcat\Admin\Http\Middleware;

use Dcat\Admin\Admin;
use Dcat\Admin\Models\OperationLog as OperationLogModel;
use Dcat\Admin\Support\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OperationLog
{
    protected $secretFields = [
        'password',
        'password_confirmation',
        'old_password',
        'current_password',
        '_token',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'secret',
        'api_key',
        'app_key',
        'app_secret',
        'signature',
        'sign',
    ];

    protected $except = [
        'dcat-admin.operation-log.*',
    ];

    protected $defaultAllowedMethods = ['POST', 'PUT', 'DELETE', 'PATCH'];

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure                 $next
     *
     * @return mixed
     */
    public function handle(Request $request, \Closure $next)
    {
        if ($this->shouldLogOperation($request)) {
            $user = Admin::user();

            $log = [
                'user_id' => $user ? $user->id : 0,
                'path'    => substr($request->path(), 0, 255),
                'method'  => $request->method(),
                'ip'      => $request->getClientIp(),
                'input'   => $this->formatInput($request->input()),
            ];

            try {
                OperationLogModel::create($log);
            } catch (\Exception $exception) {
                // ignore
            }
        }

        return $next($request);
    }

    /**
     * @param array $input
     *
     * @return string
     */
    protected function formatInput(array $input)
    {
        $input = $this->maskSensitive($input);

        $encoded = json_encode($input, JSON_UNESCAPED_UNICODE);
        if ($encoded === false) {
            return '';
        }

        $maxBytes = (int) $this->setting('max_input_bytes', 8192);
        if ($maxBytes > 0 && strlen($encoded) > $maxBytes) {
            $encoded = substr($encoded, 0, $maxBytes).'...(truncated)';
        }

        return $encoded;
    }

    protected function maskSensitive(array $input): array
    {
        $secretFields = array_filter($this->getSecretFields(), fn ($v) => is_string($v) && $v !== '');
        $secretFields = array_map('strtolower', $secretFields);

        return $this->maskSensitiveRecursive($input, $secretFields);
    }

    protected function maskSensitiveRecursive($value, array $secretFields)
    {
        if (is_array($value)) {
            $results = [];

            foreach ($value as $k => $v) {
                $key = is_string($k) ? $k : (string) $k;
                $lowerKey = strtolower($key);

                if ($this->isSensitiveKey($lowerKey, $secretFields)) {
                    $results[$k] = '******';
                    continue;
                }

                $results[$k] = $this->maskSensitiveRecursive($v, $secretFields);
            }

            return $results;
        }

        if (is_string($value)) {
            return Str::limit($value, 256, '...(truncated)');
        }

        return $value;
    }

    protected function isSensitiveKey(string $lowerKey, array $secretFields): bool
    {
        if (in_array($lowerKey, $secretFields, true)) {
            return true;
        }

        return (bool) preg_match('/(password|token|secret|authorization|api[_-]?key|signature|sign)/i', $lowerKey);
    }

    /**
     * @param string $key
     * @param mixed  $default
     *
     * @return mixed
     */
    protected function setting($key, $default = null)
    {
        return config('admin.operation_log.'.$key, $default);
    }

    /**
     * @param Request $request
     *
     * @return bool
     */
    protected function shouldLogOperation(Request $request)
    {
        if (! $this->setting('enable', true)) {
            return false;
        }

        return ! $this->inExceptArray($request)
            && $this->inAllowedMethods($request->method());
    }

    /**
     * Whether requests using this method are allowed to be logged.
     *
     * @param string $method
     *
     * @return bool
     */
    protected function inAllowedMethods($method)
    {
        $allowedMethods = collect($this->getAllowedMethods())->filter();

        if ($allowedMethods->isEmpty()) {
            return true;
        }

        return $allowedMethods->map(function ($method) {
            return strtoupper($method);
        })->contains($method);
    }

    /**
     * Determine if the request has a URI that should pass through logging.
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return bool
     */
    protected function inExceptArray($request)
    {
        if ($request->routeIs(admin_api_route_name('value'))) {
            return true;
        }

        foreach ($this->except() as $except) {
            if ($request->routeIs($except)) {
                return true;
            }

            $except = admin_base_path($except);

            if ($except !== '/') {
                $except = trim($except, '/');
            }

            if (Helper::matchRequestPath($except)) {
                return true;
            }
        }

        return false;
    }

    protected function except()
    {
        return array_merge((array) $this->setting('except', []), $this->except);
    }

    protected function getSecretFields()
    {
        return array_merge((array) $this->setting('secret_fields', []), $this->secretFields);
    }

    protected function getAllowedMethods()
    {
        return (array) ($this->setting('allowed_methods') ?: $this->defaultAllowedMethods);
    }
}
