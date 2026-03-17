<?php

declare(strict_types=1);

namespace DBCore\Plugin;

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
            self::Register   => '注册',
            self::Boot       => '引导',
            self::Install    => '安装',
            self::Enable     => '启用',
            self::Disable    => '禁用',
            self::Uninstall  => '卸载',
            self::Upgrade    => '升级',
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


/**
 * 插件生命周期管理器
 *
 * 封装插件生命周期各阶段的执行协调逻辑，作为 PluginManager
 * 执行具体生命周期动作的内部委托对象。
 *
 * 职责边界：
 * - 根据当前插件状态校验动作是否合法（状态机守卫）
 * - 调用插件入口类（PluginInterface）对应方法
 * - 触发生命周期前后的 Hook（未来可接入事件系统）
 * - 更新插件状态并写回 PluginRegistry
 *
 * 当前为第一阶段最小骨架，复杂协调逻辑随后续迭代补充。
 */
class PluginLifecycle
{
    /**
     * 合法的状态流转规则表
     *
     * 格式：[当前状态 => [允许执行的动作列表]]
     * 用于在执行动作前校验状态机合法性，防止无效转换。
     *
     * @var array<string, list<PluginLifecycleAction>>
     */
    protected array $transitions = [
        PluginStatus::Installed->value  => [
            PluginLifecycleAction::Enable,
            PluginLifecycleAction::Uninstall,
        ],
        PluginStatus::Enabled->value    => [
            PluginLifecycleAction::Disable,
            PluginLifecycleAction::Upgrade,
            PluginLifecycleAction::Boot,
        ],
        PluginStatus::Disabled->value   => [
            PluginLifecycleAction::Enable,
            PluginLifecycleAction::Uninstall,
        ],
        PluginStatus::Uninstalled->value => [
            // 已卸载状态不允许任何进一步操作，需重新走完整安装流程
        ],
    ];

    /**
     * 校验在当前插件状态下，指定动作是否被允许执行
     *
     * 返回 true 表示合法，false 表示非法状态流转。
     */
    public function canTransition(PluginStatus $currentStatus, PluginLifecycleAction $action): bool
    {
        $allowed = $this->transitions[$currentStatus->value] ?? [];

        return in_array($action, $allowed, strict: true);
    }

    /**
     * 执行插件的 register 生命周期动作
     *
     * 调用插件入口类的 register() 方法，完成 IoC 服务绑定。
     * 此动作不涉及状态变更，不写入数据库，仅在内存中执行。
     *
     * @param \DBCore\Contracts\PluginInterface $plugin 插件入口实例
     */
    public function executeRegister(\DBCore\Contracts\PluginInterface $plugin): void
    {
        // register 阶段只做 IoC 绑定，不允许触碰数据库或文件系统
        $plugin->register();
    }

    /**
     * 执行插件的 boot 生命周期动作
     *
     * 调用插件入口类的 boot() 方法，注册路由、菜单、权限点等扩展点。
     * 只有 Enabled 状态的插件才应进入 boot 阶段。
     *
     * @param \DBCore\Contracts\PluginInterface $plugin 插件入口实例
     */
    public function executeBoot(\DBCore\Contracts\PluginInterface $plugin): void
    {
        // boot 阶段可安全访问所有已初始化的基础设施
        $plugin->boot();
    }

    /**
     * 返回指定状态下允许执行的所有动作列表
     *
     * 适用于后台 UI 渲染操作按钮时的权限过滤。
     *
     * @return list<PluginLifecycleAction>
     */
    public function allowedActions(PluginStatus $status): array
    {
        return $this->transitions[$status->value] ?? [];
    }
}
