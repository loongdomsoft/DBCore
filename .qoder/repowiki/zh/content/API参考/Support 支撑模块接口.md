# Support 支撑模块接口

<cite>
**本文引用的文件**
- [ContextInterface.php](file://src\Support\Contracts\ContextInterface.php)
- [HasIdentifierInterface.php](file://src\Support\Contracts\HasIdentifierInterface.php)
- [HasStatusInterface.php](file://src\Support\Contracts\HasStatusInterface.php)
- [LifecycleInterface.php](file://src\Support\Contracts\LifecycleInterface.php)
- [ManagerInterface.php](file://src\Support\Contracts\ManagerInterface.php)
- [ResultInterface.php](file://src\Support\Contracts\ResultInterface.php)
- [AppContext.php](file://src\Support\Contexts\AppContext.php)
- [ModuleStatus.php](file://src\Support\Enums\ModuleStatus.php)
- [OperationResult.php](file://src\Support\Results\OperationResult.php)
- [SupportManager.php](file://src\Support\SupportManager.php)
- [HasName.php](file://src\Support\Concerns\HasName.php)
- [AppContextTest.php](file://tests\Unit\Support\Contexts\AppContextTest.php)
- [OperationResultTest.php](file://tests\Unit\Support\Results\OperationResultTest.php)
- [DBCore-Developer-Guide-08-Support-Module.md](file://docs\DBCore-Developer-Guide-08-Support-Module.md)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖分析](#依赖分析)
7. [性能考量](#性能考量)
8. [故障排查指南](#故障排查指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件为 DBCore 支撑模块（Support）的完整 API 参考文档，聚焦以下契约与实现：
- 应用上下文契约与实现：ContextInterface、AppContext
- 标识符契约：HasIdentifierInterface
- 状态契约：HasStatusInterface
- 生命周期契约：LifecycleInterface
- 管理器标识契约：ManagerInterface
- 结果封装契约与实现：ResultInterface、OperationResult
- 支撑管理器：SupportManager
- 相关数据模型与工具：ModuleStatus、HasName Trait

文档涵盖接口签名、参数类型、返回值、异常处理、使用场景、最佳实践与接口间关系，并提供可视化图示帮助理解。

## 项目结构
Support 模块位于 src\Support 下，采用“契约 + 实现 + 数据模型 + 管理器”的分层组织方式：
- Contracts：定义通用契约（接口）
- Contexts：上下文值对象实现
- Enums：通用枚举
- Results：统一结果封装实现
- Concerns：可复用的 Trait
- SupportManager：支撑层入口管理器

```mermaid
graph TB
subgraph "Support 契约"
CI["ContextInterface"]
HI["HasIdentifierInterface"]
HS["HasStatusInterface"]
LI["LifecycleInterface"]
MI["ManagerInterface"]
RI["ResultInterface"]
end
subgraph "实现与模型"
AC["AppContext"]
MS["ModuleStatus"]
OR["OperationResult"]
SM["SupportManager"]
TN["HasName(Trait)"]
end
AC --> CI
OR --> RI
SM --> AC
SM --> MS
AC -.-> TN
```

图表来源
- [ContextInterface.php:1-31](file://src\Support\Contracts\ContextInterface.php#L1-L31)
- [HasIdentifierInterface.php:1-29](file://src\Support\Contracts\HasIdentifierInterface.php#L1-L29)
- [HasStatusInterface.php:1-37](file://src\Support\Contracts\HasStatusInterface.php#L1-L37)
- [LifecycleInterface.php:1-59](file://src\Support\Contracts\LifecycleInterface.php#L1-L59)
- [ManagerInterface.php:1-21](file://src\Support\Contracts\ManagerInterface.php#L1-L21)
- [ResultInterface.php:1-60](file://src\Support\Contracts\ResultInterface.php#L1-L60)
- [AppContext.php:1-96](file://src\Support\Contexts\AppContext.php#L1-L96)
- [ModuleStatus.php:1-60](file://src\Support\Enums\ModuleStatus.php#L1-L60)
- [OperationResult.php:1-150](file://src\Support\Results\OperationResult.php#L1-L150)
- [SupportManager.php:1-120](file://src\Support\SupportManager.php#L1-L120)
- [HasName.php:1-43](file://src\Support\Concerns\HasName.php#L1-L43)

章节来源
- [SupportManager.php:1-120](file://src\Support\SupportManager.php#L1-L120)
- [AppContext.php:1-96](file://src\Support\Contexts\AppContext.php#L1-L96)
- [OperationResult.php:1-150](file://src\Support\Results\OperationResult.php#L1-L150)
- [ModuleStatus.php:1-60](file://src\Support\Enums\ModuleStatus.php#L1-L60)
- [HasName.php:1-43](file://src\Support\Concerns\HasName.php#L1-L43)

## 核心组件
本节对各契约与实现进行要点梳理，便于快速查阅与对比。

- ContextInterface
  - 能力：提供不可变上下文的数组快照导出
  - 方法：toArray(): array
  - 用途：日志记录、调试输出、跨模块透传
  - 实现：AppContext

- HasIdentifierInterface
  - 能力：提供全局（或模块内）唯一标识符
  - 方法：getIdentifier(): string
  - 约定：snake_case 或 vendor/name；创建后不可变
  - 适用：模块、插件、驱动、服务提供者等

- HasStatusInterface
  - 能力：返回状态标识字符串与活跃性判断
  - 方法：getStatus(): string, isActive(): bool
  - 适用：模块、插件、任务等具有状态的对象

- LifecycleInterface
  - 能力：安装、启用、禁用、卸载四阶段生命周期
  - 方法：install(payload): ResultInterface, enable(payload): ResultInterface, disable(payload): ResultInterface, uninstall(payload): ResultInterface
  - 约定：payload 为可选参数；失败使用 ResultInterface 表达，必要时抛出 DBCoreException 子类

- ManagerInterface
  - 能力：作为所有 Manager 类的公共标识契约（轻量类型标记）

- ResultInterface
  - 能力：统一操作结果结构（成功/失败/跳过）
  - 方法：isSuccess(): bool, getStatus(): string, getMessage(): string, getData(): array, getMeta(): array, toArray(): array
  - 实现：OperationResult

- AppContext
  - 能力：应用级上下文值对象（不可变）
  - 字段：appName, environment, debug, extra
  - 方法：getters + toArray()

- ModuleStatus
  - 能力：模块状态枚举（Active/Inactive/Disabled/Pending）
  - 方法：isAvailable(): bool, label(): string

- SupportManager
  - 能力：持有 AppContext，管理模块清单集合，提供查询与过滤
  - 关键方法：context(), register(), manifest(), allManifests(), hasModule(), manifestsByStatus(), availableManifests()

- HasName
  - 能力：提供只读名称访问骨架（Trait）

章节来源
- [ContextInterface.php:1-31](file://src\Support\Contracts\ContextInterface.php#L1-L31)
- [HasIdentifierInterface.php:1-29](file://src\Support\Contracts\HasIdentifierInterface.php#L1-L29)
- [HasStatusInterface.php:1-37](file://src\Support\Contracts\HasStatusInterface.php#L1-L37)
- [LifecycleInterface.php:1-59](file://src\Support\Contracts\LifecycleInterface.php#L1-L59)
- [ManagerInterface.php:1-21](file://src\Support\Contracts\ManagerInterface.php#L1-L21)
- [ResultInterface.php:1-60](file://src\Support\Contracts\ResultInterface.php#L1-L60)
- [AppContext.php:1-96](file://src\Support\Contexts\AppContext.php#L1-L96)
- [ModuleStatus.php:1-60](file://src\Support\Enums\ModuleStatus.php#L1-L60)
- [OperationResult.php:1-150](file://src\Support\Results\OperationResult.php#L1-L150)
- [SupportManager.php:1-120](file://src\Support\SupportManager.php#L1-L120)
- [HasName.php:1-43](file://src\Support\Concerns\HasName.php#L1-L43)

## 架构总览
Support 模块作为 DBCore 最底层基础支撑层，向上提供统一契约与通用能力，向下不依赖任何上层模块。典型交互如下：

```mermaid
sequenceDiagram
participant Host as "宿主/模块"
participant SM as "SupportManager"
participant AC as "AppContext"
participant OR as "OperationResult"
Host->>SM : 注入/获取 SupportManager
Host->>SM : register(ModuleManifest)
Host->>SM : context()
SM-->>Host : AppContext
Host->>SM : manifestsByStatus(ModuleStatus)
SM-->>Host : 清单集合
Host->>OR : 使用 ResultInterface 统一返回
```

图表来源
- [SupportManager.php:1-120](file://src\Support\SupportManager.php#L1-L120)
- [AppContext.php:1-96](file://src\Support\Contexts\AppContext.php#L1-L96)
- [ResultInterface.php:1-60](file://src\Support\Contracts\ResultInterface.php#L1-L60)
- [OperationResult.php:1-150](file://src\Support\Results\OperationResult.php#L1-L150)

## 详细组件分析

### 应用上下文：ContextInterface 与 AppContext
- 设计要点
  - 不可变值对象，仅封装运行时元信息
  - 可序列化为数组，用于日志与透传
  - AppContext 提供应用名、环境、调试开关与扩展字段

- 接口与实现关系
  - AppContext 实现 ContextInterface
  - AppContext 暴露专用 getter 与 toArray()

- 使用场景
  - 日志记录上下文快照
  - 调试输出与跨模块传递
  - 作为 SupportManager 的上下文来源

- 最佳实践
  - 保持 extra 字段仅包含安全元数据
  - 避免在上下文中注入框架实例或业务逻辑

```mermaid
classDiagram
class ContextInterface {
+toArray() array
}
class AppContext {
-appName : string
-environment : string
-debug : bool
-extra : array
+getAppName() string
+getEnvironment() string
+isDebug() bool
+getExtra() array
+isProduction() bool
+toArray() array
}
AppContext ..|> ContextInterface
```

图表来源
- [ContextInterface.php:1-31](file://src\Support\Contracts\ContextInterface.php#L1-L31)
- [AppContext.php:1-96](file://src\Support\Contexts\AppContext.php#L1-L96)

章节来源
- [ContextInterface.php:1-31](file://src\Support\Contracts\ContextInterface.php#L1-L31)
- [AppContext.php:1-96](file://src\Support\Contexts\AppContext.php#L1-L96)
- [AppContextTest.php:1-53](file://tests\Unit\Support\Contexts\AppContextTest.php#L1-L53)

### 标识符接口：HasIdentifierInterface
- 设计要点
  - 为对象提供全局（或模块内）唯一标识符
  - 标识符格式建议 snake_case 或 vendor/name
  - 创建后不可变

- 使用场景
  - 模块、插件、驱动、服务提供者等注册表寻址
  - 作为清单集合的键值

- 最佳实践
  - 保持标识符稳定不变
  - 避免在标识符中包含业务语义

章节来源
- [HasIdentifierInterface.php:1-29](file://src\Support\Contracts\HasIdentifierInterface.php#L1-L29)

### 状态接口：HasStatusInterface
- 设计要点
  - 返回状态标识字符串与活跃性判断
  - “活跃”语义由实现类自定义（如插件 Enabled、模块 Active）

- 使用场景
  - 模块/插件状态查询与通用判断
  - 与 ModuleStatus 枚举配合使用

- 最佳实践
  - 状态字符串简洁明确
  - isActive() 语义与业务一致

章节来源
- [HasStatusInterface.php:1-37](file://src\Support\Contracts\HasStatusInterface.php#L1-L37)
- [ModuleStatus.php:1-60](file://src\Support\Enums\ModuleStatus.php#L1-L60)

### 生命周期接口：LifecycleInterface
- 设计要点
  - 四阶段：install、enable、disable、uninstall
  - 每个动作返回 ResultInterface
  - payload 为可选参数；失败使用 ResultInterface 表达，必要时抛出 DBCoreException 子类

- 使用场景
  - 插件生命周期管理
  - 具备生命周期的模块扩展

- 最佳实践
  - 将幂等判断放在动作内部，返回“跳过”结果
  - 失败路径通过 ResultInterface 明确表达

```mermaid
flowchart TD
Start(["开始"]) --> Install["install(payload)"]
Install --> Enable["enable(payload)"]
Enable --> Disable["disable(payload)"]
Disable --> Uninstall["uninstall(payload)"]
Uninstall --> End(["结束"])
```

图表来源
- [LifecycleInterface.php:1-59](file://src\Support\Contracts\LifecycleInterface.php#L1-L59)

章节来源
- [LifecycleInterface.php:1-59](file://src\Support\Contracts\LifecycleInterface.php#L1-L59)

### 管理器接口：ManagerInterface
- 设计要点
  - 作为所有 Manager 类的公共标识契约
  - 当前为轻量类型标记，后续可扩展通用能力

- 使用场景
  - IoC 容器中按接口绑定 Manager 单例
  - 类型检查或 instanceof 判断

章节来源
- [ManagerInterface.php:1-21](file://src\Support\Contracts\ManagerInterface.php#L1-L21)

### 结果封装：ResultInterface 与 OperationResult
- 设计要点
  - 统一操作结果结构：success/failure/skipped
  - 提供 isSuccess、getStatus、getMessage、getData、getMeta、toArray
  - OperationResult 为最终实现，提供 success/failure/skipped 静态工厂

- 使用场景
  - 所有 Manager、Service、生命周期动作的返回值
  - 调用方通过 isSuccess()/getStatus() 判断执行状态

- 最佳实践
  - 失败使用 failure，幂等跳过使用 skipped（仍视为成功）
  - data/meta 用于承载上下文与元信息

```mermaid
classDiagram
class ResultInterface {
+isSuccess() bool
+getStatus() string
+getMessage() string
+getData() array
+getMeta() array
+toArray() array
}
class OperationResult {
-success : bool
-status : string
-message : string
-data : array
-meta : array
+success(message, data, meta) self
+failure(message, data, meta) self
+skipped(message, data, meta) self
+isSuccess() bool
+getStatus() string
+getMessage() string
+getData() array
+getMeta() array
+toArray() array
}
OperationResult ..|> ResultInterface
```

图表来源
- [ResultInterface.php:1-60](file://src\Support\Contracts\ResultInterface.php#L1-L60)
- [OperationResult.php:1-150](file://src\Support\Results\OperationResult.php#L1-L150)

章节来源
- [ResultInterface.php:1-60](file://src\Support\Contracts\ResultInterface.php#L1-L60)
- [OperationResult.php:1-150](file://src\Support\Results\OperationResult.php#L1-L150)
- [OperationResultTest.php:1-71](file://tests\Unit\Support\Results\OperationResultTest.php#L1-L71)

### 支撑管理器：SupportManager
- 设计要点
  - 持有 AppContext，管理模块清单集合（以标识符为键）
  - 提供注册、查询、过滤与可用模块集合检索

- 关键方法
  - context(): AppContext
  - register(ModuleManifest): void
  - manifest(identifier): ?ModuleManifest
  - allManifests(): array
  - hasModule(identifier): bool
  - manifestsByStatus(status): array
  - availableManifests(): array

- 使用场景
  - 模块启动阶段注册清单
  - 查询模块状态与可用模块集合

```mermaid
classDiagram
class SupportManager {
-context : AppContext
-manifests : array
+__construct(context)
+context() AppContext
+register(manifest) void
+manifest(identifier) ModuleManifest?
+allManifests() array
+hasModule(identifier) bool
+manifestsByStatus(status) array
+availableManifests() array
}
class AppContext
class ModuleStatus
SupportManager --> AppContext : "持有"
SupportManager --> ModuleStatus : "过滤使用"
```

图表来源
- [SupportManager.php:1-120](file://src\Support\SupportManager.php#L1-L120)
- [AppContext.php:1-96](file://src\Support\Contexts\AppContext.php#L1-L96)
- [ModuleStatus.php:1-60](file://src\Support\Enums\ModuleStatus.php#L1-L60)

章节来源
- [SupportManager.php:1-120](file://src\Support\SupportManager.php#L1-L120)

### 数据模型与工具
- ModuleStatus
  - 状态：Active/Inactive/Disabled/Pending
  - 方法：isAvailable()、label()
- HasName Trait
  - 提供只读名称访问骨架（getName/hasName），适用于不可变对象

章节来源
- [ModuleStatus.php:1-60](file://src\Support\Enums\ModuleStatus.php#L1-L60)
- [HasName.php:1-43](file://src\Support\Concerns\HasName.php#L1-L43)

## 依赖分析
- 契约与实现
  - AppContext 实现 ContextInterface
  - OperationResult 实现 ResultInterface
- 管理器依赖
  - SupportManager 依赖 AppContext 与 ModuleStatus
- 测试验证
  - AppContextTest 验证构造、getter 与序列化
  - OperationResultTest 验证状态、数据与序列化

```mermaid
graph LR
AC["AppContext"] --> CI["ContextInterface"]
OR["OperationResult"] --> RI["ResultInterface"]
SM["SupportManager"] --> AC
SM --> MS["ModuleStatus"]
```

图表来源
- [AppContext.php:1-96](file://src\Support\Contexts\AppContext.php#L1-L96)
- [ContextInterface.php:1-31](file://src\Support\Contracts\ContextInterface.php#L1-L31)
- [OperationResult.php:1-150](file://src\Support\Results\OperationResult.php#L1-L150)
- [ResultInterface.php:1-60](file://src\Support\Contracts\ResultInterface.php#L1-L60)
- [SupportManager.php:1-120](file://src\Support\SupportManager.php#L1-L120)
- [ModuleStatus.php:1-60](file://src\Support\Enums\ModuleStatus.php#L1-L60)

章节来源
- [AppContextTest.php:1-53](file://tests\Unit\Support\Contexts\AppContextTest.php#L1-L53)
- [OperationResultTest.php:1-71](file://tests\Unit\Support\Results\OperationResultTest.php#L1-L71)

## 性能考量
- 不可变值对象（如 AppContext、ModuleStatus）减少并发修改开销，提升线程安全性
- OperationResult 结构简单，序列化成本低，适合高频日志与 API 输出
- SupportManager 的清单集合基于数组键值查找，注册与查询时间复杂度近似 O(1)

## 故障排查指南
- 结果状态判断
  - 使用 ResultInterface::isSuccess() 与 getStatus() 获取执行状态
  - 失败使用 failure，幂等跳过使用 skipped（仍视为成功）
- 生命周期失败处理
  - LifecycleInterface 动作失败应返回 ResultInterface，必要时抛出 DBCoreException 子类
- 上下文序列化
  - AppContext::toArray() 仅包含安全元数据，避免敏感信息泄露
- 管理器查询
  - 使用 hasModule() 判断是否存在，再用 manifest() 获取清单，避免未注册键访问

章节来源
- [ResultInterface.php:1-60](file://src\Support\Contracts\ResultInterface.php#L1-L60)
- [OperationResult.php:1-150](file://src\Support\Results\OperationResult.php#L1-L150)
- [LifecycleInterface.php:1-59](file://src\Support\Contracts\LifecycleInterface.php#L1-L59)
- [SupportManager.php:1-120](file://src\Support\SupportManager.php#L1-L120)

## 结论
Support 模块通过一组轻量而稳定的契约与实现，为 DBCore 提供统一的上下文、标识符、状态、生命周期、结果封装与管理器能力。遵循不可变、契约优先与多模块复用的设计原则，有助于构建高内聚、低耦合的模块生态。开发者在实现具体模块时，应优先使用这些契约与实现，确保一致性与可维护性。

## 附录
- 使用场景与最佳实践参考
  - Manager 返回值统一使用 OperationResult/ResultInterface
  - 各模块异常继承 DBCoreException
  - 具备生命周期的对象实现 LifecycleInterface
  - 模块清单通过 SupportManager::register() 注册
  - 新增 Support 能力需满足准入条件与排除条件

章节来源
- [DBCore-Developer-Guide-08-Support-Module.md:1-161](file://docs\DBCore-Developer-Guide-08-Support-Module.md#L1-L161)