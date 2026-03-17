<?php

declare(strict_types=1);

namespace DBCore\Admin\Exceptions;

use RuntimeException;

/**
 * Admin 模块初始化异常
 *
 * 当后台基础设施初始化过程中发生不可恢复的错误时抛出此异常。
 * 常见触发场景：
 * - AdminPanelRegistry 尝试重复注册同一面板或模块标识
 * - AdminManager 在 register() / boot() 阶段遇到配置缺失或依赖冲突
 * - 后台上下文构建失败（如必要参数为空）
 *
 * 使用说明：
 * - 此异常为运行时异常，调用方通常无需捕获，由框架统一处理并记录
 * - 若需区分具体错误类型，可根据消息内容判断，未来可按需派生子异常类
 */
class AdminInitializationException extends RuntimeException
{
    /**
     * 工厂方法：面板重复注册异常
     *
     * @param  string $panelId 发生冲突的面板标识符
     * @return static
     */
    public static function duplicatePanel(string $panelId): static
    {
        return new static("Admin 面板 [{$panelId}] 已注册，不允许重复注册。");
    }

    /**
     * 工厂方法：模块重复注册异常
     *
     * @param  string $moduleIdentifier 发生冲突的模块标识符
     * @return static
     */
    public static function duplicateModule(string $moduleIdentifier): static
    {
        return new static("Admin 模块 [{$moduleIdentifier}] 已注册，不允许重复注册。");
    }

    /**
     * 工厂方法：模块未找到异常
     *
     * @param  string $moduleIdentifier 未找到的模块标识符
     * @return static
     */
    public static function moduleNotFound(string $moduleIdentifier): static
    {
        return new static("Admin 模块 [{$moduleIdentifier}] 未注册或不存在。");
    }

    /**
     * 工厂方法：后台上下文构建失败异常
     *
     * @param  string $reason 失败原因说明
     * @return static
     */
    public static function contextBuildFailed(string $reason): static
    {
        return new static("Admin 上下文构建失败：{$reason}");
    }
}
