<?php

declare(strict_types=1);

namespace DBCore\Support\Contexts;

use DBCore\Support\Contracts\ContextInterface;

/**
 * 应用上下文值对象
 *
 * 承载当前应用实例的基础上下文信息，包括应用名称、运行环境、
 * 调试开关等只读元数据。
 *
 * AppContext 是一个不可变（immutable）值对象，创建后不允许外部修改其状态。
 * 实例通常由 SupportManager 在应用引导阶段构建并注入 IoC 容器。
 *
 * 设计原则：
 * - 只封装与应用自身相关的基础上下文，不承载业务域信息
 * - 保持只读，所有属性通过构造函数一次性注入
 */
class AppContext implements ContextInterface
{
    /**
     * 构造应用上下文实例
     *
     * @param string $name    应用名称，对应 config('app.name')
     * @param string $env     运行环境标识，如 production、local、testing
     * @param bool   $debug   是否开启调试模式
     * @param string $locale  当前应用语言区域，如 zh_CN、en
     * @param string $version DBCore 当前版本号
     */
    public function __construct(
        protected readonly string $name,
        protected readonly string $env,
        protected readonly bool   $debug,
        protected readonly string $locale,
        protected readonly string $version,
    ) {}

    /**
     * 从 Laravel 应用容器中读取配置，构建 AppContext 实例
     *
     * 这是推荐的工厂方法，避免调用方手动读取各项配置值。
     *
     * @param  \Illuminate\Contracts\Foundation\Application $app
     * @return static
     */
    public static function fromApp(\Illuminate\Contracts\Foundation\Application $app): static
    {
        return new static(
            name:    (string) $app['config']->get('app.name', 'DBCore'),
            env:     (string) $app->environment(),
            debug:   (bool)   $app['config']->get('app.debug', false),
            locale:  (string) $app->getLocale(),
            version: (string) $app['config']->get('dbcore.version', '1.0.0'),
        );
    }

    /**
     * 返回应用名称
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * 返回当前运行环境标识
     */
    public function env(): string
    {
        return $this->env;
    }

    /**
     * 判断当前是否处于调试模式
     */
    public function isDebug(): bool
    {
        return $this->debug;
    }

    /**
     * 判断当前是否运行在生产环境
     */
    public function isProduction(): bool
    {
        return $this->env === 'production';
    }

    /**
     * 判断当前是否运行在本地开发环境
     */
    public function isLocal(): bool
    {
        return $this->env === 'local';
    }

    /**
     * 判断当前是否运行在测试环境
     */
    public function isTesting(): bool
    {
        return $this->env === 'testing';
    }

    /**
     * 返回当前应用语言区域
     */
    public function locale(): string
    {
        return $this->locale;
    }

    /**
     * 返回 DBCore 当前版本号
     */
    public function version(): string
    {
        return $this->version;
    }

    /**
     * 以数组形式返回上下文快照，适用于日志记录或调试输出
     *
     * 注意：不要在日志中输出敏感配置信息，本方法仅包含安全的元数据。
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name'    => $this->name,
            'env'     => $this->env,
            'debug'   => $this->debug,
            'locale'  => $this->locale,
            'version' => $this->version,
        ];
    }
}
