<?php

namespace Tests\Unit;

use Dcat\Admin\Support\ClassResolver;
use PHPUnit\Framework\TestCase;

class ClassResolverTest extends TestCase
{
    public function testNormalizeRejectsEmpty()
    {
        $this->expectException(\InvalidArgumentException::class);
        ClassResolver::normalize('');
    }

    public function testNormalizeRejectsNulByte()
    {
        $this->expectException(\InvalidArgumentException::class);
        ClassResolver::normalize("A\0B");
    }

    public function testNormalizeRejectsInvalidCharacters()
    {
        $this->expectException(\InvalidArgumentException::class);
        ClassResolver::normalize('Foo/Bar');
    }

    public function testNormalizeUnderscoredToNamespace()
    {
        $this->assertSame('Dcat\\Admin\\Foo', ClassResolver::normalize('Dcat_Admin_Foo', true));
    }

    public function testNormalizeKeepsBackslashes()
    {
        $this->assertSame('Dcat\\Admin\\Foo', ClassResolver::normalize('Dcat\\Admin\\Foo'));
    }
}

