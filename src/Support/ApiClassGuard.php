<?php

namespace Dcat\Admin\Support;

final class ApiClassGuard
{
    /**
     * Assert a class is allowed to be instantiated from internal admin API endpoints.
     *
     * If `admin.api.allowed_namespaces` is empty, all namespaces are allowed (backward compatible).
     *
     * @throws \InvalidArgumentException
     */
    public static function assertAllowed(string $class): void
    {
        $allowed = (array) config('admin.api.allowed_namespaces', []);
        $allowed = array_values(array_filter(array_map('trim', $allowed), fn ($v) => $v !== ''));

        if ($allowed === []) {
            return;
        }

        foreach ($allowed as $prefix) {
            if (str_starts_with($class, $prefix)) {
                return;
            }
        }

        throw new \InvalidArgumentException('Class is not allowed.');
    }
}

