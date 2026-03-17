<?php

declare(strict_types=1);

namespace DBCore\Plugin\Exceptions;

use RuntimeException;

/**
 * 插件已存在异常
 *
 * 当尝试注册或安装一个在注册表中已存在相同标识符的插件时抛出本异常。
 *
 * 常见触发场景：
 * - 重复调用 PluginRegistry::register() 注册同一插件
 * - 插件安装时发现 core_plugins 表中已存在相同 identifier 记录
 *
 * 继承 RuntimeException，属于非受检异常。
 */
class PluginAlreadyExistsException extends RuntimeException
{
    /**
     * 已存在的插件标识符
     */
    protected string $pluginIdentifier;

    /**
     * 构造插件已存在异常
     *
     * @param string          $identifier 已存在的插件标识符
     * @param \Throwable|null $previous   上一层异常
     */
    public function __construct(string $identifier, ?\Throwable $previous = null)
    {
        $this->pluginIdentifier = $identifier;

        parent::__construct(
            message:  "插件 [{$identifier}] 已存在于注册表中，无法重复注册。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回已存在的插件标识符
     */
    public function getPluginIdentifier(): string
    {
        return $this->pluginIdentifier;
    }
}
