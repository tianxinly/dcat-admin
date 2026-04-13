<?php

namespace Tests\Unit;

use Dcat\Admin\Support\Zip;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class ZipSafetyTest extends TestCase
{
    public function testRejectsAbsolutePath()
    {
        $method = new ReflectionMethod(Zip::class, 'isSafeEntryName');
        $method->setAccessible(true);

        $this->assertFalse($method->invoke(null, '/etc/passwd'));
    }

    public function testRejectsParentTraversal()
    {
        $method = new ReflectionMethod(Zip::class, 'isSafeEntryName');
        $method->setAccessible(true);

        $this->assertFalse($method->invoke(null, '../evil.txt'));
        $this->assertFalse($method->invoke(null, 'a/../b.txt'));
    }

    public function testAcceptsNormalPath()
    {
        $method = new ReflectionMethod(Zip::class, 'isSafeEntryName');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke(null, 'a/b/c.txt'));
    }
}
