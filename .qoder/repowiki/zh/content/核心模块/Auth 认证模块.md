# 认证模块

<cite>
**本文引用的文件**
- [AuthManager.php](file://src/Auth/AuthManager.php)
- [LaravelCurrentUserResolver.php](file://src/Auth/LaravelCurrentUserResolver.php)
- [LaravelIdentityResolver.php](file://src/Auth/LaravelIdentityResolver.php)
- [CurrentIdentity.php](file://src/Auth/Data/CurrentIdentity.php)
- [AuthContext.php](file://src/Auth/AuthContext.php)
- [AuthManagerInterface.php](file://src/Auth/Contracts/AuthManagerInterface.php)
- [CurrentUserResolverInterface.php](file://src/Auth/Contracts/CurrentUserResolverInterface.php)
- [IdentityResolverInterface.php](file://src/Auth/Contracts/IdentityResolverInterface.php)
- [dbcore.php](file://config/dbcore.php)
- [api.php](file://routes/api.php)
- [AuthManagerTest.php](file://tests/Feature/Auth/AuthManagerTest.php)
- [AuthManagerInterfaceTest.php](file://tests/Feature/Auth/AuthManagerInterfaceTest.php)
- [CurrentIdentityTest.php](file://tests/Unit/Auth/Data/CurrentIdentityTest.php)
- [AuthContextTest.php](file://tests/Unit/Auth/AuthContextTest.php)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构概览](#架构概览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能考量](#性能考量)
8. [故障排查指南](#故障排查指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件面向DBCore的Auth认证模块，系统性阐述AuthManager的用户认证管理、身份解析与上下文封装能力，详解LaravelCurrentUserResolver与LaravelIdentityResolver的实现原理，并说明CurrentIdentity与AuthContext的数据封装策略。同时提供登录、登出、会话管理的API说明与最佳实践，涵盖多用户系统支持、安全策略配置与认证中间件集成建议。

## 项目结构
DBCore的认证模块位于src/Auth目录，采用“契约-实现-数据对象”的分层设计：
- Contracts：定义对外契约（AuthManagerInterface、CurrentUserResolverInterface、IdentityResolverInterface）
- Data：不可变数据对象（CurrentIdentity、AuthContext）
- 实现：AuthManager、LaravelCurrentUserResolver、LaravelIdentityResolver
- 配置：config/dbcore.php中的auth.guard默认守卫
- 测试：Feature与Unit测试覆盖核心行为与契约绑定

```mermaid
graph TB
subgraph "认证模块(src/Auth)"
A["AuthManager<br/>认证管理器"]
B["LaravelCurrentUserResolver<br/>当前用户解析器"]
C["LaravelIdentityResolver<br/>身份解析器"]
D["CurrentIdentity<br/>当前身份数据对象"]
E["AuthContext<br/>认证上下文数据对象"]
F["Contracts<br/>契约接口"]
end
subgraph "配置(config)"
G["dbcore.php<br/>auth.guard"]
end
F --> A
F --> B
F --> C
A --> B
A --> C
C --> D
A --> E
G --> A
G --> C
```

**图表来源**
- [AuthManager.php:1-165](file://src/Auth/AuthManager.php#L1-L165)
- [LaravelCurrentUserResolver.php:1-84](file://src/Auth/LaravelCurrentUserResolver.php#L1-L84)
- [LaravelIdentityResolver.php:1-91](file://src/Auth/LaravelIdentityResolver.php#L1-L91)
- [CurrentIdentity.php:1-125](file://src/Auth/Data/CurrentIdentity.php#L1-L125)
- [AuthContext.php:1-115](file://src/Auth/AuthContext.php#L1-L115)
- [dbcore.php:146-148](file://config/dbcore.php#L146-L148)

**章节来源**
- [AuthManager.php:15-33](file://src/Auth/AuthManager.php#L15-L33)
- [dbcore.php:146-148](file://config/dbcore.php#L146-L148)

## 核心组件
- AuthManager：认证模块统一入口，提供current()、user()、id()、check()、guest()、guard()、context()等方法，代理底层解析器与Laravel Guard。
- LaravelCurrentUserResolver：基于Laravel原生AuthManager的当前用户解析器，委托guard().user()/id()/check()。
- LaravelIdentityResolver：将CurrentUserResolver解析的用户转换为CurrentIdentity，提取id/name/email等轻量信息。
- CurrentIdentity：不可变值对象，承载当前身份的最小必要字段（id、name、email、guard、provider、metadata）。
- AuthContext：不可变值对象，封装一次认证会话的状态快照（userId、guard、authenticated、remember、loginAt）。
- Contracts：定义AuthManager、CurrentUserResolver、IdentityResolver的契约，确保解耦与可替换性。

**章节来源**
- [AuthManager.php:34-165](file://src/Auth/AuthManager.php#L34-L165)
- [LaravelCurrentUserResolver.php:27-84](file://src/Auth/LaravelCurrentUserResolver.php#L27-L84)
- [LaravelIdentityResolver.php:22-91](file://src/Auth/LaravelIdentityResolver.php#L22-L91)
- [CurrentIdentity.php:25-125](file://src/Auth/Data/CurrentIdentity.php#L25-L125)
- [AuthContext.php:29-115](file://src/Auth/AuthContext.php#L29-L115)
- [AuthManagerInterface.php:20-82](file://src/Auth/Contracts/AuthManagerInterface.php#L20-L82)
- [CurrentUserResolverInterface.php:21-47](file://src/Auth/Contracts/CurrentUserResolverInterface.php#L21-L47)
- [IdentityResolverInterface.php:19-30](file://src/Auth/Contracts/IdentityResolverInterface.php#L19-L30)

## 架构概览
DBCore的Auth模块以AuthManager为核心，向上提供统一的认证能力，向下通过CurrentUserResolver与IdentityResolver解耦不同认证后端（Session、Token、Sanctum等）。AuthContext与CurrentIdentity分别承担“会话状态”和“身份展示”的职责，二者互补。

```mermaid
classDiagram
class AuthManagerInterface {
+current() CurrentIdentity?
+user(guard) Authenticatable?
+id(guard) int|string?
+check(guard) bool
+guest(guard) bool
+guard(name) Guard
+context(guard) AuthContext
}
class CurrentUserResolverInterface {
+resolve(guard) Authenticatable?
+id(guard) int|string?
+check(guard) bool
}
class IdentityResolverInterface {
+resolve() CurrentIdentity?
}
class AuthManager {
-auth : LaravelAuth
-resolver : CurrentUserResolverInterface
-identityResolver : IdentityResolverInterface
+current() CurrentIdentity?
+user(guard) Authenticatable?
+id(guard) int|string?
+check(guard) bool
+guest(guard) bool
+guard(name) Guard
+context(guard) AuthContext
}
class LaravelCurrentUserResolver {
-auth : LaravelAuth
+resolve(guard) Authenticatable?
+id(guard) int|string?
+check(guard) bool
}
class LaravelIdentityResolver {
-userResolver : CurrentUserResolverInterface
+resolve() CurrentIdentity?
}
class CurrentIdentity {
+getId() int|string?
+getName() string?
+getEmail() string?
+getGuard() string?
+getProvider() string?
+getMetadata() array
+isAuthenticated() bool
+toArray() array
}
class AuthContext {
+isGuest() bool
+toArray() array
+static guest(guard) AuthContext
+static forUser(userId, guard, remember, loginAt) AuthContext
}
AuthManager ..|> AuthManagerInterface
AuthManager --> CurrentUserResolverInterface : "依赖"
AuthManager --> IdentityResolverInterface : "依赖"
LaravelCurrentUserResolver ..|> CurrentUserResolverInterface
LaravelIdentityResolver ..|> IdentityResolverInterface
LaravelIdentityResolver --> CurrentUserResolverInterface : "依赖"
LaravelIdentityResolver --> CurrentIdentity : "创建"
AuthManager --> AuthContext : "创建/返回"
```

**图表来源**
- [AuthManagerInterface.php:20-82](file://src/Auth/Contracts/AuthManagerInterface.php#L20-L82)
- [CurrentUserResolverInterface.php:21-47](file://src/Auth/Contracts/CurrentUserResolverInterface.php#L21-L47)
- [IdentityResolverInterface.php:19-30](file://src/Auth/Contracts/IdentityResolverInterface.php#L19-L30)
- [AuthManager.php:34-165](file://src/Auth/AuthManager.php#L34-L165)
- [LaravelCurrentUserResolver.php:27-84](file://src/Auth/LaravelCurrentUserResolver.php#L27-L84)
- [LaravelIdentityResolver.php:22-91](file://src/Auth/LaravelIdentityResolver.php#L22-L91)
- [CurrentIdentity.php:25-125](file://src/Auth/Data/CurrentIdentity.php#L25-L125)
- [AuthContext.php:29-115](file://src/Auth/AuthContext.php#L29-L115)

## 详细组件分析

### AuthManager：认证管理器
- 职责边界清晰：仅提供认证上下文的统一只读访问入口，不包含登录/登出等变更操作。
- 关键方法：
  - current()：返回CurrentIdentity或null
  - user()/id()/check()/guest()：委托CurrentUserResolver
  - guard()：透传至Laravel AuthManager，返回底层Guard实例
  - context()：根据resolver状态返回AuthContext（游客或已认证）
- 设计要点：
  - 通过IoC容器注入LaravelAuth、CurrentUserResolver、IdentityResolver
  - context()默认使用config('dbcore.auth.guard')，未认证时返回guest上下文

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant AM as "AuthManager"
participant IR as "IdentityResolver"
participant CUR as "CurrentUserResolver"
Caller->>AM : "current()"
AM->>IR : "resolve()"
IR->>CUR : "resolve(guard)"
CUR-->>IR : "Authenticatable?"
IR-->>AM : "CurrentIdentity?"
AM-->>Caller : "CurrentIdentity?"
```

**图表来源**
- [AuthManager.php:75-78](file://src/Auth/AuthManager.php#L75-L78)
- [LaravelIdentityResolver.php:44-69](file://src/Auth/LaravelIdentityResolver.php#L44-L69)
- [LaravelCurrentUserResolver.php:52-55](file://src/Auth/LaravelCurrentUserResolver.php#L52-L55)

**章节来源**
- [AuthManager.php:15-33](file://src/Auth/AuthManager.php#L15-L33)
- [AuthManager.php:75-163](file://src/Auth/AuthManager.php#L75-L163)

### LaravelCurrentUserResolver：当前用户解析器
- 委托Laravel原生AuthManager的guard()实例，调用user()/id()/check()。
- 支持所有Laravel内置guard类型：SessionGuard、TokenGuard、RequestGuard（如Sanctum、Passport等）。
- 设计原则：纯适配层，无缓存、无副作用，所有调用在单请求内委托底层guard。

```mermaid
flowchart TD
Start(["调用 resolve/guard/check"]) --> GetGuard["获取 guard 实例"]
GetGuard --> CallUser["调用 guard.user()/id()/check()"]
CallUser --> Return["返回结果或 null"]
```

**图表来源**
- [LaravelCurrentUserResolver.php:52-82](file://src/Auth/LaravelCurrentUserResolver.php#L52-L82)

**章节来源**
- [LaravelCurrentUserResolver.php:11-26](file://src/Auth/LaravelCurrentUserResolver.php#L11-L26)
- [LaravelCurrentUserResolver.php:52-82](file://src/Auth/LaravelCurrentUserResolver.php#L52-L82)

### LaravelIdentityResolver：身份解析器
- 将CurrentUserResolver的结果转换为CurrentIdentity。
- 默认guard来自config('dbcore.auth.guard')，从Authenticatable提取name、email（属性或方法）。
- 返回的CurrentIdentity不包含敏感字段，适合日志与展示。

```mermaid
flowchart TD
Start(["调用 resolve"]) --> ReadGuard["读取默认 guard"]
ReadGuard --> GetUser["CurrentUserResolver.resolve(guard)"]
GetUser --> IsNull{"用户为空?"}
IsNull --> |是| ReturnNull["返回 null"]
IsNull --> |否| Extract["提取 id/name/email"]
Extract --> Build["构建 CurrentIdentity"]
Build --> ReturnCI["返回 CurrentIdentity"]
```

**图表来源**
- [LaravelIdentityResolver.php:44-69](file://src/Auth/LaravelIdentityResolver.php#L44-L69)
- [LaravelIdentityResolver.php:77-89](file://src/Auth/LaravelIdentityResolver.php#L77-L89)

**章节来源**
- [LaravelIdentityResolver.php:11-22](file://src/Auth/LaravelIdentityResolver.php#L11-L22)
- [LaravelIdentityResolver.php:44-69](file://src/Auth/LaravelIdentityResolver.php#L44-L69)

### CurrentIdentity：当前身份数据封装
- 字段：id（必填）、name（可选）、email（可选）、guard（可选）、provider（可选）、metadata（可选）。
- 行为：isAuthenticated()判断是否已认证；toArray()用于日志与调试输出。
- 设计：不可变值对象，仅承载身份展示所需字段，不承载业务逻辑。

**章节来源**
- [CurrentIdentity.php:25-125](file://src/Auth/Data/CurrentIdentity.php#L25-L125)

### AuthContext：认证上下文管理
- 字段：userId、guard、authenticated、remember、loginAt。
- 工厂方法：guest()快速创建游客上下文；forUser()创建已认证上下文。
- 行为：isGuest()判断游客；toArray()序列化输出。
- 设计：不可变值对象，实现ContextInterface，与Support基线统一。

**章节来源**
- [AuthContext.php:29-115](file://src/Auth/AuthContext.php#L29-L115)

## 依赖关系分析
- AuthManager依赖：
  - LaravelAuth（Laravel原生认证管理器）
  - CurrentUserResolverInterface（抽象解析器）
  - IdentityResolverInterface（抽象解析器）
- LaravelIdentityResolver依赖CurrentUserResolverInterface，用于从guard读取用户并转换为CurrentIdentity。
- 配置依赖：config('dbcore.auth.guard')作为默认guard。

```mermaid
graph LR
AM["AuthManager"] --> CUR["CurrentUserResolverInterface"]
AM --> IR["IdentityResolverInterface"]
IR --> CI["CurrentIdentity"]
AM --> AC["AuthContext"]
CFG["config('dbcore.auth.guard')"] --> AM
CFG --> IR
```

**图表来源**
- [AuthManager.php:58-66](file://src/Auth/AuthManager.php#L58-L66)
- [LaravelIdentityResolver.php:34-36](file://src/Auth/LaravelIdentityResolver.php#L34-L36)
- [dbcore.php:146-148](file://config/dbcore.php#L146-L148)

**章节来源**
- [AuthManager.php:58-66](file://src/Auth/AuthManager.php#L58-L66)
- [LaravelIdentityResolver.php:34-36](file://src/Auth/LaravelIdentityResolver.php#L34-L36)
- [dbcore.php:146-148](file://config/dbcore.php#L146-L148)

## 性能考量
- 解析链路短：AuthManager仅做委派，不引入额外缓存，避免重复计算。
- Laravel Guard缓存：底层guard在请求生命周期内统一管理缓存，解析器不做二次缓存。
- 数据对象不可变：CurrentIdentity与AuthContext为值对象，避免并发修改带来的开销与风险。
- 建议：
  - 在高并发场景下，优先使用AuthManager提供的只读方法，避免在业务层重复解析。
  - 对于需要频繁访问的字段，可在上层业务缓存，但不要修改值对象。

[本节为通用指导，无需特定文件来源]

## 故障排查指南
- 未认证时current()返回null
  - 现象：调用current()返回null
  - 排查：确认resolver.check()返回false；检查config('dbcore.auth.guard')是否正确
- user()返回null
  - 现象：user()返回null
  - 排查：确认guard配置与认证状态；验证resolver.check()
- id()返回null
  - 现象：id()返回null
  - 排查：确认Authenticatable实现getAuthIdentifier；检查resolver.id()
- context()始终为游客
  - 现象：context()->isGuest()恒为true
  - 排查：确认resolver.check()与resolver.id()；核对默认guard
- 测试验证
  - 使用Feature测试验证check()/guest()/user()/id()/guard()/context()的行为
  - 使用Unit测试验证CurrentIdentity与AuthContext的构造与序列化

**章节来源**
- [AuthManagerTest.php:48-177](file://tests/Feature/Auth/AuthManagerTest.php#L48-L177)
- [AuthManagerInterfaceTest.php:22-27](file://tests/Feature/Auth/AuthManagerInterfaceTest.php#L22-L27)
- [CurrentIdentityTest.php:20-105](file://tests/Unit/Auth/Data/CurrentIdentityTest.php#L20-L105)
- [AuthContextTest.php:19-82](file://tests/Unit/Auth/AuthContextTest.php#L19-L82)

## 结论
DBCore的Auth模块通过清晰的契约与分层设计，将Laravel认证体系适配为统一的只读访问入口。AuthManager、LaravelCurrentUserResolver、LaravelIdentityResolver三者协作，配合CurrentIdentity与AuthContext的数据封装，既满足后台基础认证适配需求，又为多用户系统与多种guard提供了良好的扩展空间。

[本节为总结，无需特定文件来源]

## 附录

### API参考与使用示例

- AuthManager
  - current(): 获取当前身份数据对象（CurrentIdentity?）
  - user(guard?): 获取当前用户实例（Authenticatable?）
  - id(guard?): 获取当前用户主键（int|string?）
  - check(guard?): 判断是否已认证（bool）
  - guest(guard?): 判断是否为游客（bool）
  - guard(name?): 获取底层Guard实例（Guard）
  - context(guard?): 获取认证上下文（AuthContext）

- LaravelCurrentUserResolver
  - resolve(guard?): 解析当前用户（Authenticatable?）
  - id(guard?): 获取用户主键（int|string?）
  - check(guard?): 判断认证状态（bool）

- LaravelIdentityResolver
  - resolve(): 解析当前身份（CurrentIdentity?）

- CurrentIdentity
  - getId()/getName()/getEmail()/getGuard()/getProvider()/getMetadata()
  - isAuthenticated(): 是否已认证（bool）
  - toArray(): 序列化为数组

- AuthContext
  - isGuest(): 是否游客（bool）
  - toArray(): 序列化为数组
  - guest(guard): 工厂方法创建游客上下文
  - forUser(userId, guard, remember?, loginAt?): 工厂方法创建已认证上下文

- 配置
  - config('dbcore.auth.guard'): 默认guard名称（默认"web"）

- 路由
  - DBCore的API路由文件为占位结构，后续按模块补充

**章节来源**
- [AuthManagerInterface.php:20-82](file://src/Auth/Contracts/AuthManagerInterface.php#L20-L82)
- [CurrentUserResolverInterface.php:21-47](file://src/Auth/Contracts/CurrentUserResolverInterface.php#L21-L47)
- [IdentityResolverInterface.php:19-30](file://src/Auth/Contracts/IdentityResolverInterface.php#L19-L30)
- [CurrentIdentity.php:49-123](file://src/Auth/Data/CurrentIdentity.php#L49-L123)
- [AuthContext.php:48-113](file://src/Auth/AuthContext.php#L48-L113)
- [dbcore.php:146-148](file://config/dbcore.php#L146-L148)
- [api.php:19-21](file://routes/api.php#L19-L21)

### 多用户系统与安全策略
- 多用户系统支持
  - 通过不同guard隔离前台与后台用户（如web与admin），在AuthManager与Laravel Guard层面天然支持
  - CurrentIdentity与AuthContext均携带guard字段，便于区分来源
- 安全策略
  - 仅使用只读解析方法，避免在业务层直接修改认证状态
  - 使用config('dbcore.auth.guard')集中管理默认guard，避免硬编码
  - 对于API场景，结合Laravel中间件（如auth:sanctum）与guard切换，确保令牌与会话安全

**章节来源**
- [AuthManager.php:128-142](file://src/Auth/AuthManager.php#L128-L142)
- [LaravelIdentityResolver.php:46-68](file://src/Auth/LaravelIdentityResolver.php#L46-L68)
- [dbcore.php:146-148](file://config/dbcore.php#L146-L148)

### 认证中间件集成最佳实践
- Web路由
  - 使用Laravel内置中间件（如web组）保护页面访问
- API路由
  - 使用auth:guard形式绑定对应guard（如auth:web、auth:sanctum）
  - 在DBCore的API路由注册处统一包裹中间件组与版本前缀
- 会话管理
  - 通过guard()获取底层Guard实例，调用其扩展能力（如SessionGuard的setUser、TokenGuard的tokenCan等）
  - 注意：常规状态读取优先使用AuthManager的user()/check()等方法

**章节来源**
- [AuthManager.php:128-142](file://src/Auth/AuthManager.php#L128-L142)
- [api.php:19-21](file://routes/api.php#L19-L21)