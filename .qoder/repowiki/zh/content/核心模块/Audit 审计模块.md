# Audit 审计模块

<cite>
**本文引用的文件**
- [AuditManager.php](file://src/Audit/Managers/AuditManager.php)
- [DatabaseAuditRepository.php](file://src/Audit/Repositories/DatabaseAuditRepository.php)
- [DatabaseAuditLogger.php](file://src/Audit/Loggers/DatabaseAuditLogger.php)
- [AuditRecordData.php](file://src/Audit/Data/AuditRecordData.php)
- [AuditActionType.php](file://src/Audit/Enums/AuditActionType.php)
- [AuditManagerInterface.php](file://src/Audit/Contracts/AuditManagerInterface.php)
- [AuditRepositoryInterface.php](file://src/Audit/Contracts/AuditRepositoryInterface.php)
- [AuditLoggerInterface.php](file://src/Contracts/AuditLoggerInterface.php)
- [AuditLog.php](file://src/Audit/Models/AuditLog.php)
- [2026_03_17_000003_create_core_audit_logs_table.php](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php)
- [AuditManagerRecordTest.php](file://tests/Feature/Audit/AuditManagerRecordTest.php)
- [AuditManagerListTest.php](file://tests/Feature/Audit/AuditManagerListTest.php)
- [AuditRecordDataTest.php](file://tests/Unit/Audit/Data/AuditRecordDataTest.php)
- [AuditActionTypeTest.php](file://tests/Unit/Audit/Enums/AuditActionTypeTest.php)
- [DBCore-Developer-Guide-11-Audit-Module.md](file://docs/DBCore-Developer-Guide-11-Audit-Module.md)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能考量](#性能考量)
8. [故障排查指南](#故障排查指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本章节概述 DBCore 审计模块的目标与范围：提供统一的操作审计写入、存储与查询能力，记录“谁在何时对何对象执行了何操作”，服务于可追踪、可复核。模块明确职责边界：仅承载平台关键操作审计，不替代业务流水与调试日志。

- 审计记录存储于 core_audit_logs 表，面向操作而非业务实体状态变化。
- 审计模块不负责复杂报表与业务审计策略，查询能力最小可用即可满足后台审计列表页需求。
- 审计写入失败应降级处理，不中断主流程。

章节来源
- [DBCore-Developer-Guide-11-Audit-Module.md:1-156](file://docs/DBCore-Developer-Guide-11-Audit-Module.md#L1-L156)

## 项目结构
审计模块位于 src/Audit 下，按职责划分为管理器、仓储、日志记录器、数据对象、枚举、契约与模型；配套迁移文件定义表结构；测试覆盖记录写入、列表查询、数据对象与枚举行为。

```mermaid
graph TB
subgraph "审计模块(src/Audit)"
Mgr["AuditManager<br/>管理器"]
Repo["DatabaseAuditRepository<br/>仓储"]
Logr["DatabaseAuditLogger<br/>日志记录器"]
DTO["AuditRecordData<br/>数据对象"]
Enum["AuditActionType<br/>动作枚举"]
CRepo["AuditRepositoryInterface<br/>仓储契约"]
CMgr["AuditManagerInterface<br/>管理器契约"]
CLog["AuditLoggerInterface<br/>日志契约"]
Model["AuditLog<br/>Eloquent 模型"]
end
subgraph "数据库"
Tbl["core_audit_logs 表<br/>迁移: create_core_audit_logs_table"]
end
Mgr --> CRepo
Repo --> Model
Logr --> Model
Mgr --> DTO
Enum --> Mgr
CMgr --> Mgr
CRepo --> Repo
CLog --> Logr
Model --- Tbl
```

图表来源
- [AuditManager.php:1-81](file://src/Audit/Managers/AuditManager.php#L1-L81)
- [DatabaseAuditRepository.php:1-140](file://src/Audit/Repositories/DatabaseAuditRepository.php#L1-L140)
- [DatabaseAuditLogger.php:1-111](file://src/Audit/Loggers/DatabaseAuditLogger.php#L1-L111)
- [AuditRecordData.php:1-146](file://src/Audit/Data/AuditRecordData.php#L1-L146)
- [AuditActionType.php:1-139](file://src/Audit/Enums/AuditActionType.php#L1-L139)
- [AuditLog.php:1-72](file://src/Audit/Models/AuditLog.php#L1-L72)
- [2026_03_17_000003_create_core_audit_logs_table.php:1-55](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php#L1-L55)

章节来源
- [AuditManager.php:1-81](file://src/Audit/Managers/AuditManager.php#L1-L81)
- [DatabaseAuditRepository.php:1-140](file://src/Audit/Repositories/DatabaseAuditRepository.php#L1-L140)
- [DatabaseAuditLogger.php:1-111](file://src/Audit/Loggers/DatabaseAuditLogger.php#L1-L111)
- [AuditRecordData.php:1-146](file://src/Audit/Data/AuditRecordData.php#L1-L146)
- [AuditActionType.php:1-139](file://src/Audit/Enums/AuditActionType.php#L1-L139)
- [AuditLog.php:1-72](file://src/Audit/Models/AuditLog.php#L1-L72)
- [2026_03_17_000003_create_core_audit_logs_table.php:1-55](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php#L1-L55)

## 核心组件
- 审计管理器：统一写入入口，负责将平台动作整理为 AuditRecordData 并写入仓储；提供 record 与 recordAction 便捷方法；提供 all 查询列表。
- 数据库审计仓储：将 AuditRecordData 映射到 core_audit_logs 表字段，支持基本过滤与排序。
- 数据库审计日志记录器：实现 AuditLoggerInterface，将审计上下文映射到模型字段并写入数据库，异常统一包装为领域异常。
- 审计记录数据对象：平台统一的轻量数据载体，包含模块、动作、目标对象、操作者、上下文、元数据与发生时间。
- 审计动作类型枚举：提供平台标准动作常量，便于模块间一致化与可查询性。
- 契约与模型：定义仓储与日志写入的标准接口，模型映射表结构并声明字段类型转换。

章节来源
- [AuditManager.php:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [DatabaseAuditRepository.php:25-139](file://src/Audit/Repositories/DatabaseAuditRepository.php#L25-L139)
- [DatabaseAuditLogger.php:33-111](file://src/Audit/Loggers/DatabaseAuditLogger.php#L33-L111)
- [AuditRecordData.php:23-146](file://src/Audit/Data/AuditRecordData.php#L23-L146)
- [AuditActionType.php:31-139](file://src/Audit/Enums/AuditActionType.php#L31-L139)
- [AuditManagerInterface.php:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
- [AuditRepositoryInterface.php:15-33](file://src/Audit/Contracts/AuditRepositoryInterface.php#L15-L33)
- [AuditLoggerInterface.php:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)
- [AuditLog.php:32-72](file://src/Audit/Models/AuditLog.php#L32-L72)

## 架构总览
审计模块遵循分层与契约分离的设计：管理器依赖仓储契约进行持久化；日志记录器实现日志契约，面向外部模块提供统一写入能力；仓储实现基于 Eloquent 模型访问数据库；表结构由迁移文件定义并建立常用索引。

```mermaid
graph TB
Client["调用方(模块/事件监听)"] --> IF_M["AuditManagerInterface"]
IF_M --> IMPL_M["AuditManager"]
IMPL_M --> IF_R["AuditRepositoryInterface"]
IMPL_M --> DTO["AuditRecordData"]
subgraph "存储层"
IF_L["AuditLoggerInterface"] --> IMPL_L["DatabaseAuditLogger"]
IMPL_L --> Model["AuditLog(Eloquent)"]
Model --- T["core_audit_logs 表"]
end
IF_R --> IMPL_R["DatabaseAuditRepository"]
IMPL_R --> Model
```

图表来源
- [AuditManagerInterface.php:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
- [AuditManager.php:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [AuditRepositoryInterface.php:15-33](file://src/Audit/Contracts/AuditRepositoryInterface.php#L15-L33)
- [DatabaseAuditRepository.php:25-139](file://src/Audit/Repositories/DatabaseAuditRepository.php#L25-L139)
- [AuditLoggerInterface.php:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)
- [DatabaseAuditLogger.php:33-111](file://src/Audit/Loggers/DatabaseAuditLogger.php#L33-L111)
- [AuditLog.php:32-72](file://src/Audit/Models/AuditLog.php#L32-L72)
- [2026_03_17_000003_create_core_audit_logs_table.php:18-44](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php#L18-L44)

## 详细组件分析

### AuditManager 审计管理器
- 职责：统一审计写入入口，将平台动作整理为 AuditRecordData 并写入仓储；提供 record 与 recordAction 便捷方法；提供 all 查询列表。
- 错误处理：捕获仓储写入异常，返回 OperationResult，失败时包含异常类名与原始信息，不中断业务流程。
- 查询能力：委托仓储实现，支持按模块、动作、目标类型、目标ID、用户ID过滤与按时间倒序分页。

```mermaid
classDiagram
class AuditManagerInterface {
+record(record) OperationResult
+recordAction(module, action, targetType, targetId, operator, context, metadata) OperationResult
+all(filters) AuditRecordData[]
}
class AuditManager {
-repository : AuditRepositoryInterface
+record(record) OperationResult
+recordAction(...) OperationResult
+all(filters) AuditRecordData[]
}
class AuditRepositoryInterface {
+create(record) AuditRecordData
+all(filters) AuditRecordData[]
}
AuditManager ..|> AuditManagerInterface
AuditManager --> AuditRepositoryInterface : "依赖"
```

图表来源
- [AuditManagerInterface.php:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
- [AuditManager.php:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [AuditRepositoryInterface.php:15-33](file://src/Audit/Contracts/AuditRepositoryInterface.php#L15-L33)

章节来源
- [AuditManager.php:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [AuditManagerInterface.php:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)

### DatabaseAuditRepository 审计仓储
- 映射规则：将 AuditRecordData 的模块与动作拼接为 action，目标类型与ID映射到 auditable_type 与 auditable_id，操作者ID映射到 user_id，元数据中的 old_values/new_values 写入 JSON 字段，上下文中的 IP/User-Agent 写入对应字段。
- 查询能力：支持按模块前缀、动作后缀、目标类型、目标ID、用户ID过滤，并按创建时间倒序限制数量。
- 模型转换：将 Eloquent 模型转换回 AuditRecordData，拆分 action 为模块与动作，过滤空值。

```mermaid
flowchart TD
Start(["开始"]) --> Map["映射 AuditRecordData 到 attributes"]
Map --> Create["模型 create 写入数据库"]
Create --> Ok{"写入成功?"}
Ok -- 否 --> Err["抛出异常"]
Ok -- 是 --> ToData["模型转 AuditRecordData"]
ToData --> End(["结束"])
Err --> End
```

图表来源
- [DatabaseAuditRepository.php:80-105](file://src/Audit/Repositories/DatabaseAuditRepository.php#L80-L105)
- [DatabaseAuditRepository.php:110-138](file://src/Audit/Repositories/DatabaseAuditRepository.php#L110-L138)

章节来源
- [DatabaseAuditRepository.php:25-139](file://src/Audit/Repositories/DatabaseAuditRepository.php#L25-L139)
- [AuditLog.php:32-72](file://src/Audit/Models/AuditLog.php#L32-L72)

### DatabaseAuditLogger 审计日志记录器
- 约定上下文键：从 context 中提取 user_id、auditable_type、auditable_id、old_values、new_values、ip_address、user_agent，未知键安全忽略。
- 安全与长度限制：IP 与 UA 截断至最大长度；old_values/new_values 仅接受数组类型。
- 异常处理：捕获底层异常并统一包装为 AuditWriteException，交由上层决策。

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant Logger as "DatabaseAuditLogger"
participant Model as "AuditLog 模型"
Caller->>Logger : log(action, context)
Logger->>Logger : mapContextToAttributes(context)
Logger->>Model : create(attributes)
Model-->>Logger : 成功/异常
Logger-->>Caller : 成功/抛出 AuditWriteException
```

图表来源
- [DatabaseAuditLogger.php:65-109](file://src/Audit/Loggers/DatabaseAuditLogger.php#L65-L109)
- [AuditLoggerInterface.php:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)
- [AuditLog.php:32-72](file://src/Audit/Models/AuditLog.php#L32-L72)

章节来源
- [DatabaseAuditLogger.php:33-111](file://src/Audit/Loggers/DatabaseAuditLogger.php#L33-L111)
- [AuditLoggerInterface.php:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)

### AuditRecordData 审计记录数据对象
- 字段：模块、动作、目标类型、目标ID、操作者、上下文、元数据、发生时间。
- 方法：构造、getter、toArray、fromArray，便于持久化、日志记录与 API 输出。
- 设计：保持平台层通用，不混入业务字段。

```mermaid
classDiagram
class AuditRecordData {
-module : string
-action : string
-targetType : string?
-targetId : string|int?
-operator : array
-context : array
-metadata : array
-occurredAt : string?
+getModule() string
+getAction() string
+getTargetType() string?
+getTargetId() string|int?
+getOperator() array
+getContext() array
+getMetadata() array
+getOccurredAt() string?
+toArray() array
+fromArray(data) static
}
```

图表来源
- [AuditRecordData.php:23-146](file://src/Audit/Data/AuditRecordData.php#L23-L146)

章节来源
- [AuditRecordData.php:23-146](file://src/Audit/Data/AuditRecordData.php#L23-L146)

### AuditActionType 审计动作类型枚举
- 平台标准动作：插件生命周期、设置变更、后台关键操作等，统一为 module.action 格式。
- 辅助方法：module()、action() 提取模块与动作；toRecordArgs() 展开为 recordAction 参数数组。
- 使用建议：平台级操作使用枚举，业务自定义操作可直接传自由字符串。

```mermaid
classDiagram
class AuditActionType {
<<enumeration>>
+PluginInstalled : string
+PluginUninstalled : string
+PluginEnabled : string
+PluginDisabled : string
+PluginUpgraded : string
+SettingUpdated : string
+SettingDeleted : string
+SettingReset : string
+AdminLogin : string
+AdminLogout : string
+AdminCreated : string
+AdminUpdated : string
+AdminDeleted : string
+module() string
+action() string
+toRecordArgs(targetType, targetId, operator, context, metadata) array
}
```

图表来源
- [AuditActionType.php:31-139](file://src/Audit/Enums/AuditActionType.php#L31-L139)

章节来源
- [AuditActionType.php:31-139](file://src/Audit/Enums/AuditActionType.php#L31-L139)

### 表结构与索引
- 表名：core_audit_logs
- 关键字段：user_id、action、auditable_type、auditable_id、old_values、new_values、ip_address、user_agent、created_at、updated_at
- 索引：user_id、action、[auditable_type, auditable_id]、created_at，提升常见查询性能

章节来源
- [2026_03_17_000003_create_core_audit_logs_table.php:18-44](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php#L18-L44)
- [AuditLog.php:32-72](file://src/Audit/Models/AuditLog.php#L32-L72)

## 依赖关系分析
- 管理器依赖仓储契约，便于替换实现与测试。
- 日志记录器实现日志契约，面向外部模块提供统一写入能力。
- 仓储实现基于 Eloquent 模型，模型映射到 core_audit_logs 表。
- 测试覆盖管理器写入与列表查询、数据对象与枚举的行为。

```mermaid
graph LR
IF_M["AuditManagerInterface"] --> IMPL_M["AuditManager"]
IF_R["AuditRepositoryInterface"] --> IMPL_R["DatabaseAuditRepository"]
IF_L["AuditLoggerInterface"] --> IMPL_L["DatabaseAuditLogger"]
IMPL_R --> MODEL["AuditLog"]
MODEL --- TBL["core_audit_logs"]
```

图表来源
- [AuditManagerInterface.php:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
- [AuditRepositoryInterface.php:15-33](file://src/Audit/Contracts/AuditRepositoryInterface.php#L15-L33)
- [AuditLoggerInterface.php:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)
- [AuditManager.php:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [DatabaseAuditRepository.php:25-139](file://src/Audit/Repositories/DatabaseAuditRepository.php#L25-L139)
- [DatabaseAuditLogger.php:33-111](file://src/Audit/Loggers/DatabaseAuditLogger.php#L33-L111)
- [AuditLog.php:32-72](file://src/Audit/Models/AuditLog.php#L32-L72)

章节来源
- [AuditManager.php:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [DatabaseAuditRepository.php:25-139](file://src/Audit/Repositories/DatabaseAuditRepository.php#L25-L139)
- [DatabaseAuditLogger.php:33-111](file://src/Audit/Loggers/DatabaseAuditLogger.php#L33-L111)
- [AuditLog.php:32-72](file://src/Audit/Models/AuditLog.php#L32-L72)

## 性能考量
- 写入路径：仓储与日志记录器均通过模型批量赋值写入，避免 N+1 查询；建议在高并发场景下结合数据库连接池与事务批处理。
- 查询路径：仓储支持按模块、动作、目标类型/ID、用户ID过滤与按时间倒序限制数量；建议在高频查询场景下确保相关字段具备索引。
- 存储优化：old_values/new_values 以 JSON 存储，注意控制快照大小；IP/UA 字段已截断长度，避免超长写入。
- 异步与降级：当前实现为同步写入，未来可扩展批量写入或异步队列写入；写入异常统一包装，便于上层降级处理。

章节来源
- [DatabaseAuditRepository.php:47-73](file://src/Audit/Repositories/DatabaseAuditRepository.php#L47-L73)
- [DatabaseAuditLogger.php:65-109](file://src/Audit/Loggers/DatabaseAuditLogger.php#L65-L109)
- [2026_03_17_000003_create_core_audit_logs_table.php:39-43](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php#L39-L43)

## 故障排查指南
- 写入失败：检查异常类名与原始信息，确认上下文是否包含敏感字段已被脱敏；确认模型字段类型与长度限制。
- 查询无结果：确认过滤条件是否正确，如模块前缀与动作后缀匹配；确认 limit 是否过小。
- 数据不一致：确认 AuditRecordData 的模块与动作拼接规则；确认模型转换时 action 拆分逻辑。
- 测试验证：参考功能测试与单元测试，验证 record、recordAction、all、toArray/fromArray、toRecordArgs 等行为。

章节来源
- [AuditManager.php:29-45](file://src/Audit/Managers/AuditManager.php#L29-L45)
- [AuditManagerRecordTest.php:17-60](file://tests/Feature/Audit/AuditManagerRecordTest.php#L17-L60)
- [AuditManagerListTest.php:17-53](file://tests/Feature/Audit/AuditManagerListTest.php#L17-L53)
- [AuditRecordDataTest.php:12-78](file://tests/Unit/Audit/Data/AuditRecordDataTest.php#L12-L78)
- [AuditActionTypeTest.php:12-59](file://tests/Unit/Audit/Enums/AuditActionTypeTest.php#L12-L59)

## 结论
DBCore 审计模块通过管理器、仓储与日志记录器的清晰分层，提供了统一、可扩展且安全的操作审计能力。平台标准动作枚举与最小查询能力满足后台审计列表页需求；表结构与索引设计兼顾查询效率与存储成本。建议在生产环境中结合业务实际，合理选择记录范围、进行敏感信息脱敏与性能优化，并通过权限控制保障审计数据安全。

## 附录

### API 与使用示例

- 依赖注入与写入
  - 通过 AuditManagerInterface 注入，调用 recordAction 或 record。
  - 宿主可监听 DBCore 事件并在 Listener 中写入审计。

- 查询审计列表
  - AuditManager::all 支持按 module、action、target_type、target_id、user_id 过滤，返回 AuditRecordData 列表。

- 平台标准动作
  - 使用 AuditActionType 枚举提供标准化 action，如 plugin.enabled、setting.updated；业务自定义可直接传自由字符串。

- 安全与合规
  - 禁止记录敏感信息（密码、Token、密钥、完整银行卡号）；写入失败不中断业务流程；审计列表页需受权限控制；按合规要求配置归档或清理。

章节来源
- [DBCore-Developer-Guide-11-Audit-Module.md:44-156](file://docs/DBCore-Developer-Guide-11-Audit-Module.md#L44-L156)
- [AuditManager.php:29-80](file://src/Audit/Managers/AuditManager.php#L29-L80)
- [AuditActionType.php:31-139](file://src/Audit/Enums/AuditActionType.php#L31-L139)