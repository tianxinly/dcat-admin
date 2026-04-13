# Extensions (Composer)

Dcat Admin Pro extensions follow Laravel's package conventions. Installation is Composer-first, and enablement is controlled by `config/admin.php`.

## Install

```bash
composer require vendor/package-name
```

If the package supports Laravel auto-discovery, its service provider will be loaded automatically. If not, register the provider following your Laravel version's standard provider registration mechanism.

For Dcat-integrated extensions, the provider should extend `Dcat\Admin\Extend\ServiceProvider`.

## Enable/Disable

Edit `config/admin.php`:

```php
'extension' => [
    [
        'name' => 'vendor/package-name',
        'enabled' => true,
    ],
],
```

Notes:
- Only extensions listed here are enabled.
- Set `enabled` to `false` to disable an extension.
- You can also use the short form: `'vendor/package-name' => true`.

## Migrations & Assets

If the extension ships migrations or assets, follow the extension's own documentation (typically `php artisan migrate` and `php artisan vendor:publish`).
