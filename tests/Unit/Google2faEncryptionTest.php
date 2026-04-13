<?php

namespace Tests\Unit;

use Dcat\Admin\Models\Administrator;
use Illuminate\Container\Container;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

class Google2faEncryptionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $app = new Container();
        $key = random_bytes(32);
        $app->instance('encrypter', new Encrypter($key, 'AES-256-CBC'));
        $app->instance('config', new ConfigRepository([
            'admin' => [
                'database' => [
                    'connection' => null,
                    'users_table' => 'admin_users',
                ],
            ],
            'database' => [
                'default' => 'sqlite',
            ],
        ]));

        Container::setInstance($app);
        Facade::setFacadeApplication($app);
    }

    public function testGoogle2faSecretEncryptsOnSetAndDecryptsOnGet()
    {
        $user = new Administrator();
        $user->google2fa_secret = 'ABC123';

        $stored = $user->getAttributes()['google2fa_secret'] ?? null;

        $this->assertNotSame('ABC123', $stored);
        $this->assertSame('ABC123', $user->google2fa_secret);
    }
}
