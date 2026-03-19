<?php

declare(strict_types=1);

namespace DBCore\Support\Contexts;

use DBCore\Support\Contracts\ContextInterface;

/**
 * 应用上下文值对象
 *
 * 承载宿主应用的基础上下文信息，包括应用名称、运行环境、
 * 调试开关及可扩展的额外字段。
 *
 * 设计原则：
 * - 轻量不可变（immutable）值对象，创建后不允许外部修改
 * - 不注入 Laravel Application 实例，不包含业务逻辑
 * - extra 字段用于透传扩展上下文，避免频繁修改构造签名
 */
class AppContext implements ContextInterface
{
    /**
     * 构造应用上下文实例
     *
     * @param string               $appName     应用名称
     * @param string               $environment 运行环境标识，如 production、local、testing
     * @param bool                 $debug       是否开启调试模式
     * @param array<string, mixed> $extra       可扩展的额外上下文字段
     */
    public function __construct(
        protected readonly string $appName,
        protected readonly string $environment = 'production',
        protected readonly bool   $debug = false,
        protected readonly array  $extra = [],
    ) {}

    /**
     * 返回应用名称
     */
    public function getAppName(): string
    {
        return $this->appName;
    }

    /**
     * 返回当前运行环境标识
     */
    public function getEnvironment(): string
    {
        return $this->environment;
    }

    /**
     * 判断当前是否处于调试模式
     */
    public function isDebug(): bool
    {
        return $this->debug;
    }

    /**
     * 返回额外上下文字段
     *
     * @return array<string, mixed>
     */
    public function getExtra(): array
    {
        return $this->extra;
    }

    /**
     * 判断当前是否运行在生产环境
     */
    public function isProduction(): bool
    {
        return $this->environment === 'production';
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
            'appName'     => $this->appName,
            'environment' => $this->environment,
            'debug'       => $this->debug,
            'extra'       => $this->extra,
        ];
    }
}
