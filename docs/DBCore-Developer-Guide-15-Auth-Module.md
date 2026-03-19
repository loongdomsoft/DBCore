# 第 15 章：Auth 模块使用指南

---

## 15.1 定位

Auth 模块提供认证上下文的统一只读访问入口，作为 Laravel Auth 的轻量适配层。供 Permission、Audit、Admin 等模块获取当前身份，不承载登录、登出、注册等变更操作。

**职责边界**：提供身份解析与上下文，不负责登录、登出、注册、找回密码。Auth 面向后台管理员，不区分具体业务身份。前台用户、会员、商户认证由宿主实现。

---

## 15.2 认证 / 账户体系 / 业务身份 三者边界

| 类型 | 归属 | 说明 |
|------|------|------|
| 认证 | DBCore Auth | 身份解析、当前用户获取、认证状态检查 |
| 账户体系 | 宿主 | 用户表、管理员表；登录、登出、注册、密码策略 |
| 业务身份 | 宿主 | 会员等级、商户身份、角色归属等业务语义 |

| 承载 | 不承载 |
|------|--------|
| current()、user()、id()、check()、guest()、guard()、context() | 登录、登出、注册、找回密码 |
| CurrentIdentity、AuthContext | 前台用户、会员、商户认证 |
| 身份解析供 Permission、Audit 使用 | 会员等级、商户身份等业务身份规则 |

**认证与授权**：认证解决「是谁」，授权解决「能否做」。Permission 依赖 Auth 获取 current() 做权限检查；Auth 不依赖 Permission。

**分层**：宿主配置 guard、实现登录/登出；Auth 从 Laravel guard 读取认证状态并转为 CurrentIdentity。不在 Auth 中承载业务身份规则。

---

## 15.3 宿主接入方式

### 15.3.1 配置 guard

`config('dbcore.auth.guard')` 指定默认 guard，对应 `config/auth.php` 中 guards 的键名。后台管理员可使用独立 guard（如 `admin`）与前台用户隔离。

### 15.3.2 实现登录与登出

登录、登出由宿主实现，通过 Laravel Auth（`Auth::attempt()`、`Auth::login()`、`Auth::logout()`）或 guard 完成。Auth 模块不提供 attempt/login/logout，仅提供认证状态读取。

### 15.3.3 依赖注入

通过 `AuthManagerInterface` 注入，调用 `current()`、`user()`、`id()`、`check()`、`guest()`、`context()`。

```php
use DBCore\Auth\Contracts\AuthManagerInterface;

$identity = $authManager->current();  // CurrentIdentity|null
$user = $authManager->user();          // Authenticatable|null
$id = $authManager->id();
$isAuth = $authManager->check();
$context = $authManager->context();    // AuthContext
```

### 15.3.4 IdentityResolver 扩展

宿主可实现 `IdentityResolverInterface` 自定义 CurrentIdentity 解析逻辑，绑定到 IoC 替换默认实现。

---

## 15.4 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 获取当前身份 | AuthManagerInterface::current()、user()、id() |
| 登录/登出 | 宿主通过 Laravel Auth 或 guard 实现 |
| 后台 guard | 配置独立 guard（如 admin）与前台用户隔离 |
| 权限检查 | Permission 通过 Auth 获取 current() 做权限判断 |
| 审计记录 | Audit 通过 current() 获取操作者 id |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 在 Auth 中实现登录 | 在 AuthManager 中扩展 attempt/login | 登录由宿主实现 |
| 在 Auth 中解析业务身份 | 在 CurrentIdentity 中注入会员等级等 | 业务身份属于宿主 |
| 前台与后台共用 guard | 会员与管理员共用同一 guard | 应隔离 |
| 绕过 AuthManager | 直接使用 Laravel Auth 做身份读取 | 应通过 AuthManager 保持一致性 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 在 Auth 模块中实现登录、登出、注册、找回密码 | 账户体系属于宿主 |
| 在 Auth 模块中实现前台用户、会员、商户认证 | 上述认证由宿主实现 |
| 在 Auth 模块中实现会员等级、商户身份等业务身份规则 | 业务身份规则属于宿主 |
| 在 CurrentIdentity 中注入业务模型或业务逻辑 | CurrentIdentity 仅承载基础身份字段 |
