<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AdminTranslationKeysTest extends TestCase
{
    public function test_admin_translation_keys_are_consistent_across_locales(): void
    {
        $base = realpath(__DIR__.'/../..');
        $this->assertNotFalse($base);

        $locales = ['en', 'zh_CN', 'zh_TW'];

        $all = [];
        foreach ($locales as $locale) {
            $path = $base."/resources/lang/{$locale}/admin.php";
            $this->assertFileExists($path);

            /** @var array $data */
            $data = require $path;
            $this->assertIsArray($data);

            $all[$locale] = $this->flattenKeys($data);
        }

        // Treat English as the baseline. Other locales may include additional keys,
        // but they must at least include the keys used by the baseline file.
        $baseline = $all['en'];

        foreach ($locales as $locale) {
            if ($locale === 'en') {
                continue;
            }

            $missing = array_values(array_diff($baseline, $all[$locale]));
            $this->assertSame(
                [],
                $missing,
                "Missing admin translation keys in locale [{$locale}]: ".implode(', ', array_slice($missing, 0, 20))
            );
        }
    }

    public function test_all_admin_translation_keys_used_in_code_exist_in_locales(): void
    {
        $base = realpath(__DIR__.'/../..');
        $this->assertNotFalse($base);

        $locales = ['en', 'zh_CN', 'zh_TW'];

        $flat = [];
        foreach ($locales as $locale) {
            /** @var array $data */
            $data = require $base."/resources/lang/{$locale}/admin.php";
            $flat[$locale] = $this->flattenKeys($data);
        }

        $used = $this->scanAdminTranslationKeys([
            $base.'/src',
            $base.'/resources/views',
        ]);

        foreach ($locales as $locale) {
            $missing = array_values(array_diff($used, $flat[$locale]));

            $this->assertSame(
                [],
                $missing,
                "Missing admin translation keys in locale [{$locale}]: ".implode(', ', array_slice($missing, 0, 30))
            );
        }
    }

    private function flattenKeys(array $data, string $prefix = ''): array
    {
        $keys = [];

        foreach ($data as $key => $value) {
            if (! is_string($key)) {
                continue;
            }

            $path = $prefix === '' ? $key : ($prefix.'.'.$key);
            $keys[] = $path;

            if (is_array($value)) {
                $keys = array_merge($keys, $this->flattenKeys($value, $path));
            }
        }

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    private function scanAdminTranslationKeys(array $roots): array
    {
        $keys = [];

        $patterns = [
            // trans('admin.foo.bar')
            '/\\btrans\\(\\s*[\'"]admin\\.([A-Za-z0-9_\\.\\-]+)[\'"]\\s*\\)/',
            // __('admin.foo.bar')
            '/\\b__\\(\\s*[\'"]admin\\.([A-Za-z0-9_\\.\\-]+)[\'"]\\s*[\\),]/',
            // @lang('admin.foo.bar')
            '/@lang\\(\\s*[\'"]admin\\.([A-Za-z0-9_\\.\\-]+)[\'"]\\s*\\)/',
        ];

        foreach ($roots as $root) {
            if (! is_dir($root)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                /** @var \SplFileInfo $file */
                $path = $file->getPathname();
                if (! preg_match('/\\.(php|blade\\.php)$/', $path)) {
                    continue;
                }

                $contents = @file_get_contents($path);
                if ($contents === false || $contents === '') {
                    continue;
                }

                foreach ($patterns as $pattern) {
                    if (! preg_match_all($pattern, $contents, $m)) {
                        continue;
                    }

                    foreach ($m[1] as $k) {
                        if (is_string($k) && $k !== '') {
                            $keys[] = $k;
                        }
                    }
                }
            }
        }

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }
}
