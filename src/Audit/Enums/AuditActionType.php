<?php

declare(strict_types=1);

namespace DBCore\Audit\Enums;

/**
 * 平台标准审计动作类型枚举
 *
 * 为 Plugin 生命周期、Setting 变更、Admin 后台关键操作提供标准化的
 * action 字符串常量，避免各模块在调用 AuditManager::recordAction() 时
 * 使用散乱的자由字符串，保证审计记录的一致性与可查询性。
 *
 * 命名约定："{模块标识}.{操作动词}"，例如 plugin.installed、setting.updated。
 *
 * 使用示例：
 *   $manager->recordAction(
 *       module:     AuditActionType::moduleOf(AuditActionType::PluginInstalled),
 *       action:     AuditActionType::actionOf(AuditActionType::PluginInstalled),
 *       targetType: 'Plugin',
 *       targetId:   $plugin->getIdentifier(),
 *   );
 *
 * 也可直接使用枚举值：
 *   $manager->recordAction(...AuditActionType::PluginInstalled->toRecordArgs('Plugin', $id));
 *
 * 扩展说明：
 * - 新增平台级操作时直接在本枚举追加 case
 * - 业务系统自定义操作无需写入此枚举，直接传自由字符串给 recordAction() 即可
 */
enum AuditActionType: string
{
    // -----------------------------------------------------------------------
    // Plugin 生命周期
    // -----------------------------------------------------------------------

    /** 插件安装 */
    case PluginInstalled = 'plugin.installed';

    /** 插件卸载 */
    case PluginUninstalled = 'plugin.uninstalled';

    /** 插件启用 */
    case PluginEnabled = 'plugin.enabled';

    /** 插件禁用 */
    case PluginDisabled = 'plugin.disabled';

    /** 插件升级 */
    case PluginUpgraded = 'plugin.upgraded';

    // -----------------------------------------------------------------------
    // Setting 设置变更
    // -----------------------------------------------------------------------

    /** 设置键值写入/更新 */
    case SettingUpdated = 'setting.updated';

    /** 设置键值删除 */
    case SettingDeleted = 'setting.deleted';

    /** 设置批量重置 */
    case SettingReset = 'setting.reset';

    // -----------------------------------------------------------------------
    // Admin 后台基础操作
    // -----------------------------------------------------------------------

    /** 管理员登录 */
    case AdminLogin = 'admin.login';

    /** 管理员登出 */
    case AdminLogout = 'admin.logout';

    /** 管理员创建记录（通用） */
    case AdminCreated = 'admin.created';

    /** 管理员更新记录（通用） */
    case AdminUpdated = 'admin.updated';

    /** 管理员删除记录（通用） */
    case AdminDeleted = 'admin.deleted';

    // -----------------------------------------------------------------------
    // 辅助方法
    // -----------------------------------------------------------------------

    /**
     * 从枚举值中提取模块标识（'.' 前的部分）
     *
     * 例如 PluginInstalled → 'plugin'
     */
    public function module(): string
    {
        return explode('.', $this->value, 2)[0];
    }

    /**
     * 从枚举值中提取操作标识（'.' 后的部分）
     *
     * 例如 PluginInstalled → 'installed'
     */
    public function action(): string
    {
        return explode('.', $this->value, 2)[1] ?? $this->value;
    }

    /**
     * 将枚举配合目标信息展开为 recordAction() 命名参数数组
     *
     * 返回数组可直接通过 spread 运算符传入，减少重复代码：
     *   $manager->recordAction(...$type->toRecordArgs('Plugin', $id, $operator));
     *
     * @param  string|null          $targetType 被操作对象类型
     * @param  string|int|null      $targetId   被操作对象 ID
     * @param  array<string, mixed> $operator   操作者信息
     * @param  array<string, mixed> $context    操作上下文
     * @param  array<string, mixed> $metadata   附加元数据
     * @return array<string, mixed>
     */
    public function toRecordArgs(
        ?string $targetType = null,
        string|int|null $targetId = null,
        array $operator = [],
        array $context = [],
        array $metadata = [],
    ): array {
        return [
            'module'     => $this->module(),
            'action'     => $this->action(),
            'targetType' => $targetType,
            'targetId'   => $targetId,
            'operator'   => $operator,
            'context'    => $context,
            'metadata'   => $metadata,
        ];
    }
}
