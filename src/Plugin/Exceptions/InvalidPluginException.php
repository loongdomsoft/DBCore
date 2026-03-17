<?php

declare(strict_types=1);

namespace DBCore\Plugin\Exceptions;

use RuntimeException;

/**
 * 无效插件异常
 *
 * 当插件入口类不符合 PluginInterface 契约、元数据缺失必填字段，
 * 或插件包结构不合规时抛出本异常。
 *
 * 常见触发场景：
 * - 插件入口类未实现 PluginInterface
 * - PluginManifest 的 identifier 或 version 为空
 * - 插件目录缺少必要的 manifest.json / composer.json
 *
 * 继承 RuntimeException，属于非受检异常，
 * 框架可统一捕获并以 500 响应返回给管理后台。
 */
class InvalidPluginException extends RuntimeException
{
    /**
     * 关联的插件标识符（若已解析到）
     */
    protected string $pluginIdentifier;

    /**
     * 构造无效插件异常
     *
     * @param string          $identifier 插件标识符，为空时传入空字符串
     * @param string          $reason     异常原因描述
     * @param \Throwable|null $previous   上一层异常，用于异常链追踪
     */
    public function __construct(string $identifier, string $reason, ?\Throwable $previous = null)
    {
        $this->pluginIdentifier = $identifier;

        $prefix = $identifier !== '' ? "插件 [{$identifier}]" : '插件';

        parent::__construct(
            message:  "{$prefix} 无效：{$reason}",
            code:     0,
            previous: $previous,
        );
    }

    /**
     * 返回触发本异常的插件标识符
     */
    public function getPluginIdentifier(): string
    {
        return $this->pluginIdentifier;
    }
}
