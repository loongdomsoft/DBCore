# 第 16 章：Permission 模块使用指南

---

## 16.1 定位

Permission 模块提供基础权限模型与控制能力，作为 Laravel Authorization 与 Spatie Permission 的轻量适配层。供 Admin、Filament 等模块做权限检查，不承载角色/权限点的注册与数据管理、业务流程审批、组织规则。

**职责边界**：提供权限判断（can、hasRole、hasPermission、allows、denies、check），不负责角色/权限点的注册与数据管理、分配/撤销/同步、权限后台、数据权限、组织层级权限。复杂业务审批流由宿主实现，不放入 Permission 模块。

---

## 16.2 权限控制 / 业务流程审批 / 组织规则 三者边界

| 类型 | 归属 | 说明 |
|------|------|------|
| 权限控制 | DBCore Permission | 权限点、角色、RBAC 检查 |
| 业务流程审批 | 宿主 | 订单审核、退款审批等多级审批流；状态约束、流转规则 |
| 组织规则 | 宿主 | 数据归属、组织层级、部门权限 |

| 承载 | 不承载 |
|------|--------|
| can()、hasRole()、hasPermission()、allows()、denies()、check() | 角色/权限点的注册与数据管理 |
| 权限点与角色绑定、检查 | 分配、撤销、同步等变更操作 |
| 兼容 Gate、Policy、Spatie | 权限后台、数据权限、组织层级权限 |
|  | 数据归属、状态约束、审批流等业务规则 |

**权限与业务规则**：Permission 回答「用户是否拥有某权限点」；业务规则（只能审核自己创建的订单、订单状态约束、审批流）由宿主在 Policy 或业务逻辑中实现。

**分层**：Permission 提供权限点与角色绑定、检查；业务规则由宿主在 Policy 或业务逻辑中实现。

---

## 16.3 权限、角色、资源、动作

| 概念 | 说明 |
|------|------|
| 权限点 | 操作能力标识，建议格式 `module.resource.action` |
| 角色 | 权限点的集合；用户通过角色间接获得权限 |
| 资源 | 权限标识中的 resource 部分 |
| 动作 | 权限标识中的 action 部分 |

权限点由宿主和插件通过 Spatie 或 Gate 注册；Permission 不提供注册 API，仅提供检查能力。

---

## 16.4 宿主使用方式

### 16.4.1 依赖注入

通过 `PermissionManager` 或 `PermissionManagerInterface` 注入，调用 `can()`、`hasRole()`、`hasPermission()`、`allows()`、`denies()`、`check()`。

```php
use DBCore\Permission\PermissionManager;

$canApprove = $permissionManager->can($user, 'core.order.approve', $order);
$isAdmin = $permissionManager->hasRole($user, 'admin');
$hasView = $permissionManager->hasPermission($user, 'core.order.view');
$allowed = $permissionManager->allows('core.order.view', ['user' => $user]);
$result = $permissionManager->check('core.order.view', ['user' => $user]);
```

### 16.4.2 配置与扩展

`config('dbcore.permission.driver')`：`spatie` 或 `laravel`。宿主可绑定自定义 `PermissionDriverInterface` 替换驱动。

权限点由宿主或插件通过 Spatie 的 `Permission::create()`、`Role::create()` 或 Gate 注册。超级管理员由驱动或 Policy 实现，Permission 不定义具体逻辑。

### 16.4.3 边界约束

| 约束 | 说明 |
|------|------|
| 权限点格式 | 建议 `module.resource.action` |
| 数组语义 | hasRole/hasPermission 传入数组时，要求同时拥有所有 |
| 不缓存决策 | 授权决策结果不应跨请求复用 |
| 游客 | $user 应为已认证实例 |

---

## 16.5 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 权限检查 | PermissionManager::can()、hasRole()、hasPermission() 或 Gate |
| 权限点命名 | `module.resource.action` 格式 |
| 业务规则 | 数据归属、状态约束等在 Policy 或业务逻辑中实现 |
| 插件权限 | 插件通过 Spatie 或 Gate 注册权限点，Permission 负责检查 |
| 驱动扩展 | 实现 PermissionDriverInterface，绑定到 IoC 替换 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 在 Permission 中实现业务规则 | 如「只能审核自己创建的订单」 | 业务规则属于宿主 Policy |
| 在 Permission 中实现审批流 | 多级审批、流转规则 | 审批流属于宿主业务模块 |
| 缓存权限决策 | 跨请求复用检查结果 | 存在安全风险 |
| 用 Permission 做数据权限 | 如「只能看本部门数据」 | 组织规则由宿主实现 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 在 Permission 模块中实现数据归属、状态约束等业务规则 | 业务规则属于宿主 Policy |
| 在 Permission 模块中实现业务流程审批 | 审批流属于宿主 |
| 在 Permission 模块中实现数据权限、组织层级权限 | 组织规则属于宿主 |
| 在 Permission 模块中实现角色/权限点的注册与数据管理 | 注册与数据管理由宿主通过 Spatie 等实现 |
