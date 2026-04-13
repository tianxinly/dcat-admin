<?php

namespace Dcat\Admin\Extend;

use Dcat\Admin\Admin;
use Dcat\Admin\Exception\RuntimeException;
use Dcat\Admin\Support\Composer;
use Dcat\Admin\Support\Helper;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use Illuminate\Support\Arr;

class Manager
{
    use Note;

    /**
     * @var Container
     */
    protected $app;

    /**
     * @var ServiceProvider[]|Collection
     */
    protected $extensions;

    /**
     * @var array
     */
    protected $enabledMap = [];

    /**
     * @var bool
     */
    protected $configLoaded = false;

    public function __construct(Container $app)
    {
        $this->app = $app;

        $this->extensions = new Collection();
    }

    /**
     * 注册扩展.
     *
     * @return void
     */
    public function register()
    {
        $this->load();
    }

    /**
     * 初始化扩展.
     */
    public function boot()
    {
        // Extensions are booted by Laravel's service provider lifecycle.
    }

    /**
     * 判断扩展是否启用.
     *
     * @param  string|null  $name
     * @return bool
     */
    public function enabled(?string $name)
    {
        $this->load();

        $name = $this->getName($name);

        return (bool) ($this->enabledMap[$name] ?? false);
    }

    /**
     * 启用或禁用扩展.
     *
     * @param  string|null  $name
     * @param  bool  $enable
     * @return void
     */
    public function enable(?string $name, bool $enable = true)
    {
        $name = $this->getName($name);

        $state = $enable ? 'enabled' : 'disabled';

        throw new RuntimeException(sprintf(
            'Extension "%s" %s state is configuration-driven. Update admin.extension config.',
            $name,
            $state
        ));
    }

    /**
     * 加载扩展，注册自动加载规则.
     *
     * @return $this
     */
    public function load()
    {
        if ($this->configLoaded) {
            return $this;
        }

        $this->configLoaded = true;
        $this->enabledMap = $this->getConfiguredEnabledMap();

        return $this;
    }

    /**
     * 获取配置中的扩展列表.
     *
     * @return array
     */
    protected function getConfiguredEnabledMap(): array
    {
        $configured = (array) config('admin.extension', []);
        $map = [];

        foreach ($configured as $key => $value) {
            if (is_string($value)) {
                $name = is_string($key) ? $key : $value;
                $map[$this->formatName($name)] = true;
                continue;
            }

            if (is_bool($value) && is_string($key)) {
                $map[$this->formatName($key)] = $value;
                continue;
            }

            if (! is_array($value)) {
                continue;
            }

            $name = Arr::get($value, 'name') ?: (is_string($key) ? $key : null);
            if (! $name) {
                continue;
            }

            $enabled = Arr::get($value, 'enabled', true);
            $map[$this->formatName($name)] = (bool) $enabled;
        }

        return $map;
    }

    /**
     * 获取扩展路径.
     *
     * @param  string|ServiceProvider  $name
     * @param  string|null  $path
     * @return string|void
     *
     * @throws \ReflectionException
     */
    public function path($name, $path = null)
    {
        if (! $extension = $this->get($name)) {
            return;
        }

        return $extension->path($path);
    }

    /**
     * 获取扩展对象.
     *
     * @param  string|ServiceProvider  $name
     * @return ServiceProvider|null
     */
    public function get($name)
    {
        if ($name instanceof ServiceProvider) {
            return $name;
        }

        return $this->extensions->get($this->formatName($name));
    }

    /**
     * 判断插件是否存在.
     *
     * @param  string  $name
     * @return bool
     */
    public function has($name)
    {
        return $this->extensions->has($this->formatName($name));
    }

    /**
     * @param  string  $name
     * @return mixed
     */
    protected function formatName($name)
    {
        if (! is_string($name)) {
            return $name;
        }

        return str_replace('/', '.', $name);
    }

    /**
     * 获取所有扩展.
     *
     * @return ServiceProvider[]|Collection
     */
    public function all()
    {
        return $this->extensions;
    }

    /**
     * 获取已启用的扩展.
     *
     * @return ServiceProvider[]|Collection
     */
    public function available()
    {
        return $this->all()->filter->enabled();
    }


    /**
     * 添加扩展.
     *
     * @param  \Dcat\Admin\Extend\ServiceProvider  $serviceProvider
     */
    public function addExtension(ServiceProvider $serviceProvider)
    {
        if (! $serviceProvider->getName()) {
            $json = dirname(dirname(Helper::guessClassFileName($serviceProvider))).'/composer.json';

            if (! is_file($json)) {
                throw new RuntimeException(sprintf('Error extension "%s"', get_class($serviceProvider)));
            }

            $serviceProvider->withComposerProperty(Composer::parse($json));
        }

        $this->extensions->put($serviceProvider->getName(), $serviceProvider);

        $this->app->instance($abstract = get_class($serviceProvider), $serviceProvider);
        $this->app->alias($abstract, $serviceProvider->getName());
    }

    /**
     * 获取扩展名称.
     *
     * @param $extension
     * @return string
     */
    public function getName($extension)
    {
        if ($extension instanceof ServiceProvider) {
            return $extension->getName();
        }

        return $this->formatName($extension);
    }


    /**
     * 获取配置.
     *
     * @return Collection
     */
    public function settings()
    {
        return new Collection();
    }

    /**
     * 上报异常.
     *
     * @param  \Throwable  $e
     */
    protected function reportException(\Throwable $e)
    {
        Admin::reportException($e);
    }

}
