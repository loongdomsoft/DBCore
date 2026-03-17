<?php

declare(strict_types=1);

namespace DBCore\Plugin\Enums;

/**
 * 插件状态枚举
 *
 * 描述插件在 DBCore 插件系统中的生命周期状态。
 * 状态流转方向：
 *   (未安装) → Installed → Enabled ↔ Disabled → Uninstalled
 *
 * 状态值与 core_plugins 表的 status 字段保持一致。
 */
enum PluginStatus: string
{
    /** 插件已安装但尚未启用 */
    case Installed = 'installed';

    /** 插件已启用并参与应用引导 */
    case Enabled = 'enabled';

    /** 插件已禁用，不参与应用引导但保留安装数据 */
    case Disabled = 'disabled';

    /** 插件已卸载，安装数据已清理 */
    case Uninstalled = 'uninstalled';

    /**
     * 判断插件是否处于活跃（可被加载）的状态
     */
    public function isActive(): bool
    {
        return $this === self::Enabled;
    }

    /**
     * 返回状态的中文标签，适用于后台 UI 展示
     */
    public function label(): string
    {
        return match ($this) {
            self::Installed   => '已安装',
            self::Enabled     => '已启用',
            self::Disabled    => '已禁用',
            self::Uninstalled => '已卸载',
        };
    }
}
