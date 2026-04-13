<?php

namespace Dcat\Admin\Support;

final class ClassResolver
{
    /**
     * Normalize a class name coming from request payload.
     *
     * - Optionally converts underscore-separated names to namespaces.
     * - Rejects invalid characters / NUL byte / invalid identifiers.
     */
    public static function normalize(string $raw, bool $underscored = false): string
    {
        $raw = trim($raw);

        if ($raw === '' || strpos($raw, "\0") !== false) {
            throw new \InvalidArgumentException('Invalid class name.');
        }

        $class = $underscored ? str_replace('_', '\\', $raw) : $raw;
        $class = ltrim($class, '\\');

        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $class)) {
            throw new \InvalidArgumentException('Invalid class name.');
        }

        return $class;
    }
}

