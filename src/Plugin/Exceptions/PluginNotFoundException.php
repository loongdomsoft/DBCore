<?php

declare(strict_types=1);

namespace DBCore\Plugin\Exceptions;

use RuntimeException;

/**
 * 插件未找到异常
 *
 * 当操作（启用、禁用、卸载、获取信息等）所目标插件
 * 在注册表中不存在时抛出本异常。
 *
 * 常见触发场景：
 * - 调用 PluginManager::enable() / disable() / uninstall() 时插件未注册
 * - 根据标识符查询插件清单时不存在
 *
 * 继承 RuntimeException，属于非受检异常。
 */
class PluginNotFoundException extends RuntimeException
{
    /**
     * 未找到的插件标识符
     */
    protected string $pluginIdentifier;

    /**
     * 构造插件未找到异常
     *
     * @param string          $identifier 未找到的插件标识符
     * @param \Throwable|null $previous   上一层异常
     */
    public function __construct(string $identifier, ?\Throwable $previous = null)
    {
        $this->pluginIdentifier = $identifier;

        parent::__construct(
            message:  "插件 [{$identifier}] 未找到，请确认已注册后再执行此操作。",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回未找到的插件标识符
     */
    public function getPluginIdentifier(): string
    {
        return $this->pluginIdentifier;
    }
}
