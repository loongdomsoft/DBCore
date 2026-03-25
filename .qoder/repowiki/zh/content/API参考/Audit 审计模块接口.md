# Audit 审计模块接口

<cite>
**本文引用的文件**
- [Audit 管理器接口](file://src/Audit/Contracts/AuditManagerInterface.php)
- [审计仓储接口](file://src/Audit/Contracts/AuditRepositoryInterface.php)
- [审计管理器实现](file://src/Audit/Managers/AuditManager.php)
- [数据库审计仓储实现](file://src/Audit/Repositories/DatabaseAuditRepository.php)
- [数据库审计日志记录器](file://src/Audit/Loggers/DatabaseAuditLogger.php)
- [审计记录数据对象](file://src/Audit/Data/AuditRecordData.php)
- [审计记录值对象](file://src/Audit/DTOs/AuditRecord.php)
- [审计上下文 DTO](file://src/Audit/DTOs/AuditContext.php)
- [审计动作类型枚举](file://src/Audit/Enums/AuditActionType.php)
- [审计日志模型](file://src/Audit/Models/AuditLog.php)
- [审计模块契约接口](file://src/Contracts/AuditLoggerInterface.php)
- [审计异常基类](file://src/Audit/Exceptions/AuditException.php)
- [审计写入异常](file://src/Audit/Exceptions/AuditWriteException.php)
- [审计日志表迁移](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php)
- [审计模块开发指南](file://docs/DBCore-Developer-Guide-11-Audit-Module.md)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能考虑](#性能考虑)
8. [故障排查指南](#故障排查指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件为 DBCore 审计模块的完整 API 参考文档，覆盖审计管理器、仓储与日志记录器的全部公共接口，包括方法签名、参数验证、返回值类型、异常处理、使用示例、审计场景与最佳实践。文档同时解释审计记录、操作类型与上下文数据的数据结构，以及数据库存储、日志记录与查询接口的完整流程，确保与实际代码实现保持同步。

## 项目结构
审计模块位于 src/Audit 目录下，采用分层设计：
- Contracts：定义对外契约接口（管理器、仓储、日志记录器）
- Managers：管理器实现，协调仓储与结果封装
- Repositories：仓储实现，负责持久化与查询
- Loggers：日志记录器实现，负责将审计写入底层存储
- DTOs：值对象与数据传输对象，描述审计事件与上下文
- Data：数据对象，作为平台统一审计出口的轻量载体
- Enums：平台标准审计动作类型枚举
- Models：Eloquent 模型，映射 core_audit_logs 表
- Exceptions：审计相关异常类

```mermaid
graph TB
subgraph "审计模块"
Contracts["契约接口<br/>Contracts/*"]
Managers["管理器<br/>Managers/*"]
Repositories["仓储实现<br/>Repositories/*"]
Loggers["日志记录器<br/>Loggers/*"]
DTOs["值对象/DTO<br/>DTOs/*"]
Data["数据对象<br/>Data/*"]
Enums["动作类型枚举<br/>Enums/*"]
Models["Eloquent 模型<br/>Models/*"]
Exceptions["异常类<br/>Exceptions/*"]
end
Contracts --> Managers
Contracts --> Repositories
Contracts --> Loggers
Managers --> Repositories
Repositories --> Models
Loggers --> Models
DTOs --> Managers
Data --> Managers
Enums --> Managers
Exceptions --> Managers
Exceptions --> Loggers
```

**图表来源**
- [审计管理器实现:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [数据库审计仓储实现:25-139](file://src/Audit/Repositories/DatabaseAuditRepository.php#L25-L139)
- [数据库审计日志记录器:33-110](file://src/Audit/Loggers/DatabaseAuditLogger.php#L33-L110)
- [审计记录数据对象:23-145](file://src/Audit/Data/AuditRecordData.php#L23-L145)
- [审计记录值对象:29-124](file://src/Audit/DTOs/AuditRecord.php#L29-L124)
- [审计上下文 DTO:26-95](file://src/Audit/DTOs/AuditContext.php#L26-L95)
- [审计动作类型枚举:31-138](file://src/Audit/Enums/AuditActionType.php#L31-L138)
- [审计日志模型:32-71](file://src/Audit/Models/AuditLog.php#L32-L71)

**章节来源**
- [审计模块开发指南:1-156](file://docs/DBCore-Developer-Guide-11-Audit-Module.md#L1-L156)

## 核心组件
本节概述审计模块的关键接口与职责边界，帮助快速定位与理解。

- 审计管理器接口（记录与查询入口）
  - record(record: AuditRecordData): OperationResult
  - recordAction(module, action, targetType?, targetId?, operator?, context?, metadata?): OperationResult
  - all(filters: array): array<AuditRecordData>
- 审计仓储接口（持久化与查询标准）
  - create(record: AuditRecordData): AuditRecordData
  - all(filters: array): array<AuditRecordData>
- 审计日志记录器接口（统一日志写入契约）
  - log(action: string, context: array): void

上述接口定义于 Contracts 目录，实现分别位于 Managers、Repositories、Loggers 目录。

**章节来源**
- [审计管理器接口:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
- [审计仓储接口:15-33](file://src/Audit/Contracts/AuditRepositoryInterface.php#L15-L33)
- [审计模块契约接口:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)

## 架构总览
审计模块遵循“契约-实现”分离的设计，调用方仅依赖接口，便于替换与测试。管理器负责编排与结果封装，仓储负责持久化与查询，日志记录器负责写入底层存储。

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant Manager as "AuditManager"
participant Repo as "DatabaseAuditRepository"
participant Model as "AuditLog 模型"
Caller->>Manager : recordAction(...)
Manager->>Manager : 构造 AuditRecordData
Manager->>Repo : create(record)
Repo->>Model : create(attributes)
Model-->>Repo : 持久化后的模型
Repo-->>Manager : AuditRecordData
Manager-->>Caller : OperationResult(成功)
```

**图表来源**
- [审计管理器实现:50-71](file://src/Audit/Managers/AuditManager.php#L50-L71)
- [数据库审计仓储实现:34-42](file://src/Audit/Repositories/DatabaseAuditRepository.php#L34-L42)
- [审计日志模型:32-71](file://src/Audit/Models/AuditLog.php#L32-L71)

## 详细组件分析

### 审计管理器（AuditManager）
- 职责
  - 平台统一审计写入入口，将平台动作整理为 AuditRecordData 并写入仓储
  - 提供 record(record) 与 recordAction(...) 两种写入方式
  - 提供 all(filters) 查询接口，为后台审计列表页提供数据
- 关键方法
  - record(record): 将记录写入仓储，返回 OperationResult
  - recordAction(...): 快捷方法，根据参数构建 AuditRecordData 并写入
  - all(filters): 委托仓储进行查询
- 错误处理
  - 捕获仓储写入异常，封装为 OperationResult，失败时包含异常类与原始信息
- 参数与返回
  - record: 输入 AuditRecordData，输出 OperationResult
  - recordAction: 输入模块、动作、目标对象、操作者、上下文、元数据，输出 OperationResult
  - all: 输入过滤条件，输出记录数组

```mermaid
classDiagram
class AuditManagerInterface {
+record(record) OperationResult
+recordAction(module, action, targetType?, targetId?, operator?, context?, metadata?) OperationResult
+all(filters) array
}
class AuditManager {
-repository : AuditRepositoryInterface
+record(record) OperationResult
+recordAction(...) OperationResult
+all(filters) array
}
class AuditRepositoryInterface {
+create(record) AuditRecordData
+all(filters) array
}
AuditManager ..|> AuditManagerInterface
AuditManager --> AuditRepositoryInterface : "依赖"
```

**图表来源**
- [审计管理器接口:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
- [审计管理器实现:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [审计仓储接口:15-33](file://src/Audit/Contracts/AuditRepositoryInterface.php#L15-L33)

**章节来源**
- [审计管理器实现:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)

### 审计仓储（DatabaseAuditRepository）
- 职责
  - 将 AuditRecordData 持久化到 core_audit_logs 表
  - 提供最小查询能力，支持按模块、动作、目标对象、用户 ID 过滤
- 关键方法
  - create(record): 映射为数据库属性并创建模型，返回持久化后的 AuditRecordData
  - all(filters): 构建查询并返回记录数组
- 映射规则
  - action → "module.action"
  - auditable_type → targetType
  - auditable_id → targetId
  - user_id → operator.id
  - old_values → metadata.old_values
  - new_values → metadata.new_values
  - ip_address → context.ip_address
  - user_agent → context.user_agent
- 过滤条件
  - module: 模糊匹配 "module.%"
  - action: 模糊匹配 "%.action"
  - target_type: 精确匹配
  - target_id: 精确匹配
  - user_id: 精确匹配
  - limit: 默认 50，降序排序

```mermaid
flowchart TD
Start(["进入 create(record)"]) --> Map["映射为数据库属性<br/>mapToAttributes"]
Map --> Create["模型创建<br/>AuditLog::create"]
Create --> Persisted["返回持久化后的模型"]
Persisted --> ToRecord["模型转 RecordData<br/>modelToRecordData"]
ToRecord --> End(["结束"])
subgraph "过滤查询 all(filters)"
QStart["构建查询"] --> Module{"filters.module?"}
Module --> |是| M["where action like 'module.%'"]
Module --> |否| Action{"filters.action?"}
M --> Action
Action --> |是| A["where action like '%.action'"]
Action --> |否| TargetType{"filters.target_type?"}
A --> TargetType
TargetType --> |是| T["where auditable_type=?"]
TargetType --> |否| TargetId{"filters.target_id?"}
T --> TargetId
TargetId --> |是| TI["where auditable_id=?"]
TargetId --> |否| UserId{"filters.user_id?"}
TI --> UserId
UserId --> |是| U["where user_id=?"]
UserId --> |否| Limit["orderByDesc + limit"]
U --> Limit
Limit --> Fetch["查询并映射为 RecordData"]
end
```

**图表来源**
- [数据库审计仓储实现:34-105](file://src/Audit/Repositories/DatabaseAuditRepository.php#L34-L105)
- [数据库审计仓储实现:47-73](file://src/Audit/Repositories/DatabaseAuditRepository.php#L47-L73)

**章节来源**
- [数据库审计仓储实现:25-139](file://src/Audit/Repositories/DatabaseAuditRepository.php#L25-L139)

### 数据库审计日志记录器（DatabaseAuditLogger）
- 职责
  - 实现 AuditLoggerInterface，将审计日志写入 core_audit_logs 表
  - 从 context 数组中提取约定键名填充表字段，未知键安全忽略
- 关键方法
  - log(action, context): 写入数据库，异常统一包装为 AuditWriteException
- 安全与限制
  - 仅提取 core_audit_logs 表存在的列，避免字段注入
  - old_values/new_values 仅接受数组类型
  - IP/UA 长度限制，防止溢出
- 异常
  - 写入失败抛出 AuditWriteException，由调用方决策处理策略

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant Logger as "DatabaseAuditLogger"
participant Model as "AuditLog 模型"
Caller->>Logger : log(action, context)
Logger->>Logger : mapContextToAttributes
Logger->>Model : create(attributes)
Model-->>Logger : 成功
Logger-->>Caller : void
Note over Logger : 异常时抛出 AuditWriteException
```

**图表来源**
- [数据库审计日志记录器:65-77](file://src/Audit/Loggers/DatabaseAuditLogger.php#L65-L77)
- [审计模块契约接口:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)

**章节来源**
- [数据库审计日志记录器:33-110](file://src/Audit/Loggers/DatabaseAuditLogger.php#L33-L110)

### 审计记录数据对象（AuditRecordData）
- 职责
  - 表示一条标准审计记录，作为平台统一审计出口的轻量数据载体
  - 保持平台层通用，不混入业务字段
- 字段
  - module: 模块标识
  - action: 操作标识
  - targetType: 被操作对象类型（多态）
  - targetId: 被操作对象 ID
  - operator: 操作者信息
  - context: 操作上下文
  - metadata: 附加元数据
  - occurredAt: 发生时间（ISO 8601 字符串）
- 方法
  - get*(): 获取各字段
  - toArray()/fromArray(): 序列化与反序列化

**章节来源**
- [审计记录数据对象:23-145](file://src/Audit/Data/AuditRecordData.php#L23-L145)

### 审计记录值对象（AuditRecord）与上下文 DTO（AuditContext）
- AuditRecord
  - 不可变值对象，封装一次完整的审计事件快照
  - 字段：action、operator、targetType、targetId、context、oldValues、newValues、createdAt
  - fromArray()/toArray()、resolvedCreatedAt()
- AuditContext
  - 不可变值对象，承载操作上下文信息（IP、UA、来源、附加元数据）
  - fromRequest()/fromConsole() 工厂方法
  - toArray()

**章节来源**
- [审计记录值对象:29-124](file://src/Audit/DTOs/AuditRecord.php#L29-L124)
- [审计上下文 DTO:26-95](file://src/Audit/DTOs/AuditContext.php#L26-L95)

### 审计动作类型枚举（AuditActionType）
- 职责
  - 为平台标准动作提供标准化 action 字符串常量
  - 命名约定："模块.动词"
- 动作分类
  - Plugin：installed、uninstalled、enabled、disabled、upgraded
  - Setting：updated、deleted、reset
  - Admin：login、logout、created、updated、deleted
- 辅助方法
  - module()/action()：从枚举值提取模块与动作
  - toRecordArgs()：展开为 recordAction() 命名参数数组

**章节来源**
- [审计动作类型枚举:31-138](file://src/Audit/Enums/AuditActionType.php#L31-L138)

### 审计日志模型（AuditLog）
- 职责
  - 映射 core_audit_logs 数据表，代表系统中一条操作审计记录
- 字段
  - user_id、action、auditable_type、auditable_id、old_values、new_values、ip_address、user_agent
- 设计要点
  - 本模型只作为数据持久化载体，不承载审计查询或分析逻辑
  - 所有写入操作应通过 DatabaseAuditLogger 进行
  - 审计日志通常只追加不修改

**章节来源**
- [审计日志模型:32-71](file://src/Audit/Models/AuditLog.php#L32-L71)

## 依赖关系分析
- 管理器依赖仓储接口，便于替换实现与测试
- 仓储依赖 Eloquent 模型，实现数据库映射
- 日志记录器实现契约接口，可替换为不同存储驱动
- 值对象与数据对象为跨层传递的轻量载体
- 枚举提供平台标准动作常量，减少字符串散乱

```mermaid
graph LR
AuditManager["AuditManager"] --> AuditRepositoryInterface["AuditRepositoryInterface"]
DatabaseAuditRepository["DatabaseAuditRepository"] --> AuditLog["AuditLog 模型"]
DatabaseAuditLogger["DatabaseAuditLogger"] --> AuditLog
AuditManager --> AuditRecordData["AuditRecordData"]
AuditManager --> AuditActionType["AuditActionType"]
AuditManager --> AuditRecord["AuditRecord"]
AuditManager --> AuditContext["AuditContext"]
```

**图表来源**
- [审计管理器实现:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [数据库审计仓储实现:25-139](file://src/Audit/Repositories/DatabaseAuditRepository.php#L25-L139)
- [数据库审计日志记录器:33-110](file://src/Audit/Loggers/DatabaseAuditLogger.php#L33-L110)
- [审计记录数据对象:23-145](file://src/Audit/Data/AuditRecordData.php#L23-L145)
- [审计记录值对象:29-124](file://src/Audit/DTOs/AuditRecord.php#L29-L124)
- [审计上下文 DTO:26-95](file://src/Audit/DTOs/AuditContext.php#L26-L95)
- [审计动作类型枚举:31-138](file://src/Audit/Enums/AuditActionType.php#L31-L138)

**章节来源**
- [审计管理器实现:20-80](file://src/Audit/Managers/AuditManager.php#L20-L80)
- [数据库审计仓储实现:25-139](file://src/Audit/Repositories/DatabaseAuditRepository.php#L25-L139)
- [数据库审计日志记录器:33-110](file://src/Audit/Loggers/DatabaseAuditLogger.php#L33-L110)

## 性能考虑
- 查询限制
  - all(filters) 默认 limit=50，避免一次性返回过多数据
  - 使用索引字段（user_id、action、auditable_type+auditable_id、created_at）提升查询效率
- 写入优化
  - 当前为同步写入，未来可扩展批量写入、异步队列写入等策略
- 数据大小
  - old_values/new_values 以 JSON 存储，注意控制变更快照大小
  - IP/UA 长度限制，防止溢出与索引过大

**章节来源**
- [数据库审计仓储实现:67-72](file://src/Audit/Repositories/DatabaseAuditRepository.php#L67-L72)
- [审计日志表迁移:40-43](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php#L40-L43)

## 故障排查指南
- 写入失败
  - 现象：AuditManager 返回失败的 OperationResult 或抛出 AuditWriteException
  - 处理：检查数据库连接、表结构、字段长度限制；必要时降级处理
- 参数校验
  - 现象：异常信息包含异常类名与原始消息
  - 处理：确认传入参数类型与长度约束（如 IP 最大 45、UA 最大 512、action 最大 128）
- 查询无结果
  - 现象：all(filters) 返回空数组
  - 处理：确认 filters 键名与值类型，检查索引字段是否正确使用
- 安全与合规
  - 现象：敏感信息被记录
  - 处理：调用方在传入前脱敏，Audit 不负责脱敏

**章节来源**
- [审计管理器实现:31-44](file://src/Audit/Managers/AuditManager.php#L31-L44)
- [数据库审计日志记录器:73-76](file://src/Audit/Loggers/DatabaseAuditLogger.php#L73-L76)
- [审计写入异常:25-56](file://src/Audit/Exceptions/AuditWriteException.php#L25-L56)
- [审计模块开发指南:115-155](file://docs/DBCore-Developer-Guide-11-Audit-Module.md#L115-L155)

## 结论
Audit 审计模块通过清晰的契约与分层实现，提供了统一的审计写入、存储与查询能力。其设计强调安全性、可追溯性与可扩展性，适合在平台与业务系统中广泛使用。建议在接入时遵循命名规范、参数约束与安全脱敏原则，并结合后台权限控制与合规保留周期管理。

## 附录

### API 参考摘要

- 审计管理器接口
  - record(record: AuditRecordData): OperationResult
  - recordAction(module, action, targetType?, targetId?, operator?, context?, metadata?): OperationResult
  - all(filters: array): array<AuditRecordData>
- 审计仓储接口
  - create(record: AuditRecordData): AuditRecordData
  - all(filters: array): array<AuditRecordData>
- 审计日志记录器接口
  - log(action: string, context: array): void

**章节来源**
- [审计管理器接口:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
- [审计仓储接口:15-33](file://src/Audit/Contracts/AuditRepositoryInterface.php#L15-L33)
- [审计模块契约接口:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)

### 数据结构与字段说明

- 审计记录（AuditRecordData）
  - module、action、targetType、targetId、operator、context、metadata、occurredAt
- 审计记录（AuditRecord）
  - action、operator、targetType、targetId、context、oldValues、newValues、createdAt
- 审计上下文（AuditContext）
  - ipAddress、userAgent、source、extra
- 审计日志模型（AuditLog）
  - user_id、action、auditable_type、auditable_id、old_values、new_values、ip_address、user_agent

**章节来源**
- [审计记录数据对象:23-145](file://src/Audit/Data/AuditRecordData.php#L23-L145)
- [审计记录值对象:29-124](file://src/Audit/DTOs/AuditRecord.php#L29-L124)
- [审计上下文 DTO:26-95](file://src/Audit/DTOs/AuditContext.php#L26-L95)
- [审计日志模型:32-71](file://src/Audit/Models/AuditLog.php#L32-L71)

### 使用示例与最佳实践

- 依赖注入与调用
  - 通过 AuditManagerInterface 注入，调用 recordAction() 或 record()
  - 参考：[宿主接入方式:46-75](file://docs/DBCore-Developer-Guide-11-Audit-Module.md#L46-L75)
- 事件驱动
  - 监听 DBCore 事件（如 PluginEnabled）在 Listener 中写入审计
  - 参考：[监听事件:77-93](file://docs/DBCore-Developer-Guide-11-Audit-Module.md#L77-L93)
- 平台标准动作
  - 使用 AuditActionType 枚举提供标准化 action
  - 参考：[平台标准动作与查询:95-99](file://docs/DBCore-Developer-Guide-11-Audit-Module.md#L95-L99)
- 安全与合规
  - 禁止记录敏感信息；写入失败不中断业务；访问控制与保留周期
  - 参考：[安全与合规:115-124](file://docs/DBCore-Developer-Guide-11-Audit-Module.md#L115-L124)

**章节来源**
- [审计模块开发指南:44-155](file://docs/DBCore-Developer-Guide-11-Audit-Module.md#L44-L155)