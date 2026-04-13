<?php

namespace Dcat\Admin\Http\Controllers;

use Dcat\Admin\Admin;
use Dcat\Admin\Contracts\LazyRenderable;
use Dcat\Admin\Support\ApiClassGuard;
use Dcat\Admin\Support\ClassResolver;
use Dcat\Admin\Support\Helper;
use Illuminate\Http\Request;

class RenderableController
{
    public function handle(Request $request)
    {
        $this->initTranslation($request);

        $renderable = $this->newRenderable($request);

        if (method_exists($renderable, 'passesAuthorization') && ! $renderable->passesAuthorization()) {
            return $renderable->failedAuthorization();
        }

        $this->addScript();

        $this->forgetDefaultAssets();

        return $this->render($renderable);
    }

    protected function render(LazyRenderable $renderable)
    {
        $asset = Admin::asset();

        return Helper::render($renderable->render())
            .Admin::html()
            .$asset->jsToHtml()
            .$asset->cssToHtml()
            .$asset->scriptToHtml()
            .$asset->styleToHtml();
    }

    protected function initTranslation(Request $request)
    {
        if ($path = $request->get('_trans_')) {
            Admin::translation($path);
        }
    }

    protected function newRenderable(Request $request): LazyRenderable
    {
        try {
            $class = ClassResolver::normalize((string) $request->get('renderable'), true);
            ApiClassGuard::assertAllowed($class);
        } catch (\InvalidArgumentException $e) {
            throw new \InvalidArgumentException('Invalid renderable request.');
        }

        if (! class_exists($class)) {
            throw new \InvalidArgumentException("Renderable [{$class}] does not exist.");
        }

        if (! is_subclass_of($class, LazyRenderable::class)) {
            throw new \InvalidArgumentException("Renderable [{$class}] is invalid.");
        }

        $reflection = new \ReflectionClass($class);
        if (! $reflection->isInstantiable()) {
            throw new \InvalidArgumentException("Renderable [{$class}] is not instantiable.");
        }

        $renderable = app($class);

        $payload = $request->query();
        unset($payload['renderable'], $payload['_trans_'], $payload['_token'], $payload['_method'], $payload['_pjax']);

        $maxItems = (int) (config('admin.api.render.max_payload_items') ?? 100);
        if ($maxItems > 0 && count($payload) > $maxItems) {
            throw new \InvalidArgumentException('Payload too large.');
        }

        $maxBytes = (int) (config('admin.api.render.max_payload_bytes') ?? 8192);
        if ($maxBytes > 0) {
            $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);
            if ($encoded !== false && strlen($encoded) > $maxBytes) {
                throw new \InvalidArgumentException('Payload too large.');
            }
        }

        $renderable->payload($payload);

        if (method_exists($renderable, 'requireAssets')) {
            $renderable->requireAssets();
        }

        return $renderable;
    }

    protected function addScript()
    {
        // 等待JS脚本加载完成
        Admin::script('Dcat.wait()', true);
    }

    protected function forgetDefaultAssets()
    {
        Admin::baseJs([], false);
        Admin::baseCss([], false);
        Admin::fonts([]);
    }
}
