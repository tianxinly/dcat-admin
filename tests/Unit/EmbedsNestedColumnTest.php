<?php

namespace Tests\Unit;

use Dcat\Admin\Form\Field\Embeds;
use Illuminate\Container\Container;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class EmbedsNestedColumnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container();
        Container::setInstance($container);

        $container->instance('admin.context', new Collection());

        $container->instance('admin.asset', new class {
            public $fonts;

            public function require($name, array $params = [])
            {
            }

            public function css($css)
            {
            }

            public function js($js)
            {
            }
        });
    }

    public function testNestedEmbedsUsesErrorKeyAsRootColumn()
    {
        $embeds = new Embeds('道具', [
            '道具',
            function ($form) {
                $form->text('导弹', '导弹');
            },
        ]);

        $embeds->setErrorKey('configs.道具');

        $fields = $embeds->fields();
        $field = $fields->first();

        $this->assertNotNull($field);
        $this->assertSame('configs[道具][导弹]', $field->getElementName());
        $this->assertSame('configs.道具.导弹', $field->getErrorKey());
    }
}
