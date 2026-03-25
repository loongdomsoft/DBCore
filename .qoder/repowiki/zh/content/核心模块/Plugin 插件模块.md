# Plugin 插件模块

<cite>
**本文引用的文件**
- [src/Plugin/Managers/PluginManager.php](file://src/Plugin/Managers/PluginManager.php)
- [src/Plugin/Data/PluginManifest.php](file://src/Plugin/Data/PluginManifest.php)
- [src/Plugin/Data/PluginState.php](file://src/Plugin/Data/PluginState.php)
- [src/Plugin/Enums/PluginStatus.php](file://src/Plugin/Enums/PluginStatus.php)
- [src/Plugin/Contracts/PluginManagerInterface.php](file://src/Plugin/Contracts/PluginManagerInterface.php)
- [src/Plugin/Events/PluginInstalled.php](file://src/Plugin/Events/PluginInstalled.php)
- [src/Plugin/Events/PluginEnabling.php](file://src/Plugin/Events/PluginEnabling.php)
- [src/Plugin/PluginDiscoverer.php](file://src/Plugin/PluginDiscoverer.php)
- [src/Plugin/PluginRegistry.php](file://src/Plugin/PluginRegistry.php)
- [src/Plugin/Contracts/PluginRepositoryInterface.php](file://src/Plugin/Contracts/PluginRepositoryInterface.php)
- [src/Plugin/PluginManifestReader.php](file://src/Plugin/PluginManifestReader.php)
- [docs/development/plugin-lifecycle.md](file://docs/development/plugin-lifecycle.md)
- [docs/development/manager-guidelines.md](file://docs/development/manager-guidelines.md)
- [docs/DBCore-Developer-Guide-09-Plugin-Module.md](file://docs/DBCore-Developer-Guide-09-Plugin-Module.md)
- [tests/Feature/Plugin/PluginManagerTest.php](file://tests/Feature/Plugin/PluginManagerTest.php)
- [tests/Unit/Plugin/Data/PluginManifestTest.php](file://tests/Unit/Plugin/Data/PluginManifestTest.php)
- [tests/Unit/Plugin/Data/PluginStateTest.php](file://tests/Unit/Plugin/Data/PluginStateTest.php)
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
本文件面向 DBShop/DBMall/DBErp 等宿主系统与插件开发者，系统化阐述 DBCore 插件模块的插件生命周期管理、动态发现机制与状态持久化能力。重点覆盖：
- PluginManager 的生命周期编排、幂等与事件派发
- PluginManifest 与 PluginState 的数据结构与序列化
- 插件事件系统的设计模式与监听实践
- 插件开发指南：接口实现、清单编写、依赖声明与测试策略
- 插件注册、激活、停用的实际流程与最佳实践

## 项目结构
围绕插件模块的关键文件组织如下：
- 管理层：PluginManager（生命周期编排）
- 数据层：PluginManifest（清单）、PluginState（状态）
- 枚举层：PluginStatus（状态枚举）
- 合同层：PluginManagerInterface、PluginRepositoryInterface
- 发现与注册：PluginDiscoverer、PluginRegistry、PluginManifestReader
- 事件层：PluginInstalling/Installed、PluginEnabling/Enabled、PluginDisabling/Disabled、PluginUninstalling/Uninstalled
- 文档与测试：生命周期手册、Manager 规范、使用指南与单元/特性测试

```mermaid
graph TB
subgraph "插件模块"
PM["PluginManager<br/>生命周期编排"]
PR["PluginRegistry<br/>内存注册表"]
PRR["PluginRepositoryInterface<br/>状态仓储契约"]
PMR["PluginManifestReader<br/>清单读取器"]
PD["PluginDiscoverer<br/>发现器预留"]
PS["PluginStatus<br/>状态枚举"]
PMF["PluginManifest<br/>插件清单"]
PST["PluginState<br/>插件状态"]
EVI["PluginInstalling/Installed"]
ENE["PluginEnabling/Enabled"]
EDD["PluginDisabling/Disabled"]
EUN["PluginUninstalling/Uninstalled"]
end
PM --> PR
PM --> PRR
PM --> PS
PM --> PMF
PM --> PST
PM --> EVI
PM --> ENE
PM --> EDD
PM --> EUN
PMR --> PR
PD -.-> PMR
```

**图表来源**
- [src/Plugin/Managers/PluginManager.php:44-347](file://src/Plugin/Managers/PluginManager.php#L44-L347)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)
- [src/Plugin/PluginDiscoverer.php:34-98](file://src/Plugin/PluginDiscoverer.php#L34-L98)
- [src/Plugin/Enums/PluginStatus.php:16-54](file://src/Plugin/Enums/PluginStatus.php#L16-L54)
- [src/Plugin/Data/PluginManifest.php:23-145](file://src/Plugin/Data/PluginManifest.php#L23-L145)
- [src/Plugin/Data/PluginState.php:21-165](file://src/Plugin/Data/PluginState.php#L21-L165)
- [src/Plugin/Events/PluginInstalled.php:16-55](file://src/Plugin/Events/PluginInstalled.php#L16-L55)
- [src/Plugin/Events/PluginEnabling.php:15-54](file://src/Plugin/Events/PluginEnabling.php#L15-L54)

**章节来源**
- [src/Plugin/Managers/PluginManager.php:24-43](file://src/Plugin/Managers/PluginManager.php#L24-L43)
- [src/Plugin/PluginRegistry.php:7-20](file://src/Plugin/PluginRegistry.php#L7-L20)
- [src/Plugin/PluginManifestReader.php:10-28](file://src/Plugin/PluginManifestReader.php#L10-L28)

## 核心组件
- PluginManager：统一生命周期入口，协调注册表、仓储与事件分发，提供 install/enable/disable/uninstall 的幂等操作与依赖检查。
- PluginManifest：插件声明信息的不可变值对象，承载 name/version/description/dependencies/providers/metadata。
- PluginState：插件持久化运行状态的不可变值对象，包含 name/status/version/installed_at/enabled_at/extra。
- PluginStatus：状态枚举，定义 discovered/installed/enabled/disabled/uninstalled 的流转与标签。
- PluginRepositoryInterface：状态仓储契约，屏蔽底层存储细节。
- PluginRegistry：内存注册表，维护已发现插件的元信息集合。
- PluginManifestReader：从插件目录解析 plugin.json，标准化为内部结构。
- PluginDiscoverer：发现器（预留），未来支持多来源扫描与缓存。

**章节来源**
- [src/Plugin/Contracts/PluginManagerInterface.php:20-99](file://src/Plugin/Contracts/PluginManagerInterface.php#L20-L99)
- [src/Plugin/Data/PluginManifest.php:23-145](file://src/Plugin/Data/PluginManifest.php#L23-L145)
- [src/Plugin/Data/PluginState.php:21-165](file://src/Plugin/Data/PluginState.php#L21-L165)
- [src/Plugin/Enums/PluginStatus.php:16-54](file://src/Plugin/Enums/PluginStatus.php#L16-L54)
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)
- [src/Plugin/PluginDiscoverer.php:34-98](file://src/Plugin/PluginDiscoverer.php#L34-L98)

## 架构总览
插件模块采用“管理层 + 数据层 + 事件层 + 发现/注册层”的分层设计，Manager 作为统一入口协调各组件，不直接操作数据库或渲染 UI，通过契约解耦仓储与事件。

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
-registry PluginRegistry
-repository PluginRepositoryInterface
-dispatcher Dispatcher?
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
class PluginRegistry {
-plugins array
+set(list) void
+add(array) void
+all() array
+find(alias) array?
+has(alias) bool
+clear() void
+count() int
}
class PluginRepositoryInterface {
+all() array
+find(plugin) PluginState?
+save(state) PluginState
+delete(plugin) bool
}
class PluginManifest {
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
class PluginState {
+fromArray(data) PluginState
+getName() string
+getStatus() string
+getVersion() ?string
+getInstalledAt() ?string
+getEnabledAt() ?string
+getExtra() array
+isInstalled() bool
+isEnabled() bool
+withStatus(status) PluginState
+toArray() array
}
class PluginStatus {
<<enumeration>>
+Discovered
+Installed
+Enabled
+Disabled
+Uninstalled
+isActive() bool
+label() string
}
PluginManager ..|> PluginManagerInterface
PluginManager --> PluginRegistry : "查询/写入"
PluginManager --> PluginRepositoryInterface : "状态持久化"
PluginManager --> PluginStatus : "状态值"
PluginManager --> PluginManifest : "读取清单"
PluginManager --> PluginState : "读取/写入状态"
```

**图表来源**
- [src/Plugin/Contracts/PluginManagerInterface.php:20-99](file://src/Plugin/Contracts/PluginManagerInterface.php#L20-L99)
- [src/Plugin/Managers/PluginManager.php:44-347](file://src/Plugin/Managers/PluginManager.php#L44-L347)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)
- [src/Plugin/Data/PluginManifest.php:23-145](file://src/Plugin/Data/PluginManifest.php#L23-L145)
- [src/Plugin/Data/PluginState.php:21-165](file://src/Plugin/Data/PluginState.php#L21-L165)
- [src/Plugin/Enums/PluginStatus.php:16-54](file://src/Plugin/Enums/PluginStatus.php#L16-L54)

## 详细组件分析

### PluginManager 生命周期管理
- 统一入口：提供 all/find/getState/isInstalled/isEnabled 等查询；install/enable/disable/uninstall 的幂等执行；checkDependencies 依赖检查。
- 事件机制：在 install/enable/disable/uninstall 前后派发对应事件，监听方可做审计、缓存清理等副作用。
- 仓储解耦：通过 PluginRepositoryInterface 读写状态，不直接依赖数据库。
- 幂等与返回值：所有生命周期动作返回 OperationResult，失败/跳过/成功语义清晰。

```mermaid
sequenceDiagram
participant Host as "宿主系统"
participant PM as "PluginManager"
participant Reg as "PluginRegistry"
participant Repo as "PluginRepositoryInterface"
participant Disp as "事件分发器"
Host->>PM : install(plugin, payload)
PM->>Reg : find(plugin)
Reg-->>PM : PluginManifest 或 null
alt 未发现
PM-->>Host : failure
else 已发现
PM->>Repo : find(plugin)
Repo-->>PM : PluginState 或 null
alt 已安装
PM-->>Host : skipped
else 未安装
PM->>PM : checkDependencies()
PM->>Disp : dispatch PluginInstalling
PM->>Repo : save(Installed)
PM->>Disp : dispatch PluginInstalled
PM-->>Host : success
end
end
```

**图表来源**
- [src/Plugin/Managers/PluginManager.php:129-167](file://src/Plugin/Managers/PluginManager.php#L129-L167)
- [src/Plugin/Managers/PluginManager.php:313-338](file://src/Plugin/Managers/PluginManager.php#L313-L338)
- [src/Plugin/Managers/PluginManager.php:343-346](file://src/Plugin/Managers/PluginManager.php#L343-L346)

**章节来源**
- [src/Plugin/Managers/PluginManager.php:119-167](file://src/Plugin/Managers/PluginManager.php#L119-L167)
- [src/Plugin/Managers/PluginManager.php:170-225](file://src/Plugin/Managers/PluginManager.php#L170-L225)
- [src/Plugin/Managers/PluginManager.php:227-261](file://src/Plugin/Managers/PluginManager.php#L227-L261)
- [src/Plugin/Managers/PluginManager.php:264-303](file://src/Plugin/Managers/PluginManager.php#L264-L303)
- [src/Plugin/Managers/PluginManager.php:305-338](file://src/Plugin/Managers/PluginManager.php#L305-L338)

### PluginManifest 清单数据结构
- 不可变值对象，承载插件声明元数据：name/version/description/dependencies/providers/metadata。
- fromArray/toArray 提供稳定的序列化结构，便于持久化与跨层传递。
- hasDependencies 与 getters 提供快速判断与访问。

```mermaid
flowchart TD
Start(["读取 plugin.json"]) --> Parse["解析 JSON"]
Parse --> Validate["校验必填字段"]
Validate --> |通过| Normalize["标准化字段<br/>alias→identifier, providers→extra.providers, path→extra.path"]
Validate --> |失败| Fail["返回 null 并收集错误"]
Normalize --> Build["构建 PluginManifest"]
Build --> End(["返回清单"])
Fail --> End
```

**图表来源**
- [src/Plugin/PluginManifestReader.php:53-117](file://src/Plugin/PluginManifestReader.php#L53-L117)
- [src/Plugin/PluginManifestReader.php:177-196](file://src/Plugin/PluginManifestReader.php#L177-L196)
- [src/Plugin/Data/PluginManifest.php:52-62](file://src/Plugin/Data/PluginManifest.php#L52-L62)
- [src/Plugin/Data/PluginManifest.php:133-143](file://src/Plugin/Data/PluginManifest.php#L133-L143)

**章节来源**
- [src/Plugin/Data/PluginManifest.php:23-145](file://src/Plugin/Data/PluginManifest.php#L23-L145)
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)

### PluginState 状态序列化机制
- 不可变值对象，状态字段以字符串存储（PluginStatus 枚举 backing value），时间字段使用 ISO 8601 字符串。
- withStatus 派生新实例，保持原实例不变，符合不可变设计。
- isInstalled/isEnabled 提供状态判断；toArray 用于持久化与日志记录。

```mermaid
flowchart TD
S0(["创建/读取 PluginState"]) --> Check["判断状态字符串"]
Check --> |installed/enabled| Installed["isInstalled=true"]
Check --> |disabled| Disabled["isInstalled=false"]
Check --> |uninstalled/discovered| NotInstalled["isInstalled=false"]
Installed --> EnableCheck{"是否为 enabled?"}
EnableCheck --> |是| True["isEnabled=true"]
EnableCheck --> |否| False["isEnabled=false"]
Disabled --> False
NotInstalled --> False
S0 --> WithStatus["withStatus(newStatus) 派生新实例"]
WithStatus --> S1(["返回新状态副本"])
```

**图表来源**
- [src/Plugin/Data/PluginState.php:116-127](file://src/Plugin/Data/PluginState.php#L116-L127)
- [src/Plugin/Data/PluginState.php:136-146](file://src/Plugin/Data/PluginState.php#L136-L146)
- [src/Plugin/Data/PluginState.php:153-163](file://src/Plugin/Data/PluginState.php#L153-L163)

**章节来源**
- [src/Plugin/Data/PluginState.php:21-165](file://src/Plugin/Data/PluginState.php#L21-L165)

### 插件事件系统设计模式
- 事件命名：Installing/Installed、Enabling/Enabled、Disabling/Disabled、Uninstalling/Uninstalled。
- 事件数据：携带 PluginManifest、当前 PluginState（首次安装为 null）与 payload。
- 监听建议：在 ServiceProvider 或 EventServiceProvider 中注册，用于审计、通知、初始化默认配置等；监听方不得反向修改 Manager 流程。

```mermaid
sequenceDiagram
participant PM as "PluginManager"
participant Disp as "事件分发器"
participant L1 as "监听器A"
participant L2 as "监听器B"
PM->>Disp : dispatch PluginInstalling
Disp-->>L1 : PluginInstalling
Disp-->>L2 : PluginInstalling
PM->>PM : 写入 Installed 状态
PM->>Disp : dispatch PluginInstalled
Disp-->>L1 : PluginInstalled
Disp-->>L2 : PluginInstalled
```

**图表来源**
- [src/Plugin/Managers/PluginManager.php:152-164](file://src/Plugin/Managers/PluginManager.php#L152-L164)
- [src/Plugin/Events/PluginInstalled.php:16-55](file://src/Plugin/Events/PluginInstalled.php#L16-L55)
- [src/Plugin/Events/PluginEnabling.php:15-54](file://src/Plugin/Events/PluginEnabling.php#L15-L54)

**章节来源**
- [src/Plugin/Events/PluginInstalled.php:16-55](file://src/Plugin/Events/PluginInstalled.php#L16-L55)
- [src/Plugin/Events/PluginEnabling.php:15-54](file://src/Plugin/Events/PluginEnabling.php#L15-L54)
- [docs/development/plugin-lifecycle.md:157-198](file://docs/development/plugin-lifecycle.md#L157-L198)

### 动态发现机制
- PluginManifestReader：从插件目录读取 plugin.json，进行必填字段校验与标准化，返回内部结构或 null（通过引用收集错误）。
- PluginRegistry：内存注册表，接收标准化数组并以 identifier 为键存储，支持批量 set/add/find/has/clear/count。
- PluginDiscoverer：预留扩展点，当前阶段由 PluginManager::scan() 直接使用 PluginManifestReader 完成发现。

```mermaid
flowchart TD
A["扫描 scan_paths"] --> B["遍历插件目录"]
B --> C["读取 plugin.json"]
C --> D{"读取成功？"}
D --> |否| E["记录错误并跳过"]
D --> |是| F["解析 JSON 并校验必填字段"]
F --> G{"校验通过？"}
G --> |否| E
G --> |是| H["标准化字段"]
H --> I["写入 PluginRegistry"]
I --> J["继续下一个插件"]
E --> J
J --> K["返回发现结果"]
```

**图表来源**
- [src/Plugin/PluginManifestReader.php:53-117](file://src/Plugin/PluginManifestReader.php#L53-L117)
- [src/Plugin/PluginManifestReader.php:177-196](file://src/Plugin/PluginManifestReader.php#L177-L196)
- [src/Plugin/PluginRegistry.php:40-68](file://src/Plugin/PluginRegistry.php#L40-L68)
- [src/Plugin/PluginDiscoverer.php:84-88](file://src/Plugin/PluginDiscoverer.php#L84-L88)

**章节来源**
- [src/Plugin/PluginManifestReader.php:29-218](file://src/Plugin/PluginManifestReader.php#L29-L218)
- [src/Plugin/PluginRegistry.php:21-118](file://src/Plugin/PluginRegistry.php#L21-L118)
- [src/Plugin/PluginDiscoverer.php:34-98](file://src/Plugin/PluginDiscoverer.php#L34-L98)

### 状态持久化与仓储契约
- PluginRepositoryInterface：定义 all/find/save/delete，屏蔽底层存储差异（数据库/文件/缓存）。
- PluginManager 通过 repository.find/save/delete 读写 PluginState，不直接操作数据库。
- 当前阶段 DatabasePluginRepository 为后置实现，测试中使用 InMemoryPluginRepository。

**章节来源**
- [src/Plugin/Contracts/PluginRepositoryInterface.php:24-53](file://src/Plugin/Contracts/PluginRepositoryInterface.php#L24-L53)
- [src/Plugin/Managers/PluginManager.php:95-98](file://src/Plugin/Managers/PluginManager.php#L95-L98)
- [src/Plugin/Managers/PluginManager.php:155-161](file://src/Plugin/Managers/PluginManager.php#L155-L161)
- [src/Plugin/Managers/PluginManager.php:256-258](file://src/Plugin/Managers/PluginManager.php#L256-L258)
- [src/Plugin/Managers/PluginManager.php:298-299](file://src/Plugin/Managers/PluginManager.php#L298-L299)

## 依赖分析
- 耦合与内聚：PluginManager 与 PluginRegistry/PluginRepositoryInterface/PluginStatus/PluginManifest/PluginState 松耦合，通过契约与不可变数据对象交互。
- 外部依赖：事件分发器 Dispatcher（可选），用于单元测试时跳过事件派发。
- 依赖链：PluginManager 依赖 PluginRegistry（查询）、PluginRepositoryInterface（持久化）、PluginStatus（状态值）、PluginManifest/PluginState（数据对象）。

```mermaid
graph LR
PM["PluginManager"] --> PR["PluginRegistry"]
PM --> PRR["PluginRepositoryInterface"]
PM --> PS["PluginStatus"]
PM --> PMF["PluginManifest"]
PM --> PST["PluginState"]
PM --> DISP["Dispatcher?"]
```

**图表来源**
- [src/Plugin/Managers/PluginManager.php:53-57](file://src/Plugin/Managers/PluginManager.php#L53-L57)
- [src/Plugin/Managers/PluginManager.php:343-346](file://src/Plugin/Managers/PluginManager.php#L343-L346)

**章节来源**
- [src/Plugin/Managers/PluginManager.php:44-57](file://src/Plugin/Managers/PluginManager.php#L44-L57)

## 性能考虑
- 内存注册表：PluginRegistry 以数组存储，适合应用引导阶段一次性初始化，避免频繁 I/O。
- 事件派发：Dispatcher 可选注入，测试时可跳过，减少不必要的事件开销。
- 依赖检查：最小实现仅检查依赖是否“已发现且已安装”，避免复杂版本约束带来的计算成本。
- 序列化：PluginManifest/PluginState 的 toArray 结构稳定，便于缓存与日志记录。

## 故障排查指南
- 依赖未满足：install/enable 前调用 checkDependencies，查看缺失依赖列表。
- 未发现插件：find 返回 null，确认 scan_paths 配置与 plugin.json 是否正确。
- 幂等跳过：install/enable/disable/uninstall 返回 skipped 时，isSuccess 为 true，可安全忽略。
- 卸载失败：启用状态下 uninstall 返回 failure，需先 disable。
- 事件未触发：确认 Dispatcher 注入与事件监听注册；监听方不得修改 Manager 流程。

**章节来源**
- [src/Plugin/Managers/PluginManager.php:313-338](file://src/Plugin/Managers/PluginManager.php#L313-L338)
- [src/Plugin/Managers/PluginManager.php:131-136](file://src/Plugin/Managers/PluginManager.php#L131-L136)
- [src/Plugin/Managers/PluginManager.php:292-294](file://src/Plugin/Managers/PluginManager.php#L292-L294)
- [src/Plugin/Managers/PluginManager.php:343-346](file://src/Plugin/Managers/PluginManager.php#L343-L346)
- [docs/development/plugin-lifecycle.md:157-198](file://docs/development/plugin-lifecycle.md#L157-L198)

## 结论
DBCore 插件模块通过清晰的分层与契约设计，实现了插件生命周期的统一编排、稳定的清单与状态数据结构、可扩展的事件机制与可测试的发现/注册流程。遵循幂等与 OperationResult 返回约定，结合依赖检查与事件监听，可为宿主系统提供安全、可观测、可演进的插件生态。

## 附录

### 插件开发完整指南
- 接口实现
  - 通过 ServiceProvider 注册扩展点（Setting/Navigation/Permission 等）。
  - 在 boot 中完成注册，不直接修改 DBCore 或宿主内部实现。
- 清单编写
  - 在插件根目录提供 plugin.json，包含 name/alias/version 等必填字段。
  - providers 字段填写 ServiceProvider 全限定类名数组。
  - dependencies 声明依赖的其他插件别名。
- 依赖声明
  - Manifest 的 dependencies 必须与实际安装顺序一致，宿主 UI 提示缺失依赖。
- 测试策略
  - 单元测试验证 PluginManifest/PluginState 的序列化与状态判断。
  - 特性测试覆盖扫描、发现、启用/禁用、卸载与错误处理。
  - 使用 InMemoryPluginRepository 或 DatabasePluginRepository 进行集成测试。

**章节来源**
- [docs/DBCore-Developer-Guide-09-Plugin-Module.md:1-175](file://docs/DBCore-Developer-Guide-09-Plugin-Module.md#L1-L175)
- [docs/development/manager-guidelines.md:1-175](file://docs/development/manager-guidelines.md#L1-L175)
- [tests/Unit/Plugin/Data/PluginManifestTest.php:1-101](file://tests/Unit/Plugin/Data/PluginManifestTest.php#L1-L101)
- [tests/Unit/Plugin/Data/PluginStateTest.php:1-125](file://tests/Unit/Plugin/Data/PluginStateTest.php#L1-L125)
- [tests/Feature/Plugin/PluginManagerTest.php:1-380](file://tests/Feature/Plugin/PluginManagerTest.php#L1-L380)

### 插件注册、激活、停用的实际代码示例与最佳实践
- 注册与发现
  - 使用 PluginManifestReader 读取 plugin.json 并标准化字段，写入 PluginRegistry。
  - 确保 alias 唯一，providers 与 dependencies 仅保留字符串元素。
- 激活与停用
  - install：依赖检查通过后写入 Installed 状态并派发事件。
  - enable：前置条件为已安装，写入 Enabled 状态并派发事件。
  - disable：未启用则跳过，写入 Disabled 状态并派发事件。
  - uninstall：必须先 disable，删除持久化记录并派发事件。
- 最佳实践
  - 事件监听方仅做副作用，不反向修改 Manager 流程。
  - 使用 OperationResult 的 success/failure/skipped 明确语义。
  - 严格遵循“宿主 → DBCore → 框架”的依赖方向，不侵入核心或宿主内部。

**章节来源**
- [src/Plugin/PluginManifestReader.php:177-196](file://src/Plugin/PluginManifestReader.php#L177-L196)
- [src/Plugin/Managers/PluginManager.php:129-167](file://src/Plugin/Managers/PluginManager.php#L129-L167)
- [src/Plugin/Managers/PluginManager.php:183-225](file://src/Plugin/Managers/PluginManager.php#L183-L225)
- [src/Plugin/Managers/PluginManager.php:239-261](file://src/Plugin/Managers/PluginManager.php#L239-L261)
- [src/Plugin/Managers/PluginManager.php:276-303](file://src/Plugin/Managers/PluginManager.php#L276-L303)
- [docs/development/plugin-lifecycle.md:1-245](file://docs/development/plugin-lifecycle.md#L1-L245)