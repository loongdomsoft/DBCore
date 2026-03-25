# Setting 设置模块接口

<cite>
**本文档引用的文件**
- [SettingManagerInterface.php](file://src/Setting/Contracts/SettingManagerInterface.php)
- [SettingRepositoryInterface.php](file://src/Setting/Contracts/SettingRepositoryInterface.php)
- [SettingDefinitionProviderInterface.php](file://src/Setting/Contracts/SettingDefinitionProviderInterface.php)
- [SettingScopeResolverInterface.php](file://src/Setting/Contracts/SettingScopeResolverInterface.php)
- [SettingCasterInterface.php](file://src/Setting/Contracts/SettingCasterInterface.php)
- [SettingManager.php](file://src/Setting/Managers/SettingManager.php)
- [DatabaseSettingRepository.php](file://src/Setting/Repositories/DatabaseSettingRepository.php)
- [SettingDefinition.php](file://src/Setting/Data/SettingDefinition.php)
- [SettingGroup.php](file://src/Setting/Data/SettingGroup.php)
- [SettingScopeType.php](file://src/Setting/Enums/SettingScopeType.php)
- [StringSettingCaster.php](file://src/Setting/Casters/StringSettingCaster.php)
- [IntegerSettingCaster.php](file://src/Setting/Casters/IntegerSettingCaster.php)
- [BooleanSettingCaster.php](file://src/Setting/Casters/BooleanSettingCaster.php)
- [Setting.php](file://src/Setting/Models/Setting.php)
- [SettingException.php](file://src/Setting/Exceptions/SettingException.php)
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
本文件为 Setting 设置模块的完整 API 参考文档，面向开发者提供设置管理器、存储库、定义提供者、作用域解析器与类型转换器的权威说明。内容涵盖：
- 所有公共接口的方法签名、参数验证、返回值类型与异常处理
- 设置定义的数据结构、作用域隔离机制与类型转换流程
- 设置组、设置项与作用域类型的数据模型
- 使用示例、配置场景与最佳实践
- 与实际代码实现保持同步的架构与数据流说明

## 项目结构
Setting 模块采用分层与契约驱动设计，主要目录与职责如下：
- Contracts：定义对外契约接口（管理器、存储库、定义提供者、作用域解析器、类型转换器）
- Data：纯数据对象（设置定义、设置分组）
- Enums：作用域类型枚举
- Managers：设置管理器实现（聚合、读写、作用域解析、类型转换）
- Repositories：存储实现（数据库持久化、请求级内存缓存）
- Casters：类型转换器（字符串、整数、布尔）
- Models：Eloquent 模型（core_settings 表）
- Exceptions：异常体系

```mermaid
graph TB
subgraph "契约层"
SM["SettingManagerInterface"]
SR["SettingRepositoryInterface"]
SDP["SettingDefinitionProviderInterface"]
SSR["SettingScopeResolverInterface"]
SC["SettingCasterInterface"]
end
subgraph "实现层"
M["SettingManager"]
R["DatabaseSettingRepository"]
MD["SettingDefinition"]
MG["SettingGroup"]
ST["SettingScopeType"]
CS["StringSettingCaster"]
CI["IntegerSettingCaster"]
CB["BooleanSettingCaster"]
E["Setting Model"]
end
SM --> M
SR --> R
SDP --> M
SSR --> M
SC --> M
M --> R
M --> CS
M --> CI
M --> CB
M --> MD
M --> MG
M --> ST
R --> E
```

图表来源
- [SettingManagerInterface.php:23-119](file://src/Setting/Contracts/SettingManagerInterface.php#L23-L119)
- [SettingRepositoryInterface.php:23-64](file://src/Setting/Contracts/SettingRepositoryInterface.php#L23-L64)
- [SettingDefinitionProviderInterface.php:24-39](file://src/Setting/Contracts/SettingDefinitionProviderInterface.php#L24-L39)
- [SettingScopeResolverInterface.php:24-36](file://src/Setting/Contracts/SettingScopeResolverInterface.php#L24-L36)
- [SettingCasterInterface.php:20-30](file://src/Setting/Contracts/SettingCasterInterface.php#L20-L30)
- [SettingManager.php:44-342](file://src/Setting/Managers/SettingManager.php#L44-L342)
- [DatabaseSettingRepository.php:27-240](file://src/Setting/Repositories/DatabaseSettingRepository.php#L27-L240)
- [SettingDefinition.php:27-152](file://src/Setting/Data/SettingDefinition.php#L27-L152)
- [SettingGroup.php:22-112](file://src/Setting/Data/SettingGroup.php#L22-L112)
- [SettingScopeType.php:20-80](file://src/Setting/Enums/SettingScopeType.php#L20-L80)
- [StringSettingCaster.php:19-43](file://src/Setting/Casters/StringSettingCaster.php#L19-L43)
- [IntegerSettingCaster.php:19-38](file://src/Setting/Casters/IntegerSettingCaster.php#L19-L38)
- [BooleanSettingCaster.php:20-55](file://src/Setting/Casters/BooleanSettingCaster.php#L20-L55)
- [Setting.php:27-47](file://src/Setting/Models/Setting.php#L27-L47)

章节来源
- [SettingManagerInterface.php:10-22](file://src/Setting/Contracts/SettingManagerInterface.php#L10-L22)
- [SettingManager.php:20-44](file://src/Setting/Managers/SettingManager.php#L20-L44)

## 核心组件
本节概述 Setting 模块五大核心接口及其职责：
- SettingManagerInterface：设置管理器契约，统一注册、检索、读取、写入、删除与作用域解析
- SettingRepositoryInterface：作用域感知的设置存储契约，封装 CRUD 与 has/forget
- SettingDefinitionProviderInterface：设置定义提供者契约，注入分组与定义
- SettingScopeResolverInterface：作用域解析契约，规范化 scope 数组
- SettingCasterInterface：类型转换契约，按定义类型转换值

章节来源
- [SettingManagerInterface.php:23-119](file://src/Setting/Contracts/SettingManagerInterface.php#L23-L119)
- [SettingRepositoryInterface.php:23-64](file://src/Setting/Contracts/SettingRepositoryInterface.php#L23-L64)
- [SettingDefinitionProviderInterface.php:24-39](file://src/Setting/Contracts/SettingDefinitionProviderInterface.php#L24-L39)
- [SettingScopeResolverInterface.php:24-36](file://src/Setting/Contracts/SettingScopeResolverInterface.php#L24-L36)
- [SettingCasterInterface.php:20-30](file://src/Setting/Contracts/SettingCasterInterface.php#L20-L30)

## 架构总览
Setting 模块通过管理器聚合定义、解析作用域、执行类型转换，并委托存储库完成持久化。类型转换器按定义类型进行统一转换，作用域解析器保证 scope 格式一致性。

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant Manager as "SettingManager"
participant Repo as "DatabaseSettingRepository"
participant Model as "Setting 模型"
Caller->>Manager : "get(key, default, scope)"
Manager->>Manager : "resolveScope(scope)"
Manager->>Repo : "get(key, resolvedScope)"
Repo->>Model : "查询记录"
Model-->>Repo : "记录(含value,type)"
Repo-->>Manager : "反序列化后的值"
Manager->>Manager : "castValue(value, definition)"
Manager-->>Caller : "返回转换后的值"
```

图表来源
- [SettingManager.php:174-195](file://src/Setting/Managers/SettingManager.php#L174-L195)
- [DatabaseSettingRepository.php:48-74](file://src/Setting/Repositories/DatabaseSettingRepository.php#L48-L74)
- [Setting.php:27-47](file://src/Setting/Models/Setting.php#L27-L47)

## 详细组件分析

### Setting 管理器接口与实现
- SettingManagerInterface
  - 方法
    - registerProvider(provider): 注册定义提供者，重复 key 抛出异常
    - getDefinitions(group?): 获取全部或指定分组的定义
    - getDefinition(key): 获取单个定义，不存在返回 null
    - get(key, default = null, scope = []): 读取值，回退顺序：存储 > 定义默认 > 调用方默认，最终按定义类型转换
    - set(key, value, scope = []): 写入值，definition 不存在返回失败；nullable 校验失败返回失败；成功后触发缓存失效
    - has(key, scope = []): 判断键是否存在存储值
    - forget(key, scope = []): 删除键值，definition 不存在返回跳过；成功后触发缓存失效
    - resolveScope(scope = []): 规范化作用域数组
  - 参数与返回
    - scope 数组必须包含 'type' 字段，支持 'system'、'app'、'plugin'
    - get/set/has/forget 的返回类型遵循契约定义
  - 异常
    - registerProvider 重复 key 抛出定义异常
    - set/forget 在 definition 不存在时返回失败而非抛异常
  - 使用示例路径
    - [注册提供者与读取值:105-125](file://src/Setting/Managers/SettingManager.php#L105-L125)
    - [读取值与类型转换:174-195](file://src/Setting/Managers/SettingManager.php#L174-L195)
    - [写入值与缓存失效:208-233](file://src/Setting/Managers/SettingManager.php#L208-L233)

```mermaid
classDiagram
class SettingManagerInterface {
+registerProvider(provider) void
+getDefinitions(group) SettingDefinition[]
+getDefinition(key) SettingDefinition?
+get(key, default, scope) mixed
+set(key, value, scope) OperationResult
+has(key, scope) bool
+forget(key, scope) OperationResult
+resolveScope(scope) array
}
class SettingManager {
-providers
-definitions
-groups
-casters
-repository
-scopeResolver
+registerProvider(...)
+getDefinitions(...)
+getDefinition(...)
+get(...)
+set(...)
+has(...)
+forget(...)
+resolveScope(...)
-castValue(...)
-forgetCache(...)
}
SettingManagerInterface <|.. SettingManager
```

图表来源
- [SettingManagerInterface.php:23-119](file://src/Setting/Contracts/SettingManagerInterface.php#L23-L119)
- [SettingManager.php:44-342](file://src/Setting/Managers/SettingManager.php#L44-L342)

章节来源
- [SettingManagerInterface.php:23-119](file://src/Setting/Contracts/SettingManagerInterface.php#L23-L119)
- [SettingManager.php:105-125](file://src/Setting/Managers/SettingManager.php#L105-L125)
- [SettingManager.php:174-195](file://src/Setting/Managers/SettingManager.php#L174-L195)
- [SettingManager.php:208-233](file://src/Setting/Managers/SettingManager.php#L208-L233)
- [SettingManager.php:243-250](file://src/Setting/Managers/SettingManager.php#L243-L250)
- [SettingManager.php:261-275](file://src/Setting/Managers/SettingManager.php#L261-L275)
- [SettingManager.php:287-299](file://src/Setting/Managers/SettingManager.php#L287-L299)

### Setting 存储库接口与实现
- SettingRepositoryInterface
  - 方法
    - get(key, scope): 读取值，不存在返回 null
    - set(key, value, scope): 写入值，返回布尔
    - has(key, scope): 判断是否存在
    - forget(key, scope): 删除，返回布尔
  - 作用域约定
    - system: ['type' => 'system']
    - app: ['type' => 'app', 'app' => '...']
    - plugin: ['type' => 'plugin', 'plugin' => '...']
- DatabaseSettingRepository
  - 职责
    - 基于 Eloquent 模型持久化到 core_settings 表
    - 请求级内存缓存（受配置控制）
    - set/forget 后同步清理内存缓存
    - 自动推断类型与序列化/反序列化
  - 关键流程
    - get：命中缓存直接返回；未命中查库并反序列化
    - set：updateOrCreate，序列化后入库，清理缓存
    - has/forget：基于 exists/delete
    - all：按前缀过滤并反序列化返回

```mermaid
flowchart TD
Start(["进入 get(key, scope)"]) --> CheckCache["检查请求级缓存"]
CheckCache --> CacheHit{"命中缓存？"}
CacheHit --> |是| ReturnCached["返回缓存值"]
CacheHit --> |否| QueryDB["查询 Setting 模型"]
QueryDB --> Found{"找到记录？"}
Found --> |否| SetCacheMiss["写入键不存在标记到缓存"]
SetCacheMiss --> ReturnDefault["返回默认值"]
Found --> |是| Deserialize["按 type 反序列化"]
Deserialize --> CachePut["写入缓存"]
CachePut --> ReturnVal["返回值"]
ReturnCached --> End(["结束"])
ReturnVal --> End
ReturnDefault --> End
```

图表来源
- [DatabaseSettingRepository.php:48-74](file://src/Setting/Repositories/DatabaseSettingRepository.php#L48-L74)
- [DatabaseSettingRepository.php:227-239](file://src/Setting/Repositories/DatabaseSettingRepository.php#L227-L239)

章节来源
- [SettingRepositoryInterface.php:23-64](file://src/Setting/Contracts/SettingRepositoryInterface.php#L23-L64)
- [DatabaseSettingRepository.php:27-240](file://src/Setting/Repositories/DatabaseSettingRepository.php#L27-L240)
- [Setting.php:27-47](file://src/Setting/Models/Setting.php#L27-L47)

### Setting 定义提供者接口
- SettingDefinitionProviderInterface
  - 方法
    - getGroups(): 返回 SettingGroup 数组，code 唯一
    - getDefinitions(): 返回 SettingDefinition 数组，key 全局唯一
  - 约定
    - 可返回空数组（仅注册分组或仅注册定义）
    - 注册时机：通常在模块 boot 阶段调用 Manager::registerProvider($this)

章节来源
- [SettingDefinitionProviderInterface.php:24-39](file://src/Setting/Contracts/SettingDefinitionProviderInterface.php#L24-L39)

### Setting 作用域解析器接口
- SettingScopeResolverInterface
  - 方法
    - resolve(scope = []): 规范化 scope 数组，保证包含 'type' 字段
  - 输出格式
    - system: ['type' => 'system']
    - app: ['type' => 'app', 'app' => '...']
    - plugin: ['type' => 'plugin', 'plugin' => '...']

章节来源
- [SettingScopeResolverInterface.php:24-36](file://src/Setting/Contracts/SettingScopeResolverInterface.php#L24-L36)

### Setting 类型转换器接口
- SettingCasterInterface
  - 方法
    - cast(value, definition): 将原始值转换为目标类型
- 内置转换器
  - StringSettingCaster：字符串转换，null 按 nullable 决定
  - IntegerSettingCaster：整数转换，null 按 nullable 决定
  - BooleanSettingCaster：布尔转换，支持常见 truthy/falsy 字符串映射

```mermaid
classDiagram
class SettingCasterInterface {
+cast(value, definition) mixed
}
class StringSettingCaster
class IntegerSettingCaster
class BooleanSettingCaster
SettingCasterInterface <|.. StringSettingCaster
SettingCasterInterface <|.. IntegerSettingCaster
SettingCasterInterface <|.. BooleanSettingCaster
```

图表来源
- [SettingCasterInterface.php:20-30](file://src/Setting/Contracts/SettingCasterInterface.php#L20-L30)
- [StringSettingCaster.php:19-43](file://src/Setting/Casters/StringSettingCaster.php#L19-L43)
- [IntegerSettingCaster.php:19-38](file://src/Setting/Casters/IntegerSettingCaster.php#L19-L38)
- [BooleanSettingCaster.php:20-55](file://src/Setting/Casters/BooleanSettingCaster.php#L20-L55)

章节来源
- [SettingCasterInterface.php:20-30](file://src/Setting/Contracts/SettingCasterInterface.php#L20-L30)
- [StringSettingCaster.php:28-41](file://src/Setting/Casters/StringSettingCaster.php#L28-L41)
- [IntegerSettingCaster.php:28-36](file://src/Setting/Casters/IntegerSettingCaster.php#L28-L36)
- [BooleanSettingCaster.php:31-53](file://src/Setting/Casters/BooleanSettingCaster.php#L31-L53)

### Setting 数据模型与作用域类型
- SettingDefinition
  - 字段：key、group、label、type、default、scope、nullable、visible、metadata
  - 方法：构造函数、各 getter、toArray()
  - 类型约定：'string'、'integer'、'boolean'、'array'、'json'
- SettingGroup
  - 字段：code、name、description、sort、scope、metadata
  - 方法：构造函数、各 getter、toArray()
- SettingScopeType
  - 枚举：System、App、Plugin
  - 工具方法：fromScope()、label()、isSystem()

```mermaid
erDiagram
SETTING_DEFINITION {
string key PK
string group
string label
string type
string default
array scope
boolean nullable
boolean visible
array metadata
}
SETTING_GROUP {
string code PK
string name
string description
int sort
array scope
array metadata
}
SETTING_SCOPE_TYPE {
enum System
enum App
enum Plugin
}
SETTING_DEFINITION }o--|| SETTING_GROUP : "属于"
SETTING_SCOPE_TYPE ||--o{ SETTING_DEFINITION : "约束作用域"
```

图表来源
- [SettingDefinition.php:27-152](file://src/Setting/Data/SettingDefinition.php#L27-L152)
- [SettingGroup.php:22-112](file://src/Setting/Data/SettingGroup.php#L22-L112)
- [SettingScopeType.php:20-80](file://src/Setting/Enums/SettingScopeType.php#L20-L80)

章节来源
- [SettingDefinition.php:27-152](file://src/Setting/Data/SettingDefinition.php#L27-L152)
- [SettingGroup.php:22-112](file://src/Setting/Data/SettingGroup.php#L22-L112)
- [SettingScopeType.php:20-80](file://src/Setting/Enums/SettingScopeType.php#L20-L80)

## 依赖关系分析
- 管理器依赖
  - SettingRepositoryInterface：持久化与缓存
  - SettingScopeResolverInterface：作用域规范化（可选）
  - SettingCasterInterface[]：类型转换映射
  - SettingDefinition/SettingGroup：定义与分组
- 存储实现
  - DatabaseSettingRepository 依赖 Setting 模型与 core_settings 表
  - 请求级内存缓存提升读取性能
- 类型转换
  - 管理器按 definition.type 查找对应 Caster，未匹配则原值返回

```mermaid
graph LR
M["SettingManager"] --> R["DatabaseSettingRepository"]
M --> SR["SettingScopeResolverInterface"]
M --> C1["StringSettingCaster"]
M --> C2["IntegerSettingCaster"]
M --> C3["BooleanSettingCaster"]
M --> D["SettingDefinition"]
M --> G["SettingGroup"]
R --> E["Setting 模型"]
```

图表来源
- [SettingManager.php:81-95](file://src/Setting/Managers/SettingManager.php#L81-L95)
- [DatabaseSettingRepository.php:27-240](file://src/Setting/Repositories/DatabaseSettingRepository.php#L27-L240)
- [Setting.php:27-47](file://src/Setting/Models/Setting.php#L27-L47)

章节来源
- [SettingManager.php:81-95](file://src/Setting/Managers/SettingManager.php#L81-L95)
- [DatabaseSettingRepository.php:27-240](file://src/Setting/Repositories/DatabaseSettingRepository.php#L27-L240)

## 性能考量
- 请求级内存缓存
  - 通过配置开关启用，避免对同一键的重复查询
  - set/forget 后同步清理缓存，保证一致性
- 序列化与反序列化
  - 值统一以字符串存储，按 type 进行反序列化
  - 复杂类型（数组）序列化为 JSON，布尔以 '1'/'0' 存储
- 查询优化
  - all() 支持前缀过滤，减少内存筛选开销

章节来源
- [DatabaseSettingRepository.php:30-37](file://src/Setting/Repositories/DatabaseSettingRepository.php#L30-L37)
- [DatabaseSettingRepository.php:135-150](file://src/Setting/Repositories/DatabaseSettingRepository.php#L135-L150)
- [DatabaseSettingRepository.php:202-239](file://src/Setting/Repositories/DatabaseSettingRepository.php#L202-L239)

## 故障排查指南
- 常见问题与处理
  - 读取值为 null
    - 检查 definition 是否存在；definition 不存在时直接返回调用方默认值
    - definition 存在但存储无值时，回退到定义默认值或调用方默认值
  - 写入失败
    - definition 未注册：返回失败，不抛异常
    - nullable=false 且 value=null：返回失败
    - 存储层写入失败：返回失败
  - 作用域解析
    - 未注入 ScopeResolver 时，空 scope 将被规范化为 system
  - 类型转换
    - 无匹配 Caster 时，原值直接返回
- 异常类型
  - SettingException：模块异常基类
  - SettingDefinitionException：定义相关异常（如重复 key）

章节来源
- [SettingManager.php:174-195](file://src/Setting/Managers/SettingManager.php#L174-L195)
- [SettingManager.php:208-233](file://src/Setting/Managers/SettingManager.php#L208-L233)
- [SettingManager.php:243-250](file://src/Setting/Managers/SettingManager.php#L243-L250)
- [SettingManager.php:261-275](file://src/Setting/Managers/SettingManager.php#L261-L275)
- [SettingManager.php:287-299](file://src/Setting/Managers/SettingManager.php#L287-L299)
- [SettingException.php](file://src/Setting/Exceptions/SettingException.php#L17)

## 结论
Setting 模块通过清晰的契约与分层实现，提供了强类型、作用域隔离与可扩展的配置管理能力。管理器聚合定义与转换，存储库负责持久化与缓存，作用域解析器保证一致性，类型转换器保障数据正确性。开发者可通过定义提供者注入配置，结合作用域与类型转换，构建稳定可靠的配置系统。

## 附录

### API 参考速查
- SettingManagerInterface
  - registerProvider(provider)
  - getDefinitions(group?)
  - getDefinition(key)
  - get(key, default = null, scope = [])
  - set(key, value, scope = [])
  - has(key, scope = [])
  - forget(key, scope = [])
  - resolveScope(scope = [])
- SettingRepositoryInterface
  - get(key, scope)
  - set(key, value, scope)
  - has(key, scope)
  - forget(key, scope)
- SettingDefinitionProviderInterface
  - getGroups(): SettingGroup[]
  - getDefinitions(): SettingDefinition[]
- SettingScopeResolverInterface
  - resolve(scope = []): 规范化 scope
- SettingCasterInterface
  - cast(value, definition): 转换为定义类型

章节来源
- [SettingManagerInterface.php:23-119](file://src/Setting/Contracts/SettingManagerInterface.php#L23-L119)
- [SettingRepositoryInterface.php:23-64](file://src/Setting/Contracts/SettingRepositoryInterface.php#L23-L64)
- [SettingDefinitionProviderInterface.php:24-39](file://src/Setting/Contracts/SettingDefinitionProviderInterface.php#L24-L39)
- [SettingScopeResolverInterface.php:24-36](file://src/Setting/Contracts/SettingScopeResolverInterface.php#L24-L36)
- [SettingCasterInterface.php:20-30](file://src/Setting/Contracts/SettingCasterInterface.php#L20-L30)