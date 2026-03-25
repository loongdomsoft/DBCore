# 权限模块

<cite>
**本文档引用的文件**
- [PermissionManager.php](file://src/Permission/PermissionManager.php)
- [LaravelPermissionResolver.php](file://src/Permission/LaravelPermissionResolver.php)
- [SpatiePermissionDriver.php](file://src/Permission/Drivers/SpatiePermissionDriver.php)
- [Permission.php](file://src/Permission/Models/Permission.php)
- [Role.php](file://src/Permission/Models/Role.php)
- [PermissionEffect.php](file://src/Permission/Enums/PermissionEffect.php)
- [PermissionAssignment.php](file://src/Permission/DTOs/PermissionAssignment.php)
- [PermissionCheckResult.php](file://src/Permission/Data/PermissionCheckResult.php)
- [PermissionManagerInterface.php](file://src/Permission/Contracts/PermissionManagerInterface.php)
- [PermissionResolverInterface.php](file://src/Permission/Contracts/PermissionResolverInterface.php)
- [DBCoreServiceProvider.php](file://src/DBCoreServiceProvider.php)
- [Permission-Module.md](file://docs/DBCore-Developer-Guide-16-Permission-Module.md)
- [PermissionManagerTest.php](file://tests/Feature/Permission/PermissionManagerTest.php)
- [PermissionCheckResultTest.php](file://tests/Unit/Permission/Data/PermissionCheckResultTest.php)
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
本章节概述 DBCore 权限模块的目标与定位：提供基于 Laravel 授权体系的轻量适配层，聚焦“权限点、角色与主体”的 RBAC 检查能力，不承担角色/权限点注册、分配/撤销/同步、权限后台、数据权限与组织层级权限等职责。模块通过 PermissionManager 统一对外暴露 can()/hasRole()/hasPermission()/allows()/denies()/check() 等 API，内部以驱动与解析器解耦的方式接入 Spatie Permission 或 Laravel Gate。

## 项目结构
权限模块位于 src/Permission 下，包含契约、驱动、解析器、模型、枚举、DTO、数据对象与异常等子目录。DBCoreServiceProvider 在容器中完成驱动与解析器的绑定，并将 PermissionManager 暴露为单例。

```mermaid
graph TB
subgraph "权限模块(src/Permission)"
PM["PermissionManager<br/>统一入口"]
PR["LaravelPermissionResolver<br/>权限解析器"]
SD["SpatiePermissionDriver<br/>Spatie 驱动"]
PModel["Permission 模型"]
RModel["Role 模型"]
PE["PermissionEffect 枚举"]
PA["PermissionAssignment DTO"]
PCR["PermissionCheckResult 数据对象"]
end
subgraph "容器绑定(DBCoreServiceProvider)"
BindPM["PermissionManager 单例"]
BindPR["PermissionResolverInterface → LaravelPermissionResolver"]
BindSD["PermissionDriverInterface → SpatiePermissionDriver"]
end
PM --> PR
PM --> SD
PR --> SD
PModel --> RModel
PA --> PE
PCR --> PM
BindPM --> PM
BindPR --> PR
BindSD --> SD
```

**图表来源**
- [PermissionManager.php:36-143](file://src/Permission/PermissionManager.php#L36-L143)
- [LaravelPermissionResolver.php:23-64](file://src/Permission/LaravelPermissionResolver.php#L23-L64)
- [SpatiePermissionDriver.php:32-151](file://src/Permission/Drivers/SpatiePermissionDriver.php#L32-L151)
- [Permission.php:32-68](file://src/Permission/Models/Permission.php#L32-L68)
- [Role.php:30-65](file://src/Permission/Models/Role.php#L30-L65)
- [PermissionEffect.php:23-57](file://src/Permission/Enums/PermissionEffect.php#L23-L57)
- [PermissionAssignment.php:30-112](file://src/Permission/DTOs/PermissionAssignment.php#L30-L112)
- [PermissionCheckResult.php:23-119](file://src/Permission/Data/PermissionCheckResult.php#L23-L119)
- [DBCoreServiceProvider.php:201-222](file://src/DBCoreServiceProvider.php#L201-L222)

**章节来源**
- [DBCoreServiceProvider.php:201-222](file://src/DBCoreServiceProvider.php#L201-L222)
- [PermissionManager.php:36-143](file://src/Permission/PermissionManager.php#L36-L143)

## 核心组件
- 权限管理器：统一入口，提供 can()/hasRole()/hasPermission()/allows()/denies()/check()。
- 权限解析器：将权限码+上下文解析为 PermissionCheckResult。
- 权限驱动：封装具体角色/权限检查逻辑，当前默认使用 SpatiePermissionDriver。
- 模型层：Permission/Role，承载权限点与角色的数据结构与多对多关系。
- 枚举与 DTO：PermissionEffect 与 PermissionAssignment，描述授权效果与分配关系。
- 数据对象：PermissionCheckResult，承载一次权限判断的完整结果。

**章节来源**
- [PermissionManager.php:65-129](file://src/Permission/PermissionManager.php#L65-L129)
- [LaravelPermissionResolver.php:50-63](file://src/Permission/LaravelPermissionResolver.php#L50-L63)
- [SpatiePermissionDriver.php:74-149](file://src/Permission/Drivers/SpatiePermissionDriver.php#L74-L149)
- [Permission.php:32-68](file://src/Permission/Models/Permission.php#L32-L68)
- [Role.php:30-65](file://src/Permission/Models/Role.php#L30-L65)
- [PermissionEffect.php:23-57](file://src/Permission/Enums/PermissionEffect.php#L23-L57)
- [PermissionAssignment.php:30-112](file://src/Permission/DTOs/PermissionAssignment.php#L30-L112)
- [PermissionCheckResult.php:23-119](file://src/Permission/Data/PermissionCheckResult.php#L23-L119)

## 架构总览
权限模块采用“管理器-解析器-驱动”三层协作模式：
- 管理器：对外 API，委派到驱动或解析器。
- 解析器：从上下文提取用户，调用驱动执行 can()。
- 驱动：优先使用 Spatie 的角色/权限方法，否则降级到 Laravel Gate。

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant PM as "PermissionManager"
participant PR as "LaravelPermissionResolver"
participant SD as "SpatiePermissionDriver"
participant Gate as "Laravel Gate"
Caller->>PM : "allows(permission, context)"
PM->>PR : "resolve(permission, context)"
PR->>PR : "从 context 或 AuthManager 获取用户"
PR->>SD : "can(user, permission, arguments)"
alt "Spatie 包可用且用户模型含 trait"
SD->>SD : "hasPermissionTo()/hasRole()"
SD-->>PR : "bool"
else "降级路径"
SD->>Gate : "forUser(user)->allows(permission)"
Gate-->>SD : "bool"
SD-->>PR : "bool"
end
PR-->>PM : "PermissionCheckResult"
PM-->>Caller : "允许/拒绝"
```

**图表来源**
- [PermissionManager.php:65-84](file://src/Permission/PermissionManager.php#L65-L84)
- [LaravelPermissionResolver.php:50-63](file://src/Permission/LaravelPermissionResolver.php#L50-L63)
- [SpatiePermissionDriver.php:74-149](file://src/Permission/Drivers/SpatiePermissionDriver.php#L74-L149)

## 详细组件分析

### 权限管理器 PermissionManager
- 职责：统一暴露 can()/hasRole()/hasPermission()/allows()/denies()/check()，作为 DBCore 权限模块的唯一入口。
- 设计要点：
  - allows()/denies() 基于解析器返回的 PermissionCheckResult 判断。
  - can()/hasRole()/hasPermission() 直接委派给驱动。
  - getDriver() 暴露底层驱动，便于高级场景使用。

```mermaid
classDiagram
class PermissionManager {
-driver : PermissionDriverInterface
-resolver : PermissionResolverInterface
+allows(permission, context) bool
+denies(permission, context) bool
+check(permission, context) PermissionCheckResult
+can(user, ability, arguments) bool
+hasRole(user, roles) bool
+hasPermission(user, permissions) bool
+getDriver() PermissionDriverInterface
}
```

**图表来源**
- [PermissionManager.php:36-143](file://src/Permission/PermissionManager.php#L36-L143)

**章节来源**
- [PermissionManager.php:65-129](file://src/Permission/PermissionManager.php#L65-L129)

### 权限解析器 LaravelPermissionResolver
- 职责：将权限码与上下文解析为 PermissionCheckResult。
- 行为：
  - 优先从 context['user'] 获取用户，否则从 AuthManager 获取。
  - 未认证用户直接返回拒绝。
  - 调用驱动 can() 得到布尔结果，构造允许/拒绝的 PermissionCheckResult。

```mermaid
flowchart TD
Start(["开始"]) --> GetUser["从 context 或 AuthManager 获取用户"]
GetUser --> IsAuth{"是否已认证?"}
IsAuth --> |否| Deny["返回拒绝结果"]
IsAuth --> |是| CallDriver["调用驱动 can(user, permission, args)"]
CallDriver --> Allowed{"是否允许?"}
Allowed --> |是| AllowRes["构造允许结果"]
Allowed --> |否| DenyRes["构造拒绝结果"]
Deny --> End(["结束"])
AllowRes --> End
DenyRes --> End
```

**图表来源**
- [LaravelPermissionResolver.php:50-63](file://src/Permission/LaravelPermissionResolver.php#L50-L63)

**章节来源**
- [LaravelPermissionResolver.php:50-63](file://src/Permission/LaravelPermissionResolver.php#L50-L63)

### 权限驱动 SpatiePermissionDriver
- 职责：封装具体的角色/权限检查逻辑，优先使用 Spatie，否则降级到 Laravel Gate。
- 安全与降级：
  - 构造时一次性探测 Spatie 包可用性，避免类不存在错误。
  - hasRole()/hasPermission() 在用户模型不含相应 trait 时安全返回 false。
  - 降级路径统一走 Laravel Gate::forUser()->allows()。

```mermaid
classDiagram
class SpatiePermissionDriver {
-gate : Gate
-spatieAvailable : bool
+can(user, ability, arguments) bool
+hasRole(user, roles) bool
+hasPermission(user, permissions) bool
}
SpatiePermissionDriver ..> Gate : "使用"
```

**图表来源**
- [SpatiePermissionDriver.php:32-151](file://src/Permission/Drivers/SpatiePermissionDriver.php#L32-L151)

**章节来源**
- [SpatiePermissionDriver.php:74-149](file://src/Permission/Drivers/SpatiePermissionDriver.php#L74-L149)

### 模型 Permission 与 Role
- Permission 模型：代表系统中一个已注册的权限标识，通过中间表与 Role 多对多关联。
- Role 模型：代表系统中一个命名角色，通过中间表持有若干 Permission，并可分配给用户。
- 字段设计：遵循 DBCore 命名规范，包含 name/display_name/guard_name/module/description 等。

```mermaid
erDiagram
CORE_PERMISSIONS {
int id PK
string name UK
string display_name
string guard_name
string module
text description
timestamp created_at
timestamp updated_at
}
CORE_ROLES {
int id PK
string name UK
string display_name
string guard_name
text description
timestamp created_at
timestamp updated_at
}
CORE_ROLE_PERMISSIONS {
int permission_id FK
int role_id FK
}
CORE_PERMISSIONS ||--o{ CORE_ROLE_PERMISSIONS : "拥有"
CORE_ROLES ||--o{ CORE_ROLE_PERMISSIONS : "持有"
```

**图表来源**
- [Permission.php:32-68](file://src/Permission/Models/Permission.php#L32-L68)
- [Role.php:30-65](file://src/Permission/Models/Role.php#L30-L65)

**章节来源**
- [Permission.php:32-68](file://src/Permission/Models/Permission.php#L32-L68)
- [Role.php:30-65](file://src/Permission/Models/Role.php#L30-L65)

### 枚举 PermissionEffect 与 DTO PermissionAssignment
- PermissionEffect：描述授权效果，当前支持 Allow/Deny，为未来引入“显式拒绝优先”策略预留。
- PermissionAssignment：描述一次权限或角色的分配关系，以不可变值对象形式在层间传递，支持角色分配给用户、权限分配给角色等场景。

```mermaid
classDiagram
class PermissionEffect {
<<enumeration>>
+Allow
+Deny
+label() string
+isAllow() bool
+isDeny() bool
}
class PermissionAssignment {
+subjectType : string
+subjectId : int|string
+objectType : string
+objectName : string
+effect : PermissionEffect
+guard : string?
+roleToUser(userId, roleName, guard) static
+permissionToRole(roleName, permissionName, effect, guard) static
+toArray() array
}
PermissionAssignment --> PermissionEffect : "使用"
```

**图表来源**
- [PermissionEffect.php:23-57](file://src/Permission/Enums/PermissionEffect.php#L23-L57)
- [PermissionAssignment.php:30-112](file://src/Permission/DTOs/PermissionAssignment.php#L30-L112)

**章节来源**
- [PermissionEffect.php:23-57](file://src/Permission/Enums/PermissionEffect.php#L23-L57)
- [PermissionAssignment.php:59-94](file://src/Permission/DTOs/PermissionAssignment.php#L59-L94)

### 数据对象 PermissionCheckResult
- 作用：以轻量不可变值对象表达一次权限判断的结果，包含 permission/allowed/reason/metadata。
- 工厂方法：allowed()/denied() 便于快速构造。

```mermaid
classDiagram
class PermissionCheckResult {
-permission : string
-allowed : bool
-reason : string?
-metadata : array
+allowed(permission, metadata) static
+denied(permission, reason?, metadata) static
+getPermission() string
+isAllowed() bool
+isDenied() bool
+getReason() string?
+getMetadata() array
+toArray() array
}
```

**图表来源**
- [PermissionCheckResult.php:23-119](file://src/Permission/Data/PermissionCheckResult.php#L23-L119)

**章节来源**
- [PermissionCheckResult.php:46-61](file://src/Permission/Data/PermissionCheckResult.php#L46-L61)

### 契约与容器绑定
- PermissionManagerInterface/PermissionResolverInterface：定义最小核心能力与解析器契约。
- DBCoreServiceProvider：在容器中绑定 PermissionDriverInterface → SpatiePermissionDriver、PermissionResolverInterface → LaravelPermissionResolver，并将 PermissionManager 作为单例暴露。

```mermaid
graph LR
C1["PermissionManagerInterface"] --> M1["PermissionManager"]
C2["PermissionResolverInterface"] --> R1["LaravelPermissionResolver"]
D1["PermissionDriverInterface"] --> S1["SpatiePermissionDriver"]
M1 --> R1
M1 --> S1
```

**图表来源**
- [PermissionManagerInterface.php:17-45](file://src/Permission/Contracts/PermissionManagerInterface.php#L17-L45)
- [PermissionResolverInterface.php:19-31](file://src/Permission/Contracts/PermissionResolverInterface.php#L19-L31)
- [DBCoreServiceProvider.php:201-222](file://src/DBCoreServiceProvider.php#L201-L222)

**章节来源**
- [PermissionManagerInterface.php:17-45](file://src/Permission/Contracts/PermissionManagerInterface.php#L17-L45)
- [PermissionResolverInterface.php:19-31](file://src/Permission/Contracts/PermissionResolverInterface.php#L19-L31)
- [DBCoreServiceProvider.php:201-222](file://src/DBCoreServiceProvider.php#L201-L222)

## 依赖关系分析
- 松耦合：管理器依赖解析器与驱动的契约，不依赖具体实现。
- 降级保护：SpatiePermissionDriver 在包不可用或模型无 trait 时，安全降级到 Laravel Gate。
- 容器绑定：通过 ServiceProvider 将契约与实现解耦，支持宿主替换驱动或解析器。

```mermaid
graph TB
PM["PermissionManager"] --> PR["PermissionResolverInterface"]
PM --> SD["PermissionDriverInterface"]
PR --> SD
SD --> Gate["Laravel Gate"]
SD --> Spatie["Spatie Traits"]
PR --> Auth["AuthManagerInterface"]
classDef default fill:#fff,stroke:#333,stroke-width:1px;
```

**图表来源**
- [PermissionManager.php:36-143](file://src/Permission/PermissionManager.php#L36-L143)
- [LaravelPermissionResolver.php:23-64](file://src/Permission/LaravelPermissionResolver.php#L23-L64)
- [SpatiePermissionDriver.php:32-151](file://src/Permission/Drivers/SpatiePermissionDriver.php#L32-L151)
- [DBCoreServiceProvider.php:201-222](file://src/DBCoreServiceProvider.php#L201-L222)

**章节来源**
- [SpatiePermissionDriver.php:53-60](file://src/Permission/Drivers/SpatiePermissionDriver.php#L53-L60)
- [DBCoreServiceProvider.php:201-222](file://src/DBCoreServiceProvider.php#L201-L222)

## 性能考量
- 决策不应缓存：授权决策结果不应跨请求复用，避免安全风险与状态不一致。
- 驱动选择：默认使用 Spatie 驱动具备良好生态与性能；若宿主环境未安装 Spatie，驱动会自动降级至 Gate，性能取决于宿主 Gate 规则数量与复杂度。
- 数组语义：hasRole()/hasPermission() 传入数组时要求“同时拥有所有”，注意在高基数场景下的短路评估。

[本节为通用指导，不直接分析具体文件]

## 故障排查指南
- 未安装 Spatie 包：hasRole()/hasPermission() 将返回 false，不会抛出异常；can() 通过 Gate 检查，无规则时默认返回 false。
- 用户未认证：LaravelPermissionResolver 直接返回拒绝。
- 自定义驱动/解析器：确认已在 ServiceProvider 中重新绑定对应契约，确保容器注入正确。
- 测试参考：单元与特性测试覆盖了管理器委托行为、解析器工厂方法与驱动降级路径。

**章节来源**
- [PermissionManagerTest.php:207-263](file://tests/Feature/Permission/PermissionManagerTest.php#L207-L263)
- [PermissionCheckResultTest.php:20-71](file://tests/Unit/Permission/Data/PermissionCheckResultTest.php#L20-L71)

## 结论
DBCore 权限模块通过清晰的分层与契约解耦，提供了稳定、可扩展的 RBAC 检查能力。默认集成 Spatie 驱动并具备完善的降级保护，结合 Laravel Gate 与 Policy 体系，满足大多数权限控制需求。宿主可通过容器绑定替换驱动或解析器，以适配特定场景。

[本节为总结，不直接分析具体文件]

## 附录

### API 一览与使用示例
- 依赖注入：通过 PermissionManager 或 PermissionManagerInterface 注入。
- 常用 API：
  - can($user, $ability, $arguments)：基于 Gate 检查操作能力。
  - hasRole($user, $roles)：检查用户角色归属。
  - hasPermission($user, $permissions)：检查用户权限点。
  - allows($permission, $context)：基于解析器的权限判断（布尔）。
  - denies($permission, $context)：基于解析器的权限判断（布尔）。
  - check($permission, $context)：返回完整 PermissionCheckResult。
- 使用示例（来自开发指南）：
  - 通过管理器进行权限检查与角色检查。
  - 权限点命名建议使用 module.resource.action 格式。
  - 数组语义：hasRole/hasPermission 传入数组时要求同时拥有所有。

**章节来源**
- [Permission-Module.md:47-77](file://docs/DBCore-Developer-Guide-16-Permission-Module.md#L47-L77)
- [Permission-Module.md:80-109](file://docs/DBCore-Developer-Guide-16-Permission-Module.md#L80-L109)

### RBAC 权限模型与最佳实践
- RBAC 模型：主体（用户）通过角色间接获得权限点，权限点可直接分配给角色。
- 权限继承：通过角色聚合权限，实现“角色继承”语义。
- 动态权限配置：通过 Spatie 或 Gate 注册权限点，Permission 仅负责检查。
- 安全最佳实践：
  - 不在 Permission 中实现业务规则（如“只能审核自己创建的订单”）。
  - 不在 Permission 中实现审批流与数据权限。
  - 不缓存授权决策结果。
  - 使用 module.resource.action 格式命名权限点。

**章节来源**
- [Permission-Module.md:13-31](file://docs/DBCore-Developer-Guide-16-Permission-Module.md#L13-L31)
- [Permission-Module.md:80-109](file://docs/DBCore-Developer-Guide-16-Permission-Module.md#L80-L109)