# Support 支撑模块

<cite>
**本文引用的文件**
- [SupportManager.php](file://src/Support/SupportManager.php)
- [AppContext.php](file://src/Support/Contexts/AppContext.php)
- [ModuleManifest.php](file://src/Support/ModuleManifest.php)
- [ModuleStatus.php](file://src/Support/Enums/ModuleStatus.php)
- [ContextInterface.php](file://src/Support/Contracts/ContextInterface.php)
- [ResultInterface.php](file://src/Support/Contracts/ResultInterface.php)
- [HasStatusInterface.php](file://src/Support/Contracts/HasStatusInterface.php)
- [HasIdentifierInterface.php](file://src/Support/Contracts/HasIdentifierInterface.php)
- [ManagerInterface.php](file://src/Support/Contracts/ManagerInterface.php)
- [LifecycleInterface.php](file://src/Support/Contracts/LifecycleInterface.php)
- [OperationResult.php](file://src/Support/Results/OperationResult.php)
- [HasName.php](file://src/Support/Concerns/HasName.php)
- [DBCoreException.php](file://src/Support/Exceptions/DBCoreException.php)
- [DBCoreServiceProvider.php](file://src/DBCoreServiceProvider.php)
- [DBCore-Developer-Guide-08-Support-Module.md](file://docs/DBCore-Developer-Guide-08-Support-Module.md)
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
Support 支撑模块是 DBCore 的最底层基础设施层（L0），为其他模块提供统一的公共能力与契约，包括：
- 应用上下文管理（AppContext）
- 模块清单注册与状态查询（SupportManager + ModuleManifest）
- 统一操作结果与异常基类
- 生命周期契约与标识/状态契约
- 值对象设计与不可变派生模式

Support 不承载业务逻辑，而是通过契约与不可变值对象，向上游模块提供稳定、可替换、可组合的基础设施。

## 项目结构
Support 模块位于 src/Support 下，主要由以下层次构成：
- Contexts：应用上下文值对象
- Contracts：通用契约接口
- Enums：通用枚举（模块状态）
- Results：统一操作结果
- Exceptions：异常基类
- Concerns：可复用的 Trait
- SupportManager：统一协调器

```mermaid
graph TB
subgraph "Support 模块"
SM["SupportManager<br/>统一协调器"]
AC["AppContext<br/>应用上下文"]
MM["ModuleManifest<br/>模块清单"]
MS["ModuleStatus<br/>模块状态枚举"]
CTXI["ContextInterface<br/>上下文契约"]
RSI["ResultInterface<br/>结果契约"]
HSI["HasStatusInterface<br/>状态契约"]
HII["HasIdentifierInterface<br/>标识契约"]
MI["ManagerInterface<br/>Manager 标识"]
LI["LifecycleInterface<br/>生命周期契约"]
OR["OperationResult<br/>统一结果"]
EX["DBCoreException<br/>异常基类"]
NAME["HasName<br/>名称 Trait"]
end
SM --> AC
SM --> MM
MM --> MS
AC --> CTXI
OR --> RSI
MM --> HSI
MM --> HII
LI --> RSI
SM -. 注册 .-> MM
```

图表来源
- [SupportManager.php:1-120](file://src/Support/SupportManager.php#L1-L120)
- [AppContext.php:1-96](file://src/Support/Contexts/AppContext.php#L1-L96)
- [ModuleManifest.php:1-135](file://src/Support/ModuleManifest.php#L1-L135)
- [ModuleStatus.php:1-60](file://src/Support/Enums/ModuleStatus.php#L1-L60)
- [ContextInterface.php:1-31](file://src/Support/Contracts/ContextInterface.php#L1-L31)
- [ResultInterface.php:1-60](file://src/Support/Contracts/ResultInterface.php#L1-L60)
- [HasStatusInterface.php:1-37](file://src/Support/Contracts/HasStatusInterface.php#L1-L37)
- [HasIdentifierInterface.php:1-29](file://src/Support/Contracts/HasIdentifierInterface.php#L1-L29)
- [ManagerInterface.php:1-21](file://src/Support/Contracts/ManagerInterface.php#L1-L21)
- [LifecycleInterface.php:1-59](file://src/Support/Contracts/LifecycleInterface.php#L1-L59)
- [OperationResult.php:1-150](file://src/Support/Results/OperationResult.php#L1-L150)
- [HasName.php:1-43](file://src/Support/Concerns/HasName.php#L1-L43)
- [DBCoreException.php:1-16](file://src/Support/Exceptions/DBCoreException.php#L1-L16)

章节来源
- [DBCore-Developer-Guide-08-Support-Module.md:1-161](file://docs/DBCore-Developer-Guide-08-Support-Module.md#L1-L161)

## 核心组件
- SupportManager：统一协调器，持有 AppContext，维护 ModuleManifest 注册表，提供模块清单查询与状态过滤能力。
- AppContext：应用上下文值对象，封装 appName、environment、debug、extra 等基础元信息。
- ModuleManifest：模块清单值对象，封装 identifier、name、version、description、status 等元数据，并提供不可变派生方法。
- ModuleStatus：模块状态枚举，定义 Active、Inactive、Disabled、Pending 等状态及其可用性判断与标签。
- Contracts：定义上下文、结果、状态、标识、生命周期、Manager 标识等通用契约。
- Results：统一操作结果 OperationResult，提供 success/failure/skipped 三种状态与结构化数据。
- Exceptions：DBCoreException 作为所有模块异常的基类，便于宿主统一捕获。
- Concerns：HasName Trait 提供标准化的只读名称访问骨架。
- ServiceProvider：在 register() 阶段将 SupportManager 以单例形式绑定到 IoC 容器。

章节来源
- [SupportManager.php:1-120](file://src/Support/SupportManager.php#L1-L120)
- [AppContext.php:1-96](file://src/Support/Contexts/AppContext.php#L1-L96)
- [ModuleManifest.php:1-135](file://src/Support/ModuleManifest.php#L1-L135)
- [ModuleStatus.php:1-60](file://src/Support/Enums/ModuleStatus.php#L1-L60)
- [ContextInterface.php:1-31](file://src/Support/Contracts/ContextInterface.php#L1-L31)
- [ResultInterface.php:1-60](file://src/Support/Contracts/ResultInterface.php#L1-L60)
- [HasStatusInterface.php:1-37](file://src/Support/Contracts/HasStatusInterface.php#L1-L37)
- [HasIdentifierInterface.php:1-29](file://src/Support/Contracts/HasIdentifierInterface.php#L1-L29)
- [ManagerInterface.php:1-21](file://src/Support/Contracts/ManagerInterface.php#L1-L21)
- [LifecycleInterface.php:1-59](file://src/Support/Contracts/LifecycleInterface.php#L1-L59)
- [OperationResult.php:1-150](file://src/Support/Results/OperationResult.php#L1-L150)
- [HasName.php:1-43](file://src/Support/Concerns/HasName.php#L1-L43)
- [DBCoreException.php:1-16](file://src/Support/Exceptions/DBCoreException.php#L1-L16)
- [DBCoreServiceProvider.php:140-142](file://src/DBCoreServiceProvider.php#L140-L142)

## 架构总览
Support 作为 L0 层，向上游模块提供：
- 统一的上下文与契约（ContextInterface、ResultInterface、LifecycleInterface）
- 模块注册与状态查询（SupportManager + ModuleManifest）
- 结果与异常的统一出口（OperationResult、DBCoreException）
- 可复用的不可变值对象与派生模式（AppContext、ModuleManifest）

```mermaid
classDiagram
class SupportManager {
-AppContext context
-ModuleManifest[] manifests
+context() AppContext
+register(manifest) void
+manifest(identifier) ModuleManifest?
+allManifests() array
+hasModule(identifier) bool
+manifestsByStatus(status) array
+availableManifests() array
}
class AppContext {
+getAppName() string
+getEnvironment() string
+isDebug() bool
+getExtra() array
+isProduction() bool
+toArray() array
}
class ModuleManifest {
+identifier() string
+name() string
+version() string
+description() string
+status() ModuleStatus
+isAvailable() bool
+withStatus(status) ModuleManifest
+withVersion(version) ModuleManifest
+toArray() array
}
class ModuleStatus {
<<enumeration>>
+Active
+Inactive
+Disabled
+Pending
+isAvailable() bool
+label() string
}
class ContextInterface {
<<interface>>
+toArray() array
}
class ResultInterface {
<<interface>>
+isSuccess() bool
+getStatus() string
+getMessage() string
+getData() array
+getMeta() array
+toArray() array
}
class LifecycleInterface {
<<interface>>
+install(payload) ResultInterface
+enable(payload) ResultInterface
+disable(payload) ResultInterface
+uninstall(payload) ResultInterface
}
class OperationResult {
+success
+status
+message
+data
+meta
+isSuccess() bool
+getStatus() string
+getMessage() string
+getData() array
+getMeta() array
+toArray() array
}
class DBCoreException {
}
SupportManager --> AppContext : "持有"
SupportManager --> ModuleManifest : "注册/查询"
ModuleManifest --> ModuleStatus : "使用"
AppContext ..|> ContextInterface : "实现"
OperationResult ..|> ResultInterface : "实现"
DBCoreException <|-- Exception : "继承"
LifecycleInterface --> ResultInterface : "返回"
```

图表来源
- [SupportManager.php:1-120](file://src/Support/SupportManager.php#L1-L120)
- [AppContext.php:1-96](file://src/Support/Contexts/AppContext.php#L1-L96)
- [ModuleManifest.php:1-135](file://src/Support/ModuleManifest.php#L1-L135)
- [ModuleStatus.php:1-60](file://src/Support/Enums/ModuleStatus.php#L1-L60)
- [ContextInterface.php:1-31](file://src/Support/Contracts/ContextInterface.php#L1-L31)
- [ResultInterface.php:1-60](file://src/Support/Contracts/ResultInterface.php#L1-L60)
- [LifecycleInterface.php:1-59](file://src/Support/Contracts/LifecycleInterface.php#L1-L59)
- [OperationResult.php:1-150](file://src/Support/Results/OperationResult.php#L1-L150)
- [DBCoreException.php:1-16](file://src/Support/Exceptions/DBCoreException.php#L1-L16)

## 详细组件分析

### SupportManager 统一协调器
- 职责
  - 持有当前应用上下文（AppContext）
  - 维护模块清单注册表（以 identifier 为键）
  - 提供清单查询、存在性判断、按状态过滤、可用清单筛选
- 关键方法
  - context()：返回 AppContext
  - register(manifest)：注册/覆盖模块清单
  - manifest(identifier)：按标识符获取清单
  - allManifests()：返回全部清单
  - hasModule(identifier)：是否存在模块
  - manifestsByStatus(status)：按状态过滤
  - availableManifests()：返回 Active 状态清单
- 设计要点
  - 清单集合以 identifier 为键，便于快速定位
  - 仅做集合写入，不触发生命周期事件
  - 与 ModuleManifest 解耦，便于序列化与传输

```mermaid
sequenceDiagram
participant Host as "宿主/模块"
participant SP as "DBCoreServiceProvider"
participant SM as "SupportManager"
participant AC as "AppContext"
participant MM as "ModuleManifest"
Host->>SP : "请求 SupportManager 单例"
SP-->>Host : "返回 SupportManager 实例"
Host->>SM : "context()"
SM-->>Host : "AppContext"
Host->>SM : "register(ModuleManifest)"
SM->>SM : "写入 manifests[identifier]"
Host->>SM : "manifestsByStatus(ModuleStatus : : Active)"
SM-->>Host : "array<ModuleManifest>"
```

图表来源
- [DBCoreServiceProvider.php:140-142](file://src/DBCoreServiceProvider.php#L140-L142)
- [SupportManager.php:52-118](file://src/Support/SupportManager.php#L52-L118)

章节来源
- [SupportManager.php:1-120](file://src/Support/SupportManager.php#L1-L120)
- [DBCoreServiceProvider.php:140-142](file://src/DBCoreServiceProvider.php#L140-L142)

### AppContext 应用上下文
- 职责
  - 承载 appName、environment、debug、extra 等基础元信息
  - 不注入 Laravel Application，不包含业务逻辑
  - 提供不可变值对象与 toArray 快照
- 关键方法
  - getAppName()/getEnvironment()/isDebug()/isProduction()
  - getExtra()/toArray()

```mermaid
flowchart TD
Start(["创建 AppContext"]) --> SetFields["设置 appName/environment/debug/extra"]
SetFields --> ReadOnly["只读访问器"]
ReadOnly --> Snapshot["toArray() 快照"]
Snapshot --> End(["不可变对象"])
```

图表来源
- [AppContext.php:20-95](file://src/Support/Contexts/AppContext.php#L20-L95)

章节来源
- [AppContext.php:1-96](file://src/Support/Contexts/AppContext.php#L1-L96)
- [ContextInterface.php:1-31](file://src/Support/Contracts/ContextInterface.php#L1-L31)

### ModuleManifest 模块清单
- 职责
  - 描述模块的标识、名称、版本、描述与状态
  - 不承载业务逻辑，可独立序列化与传输
  - 提供不可变派生方法（withStatus/withVersion）
- 关键方法
  - identifier()/name()/version()/description()/status()
  - isAvailable()：基于状态判断是否可用
  - withStatus()/withVersion()：不可变派生
  - toArray()：序列化快照

```mermaid
flowchart TD
Create(["创建 ModuleManifest"]) --> Immutable["不可变值对象"]
Immutable --> Derive["withStatus()/withVersion() 派生新实例"]
Derive --> Compare["比较状态/版本"]
Compare --> Serialize["toArray() 序列化"]
```

图表来源
- [ModuleManifest.php:22-134](file://src/Support/ModuleManifest.php#L22-L134)

章节来源
- [ModuleManifest.php:1-135](file://src/Support/ModuleManifest.php#L1-L135)
- [HasStatusInterface.php:18-36](file://src/Support/Contracts/HasStatusInterface.php#L18-L36)
- [HasIdentifierInterface.php:20-28](file://src/Support/Contracts/HasIdentifierInterface.php#L20-L28)

### ModuleStatus 模块状态枚举
- 状态定义
  - Active：已激活并正常运行
  - Inactive：已注册但当前未启用
  - Disabled：已被显式禁用
  - Pending：待初始化状态
- 关键方法
  - isAvailable()：仅 Active 视为可用
  - label()：返回中文标签（UI 展示）

```mermaid
stateDiagram-v2
[*] --> Pending
Pending --> Active : "激活"
Pending --> Inactive : "未启用"
Pending --> Disabled : "禁用"
Active --> Disabled : "禁用"
Inactive --> Active : "启用"
Disabled --> Active : "恢复"
```

图表来源
- [ModuleStatus.php:15-59](file://src/Support/Enums/ModuleStatus.php#L15-L59)

章节来源
- [ModuleStatus.php:1-60](file://src/Support/Enums/ModuleStatus.php#L1-L60)

### 统一结果与异常
- OperationResult
  - 约定状态："success" | "failure" | "skipped"
  - 提供 isSuccess()/getStatus()/getMessage()/getData()/getMeta()/toArray()
  - 推荐使用静态工厂 success()/failure()/skipped()
- DBCoreException
  - 所有模块异常继承自该基类，便于宿主统一捕获

```mermaid
classDiagram
class OperationResult {
+isSuccess() bool
+getStatus() string
+getMessage() string
+getData() array
+getMeta() array
+toArray() array
+success(message,data,meta) static
+failure(message,data,meta) static
+skipped(message,data,meta) static
}
class ResultInterface {
<<interface>>
+isSuccess() bool
+getStatus() string
+getMessage() string
+getData() array
+getMeta() array
+toArray() array
}
OperationResult ..|> ResultInterface : "实现"
```

图表来源
- [OperationResult.php:30-149](file://src/Support/Results/OperationResult.php#L30-L149)
- [ResultInterface.php:20-59](file://src/Support/Contracts/ResultInterface.php#L20-L59)

章节来源
- [OperationResult.php:1-150](file://src/Support/Results/OperationResult.php#L1-L150)
- [ResultInterface.php:1-60](file://src/Support/Contracts/ResultInterface.php#L1-L60)
- [DBCoreException.php:1-16](file://src/Support/Exceptions/DBCoreException.php#L1-L16)

### 生命周期与契约
- LifecycleInterface：install/enable/disable/uninstall 返回 ResultInterface
- ManagerInterface：作为所有 Manager 的标识契约
- HasStatusInterface/HasIdentifierInterface：抽象状态与标识访问
- ContextInterface：上下文对象的公共契约

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant Obj as "实现 LifecycleInterface 的对象"
participant Res as "ResultInterface"
Caller->>Obj : "install(payload)"
Obj-->>Caller : "ResultInterface"
Caller->>Obj : "enable(payload)"
Obj-->>Caller : "ResultInterface"
Caller->>Obj : "disable(payload)"
Obj-->>Caller : "ResultInterface"
Caller->>Obj : "uninstall(payload)"
Obj-->>Caller : "ResultInterface"
```

图表来源
- [LifecycleInterface.php:21-58](file://src/Support/Contracts/LifecycleInterface.php#L21-L58)
- [ResultInterface.php:20-59](file://src/Support/Contracts/ResultInterface.php#L20-L59)

章节来源
- [LifecycleInterface.php:1-59](file://src/Support/Contracts/LifecycleInterface.php#L1-L59)
- [ManagerInterface.php:1-21](file://src/Support/Contracts/ManagerInterface.php#L1-L21)
- [HasStatusInterface.php:1-37](file://src/Support/Contracts/HasStatusInterface.php#L1-L37)
- [HasIdentifierInterface.php:1-29](file://src/Support/Contracts/HasIdentifierInterface.php#L1-L29)
- [ContextInterface.php:1-31](file://src/Support/Contracts/ContextInterface.php#L1-L31)

### 可复用 Trait 与名称约定
- HasName：提供 getName()/hasName()，适用于模块、插件、服务等需要携带唯一可读名称的不可变对象

章节来源
- [HasName.php:1-43](file://src/Support/Concerns/HasName.php#L1-L43)

## 依赖关系分析
- SupportManager 依赖 AppContext 与 ModuleManifest
- ModuleManifest 依赖 ModuleStatus
- AppContext 实现 ContextInterface
- OperationResult 实现 ResultInterface
- LifecycleInterface 返回 ResultInterface
- ServiceProvider 在 register() 阶段将 SupportManager 以单例绑定

```mermaid
graph LR
SP["DBCoreServiceProvider"] --> SM["SupportManager"]
SM --> AC["AppContext"]
SM --> MM["ModuleManifest"]
MM --> MS["ModuleStatus"]
AC --> CTXI["ContextInterface"]
OR["OperationResult"] --> RSI["ResultInterface"]
LI["LifecycleInterface"] --> RSI
```

图表来源
- [DBCoreServiceProvider.php:140-142](file://src/DBCoreServiceProvider.php#L140-L142)
- [SupportManager.php:28-37](file://src/Support/SupportManager.php#L28-L37)
- [ModuleManifest.php:7-7](file://src/Support/ModuleManifest.php#L7-L7)
- [ModuleStatus.php:15-15](file://src/Support/Enums/ModuleStatus.php#L15-L15)
- [ContextInterface.php:19-29](file://src/Support/Contracts/ContextInterface.php#L19-L29)
- [ResultInterface.php:20-59](file://src/Support/Contracts/ResultInterface.php#L20-L59)
- [LifecycleInterface.php:21-58](file://src/Support/Contracts/LifecycleInterface.php#L21-L58)

章节来源
- [DBCoreServiceProvider.php:140-142](file://src/DBCoreServiceProvider.php#L140-L142)
- [SupportManager.php:1-120](file://src/Support/SupportManager.php#L1-L120)

## 性能考量
- Support 层采用不可变值对象与数组集合，避免共享可变状态带来的锁竞争与竞态
- SupportManager 的清单查询为 O(1) 访问（基于 identifier 键），状态过滤为线性扫描，适合模块数量有限的场景
- toArray 快照仅包含非敏感元数据，适合日志与调试输出
- 建议在模块注册阶段集中完成，避免运行时频繁写入

## 故障排查指南
- 无法获取 SupportManager
  - 确认 ServiceProvider 的 register() 已执行且未被宿主禁用
  - 检查 config('dbcore.enabled') 是否为 true
- 查询不到模块清单
  - 确认模块已在 boot 阶段向 SupportManager::register() 注册
  - 检查 identifier 是否正确
- 状态判断不符合预期
  - 确认 ModuleManifest.status() 与 ModuleStatus.isAvailable() 的语义
  - 使用 manifestsByStatus() 或 availableManifests() 获取精确结果

章节来源
- [DBCoreServiceProvider.php:84-86](file://src/DBCoreServiceProvider.php#L84-L86)
- [SupportManager.php:63-94](file://src/Support/SupportManager.php#L63-L94)
- [ModuleStatus.php:42-45](file://src/Support/Enums/ModuleStatus.php#L42-L45)

## 结论
Support 支撑模块通过不可变值对象、契约与统一协调器，为 DBCore 提供了稳定、可扩展的基础设施。它不承载业务，却为所有模块提供一致的上下文、清单、状态与结果表达方式，是 DBCore 的“地基”。遵循本文档的使用与扩展建议，可确保模块间协作的一致性与可维护性。

## 附录

### 使用示例与最佳实践
- 基础使用
  - 通过 IoC 容器注入 SupportManager，获取 AppContext 与模块清单
  - 在模块 boot 阶段注册 ModuleManifest
- 配置选项
  - config('dbcore.enabled') 控制包整体启用
  - config('dbcore.modules.*') 控制各模块启用
- 扩展点
  - 自定义上下文：实现 ContextInterface 并通过 SupportManager.context() 传递
  - 自定义结果：实现 ResultInterface 并在生命周期动作中返回
  - 自定义状态：实现 HasStatusInterface 以参与通用状态判断

章节来源
- [DBCore-Developer-Guide-08-Support-Module.md:98-161](file://docs/DBCore-Developer-Guide-08-Support-Module.md#L98-L161)
- [DBCoreServiceProvider.php:84-103](file://src/DBCoreServiceProvider.php#L84-L103)