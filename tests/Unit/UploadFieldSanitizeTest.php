<?php

namespace Tests\Unit;

use Dcat\Admin\Form\Field\UploadField;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class UploadFieldSanitizeTest extends TestCase
{
    public function testSanitizeFileNameStripsPathTraversal()
    {
        $stub = new UploadFieldStub();
        $method = new ReflectionMethod($stub, 'sanitizeFileName');
        $method->setAccessible(true);

        $name = $method->invoke($stub, '../evil/../../file.txt');

        $this->assertSame('file.txt', $name);
    }

    public function testSanitizeFileNameRemovesNullBytes()
    {
        $stub = new UploadFieldStub();
        $method = new ReflectionMethod($stub, 'sanitizeFileName');
        $method->setAccessible(true);

        $name = $method->invoke($stub, "a\0b\r\n.txt");

        $this->assertSame('ab.txt', $name);
    }

    public function testSanitizeExtensionKeepsAlnumOnly()
    {
        $stub = new UploadFieldStub();
        $method = new ReflectionMethod($stub, 'sanitizeExtension');
        $method->setAccessible(true);

        $ext = $method->invoke($stub, 'p@hp..');

        $this->assertSame('php', $ext);
    }
}

class UploadFieldStub
{
    use UploadField;

    public function defaultDirectory()
    {
        return 'tmp';
    }
}
