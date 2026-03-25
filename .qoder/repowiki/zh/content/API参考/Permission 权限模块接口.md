# Permission 权限模块接口

<cite>
**本文档引用的文件**
- [PermissionManagerInterface.php](file://src/Permission/Contracts/PermissionManagerInterface.php)
- [PermissionCheckerInterface.php](file://src/Permission/Contracts/PermissionCheckerInterface.php)
- [PermissionResolverInterface.php](file://src/Permission/Contracts/PermissionResolverInterface.php)
- [PermissionDriverInterface.php](file://src/Permission/Contracts/PermissionDriverInterface.php)
- [PermissionManager.php](file://src/Permission/PermissionManager.php)
- [LaravelPermissionResolver.php](file://src/Permission/LaravelPermissionResolver.php)
- [SpatiePermissionDriver.php](file://src/Permission/Drivers/SpatiePermissionDriver.php)
- [PermissionCheckResult.php](file://src/Permission/Data/PermissionCheckResult.php)
- [PermissionEffect.php](file://src/Permission/Enums/PermissionEffect.php)
- [PermissionAssignment.php](file://src/Permission/DTOs/PermissionAssignment.php)
- [Permission.php](file://src/Permission/Models/Permission.php)
- [PermissionManagerInterfaceTest.php](file://tests/Feature/Permission/PermissionManagerInterfaceTest.php)
- [PermissionCheckResultTest.php](file://tests/Unit/Permission/Data/PermissionCheckResultTest.php)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能考虑](#性能考虑)
8. [故障排除指南](#故障排除指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件为 DBCore 权限模块的完整 API 参考文档，覆盖权限管理器、权限检查器、权限解析器与权限驱动的公共接口与数据结构。文档重点说明：
- 接口方法签名、参数类型、返回值与异常处理
- 使用示例、权限控制场景与最佳实践
- 权限效果、检查结果与权限分配的数据结构
- 角色驱动、策略驱动与自定义权限解析的实现模式

## 项目结构
权限模块位于 src/Permission 目录，按职责分为契约层、实现层、数据层与模型层，并提供针对 Laravel 的解析器与驱动实现。

```mermaid
graph TB
subgraph "契约层"
PI["PermissionManagerInterface<br/>权限管理器契约"]
PC["PermissionCheckerInterface<br/>权限检查器契约"]
PR["PermissionResolverInterface<br/>权限解析器契约"]
PD["PermissionDriverInterface<br/>权限驱动契约"]
end
subgraph "实现层"
PM["PermissionManager<br/>权限管理器"]
LPR["LaravelPermissionResolver<br/>Laravel 权限解析器"]
SPD["SpatiePermissionDriver<br/>Spatie 驱动"]
end
subgraph "数据层"
PCR["PermissionCheckResult<br/>权限检查结果"]
PE["PermissionEffect<br/>权限效果枚举"]
PA["PermissionAssignment<br/>权限分配 DTO"]
end
subgraph "模型层"
PModel["Permission<br/>权限模型"]
end
PI --> PR
PI --> PD
PM --> PR
PM --> PD
LPR --> PD
SPD --> PD
PCR --> PM
PE --> PA
PModel --> PA
```

图表来源
- [PermissionManager.php:36-144](file://src/Permission/PermissionManager.php#L36-L144)
- [LaravelPermissionResolver.php:23-65](file://src/Permission/LaravelPermissionResolver.php#L23-L65)
- [SpatiePermissionDriver.php:32-151](file://src/Permission/Drivers/SpatiePermissionDriver.php#L32-L151)
- [PermissionCheckResult.php:23-120](file://src/Permission/Data/PermissionCheckResult.php#L23-L120)
- [PermissionEffect.php:23-58](file://src/Permission/Enums/PermissionEffect.php#L23-L58)
- [PermissionAssignment.php:30-113](file://src/Permission/DTOs/PermissionAssignment.php#L30-L113)
- [Permission.php:32-69](file://src/Permission/Models/Permission.php#L32-L69)

章节来源
- [PermissionManager.php:1-144](file://src/Permission/PermissionManager.php#L1-L144)
- [PermissionManagerInterface.php:17-46](file://src/Permission/Contracts/PermissionManagerInterface.php#L17-L46)

## 核心组件
本节概述权限模块的关键接口与实现，包括权限管理器、解析器、驱动与数据结构。

- 权限管理器契约：定义 allows、denies、check 三个核心判断方法，面向外部模块统一暴露权限能力。
- 权限解析器契约：抽象上下文到权限判断结果的解析过程，支持基于当前用户与上下文的灵活判断。
- 权限驱动契约：抽象具体授权实现，支持 Laravel Gate 与 Spatie 等不同后端。
- 权限检查器契约：面向 RBAC 实现的检查器接口，封装角色/权限点判断细节，便于扩展。
- 权限管理器实现：统一适配驱动与解析器，提供 can、hasRole、hasPermission 等便捷方法。
- Laravel 权限解析器：从上下文或认证管理器解析当前用户，委托驱动执行 can 判断。
- Spatie 权限驱动：适配 spatie/laravel-permission，具备自动降级与安全保护机制。
- 权限检查结果：不可变数据对象，承载权限码、允许状态、拒绝原因与扩展元数据。
- 权限效果枚举：描述允许/拒绝效果，为未来策略引擎预留扩展点。
- 权限分配 DTO：描述角色/权限分配关系，支持主体类型、对象类型、效果与 guard。
- 权限模型：映射 core_permissions 表，提供权限点与角色的多对多关联。

章节来源
- [PermissionManagerInterface.php:17-46](file://src/Permission/Contracts/PermissionManagerInterface.php#L17-L46)
- [PermissionResolverInterface.php:19-32](file://src/Permission/Contracts/PermissionResolverInterface.php#L19-L32)
- [PermissionDriverInterface.php:28-66](file://src/Permission/Contracts/PermissionDriverInterface.php#L28-L66)
- [PermissionCheckerInterface.php:20-67](file://src/Permission/Contracts/PermissionCheckerInterface.php#L20-L67)
- [PermissionManager.php:36-144](file://src/Permission/PermissionManager.php#L36-L144)
- [LaravelPermissionResolver.php:23-65](file://src/Permission/LaravelPermissionResolver.php#L23-L65)
- [SpatiePermissionDriver.php:32-151](file://src/Permission/Drivers/SpatiePermissionDriver.php#L32-L151)
- [PermissionCheckResult.php:23-120](file://src/Permission/Data/PermissionCheckResult.php#L23-L120)
- [PermissionEffect.php:23-58](file://src/Permission/Enums/PermissionEffect.php#L23-L58)
- [PermissionAssignment.php:30-113](file://src/Permission/DTOs/PermissionAssignment.php#L30-L113)
- [Permission.php:32-69](file://src/Permission/Models/Permission.php#L32-L69)

## 架构总览
权限模块采用“解析器 + 驱动”的解耦设计，管理器通过解析器将权限码与上下文解析为检查结果，再由驱动执行具体授权判断。

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant PM as "PermissionManager"
participant PR as "PermissionResolverInterface"
participant Auth as "AuthManagerInterface"
participant PD as "PermissionDriverInterface"
Caller->>PM : "allows/ deniests/ check(permission, context)"
PM->>PR : "resolve(permission, context)"
PR->>Auth : "user()可选"
PR->>PD : "can(user, ability, arguments)"
PD-->>PR : "bool"
PR-->>PM : "PermissionCheckResult"
PM-->>Caller : "bool 或 PermissionCheckResult"
```

图表来源
- [PermissionManager.php:65-84](file://src/Permission/PermissionManager.php#L65-L84)
- [LaravelPermissionResolver.php:50-63](file://src/Permission/LaravelPermissionResolver.php#L50-L63)
- [PermissionDriverInterface.php:41-41](file://src/Permission/Contracts/PermissionDriverInterface.php#L41-L41)

## 详细组件分析

### 权限管理器契约 PermissionManagerInterface
- 职责：对外暴露最小核心权限判断能力，仅负责权限码判断，不承载角色管理、批量同步、策略注册等复杂能力。
- 方法：
  - allows(permission: string, context: array): bool
  - denies(permission: string, context: array): bool
  - check(permission: string, context: array): PermissionCheckResult
- 参数与返回：
  - permission：权限码，建议格式 module.resource.action
  - context：上下文数据，可包含 user、identity、arguments 等
  - 返回布尔值或 PermissionCheckResult 对象
- 使用场景：Admin 等模块通过依赖注入获取实例进行权限判断。

章节来源
- [PermissionManagerInterface.php:17-46](file://src/Permission/Contracts/PermissionManagerInterface.php#L17-L46)

### 权限解析器契约 PermissionResolverInterface
- 职责：抽象权限解析逻辑，为后续接入 Auth 当前身份、Admin 菜单/页面判定提供适配点。
- 方法：
  - resolve(permission: string, context: array): PermissionCheckResult
- 设计原则：只做解析契约，不混入业务逻辑；第一轮只需支撑最小判断。
- 与管理器协作：PermissionManager 通过解析器统一获取 PermissionCheckResult。

章节来源
- [PermissionResolverInterface.php:19-32](file://src/Permission/Contracts/PermissionResolverInterface.php#L19-L32)

### 权限驱动契约 PermissionDriverInterface
- 职责：抽象具体授权实现，调用方只依赖接口，不感知底层驱动。
- 方法：
  - can(user: Authenticatable, ability: string, arguments: mixed): bool
  - hasRole(user: Authenticatable, roles: string|string[]): bool
  - hasPermission(user: Authenticatable, permissions: string|string[]): bool
- 安全说明：接口仅描述“可以做什么”，授权决策结果不应被调用方缓存后跨请求复用；$user 应为已通过认证的 Authenticatable 实例。
- 扩展说明：内置 SpatiePermissionDriver 适配 spatie/laravel-permission，宿主应用可注册自定义驱动实现并重新绑定。

章节来源
- [PermissionDriverInterface.php:28-66](file://src/Permission/Contracts/PermissionDriverInterface.php#L28-L66)

### 权限检查器契约 PermissionCheckerInterface
- 职责：封装具体的 RBAC 判断逻辑（如数据库查询、缓存读取等），通过统一接口暴露给 PermissionManager 调用。
- 方法：
  - hasRole(userId: int|string, roleName: string, guard: string|null): bool
  - hasPermission(userId: int|string, permissionName: string, guard: string|null): bool
  - can(userId: int|string, ability: string, guard: string|null): bool
  - cannot(userId: int|string, ability: string, guard: string|null): bool
- 设计说明：PermissionManager 持有本接口引用，调用方不感知底层实现；内置 DefaultPermissionChecker 面向 DBCore 自身 RBAC 表结构；扩展时只需新实现类并绑定到 IoC 容器。

章节来源
- [PermissionCheckerInterface.php:20-67](file://src/Permission/Contracts/PermissionCheckerInterface.php#L20-L67)

### 权限管理器实现 PermissionManager
- 职责：作为 DBCore Permission 模块对外的统一入口，持有 PermissionDriverInterface 与 PermissionResolverInterface 实例。
- 方法：
  - allows(permission, context): bool
  - denies(permission, context): bool
  - check(permission, context): PermissionCheckResult
  - can(user, ability, arguments): bool（委托驱动）
  - hasRole(user, roles): bool（委托驱动）
  - hasPermission(user, permissions): bool（委托驱动）
  - getDriver(): PermissionDriverInterface（返回当前驱动实例）
- 设计要点：权限管理器仅做轻量适配，扩展方向为替换驱动与解析器。

章节来源
- [PermissionManager.php:36-144](file://src/Permission/PermissionManager.php#L36-L144)

### Laravel 权限解析器 LaravelPermissionResolver
- 职责：实现 PermissionResolverInterface，将权限判断委托给 PermissionDriver；从 context 或 AuthManager 获取当前用户。
- 关键流程：
  - 优先使用 context['user']，否则从 auth->user() 获取
  - 未认证时返回 denied
  - 委托驱动执行 can()，根据结果构造 PermissionCheckResult
- 适用场景：基于 Laravel Auth 的权限解析。

章节来源
- [LaravelPermissionResolver.php:23-65](file://src/Permission/LaravelPermissionResolver.php#L23-L65)

### Spatie 权限驱动 SpatiePermissionDriver
- 职责：适配 spatie/laravel-permission，具备自动降级与安全保护机制。
- 关键特性：
  - 构造时一次性探测 spatie 包可用性，避免类不存在错误
  - hasRole()/hasPermission() 支持数组参数，数组语义为“同时拥有所有”
  - 降级策略：若 Spatie 包未安装或用户模型不含 trait，回退至 Laravel Gate
  - can() 统一走 Laravel Gate，兼容 Policy 与 Spatie 注册到 Gate 的权限点
- 安全说明：双重保护，确保在缺失环境时不抛出异常。

章节来源
- [SpatiePermissionDriver.php:32-151](file://src/Permission/Drivers/SpatiePermissionDriver.php#L32-L151)

### 权限检查结果 PermissionCheckResult
- 职责：以轻量不可变值对象表达一次权限判断的结果，不耦合具体角色或用户模型。
- 字段：permission（权限码）、allowed（是否允许）、reason（拒绝原因，可选）、metadata（可扩展附加数据）
- 工厂方法：
  - allowed(permission, metadata): PermissionCheckResult
  - denied(permission, reason, metadata): PermissionCheckResult
- 方法：
  - getPermission(): string
  - isAllowed(): bool
  - isDenied(): bool
  - getReason(): ?string
  - getMetadata(): array
  - toArray(): array
- 使用场景：统一承载权限判断结果，便于上层消费与日志记录。

章节来源
- [PermissionCheckResult.php:23-120](file://src/Permission/Data/PermissionCheckResult.php#L23-L120)

### 权限效果枚举 PermissionEffect
- 职责：描述一条权限规则或授权决策的最终效果，为后续引入“显式拒绝优先”策略奠定基础。
- 枚举值：Allow（允许）、Deny（拒绝，优先级高于 Allow）
- 方法：
  - label(): string（中文标签）
  - isAllow(): bool
  - isDeny(): bool
- 设计说明：使用 string-backed Enum，便于数据库存储与 JSON 序列化；当前阶段 RBAC 默认采用“允许即通过”语义。

章节来源
- [PermissionEffect.php:23-58](file://src/Permission/Enums/PermissionEffect.php#L23-L58)

### 权限分配 DTO PermissionAssignment
- 职责：描述一次权限或角色的分配关系，以不可变值对象在层间传递。
- 字段：subjectType（被分配对象类型，如 "user"、"role"）、subjectId（唯一标识）、objectType（分配内容类型，如 "role"、"permission"）、objectName（标识名称）、effect（授权效果，默认 Allow）、guard（guard 名称，null 使用默认）。
- 工厂方法：
  - roleToUser(userId, roleName, guard): PermissionAssignment
  - permissionToRole(roleName, permissionName, effect, guard): PermissionAssignment
- 方法：toArray(): array（序列化为关联数组）

章节来源
- [PermissionAssignment.php:30-113](file://src/Permission/DTOs/PermissionAssignment.php#L30-L113)

### 权限模型 Permission
- 职责：映射 core_permissions 数据表，代表系统中一个已注册的权限标识。
- 字段：name（权限标识，唯一，建议格式 module.resource.action）、display_name（显示名称）、guard_name（guard 名称）、module（所属模块标识）、description（描述）
- 关联：通过中间表 core_role_permissions 与 Role 多对多关联
- 设计说明：权限点由各模块或插件在 ServiceProvider / boot() 阶段注册，本模型只作为数据载体。

章节来源
- [Permission.php:32-69](file://src/Permission/Models/Permission.php#L32-L69)

## 依赖关系分析
权限模块通过契约解耦，管理器依赖解析器与驱动，解析器依赖认证管理器与驱动，驱动依赖 Laravel Gate 与用户模型。

```mermaid
classDiagram
class PermissionManagerInterface {
+allows(permission, context) bool
+denies(permission, context) bool
+check(permission, context) PermissionCheckResult
}
class PermissionResolverInterface {
+resolve(permission, context) PermissionCheckResult
}
class PermissionDriverInterface {
+can(user, ability, arguments) bool
+hasRole(user, roles) bool
+hasPermission(user, permissions) bool
}
class PermissionManager {
-driver PermissionDriverInterface
-resolver PermissionResolverInterface
+allows(...)
+denies(...)
+check(...)
+can(...)
+hasRole(...)
+hasPermission(...)
+getDriver() PermissionDriverInterface
}
class LaravelPermissionResolver {
-auth AuthManagerInterface
-driver PermissionDriverInterface
+resolve(...) PermissionCheckResult
}
class SpatiePermissionDriver {
-gate Gate
-spatieAvailable bool
+can(...)
+hasRole(...)
+hasPermission(...)
}
PermissionManager --> PermissionResolverInterface : "依赖"
PermissionManager --> PermissionDriverInterface : "依赖"
LaravelPermissionResolver --> PermissionDriverInterface : "依赖"
LaravelPermissionResolver --> AuthManagerInterface : "依赖"
SpatiePermissionDriver ..|> PermissionDriverInterface : "实现"
```

图表来源
- [PermissionManager.php:36-144](file://src/Permission/PermissionManager.php#L36-L144)
- [LaravelPermissionResolver.php:23-65](file://src/Permission/LaravelPermissionResolver.php#L23-L65)
- [SpatiePermissionDriver.php:32-151](file://src/Permission/Drivers/SpatiePermissionDriver.php#L32-L151)
- [PermissionDriverInterface.php:28-66](file://src/Permission/Contracts/PermissionDriverInterface.php#L28-L66)
- [PermissionResolverInterface.php:19-32](file://src/Permission/Contracts/PermissionResolverInterface.php#L19-L32)
- [PermissionManagerInterface.php:17-46](file://src/Permission/Contracts/PermissionManagerInterface.php#L17-L46)

## 性能考虑
- 缓存策略：PermissionCheckResult 为不可变对象，可在上层缓存，但需避免跨请求复用授权决策（接口设计已明确此风险）。
- 驱动选择：SpatiePermissionDriver 在可用时优先使用 Spatie 的原生方法，否则降级至 Laravel Gate，减少不必要的查询。
- 上下文优化：解析器优先使用 context['user']，避免重复获取当前用户，降低认证开销。
- 批量检查：hasRole/hasPermission 支持数组参数，数组语义为“同时拥有所有”，适合批量校验场景。

## 故障排除指南
- 未认证用户：LaravelPermissionResolver 在未认证时返回 denied，确保安全。
- Spatie 未安装：SpatiePermissionDriver 构造时探测包可用性，未安装时 hasRole/hasPermission 直接返回 false，不会抛出异常。
- 用户模型未 use trait：若用户模型未 use HasRoles/HasPermissions trait，Spatie 路径自动降级至 Gate。
- 结果验证：通过 PermissionCheckResultTest 验证 allowed()/denied() 工厂方法与 toArray 行为，确保结果结构稳定。

章节来源
- [LaravelPermissionResolver.php:50-63](file://src/Permission/LaravelPermissionResolver.php#L50-L63)
- [SpatiePermissionDriver.php:53-60](file://src/Permission/Drivers/SpatiePermissionDriver.php#L53-L60)
- [SpatiePermissionDriver.php:94-96](file://src/Permission/Drivers/SpatiePermissionDriver.php#L94-L96)
- [SpatiePermissionDriver.php:128-129](file://src/Permission/Drivers/SpatiePermissionDriver.php#L128-L129)
- [PermissionCheckResultTest.php:15-73](file://tests/Unit/Permission/Data/PermissionCheckResultTest.php#L15-L73)

## 结论
权限模块通过清晰的契约与解耦设计，提供了最小而强大的权限判断能力。管理器统一适配解析器与驱动，解析器负责上下文解析，驱动负责具体授权实现。数据层以不可变对象承载检查结果，模型层映射权限点与角色关系。该架构既满足当前需求，又为未来引入策略引擎与更复杂的权限模型预留空间。

## 附录

### API 方法速查表
- 权限管理器（PermissionManager）
  - allows(permission: string, context: array): bool
  - denies(permission: string, context: array): bool
  - check(permission: string, context: array): PermissionCheckResult
  - can(user: Authenticatable, ability: string, arguments: mixed): bool
  - hasRole(user: Authenticatable, roles: string|string[]): bool
  - hasPermission(user: Authenticatable, permissions: string|string[]): bool
  - getDriver(): PermissionDriverInterface
- 权限解析器（LaravelPermissionResolver）
  - resolve(permission: string, context: array): PermissionCheckResult
- 权限驱动（SpatiePermissionDriver）
  - can(user: Authenticatable, ability: string, arguments: mixed): bool
  - hasRole(user: Authenticatable, roles: string|string[]): bool
  - hasPermission(user: Authenticatable, permissions: string|string[]): bool
- 权限检查器（PermissionCheckerInterface）
  - hasRole(userId: int|string, roleName: string, guard: string|null): bool
  - hasPermission(userId: int|string, permissionName: string, guard: string|null): bool
  - can(userId: int|string, ability: string, guard: string|null): bool
  - cannot(userId: int|string, ability: string, guard: string|null): bool

### 使用示例与最佳实践
- 基于上下文的权限判断
  - 使用 PermissionManager::check(permission, context)，获取 PermissionCheckResult，便于记录日志与调试。
- 基于当前用户的快速判断
  - 使用 LaravelPermissionResolver.resolve(permission, context) 获取结果，context['user'] 优先，未认证返回 denied。
- 角色与权限点检查
  - 使用 PermissionManager::hasRole(user, roles) 与 PermissionManager::hasPermission(user, permissions)，数组语义为“同时拥有所有”。
- 自定义驱动与解析器
  - 通过重新绑定 PermissionDriverInterface 与 PermissionResolverInterface，实现角色驱动、策略驱动与自定义解析逻辑。

章节来源
- [PermissionManager.php:65-129](file://src/Permission/PermissionManager.php#L65-L129)
- [LaravelPermissionResolver.php:50-63](file://src/Permission/LaravelPermissionResolver.php#L50-L63)
- [PermissionDriverInterface.php:41-64](file://src/Permission/Contracts/PermissionDriverInterface.php#L41-L64)
- [PermissionCheckerInterface.php:30-65](file://src/Permission/Contracts/PermissionCheckerInterface.php#L30-L65)