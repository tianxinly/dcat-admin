<?php

namespace Tests\Unit;

use Dcat\Admin\Support\Setting;
use PHPUnit\Framework\TestCase;

class SettingAddTest extends TestCase
{
    public function testAddAppendsWhenKeyIsNull()
    {
        $setting = new Setting(['k' => json_encode(['a'])]);

        $setting->add('k', 'b');

        $this->assertSame(['a', 'b'], $setting->getArray('k'));
    }

    public function testAddSetsWhenKeyIsProvided()
    {
        $setting = new Setting(['k' => json_encode(['a' => 1])]);

        $setting->add('k', 2, 'b');

        $this->assertSame(['a' => 1, 'b' => 2], $setting->getArray('k'));
    }
}

