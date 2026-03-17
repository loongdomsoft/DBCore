<?php

declare(strict_types=1);

namespace DBCore\Plugin;

use DBCore\Plugin\Enums\PluginLifecycleAction;
use DBCore\Plugin\Enums\PluginStatus;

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
     * 执行插件的 install 生命周期动作
     *
     * 调用插件入口类的 install() 方法，完成数据库迁移及默认配置写入。
     * 此方法不校验状态机（install 发生在任何数据库状态记录之前），
     * 调用方（PluginManager 或 Installer）需自行确保调用时机合法。
     *
     * @param \DBCore\Contracts\PluginInterface $plugin 插件入口实例
     */
    public function executeInstall(\DBCore\Contracts\PluginInterface $plugin): void
    {
        // 安装阶段允许访问数据库基础设施，执行迁移与默认数据初始化
        $plugin->install();
    }

    /**
     * 执行插件的 uninstall 生命周期动作
     *
     * 调用插件入口类的 uninstall() 方法，清理安装时写入的数据与配置。
     * 此操作不可逆，调用方应在执行前完成必要的确认与审计记录。
     *
     * @param \DBCore\Contracts\PluginInterface $plugin 插件入口实例
     */
    public function executeUninstall(\DBCore\Contracts\PluginInterface $plugin): void
    {
        // 卸载阶段执行反向迁移，清理插件留下的所有持久化数据
        $plugin->uninstall();
    }

    /**
     * 执行插件的 upgrade 生命周期动作
     *
     * 调用插件入口类的 upgrade() 方法，执行跨版本增量迁移与配置更新。
     * 在 Enabled 状态下触发，执行完毕后插件保持 Enabled 状态。
     *
     * @param \DBCore\Contracts\PluginInterface $plugin      插件入口实例
     * @param string                            $fromVersion 升级前已安装的旧版本号
     */
    public function executeUpgrade(\DBCore\Contracts\PluginInterface $plugin, string $fromVersion): void
    {
        // 升级阶段传入旧版本号，允许插件做跨版本的条件判断与增量处理
        $plugin->upgrade($fromVersion);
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
