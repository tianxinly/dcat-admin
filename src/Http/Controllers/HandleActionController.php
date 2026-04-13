<?php

namespace Dcat\Admin\Http\Controllers;

use Dcat\Admin\Actions\Action;
use Dcat\Admin\Actions\Response;
use Dcat\Admin\Exception\AdminException;
use Dcat\Admin\Support\ApiClassGuard;
use Dcat\Admin\Support\ClassResolver;
use Illuminate\Http\Request;

class HandleActionController
{
    /**
     * @param  Request  $request
     * @return $this|\Illuminate\Http\JsonResponse
     */
    public function handle(Request $request)
    {
        $action = $this->resolveActionInstance($request);

        $action->setKey($request->get('_key'));

        if (! $action->passesAuthorization()) {
            $response = $action->failedAuthorization();
        } else {
            $response = $action->handle($request);
        }

        return $response instanceof Response ? $response->send() : $response;
    }

    /**
     * @param  Request  $request
     * @return Action
     *
     * @throws AdminException
     */
    protected function resolveActionInstance(Request $request): Action
    {
        if (! $request->has('_action')) {
            throw new AdminException('Invalid action request.');
        }

        try {
            $actionClass = ClassResolver::normalize((string) $request->get('_action'), true);
            ApiClassGuard::assertAllowed($actionClass);
        } catch (\InvalidArgumentException $e) {
            throw new AdminException('Invalid action request.');
        }

        if (! class_exists($actionClass)) {
            throw new AdminException("Action [{$actionClass}] does not exist.");
        }

        if (! is_subclass_of($actionClass, Action::class)) {
            throw new AdminException("Action [{$actionClass}] is invalid.");
        }

        $reflection = new \ReflectionClass($actionClass);
        if (! $reflection->isInstantiable()) {
            throw new AdminException("Action [{$actionClass}] is not instantiable.");
        }

        /** @var Action $action */
        $action = app($actionClass);

        if (! method_exists($action, 'handle')) {
            throw new AdminException("Action method {$actionClass}::handle() does not exist.");
        }

        return $action;
    }
}
