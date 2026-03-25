# Plugin 插件模块接口

<cite>
**本文档引用的文件**
- [src/Plugin/Contracts/PluginManagerInterface.php](file://src/Plugin/Contracts/PluginManagerInterface.php)
- [src/Plugin/Contracts/PluginRepositoryInterface.php](file://src/Plugin/Contracts/PluginRepositoryInterface.php)
- [src/Plugin/Contracts/PluginLifecycleInterface.php](file://src/Plugin/Contracts/PluginLifecycleInterface.php)
- [src/Plugin/Managers/PluginManager.php](file://src/Plugin/Managers/PluginManager.php)
- [src/Plugin/Data/PluginManifest.php](file://src/Plugin/Data/PluginManifest.php)
- [src/Plugin/Data/PluginState.php](file://src/Plugin/Data/PluginState.php)
- [src/Plugin/Enums/PluginStatus.php](file://src/Plugin/Enums/PluginStatus.php)
- [src/Plugin/PluginDiscoverer.php](file://src/Plugin/PluginDiscoverer.php)
- [src/Plugin/PluginRegistry.php](file://src/Plugin/PluginRegistry.php)
- [src/Plugin/PluginManifestReader.php](file://src/Plugin/PluginManifestReader.php)
- [src/Plugin/Events/PluginInstalling.php](file://src/Plugin/Events/PluginInstalling.php)
- [src/Plugin/Events/PluginInstalled.php](file://src/Plugin/Events/PluginInstalled.php)
- [src/Plugin/Events/PluginEnabled.php](file://src/Plugin/Events/PluginEnabled.php)
- [src/Plugin/Events/PluginDisabled.php](file://src/Plugin/Events/PluginDisabled.php)
- [src/Plugin/Events/PluginEnabling.php](file://src/Plugin/Events/PluginEnabling.php)
- [src/Plugin/Events/PluginDisabling.php](file://src/Plugin/Events/PluginDisabling.php)
- [src/Plugin/Events/PluginUninstalling.php](file://src/Plugin/Events/PluginUninstalling.php)
- [src/Plugin/Events/PluginUninstalled.php](file://src/Plugin/Events/PluginUninstalled.php)
- [src/Plugin/Exceptions/InvalidPluginException.php](file://src/Plugin/Exceptions/InvalidPluginException.php)
- [src/Plugin/Exceptions/PluginNotFoundException.php](file://src/Plugin/Exceptions/PluginNotFoundException.php)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖分析](#依赖分析)
7. [性能考虑](#性能考虑)
8. [故障排查指南](#故障排查指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件为 DBCore 插件模块的完整 API 参考文档，聚焦于插件管理器、存储库、生命周期管理与插件接口的公共方法。文档涵盖：
- 插件管理器接口与实现的 API 签名、参数、返回值与异常处理
- 插件清单与状态的数据结构定义
- 插件发现、注册、启用、禁用、卸载的完整流程
- 生命周期事件与仓储契约
- 开发示例、最佳实践与常见问题排查

## 项目结构
插件模块采用分层与契约驱动设计，主要文件组织如下：
- Contracts：插件管理器、仓储与生命周期契约
- Managers：插件生命周期管理器实现
- Data：插件清单与状态值对象
- Enums：插件状态枚举
- Events：生命周期事件对象
- Exceptions：插件相关异常
- PluginDiscoverer、PluginRegistry、PluginManifestReader：发现与注册表工具

```mermaid
graph TB
subgraph "插件模块"
PMI["PluginManagerInterface<br/>插件管理器契约"]
PRI["PluginRepositoryInterface<br/>插件仓储契约"]
PLI["PluginLifecycleInterface<br/>生命周期契约"]
PM["PluginManager<br/>生命周期管理器实现"]
PR["PluginRegistry<br/>内存注册表"]
PDR["PluginDiscoverer<br/>插件发现器"]
PMR["PluginManifestReader<br/>清单读取器"]
PMF["PluginManifest<br/>插件清单"]
PST["PluginState<br/>插件状态"]
PS["PluginStatus<br/>状态枚举"]
EVI["PluginInstalling/Installed/Enabling/Enabled/Disabling/Disabled/Uninstalling/Uninstalled<br/>生命周期事件"]
end
PMI --> PM
PRI --> PM
PLI --> PM
PM --> PR
PM --> PRI
PM --> EVI
PDR --> PR
PMR --> PR
PR --> PMF
PM --> PST
PST --> PS
```

图表来源
- [src/Plugin/Contracts/PluginManagerInterface.php:20-98](file://src/Plugin/Contracts/PluginManagerInterface.php#L20-L98)
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)
- [src/Plugin/Contracts/PluginLifecycleInterface.php:21-21](file://src/Plugin/Contracts/PluginLifecycleInterface.php#L21-L21)
- [src/Plugin/Managers/PluginManager.php:44-347](file://src/Plugin/Managers/PluginManager.php#L44-L347)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/PluginDiscoverer.php:34-97](file://src/Plugin/PluginDiscoverer.php#L34-L97)
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)
- [src/Plugin/Data/PluginManifest.php:23-144](file://src/Plugin/Data/PluginManifest.php#L23-L144)
- [src/Plugin/Data/PluginState.php:21-164](file://src/Plugin/Data/PluginState.php#L21-L164)
- [src/Plugin/Enums/PluginStatus.php:16-54](file://src/Plugin/Enums/PluginStatus.php#L16-L54)

章节来源
- [src/Plugin/Contracts/PluginManagerInterface.php:20-98](file://src/Plugin/Contracts/PluginManagerInterface.php#L20-L98)
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)
- [src/Plugin/Contracts/PluginLifecycleInterface.php:21-21](file://src/Plugin/Contracts/PluginLifecycleInterface.php#L21-L21)
- [src/Plugin/Managers/PluginManager.php:44-347](file://src/Plugin/Managers/PluginManager.php#L44-L347)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/PluginDiscoverer.php:34-97](file://src/Plugin/PluginDiscoverer.php#L34-L97)
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)
- [src/Plugin/Data/PluginManifest.php:23-144](file://src/Plugin/Data/PluginManifest.php#L23-L144)
- [src/Plugin/Data/PluginState.php:21-164](file://src/Plugin/Data/PluginState.php#L21-L164)
- [src/Plugin/Enums/PluginStatus.php:16-54](file://src/Plugin/Enums/PluginStatus.php#L16-L54)

## 核心组件
本节概述插件模块的关键公共 API 与数据结构。

- 插件管理器契约（PluginManagerInterface）
  - 方法概览：all、find、getState、isInstalled、isEnabled、install、enable、disable、uninstall、checkDependencies
  - 返回类型：数组、可空对象或 OperationResult
  - 异常：通过 OperationResult 的 success/failure/skipped 语义表达，不抛出业务异常
- 插件状态仓储契约（PluginRepositoryInterface）
  - 方法概览：all、find、save、delete
  - 返回类型：数组、可空对象或布尔值
- 插件生命周期契约（PluginLifecycleInterface）
  - 继承自 Support 模块的 LifecycleInterface，统一 install/enabled/disable/uninstall 语义
- 插件清单（PluginManifest）
  - 字段：name、version、description、dependencies、providers、metadata
  - 方法：fromArray、getName、getVersion、getDescription、getDependencies、getProviders、getMetadata、hasDependencies、toArray
- 插件状态（PluginState）
  - 字段：name、status、version、installedAt、enabledAt、extra
  - 方法：fromArray、getName、getStatus、getVersion、getInstalledAt、getEnabledAt、getExtra、isInstalled、isEnabled、withStatus、toArray
- 插件状态枚举（PluginStatus）
  - 枚举值：Discovered、Installed、Enabled、Disabled、Uninstalled
  - 方法：isActive、label
- 插件发现器（PluginDiscoverer）
  - 方法：addPath、paths、discover、hasPaths
- 插件注册表（PluginRegistry）
  - 方法：set、add、all、find、has、clear、count
- 插件清单读取器（PluginManifestReader）
  - 方法：read、readAsManifest、validateRequiredFields、normalize、filterStringArray
- 生命周期事件（Events）
  - PluginInstalling、PluginInstalled、PluginEnabling、PluginEnabled、PluginDisabling、PluginDisabled、PluginUninstalling、PluginUninstalled
- 异常（Exceptions）
  - InvalidPluginException、PluginNotFoundException

章节来源
- [src/Plugin/Contracts/PluginManagerInterface.php:20-98](file://src/Plugin/Contracts/PluginManagerInterface.php#L20-L98)
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)
- [src/Plugin/Contracts/PluginLifecycleInterface.php:21-21](file://src/Plugin/Contracts/PluginLifecycleInterface.php#L21-L21)
- [src/Plugin/Data/PluginManifest.php:23-144](file://src/Plugin/Data/PluginManifest.php#L23-L144)
- [src/Plugin/Data/PluginState.php:21-164](file://src/Plugin/Data/PluginState.php#L21-L164)
- [src/Plugin/Enums/PluginStatus.php:16-54](file://src/Plugin/Enums/PluginStatus.php#L16-L54)
- [src/Plugin/PluginDiscoverer.php:34-97](file://src/Plugin/PluginDiscoverer.php#L34-L97)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)
- [src/Plugin/Events/PluginInstalling.php:16-54](file://src/Plugin/Events/PluginInstalling.php#L16-L54)
- [src/Plugin/Events/PluginInstalled.php:16-54](file://src/Plugin/Events/PluginInstalled.php#L16-L54)
- [src/Plugin/Events/PluginEnabled.php](file://src/Plugin/Events/PluginEnabled.php)
- [src/Plugin/Events/PluginDisabled.php](file://src/Plugin/Events/PluginDisabled.php)
- [src/Plugin/Events/PluginEnabling.php](file://src/Plugin/Events/PluginEnabling.php)
- [src/Plugin/Events/PluginDisabling.php](file://src/Plugin/Events/PluginDisabling.php)
- [src/Plugin/Events/PluginUninstalling.php](file://src/Plugin/Events/PluginUninstalling.php)
- [src/Plugin/Events/PluginUninstalled.php](file://src/Plugin/Events/PluginUninstalled.php)
- [src/Plugin/Exceptions/InvalidPluginException.php:15-49](file://src/Plugin/Exceptions/InvalidPluginException.php#L15-L49)
- [src/Plugin/Exceptions/PluginNotFoundException.php:15-46](file://src/Plugin/Exceptions/PluginNotFoundException.php#L15-L46)

## 架构总览
插件模块通过“发现—注册—生命周期管理—事件派发—状态持久化”的链路协同工作。管理器负责编排，注册表提供内存元信息，仓储负责状态持久化，事件用于解耦扩展。

```mermaid
sequenceDiagram
participant Dev as "调用方"
participant PM as "PluginManager"
participant PR as "PluginRegistry"
participant PRI as "PluginRepositoryInterface"
participant EV as "事件调度器"
Dev->>PM : 调用 install/enable/disable/uninstall
PM->>PR : find()/all()
PR-->>PM : PluginManifest/数组
PM->>PRI : find()/save()/delete()
PRI-->>PM : PluginState/布尔
PM->>EV : dispatch(Installing/Installed/Enabling/Enabled/Disabling/Disabled/Uninstalling/Uninstalled)
EV-->>PM : 事件处理完成
PM-->>Dev : OperationResult
```

图表来源
- [src/Plugin/Managers/PluginManager.php:44-347](file://src/Plugin/Managers/PluginManager.php#L44-L347)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)

## 详细组件分析

### 插件管理器（PluginManagerInterface 与 PluginManager 实现）
- 方法与行为要点
  - all：返回所有已发现插件的清单集合（键为 identifier）
  - find：按标识符查找插件清单，未发现返回 null
  - getState/isInstalled/isEnabled：查询持久化状态与安装/启用状态
  - install：幂等安装；前置条件为插件已被发现；依赖检查；派发 Installing/Installed 事件；返回 OperationResult
  - enable：幂等启用；前置条件为已安装；依赖检查；派发 Enabling/Enabled 事件；返回 OperationResult
  - disable：幂等禁用；派发 Disabling/Disabled 事件；返回 OperationResult
  - uninstall：幂等卸载；前置条件为已禁用；派发 Uninstalling/Uninstalled 事件；返回 OperationResult
  - checkDependencies：检查依赖是否满足（依赖需在发现列表中且已安装）

```mermaid
classDiagram
class PluginManagerInterface {
+all() array
+find(plugin) PluginManifest?
+getState(plugin) PluginState?
+isInstalled(plugin) bool
+isEnabled(plugin) bool
+install(plugin, payload) OperationResult
+enable(plugin, payload) OperationResult
+disable(plugin, payload) OperationResult
+uninstall(plugin, payload) OperationResult
+checkDependencies(plugin) OperationResult
}
class PluginManager {
+__construct(registry, repository, dispatcher?)
+all() array
+find(plugin) PluginManifest?
+getState(plugin) PluginState?
+isInstalled(plugin) bool
+isEnabled(plugin) bool
+install(plugin, payload) OperationResult
+enable(plugin, payload) OperationResult
+disable(plugin, payload) OperationResult
+uninstall(plugin, payload) OperationResult
+checkDependencies(plugin) OperationResult
-dispatch(event) void
}
PluginManagerInterface <|.. PluginManager
```

图表来源
- [src/Plugin/Contracts/PluginManagerInterface.php:20-98](file://src/Plugin/Contracts/PluginManagerInterface.php#L20-L98)
- [src/Plugin/Managers/PluginManager.php:44-347](file://src/Plugin/Managers/PluginManager.php#L44-L347)

章节来源
- [src/Plugin/Contracts/PluginManagerInterface.php:20-98](file://src/Plugin/Contracts/PluginManagerInterface.php#L20-L98)
- [src/Plugin/Managers/PluginManager.php:44-347](file://src/Plugin/Managers/PluginManager.php#L44-L347)

### 插件状态仓储（PluginRepositoryInterface）
- 职责：封装状态的读取、保存与删除
- 方法：all、find、save、delete
- 设计：对 PluginManager 隐藏底层存储细节（数据库/文件/缓存）

```mermaid
classDiagram
class PluginRepositoryInterface {
+all() array
+find(plugin) PluginState?
+save(state) PluginState
+delete(plugin) bool
}
```

图表来源
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)

章节来源
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)

### 插件生命周期契约（PluginLifecycleInterface）
- 继承自 Support 模块的 LifecycleInterface，统一生命周期动作语义与返回类型

章节来源
- [src/Plugin/Contracts/PluginLifecycleInterface.php:21-21](file://src/Plugin/Contracts/PluginLifecycleInterface.php#L21-L21)

### 插件清单（PluginManifest）
- 数据结构：name、version、description、dependencies、providers、metadata
- 方法：fromArray、toArray、各 getter、hasDependencies
- 用途：承载插件声明元数据，跨模块传递与持久化

```mermaid
classDiagram
class PluginManifest {
-name string
-version string
-description string
-dependencies array
-providers array
-metadata array
+fromArray(data) PluginManifest
+getName() string
+getVersion() string
+getDescription() string
+getDependencies() array
+getProviders() array
+getMetadata() array
+hasDependencies() bool
+toArray() array
}
```

图表来源
- [src/Plugin/Data/PluginManifest.php:23-144](file://src/Plugin/Data/PluginManifest.php#L23-L144)

章节来源
- [src/Plugin/Data/PluginManifest.php:23-144](file://src/Plugin/Data/PluginManifest.php#L23-L144)

### 插件状态（PluginState）
- 数据结构：name、status、version、installedAt、enabledAt、extra
- 方法：fromArray、各 getter、isInstalled、isEnabled、withStatus、toArray
- 用途：承载持久化状态，与清单分离

```mermaid
classDiagram
class PluginState {
-name string
-status string
-version string?
-installedAt string?
-enabledAt string?
-extra array
+fromArray(data) PluginState
+getName() string
+getStatus() string
+getVersion() string?
+getInstalledAt() string?
+getEnabledAt() string?
+getExtra() array
+isInstalled() bool
+isEnabled() bool
+withStatus(status) PluginState
+toArray() array
}
```

图表来源
- [src/Plugin/Data/PluginState.php:21-164](file://src/Plugin/Data/PluginState.php#L21-L164)

章节来源
- [src/Plugin/Data/PluginState.php:21-164](file://src/Plugin/Data/PluginState.php#L21-L164)

### 插件状态枚举（PluginStatus）
- 枚举值：Discovered、Installed、Enabled、Disabled、Uninstalled
- 方法：isActive、label

章节来源
- [src/Plugin/Enums/PluginStatus.php:16-54](file://src/Plugin/Enums/PluginStatus.php#L16-L54)

### 插件发现器（PluginDiscoverer）
- 职责：注册扫描路径，提供 discover 能力（当前阶段为预留）
- 方法：addPath、paths、discover、hasPaths

章节来源
- [src/Plugin/PluginDiscoverer.php:34-97](file://src/Plugin/PluginDiscoverer.php#L34-L97)

### 插件注册表（PluginRegistry）
- 职责：内存中维护插件元信息集合
- 方法：set、add、all、find、has、clear、count

章节来源
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)

### 插件清单读取器（PluginManifestReader）
- 职责：读取 plugin.json，校验必填字段，标准化为内部结构
- 方法：read、readAsManifest、validateRequiredFields、normalize、filterStringArray

章节来源
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)

### 生命周期事件（Events）
- 事件类型：Installing、Installed、Enabling、Enabled、Disabling、Disabled、Uninstalling、Uninstalled
- 用途：在关键生命周期节点派发，供监听方执行前置校验或后置操作

章节来源
- [src/Plugin/Events/PluginInstalling.php:16-54](file://src/Plugin/Events/PluginInstalling.php#L16-L54)
- [src/Plugin/Events/PluginInstalled.php:16-54](file://src/Plugin/Events/PluginInstalled.php#L16-L54)
- [src/Plugin/Events/PluginEnabled.php](file://src/Plugin/Events/PluginEnabled.php)
- [src/Plugin/Events/PluginDisabled.php](file://src/Plugin/Events/PluginDisabled.php)
- [src/Plugin/Events/PluginEnabling.php](file://src/Plugin/Events/PluginEnabling.php)
- [src/Plugin/Events/PluginDisabling.php](file://src/Plugin/Events/PluginDisabling.php)
- [src/Plugin/Events/PluginUninstalling.php](file://src/Plugin/Events/PluginUninstalling.php)
- [src/Plugin/Events/PluginUninstalled.php](file://src/Plugin/Events/PluginUninstalled.php)

### 异常（Exceptions）
- InvalidPluginException：插件无效异常
- PluginNotFoundException：插件未找到异常

章节来源
- [src/Plugin/Exceptions/InvalidPluginException.php:15-49](file://src/Plugin/Exceptions/InvalidPluginException.php#L15-L49)
- [src/Plugin/Exceptions/PluginNotFoundException.php:15-46](file://src/Plugin/Exceptions/PluginNotFoundException.php#L15-L46)

## 依赖分析
- 管理器依赖
  - PluginRegistry：提供已发现插件清单
  - PluginRepositoryInterface：提供状态持久化
  - Dispatcher：可选，用于派发生命周期事件
- 数据模型依赖
  - PluginState 依赖 PluginStatus
  - PluginManager 返回的 OperationResult 作为统一结果载体
- 发现与注册
  - PluginManifestReader 与 PluginRegistry 协作，将解析后的清单写入内存注册表
  - PluginDiscoverer 为后续阶段预留扩展点

```mermaid
graph LR
PM["PluginManager"] --> PR["PluginRegistry"]
PM --> PRI["PluginRepositoryInterface"]
PM --> EV["Dispatcher"]
PM --> PS["PluginStatus"]
PMR["PluginManifestReader"] --> PR
PDR["PluginDiscoverer"] -.-> PR
```

图表来源
- [src/Plugin/Managers/PluginManager.php:44-347](file://src/Plugin/Managers/PluginManager.php#L44-L347)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)
- [src/Plugin/PluginDiscoverer.php:34-97](file://src/Plugin/PluginDiscoverer.php#L34-L97)
- [src/Plugin/Enums/PluginStatus.php:16-54](file://src/Plugin/Enums/PluginStatus.php#L16-L54)

章节来源
- [src/Plugin/Managers/PluginManager.php:44-347](file://src/Plugin/Managers/PluginManager.php#L44-L347)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)
- [src/Plugin/PluginDiscoverer.php:34-97](file://src/Plugin/PluginDiscoverer.php#L34-L97)
- [src/Plugin/Enums/PluginStatus.php:16-54](file://src/Plugin/Enums/PluginStatus.php#L16-L54)

## 性能考虑
- 幂等性：安装、启用、禁用、卸载均为幂等，避免重复 IO 与事件派发
- 事件派发：通过可选的 Dispatcher 松耦合，便于测试与性能优化
- 注册表：内存中维护，查询 O(1)，适合高频读取
- 依赖检查：最小实现仅检查依赖是否已发现且已安装，复杂场景可扩展
- 清单读取：对必填字段进行最小校验，失败时返回 null，避免单点阻断

## 故障排查指南
- 安装失败
  - 现象：返回 failure，message 包含未满足依赖列表
  - 排查：确认依赖插件已在发现列表中且已安装
- 启用失败
  - 现象：返回 failure，提示未安装
  - 排查：先执行 install，再执行 enable
- 卸载失败
  - 现象：返回 failure，提示需先禁用
  - 排查：先执行 disable，再执行 uninstall
- 事件未触发
  - 现象：监听不到生命周期事件
  - 排查：确认 Dispatcher 注入且事件监听器已注册
- 清单读取失败
  - 现象：read 返回 null，errors 收集到具体原因
  - 排查：检查 plugin.json 路径、权限、JSON 格式与必填字段

章节来源
- [src/Plugin/Managers/PluginManager.php:129-303](file://src/Plugin/Managers/PluginManager.php#L129-L303)
- [src/Plugin/PluginManifestReader.php:53-117](file://src/Plugin/PluginManifestReader.php#L53-L117)
- [src/Plugin/Exceptions/PluginNotFoundException.php:15-46](file://src/Plugin/Exceptions/PluginNotFoundException.php#L15-L46)
- [src/Plugin/Exceptions/InvalidPluginException.php:15-49](file://src/Plugin/Exceptions/InvalidPluginException.php#L15-L49)

## 结论
本 API 参考文档梳理了插件模块的契约、实现、数据结构与事件机制，明确了发现—注册—生命周期管理—事件—持久化的完整链路。通过幂等设计与 OperationResult 统一返回语义，系统在保证稳定性的同时提供了良好的扩展性与可观测性。

## 附录

### 插件清单与状态的数据结构
- 插件清单（PluginManifest）
  - 字段：name、version、description、dependencies、providers、metadata
  - 用途：声明元数据，跨模块传递与持久化
- 插件状态（PluginState）
  - 字段：name、status、version、installedAt、enabledAt、extra
  - 用途：持久化状态记录，与清单分离

章节来源
- [src/Plugin/Data/PluginManifest.php:23-144](file://src/Plugin/Data/PluginManifest.php#L23-L144)
- [src/Plugin/Data/PluginState.php:21-164](file://src/Plugin/Data/PluginState.php#L21-L164)

### 生命周期事件一览
- Installing/Installed：安装前后
- Enabling/Enabled：启用前后
- Disabling/Disabled：禁用前后
- Uninstalling/Uninstalled：卸载前后

章节来源
- [src/Plugin/Events/PluginInstalling.php:16-54](file://src/Plugin/Events/PluginInstalling.php#L16-L54)
- [src/Plugin/Events/PluginInstalled.php:16-54](file://src/Plugin/Events/PluginInstalled.php#L16-L54)
- [src/Plugin/Events/PluginEnabled.php](file://src/Plugin/Events/PluginEnabled.php)
- [src/Plugin/Events/PluginDisabled.php](file://src/Plugin/Events/PluginDisabled.php)
- [src/Plugin/Events/PluginEnabling.php](file://src/Plugin/Events/PluginEnabling.php)
- [src/Plugin/Events/PluginDisabling.php](file://src/Plugin/Events/PluginDisabling.php)
- [src/Plugin/Events/PluginUninstalling.php](file://src/Plugin/Events/PluginUninstalling.php)
- [src/Plugin/Events/PluginUninstalled.php](file://src/Plugin/Events/PluginUninstalled.php)

### 插件发现、注册、启用、禁用、卸载流程图
```mermaid
flowchart TD
Start(["开始"]) --> Discover["发现插件<br/>PluginManifestReader/PluginDiscoverer"]
Discover --> Register["注册到内存注册表<br/>PluginRegistry"]
Register --> Install["安装插件<br/>PluginManager.install()"]
Install --> Enable["启用插件<br/>PluginManager.enable()"]
Enable --> Disable["禁用插件<br/>PluginManager.disable()"]
Disable --> Uninstall["卸载插件<br/>PluginManager.uninstall()"]
Install --> Uninstall
Uninstall --> End(["结束"])
```

图表来源
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/Managers/PluginManager.php:129-303](file://src/Plugin/Managers/PluginManager.php#L129-L303)