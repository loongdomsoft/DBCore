<?php

declare(strict_types=1);

namespace DBCore\Plugin\Enums;

/**
 * 插件生命周期动作枚举
 *
 * 定义插件系统中所有合法的生命周期动作标识。
 * 用于日志记录、事件分发、权限检查、审计追踪等场景，
 * 避免在各处硬编码字符串常量。
 *
 * 生命周期标准流转顺序：
 *   register → boot → install → enable → (disable ↔ enable) → uninstall
 *
 * upgrade 可在 enable 状态下触发，执行完毕后插件保持 enabled 状态。
 */
enum PluginLifecycleAction: string
{
    /** 注册插件服务绑定（对应 ServiceProvider::register 阶段） */
    case Register = 'register';

    /** 引导插件资源（对应 ServiceProvider::boot 阶段） */
    case Boot = 'boot';

    /** 首次安装插件，执行数据迁移和默认配置写入 */
    case Install = 'install';

    /** 启用已安装插件，使其参与应用引导 */
    case Enable = 'enable';

    /** 禁用已启用插件，停止参与应用引导但保留数据 */
    case Disable = 'disable';

    /** 卸载插件，清理迁移数据和配置（不可逆操作） */
    case Uninstall = 'uninstall';

    /** 升级插件到新版本，执行增量迁移和配置更新 */
    case Upgrade = 'upgrade';

    /**
     * 返回动作的中文标签，适用于日志、审计、后台 UI 展示
     */
    public function label(): string
    {
        return match ($this) {
            self::Register  => '注册',
            self::Boot      => '引导',
            self::Install   => '安装',
            self::Enable    => '启用',
            self::Disable   => '禁用',
            self::Uninstall => '卸载',
            self::Upgrade   => '升级',
        };
    }

    /**
     * 判断该动作是否为破坏性（不可逆）操作
     *
     * 破坏性操作在执行前应要求二次确认，并记录审计日志。
     */
    public function isDestructive(): bool
    {
        return $this === self::Uninstall;
    }
}
