# 第 11 章：Audit 模块使用指南

---

## 11.1 定位

Audit 模块提供操作审计的写入、存储与查询。作为平台统一审计入口，记录「谁在何时对何对象执行了何操作」，服务于可追踪、可复核。

**职责边界**：记录操作审计，不记录业务事件流水；不负责 BI 报表、业务审计策略。不代替业务表。

---

## 11.2 审计记录 / 调试日志 / 业务流水的区别

| 类型 | 存储位置 | 目的 | 示例 |
|------|----------|------|------|
| 审计记录 | `core_audit_logs` | 操作留痕、追溯、复核 | 插件启用、设置变更、管理员登录 |
| 调试日志 | `storage/logs/*`、PSR Logger | 排查问题 | 异常堆栈、请求参数、性能耗时 |
| 业务流水 | 业务表 | 状态变更、对账、统计 | 订单状态变更、库存变动、支付流水 |

| 判断维度 | 审计记录 | 调试日志 | 业务流水 |
|----------|----------|----------|----------|
| 面向对象 | 操作者、操作对象 | 开发者 | 业务实体 |
| 参与业务计算 | 否 | 否 | 是 |
| 应放置位置 | Audit 模块 | PSR Logger | 业务表 |

**区分**：审计记录面向「操作」本身；业务流水面向「业务实体」状态变化。订单状态变更存业务表，管理员「审核通过」操作可记 Audit。

---

## 11.3 承载与不承载

| 承载 | 不承载 |
|------|--------|
| 平台生命周期操作（插件安装、启用、禁用、卸载、升级） | 订单状态变更、库存变动、支付流水 |
| 配置变更（设置更新、删除、重置） | 异常堆栈、请求参数、性能耗时 |
| 后台关键操作（登录、登出、创建、更新、删除） | 用户行为埋点、点击统计 |
| 宿主业务关键操作（退款审核、权限变更、敏感数据导出） | 所有操作无差别记录 |

**排除条件**（满足任一则不用 Audit）：参与业务计算、有状态流转、需对账统计 → 业务表；仅排查问题 → 调试日志。

---

## 11.4 宿主接入方式

### 11.4.1 依赖注入

通过 `AuditManagerInterface` 注入，调用 `recordAction()` 或 `record()`。

```php
use DBCore\Audit\Contracts\AuditManagerInterface;
use DBCore\Audit\Data\AuditRecordData;

$manager->recordAction(
    module:     'plugin',
    action:     'enabled',
    targetType: 'Plugin',
    targetId:   $plugin->getIdentifier(),
    operator:   ['id' => $userId, 'type' => 'user'],
    context:    ['ip_address' => $request->ip(), 'user_agent' => $request->userAgent()],
    metadata:   [],
);

// 或使用 AuditRecordData
$record = new AuditRecordData(
    module:     'order',
    action:     'refund_approved',
    targetType: 'Order',
    targetId:   $orderId,
    operator:   ['id' => $userId],
    context:    ['ip_address' => $request->ip()],
    metadata:   ['old_values' => [...], 'new_values' => [...]],
);
$manager->record($record);
```

### 11.4.2 监听事件

DBCore 模块（Plugin、Setting）在关键操作完成后派发事件，宿主监听并写入审计：

```php
use DBCore\Plugin\Events\PluginEnabled;

Event::listen(PluginEnabled::class, function (PluginEnabled $event) {
    $this->auditManager->recordAction(
        module:     'plugin',
        action:     'enabled',
        targetType: 'Plugin',
        targetId:   $event->getPlugin()->getIdentifier(),
        ...
    );
});
```

### 11.4.3 平台标准动作与查询

`AuditActionType` 枚举提供平台标准 action（如 `plugin.enabled`、`setting.updated`），宿主业务操作可直接传自由字符串。

`AuditManagerInterface::all(array $filters)` 支持按 `module`、`action`、`target_type`、`target_id`、`user_id` 过滤，为后台审计列表页提供数据。

---

## 11.5 审计信息设计原则

| 原则 | 说明 |
|------|------|
| action 格式 | `module.action`，如 `plugin.enabled`、`setting.updated` |
| 操作者 | operator 含 `id`、`type`；系统操作时可为空 |
| 目标对象 | targetType、targetId 标识被操作对象 |
| 上下文 | context 可含 `ip_address`、`user_agent`、`source` |
| 变更快照 | metadata 中 `old_values`、`new_values`，不含敏感字段 |

---

## 11.6 安全与合规

| 注意点 | 说明 |
|--------|------|
| 禁止记录敏感信息 | 密码、Token、密钥、完整银行卡号不得写入 context、metadata |
| 脱敏 | 调用方传入前脱敏，Audit 不负责脱敏 |
| 写入失败不中断业务 | AuditManager 降级处理，不抛异常影响主流程 |
| 访问控制 | 审计列表页受权限控制 |
| 保留周期 | 按合规要求配置归档或清理 |

---

## 11.7 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 记录关键操作 | 插件生命周期、设置变更、权限变更、退款审核等完成后调用 recordAction |
| action 命名 | `module.action` 格式 |
| 操作者 | operator 含 id、type；系统操作可为空 |
| 变更快照 | 需追溯时 metadata 提供 old_values、new_values（已脱敏） |
| 事件驱动 | 监听 DBCore 事件（如 PluginEnabled）在 Listener 中写入 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 记录所有操作 | 每次点击、每次查询都记 | 噪音大、存储膨胀 |
| 用 Audit 存业务流水 | 订单状态变更、库存变动记 Audit | 应存业务表 |
| 用 Audit 替代 Logger | 异常、调试信息记 Audit | 应用 PSR Logger |
| 不传 targetType/targetId | 无法按对象追溯 | 降低可追溯性 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 在 context、metadata 中记录密码、Token、密钥、完整银行卡号 | 敏感信息禁止写入 |
| 用 Audit 存储订单、支付、库存等业务流水 | 业务流水属于业务表 |
| 审计写入失败时抛异常中断主流程 | 应降级处理 |
| 无权限控制暴露审计列表 | 审计数据应受权限保护 |
