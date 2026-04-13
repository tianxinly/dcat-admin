<?php

namespace Tests\Unit;

use Dcat\Admin\Grid\Model as GridModel;
use Dcat\Admin\Repositories\EloquentRepository;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class SortNormalizationTest extends TestCase
{
    public function testNormalizeAcceptsAllowedColumnAndType()
    {
        $repo = new class extends EloquentRepository {
            protected $eloquentClass = DummyModel::class;

            public function callNormalize($model, $column, $type, $cast)
            {
                return $this->normalizeRequestSort($model, $column, $type, $cast);
            }
        };

        $model = $this->makeGridModelWithColumns(['name' => true, 'email' => true]);

        $result = $repo->callNormalize($model, 'name', 'asc', null);

        $this->assertSame(['name', 'asc', null], $result);
    }

    public function testNormalizeRejectsUnsafeColumn()
    {
        $repo = new class extends EloquentRepository {
            protected $eloquentClass = DummyModel::class;

            public function callNormalize($model, $column, $type, $cast)
            {
                return $this->normalizeRequestSort($model, $column, $type, $cast);
            }
        };

        $model = $this->makeGridModelWithColumns(['name' => true]);

        $result = $repo->callNormalize($model, 'name;drop', 'asc', null);

        $this->assertNull($result);
    }

    public function testNormalizeRejectsUnknownColumn()
    {
        $repo = new class extends EloquentRepository {
            protected $eloquentClass = DummyModel::class;

            public function callNormalize($model, $column, $type, $cast)
            {
                return $this->normalizeRequestSort($model, $column, $type, $cast);
            }
        };

        $model = $this->makeGridModelWithColumns(['name' => true]);

        $result = $repo->callNormalize($model, 'unknown', 'asc', null);

        $this->assertNull($result);
    }

    public function testNormalizeAcceptsFallbackPrimaryKey()
    {
        $repo = new class extends EloquentRepository {
            protected $eloquentClass = DummyModel::class;

            public function callNormalize($model, $column, $type, $cast)
            {
                return $this->normalizeRequestSort($model, $column, $type, $cast);
            }
        };

        $model = $this->makeGridModelWithColumns(['name' => true]);

        $result = $repo->callNormalize($model, 'id', 'desc', null);

        $this->assertSame(['id', 'desc', null], $result);
    }

    public function testNormalizeRejectsInvalidCast()
    {
        $repo = new class extends EloquentRepository {
            protected $eloquentClass = DummyModel::class;

            public function callNormalize($model, $column, $type, $cast)
            {
                return $this->normalizeRequestSort($model, $column, $type, $cast);
            }
        };

        $model = $this->makeGridModelWithColumns(['name' => true]);

        $result = $repo->callNormalize($model, 'name', 'asc', 'sleep');

        $this->assertNull($result);
    }

    private function makeGridModelWithColumns(array $columns): GridModel
    {
        $model = new GridModel(new Request());

        $gridStub = new class(new Collection($columns)) {
            private Collection $columns;

            public function __construct(Collection $columns)
            {
                $this->columns = $columns;
            }

            public function columns(): Collection
            {
                return $this->columns;
            }
        };

        $property = new ReflectionProperty(GridModel::class, 'grid');
        $property->setAccessible(true);
        $property->setValue($model, $gridStub);

        return $model;
    }
}

class DummyModel extends EloquentModel
{
}
