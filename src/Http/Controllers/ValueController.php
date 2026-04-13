<?php

namespace Dcat\Admin\Http\Controllers;

use Exception;
use Dcat\Admin\Support\ApiClassGuard;
use Dcat\Admin\Support\ClassResolver;
use Dcat\Admin\Traits\InteractsWithApi;
use Dcat\Admin\Widgets\Widget;
use Illuminate\Http\Request;

class ValueController
{
    /**
     * @param  Request  $request
     * @return mixed
     */
    public function handle(Request $request)
    {
        $instance = $this->resolve($request);

        if (! $instance->passesAuthorization()) {
            return $instance->failedAuthorization();
        }

        $response = $instance->handle($request);

        if ($response) {
            return $response;
        }

        if (method_exists($instance, 'valueResult')) {
            return $instance->valueResult();
        }
    }

    /**
     * @param  Request  $request
     * @return \Dcat\Admin\Traits\InteractsWithApi
     *
     * @throws Exception
     */
    protected function resolve(Request $request)
    {
        if (! $key = $request->get('_key')) {
            throw new Exception('Invalid request.');
        }

        try {
            $class = ClassResolver::normalize((string) $key, false);
            ApiClassGuard::assertAllowed($class);
        } catch (\InvalidArgumentException $e) {
            throw new Exception('Invalid request.');
        }

        if (! class_exists($class)) {
            throw new Exception("Class [{$class}] does not exist.");
        }

        $reflection = new \ReflectionClass($class);
        if (! $reflection->isInstantiable()) {
            throw new Exception("Class [{$class}] is not instantiable.");
        }

        $instance = app($class);

        if (! $instance instanceof Widget) {
            throw new Exception("Class [{$class}] is invalid.");
        }

        // The value endpoint should only dispatch widgets explicitly designed for API interaction.
        // This narrows the attack surface compared to allowing any Widget to be instantiated by class name.
        $traits = class_uses_recursive($instance) ?: [];
        if (! in_array(InteractsWithApi::class, $traits, true)) {
            throw new Exception("Class [{$class}] is invalid.");
        }

        if (! method_exists($instance, 'passesAuthorization') || ! method_exists($instance, 'failedAuthorization')) {
            throw new Exception("Class [{$class}] is invalid.");
        }

        if (! method_exists($instance, 'handle')) {
            throw new Exception("The method '{$class}::handle()' does not exist.");
        }

        return $instance;
    }
}
