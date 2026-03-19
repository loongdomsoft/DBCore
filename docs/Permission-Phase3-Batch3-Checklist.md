# Permission 模块第三阶段第三批详细落地清单

> 基于当前仓库真实代码产出，适合直接继续在本仓库执行。  
> 产出时间：2025-03-19

---

## 一、仓库现状检查结论

### 1.1 Permission 相关已有实现

| 路径 | 状态 | 说明 |
|------|------|------|
| `src/Permission/PermissionManager.php` | ✅ 已有 | 无契约，依赖 PermissionDriverInterface，有 can/hasRole/hasPermission |
| `src/Permission/Contracts/PermissionDriverInterface.php` | ✅ 已有 | 接受 Authenticatable，can/hasRole/hasPermission |
| `src/Permission/Contracts/PermissionCheckerInterface.php` | ⚠️ 残留 | 接受 userId，未被 PermissionManager 使用，与 Driver 体系并存 |
| `src/Permission/Drivers/SpatiePermissionDriver.php` | ✅ 已有 | 实现 PermissionDriverInterface，含 Spatie 降级逻辑 |
| `src/Permission/PermissionContext.php` | ✅ 已有 | 授权上下文值对象，allow/deny 工厂方法 |
| `src/Permission/Exceptions/AuthorizationException.php` | ⚠️ 待整理 | 继承 RuntimeException，未继承 DBCoreException |
| `src/Permission/Exceptions/PermissionNotFoundException.php` | ⚠️ 待整理 | 同上 |
| `src/DBCoreServiceProvider.php` | ✅ 已有 | 已绑定 PermissionDriverInterface → SpatiePermissionDriver，PermissionManager 单例 |

### 1.2 Admin 模块与 Permission 接入

- Admin 已有：`AdminManager`、`AdminNavigationItem`、`AdminPageDefinition`、`AdminNavigationProviderInterface`、`AdminPageProviderInterface`
- `AdminNavigationItem`、`AdminPageDefinition` 均有 `metadata` 字段，可承载 `permission` 键
- Admin 尚未形成从 Permission 获取"是否可见/可访问"的调用链
- **本批不修改 Admin**：Permission 只提供能力，Admin 消费在后续阶段接入

### 1.3 Auth 模块与 Permission 协作

- Auth 已有：`AuthManagerInterface`、`current(): ?CurrentIdentity`、`user(): ?Authenticatable`
- Permission 的 `can/hasRole/hasPermission` 需要 `Authenticatable`，可通过 `AuthManager::user()` 获取
- **本批**：PermissionManager 增加 `canCurrent()` 等基于当前身份的便捷方法，依赖 `AuthManagerInterface`

### 1.4 Support 基线

- `ContextInterface`：已有，要求 `toArray(): array`
- `OperationResult` / `ResultInterface`：已有
- `DBCoreException`：已有，Permission 异常应继承

---

## 二、Permission 模块职责边界

| 负责 | 不负责 |
|------|--------|
| 后台基础授权解析 | 复杂 RBAC 平台 |
| 权限码判断（can/hasRole/hasPermission） | 租户权限体系 |
| 导航/页面授权判断的最小能力 | 业务域角色/岗位/组织架构权限模型 |
| 为 Admin 提供是否可见、是否可访问的基础判定 | 权限数据注册、分配、同步等变更操作 |
| 基于当前身份的便捷检查（canCurrent） | |

---

## 三、需要新增/修改的文件清单

### 3.1 新增

| 文件 | 职责 |
|------|------|
| `src/Permission/Contracts/PermissionManagerInterface.php` | Permission 模块对外契约，定义 can、hasRole、hasPermission、canCurrent、getDriver |

### 3.2 修改

| 文件 | 修改内容 |
|------|----------|
| `src/Permission/PermissionManager.php` | 实现 PermissionManagerInterface，注入 AuthManagerInterface，新增 canCurrent() |
| `src/Permission/Exceptions/AuthorizationException.php` | 继承 DBCoreException（或新建 PermissionException 基类后继承） |
| `src/Permission/Exceptions/PermissionNotFoundException.php` | 同上 |
| `src/DBCoreServiceProvider.php` | 绑定 PermissionManagerInterface → PermissionManager（可选） |

### 3.3 暂不新增

- `PermissionCheckerInterface` 实现：当前未使用，本批不实现
- 导航/页面可见性专用 Resolver：本批通过 `canCurrent(permission)` + metadata 承载 permission 实现，不新增独立 Resolver 类

---

## 四、每个文件职责说明

| 文件 | 职责 |
|------|------|
| `PermissionManagerInterface` | 定义 Permission 模块对外能力，供 Admin 等模块依赖注入 |
| `PermissionManager` | 实现 PermissionManagerInterface，canCurrent 依赖 AuthManager 获取当前 user |
| `PermissionDriverInterface` | 权限驱动契约，已有，本批不改 |
| `SpatiePermissionDriver` | Spatie 驱动实现，已有，本批不改 |
| `AuthorizationException` | 授权失败异常，继承 DBCoreException |
| `PermissionNotFoundException` | 权限点不存在异常，继承 DBCoreException |

---

## 五、推荐实施顺序

1. **PermissionException**：新建 Auth 模块风格的异常基类，继承 DBCoreException
2. **PermissionManagerInterface**：新增契约，定义方法签名
3. **PermissionManager**：实现接口，新增 canCurrent()，注入 AuthManagerInterface
4. **Permission 异常**：AuthorizationException、PermissionNotFoundException 继承 PermissionException
5. **DBCoreServiceProvider**：可选绑定 PermissionManagerInterface → PermissionManager
6. **测试**：补充 canCurrent 测试、PermissionManagerInterface 容器解析测试

---

## 六、关键 Contract / Data / Manager 方法签名建议

### 6.1 PermissionManagerInterface

```php
interface PermissionManagerInterface
{
    public function can(Authenticatable $user, string $ability, mixed $arguments = []): bool;
    public function hasRole(Authenticatable $user, string|array $roles): bool;
    public function hasPermission(Authenticatable $user, string|string[] $permissions): bool;

    /**
     * 基于当前请求身份判断是否拥有指定操作能力
     * 未认证时返回 false；已认证时委托 can(user, ability)。
     */
    public function canCurrent(string $ability, mixed $arguments = []): bool;

    public function getDriver(): PermissionDriverInterface;
}
```

### 6.2 PermissionManager::canCurrent()

```php
public function canCurrent(string $ability, mixed $arguments = []): bool
{
    $user = $this->auth->user();
    if ($user === null) {
        return false;
    }
    return $this->driver->can($user, $ability, $arguments);
}
```

### 6.3 PermissionException（新建）

```php
class PermissionException extends DBCoreException {}
```

---

## 七、测试清单

| 测试文件 | 用例 | 状态 |
|----------|------|------|
| `tests/Feature/Permission/PermissionManagerTest.php` | canCurrent 未认证返回 false | ⚠️ 待新增 |
| | canCurrent 已认证委托给 driver | ⚠️ 待新增 |
| `tests/Feature/Permission/PermissionManagerInterfaceTest.php` | 容器解析 PermissionManagerInterface 得到 PermissionManager | ⚠️ 待新增 |
| 已有 | can/hasRole/hasPermission 委托行为 | ✅ 已有 |

---

## 八、风险点与避免事项

| 风险 | 避免方式 |
|------|----------|
| Permission 变成复杂 RBAC 平台 | 不实现角色/权限注册、分配、同步，不新增数据管理 API |
| 侵入 Admin 模块 | 本批只完善 Permission 自身，Admin 消费在后续阶段 |
| 侵入 Auth 模块 | 仅依赖 AuthManagerInterface，不修改 Auth 代码 |
| 破坏 Support 基线 | 异常统一继承 DBCoreException |
| PermissionCheckerInterface 与 Driver 混淆 | 本批不实现 PermissionCheckerInterface，保留为可选扩展点 |

---

## 九、Commit 拆分建议

1. `feat(permission): add PermissionException base class`
2. `feat(permission): add PermissionManagerInterface contract`
3. `feat(permission): add canCurrent() and implement PermissionManagerInterface`
4. `refactor(permission): make exceptions extend DBCoreException`
5. `chore(permission): bind PermissionManagerInterface in DBCoreServiceProvider`（可选）
6. `test(permission): add canCurrent and interface binding tests`

---

## 十、第一步实际编码建议

**目标**：从最小 Contract + ManagerInterface 开始，增加 canCurrent 能力，不铺空类。

### 10.1 新增 `src/Permission/Exceptions/PermissionException.php`

```php
<?php

declare(strict_types=1);

namespace DBCore\Permission\Exceptions;

use DBCore\Support\Exceptions\DBCoreException;

/**
 * Permission 模块异常基类
 *
 * 所有 Permission 模块抛出的异常均应继承自本类，
 * 便于宿主应用统一捕获并处理授权相关错误。
 */
class PermissionException extends DBCoreException {}
```

### 10.2 新增 `src/Permission/Contracts/PermissionManagerInterface.php`

```php
<?php

declare(strict_types=1);

namespace DBCore\Permission\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * 权限模块管理器契约
 *
 * 定义 Permission 模块对外的统一能力，供 Admin 等模块依赖注入。
 * 仅负责授权解析与判断，不承载角色/权限的注册与数据管理。
 */
interface PermissionManagerInterface
{
    public function can(Authenticatable $user, string $ability, mixed $arguments = []): bool;
    public function hasRole(Authenticatable $user, string|array $roles): bool;
    public function hasPermission(Authenticatable $user, string|array $permissions): bool;

    /**
     * 基于当前请求身份判断是否拥有指定操作能力
     *
     * 未认证时返回 false；已认证时委托 can(user, ability)。
     *
     * @param string $ability   操作能力标识，格式建议：module.resource.action
     * @param mixed  $arguments Gate 检查的附加参数
     */
    public function canCurrent(string $ability, mixed $arguments = []): bool;

    public function getDriver(): PermissionDriverInterface;
}
```

### 10.3 修改 `src/Permission/PermissionManager.php`

1. 实现 `PermissionManagerInterface`
2. 注入 `AuthManagerInterface`
3. 新增 `canCurrent()` 方法

```php
// 类声明
class PermissionManager implements PermissionManagerInterface

// 新增依赖
protected AuthManagerInterface $auth;

// 构造函数增加参数
public function __construct(
    PermissionDriverInterface $driver,
    AuthManagerInterface $auth,
) {
    $this->driver = $driver;
    $this->auth   = $auth;
}

// 新增方法
public function canCurrent(string $ability, mixed $arguments = []): bool
{
    $user = $this->auth->user();
    if ($user === null) {
        return false;
    }
    return $this->driver->can($user, $ability, $arguments);
}
```

### 10.4 修改 Permission 异常

```php
// AuthorizationException.php
class AuthorizationException extends PermissionException

// PermissionNotFoundException.php
class PermissionNotFoundException extends PermissionException
```

并添加 `use DBCore\Permission\Exceptions\PermissionException;`，删除 `use RuntimeException;`。

### 10.5 修改 DBCoreServiceProvider（可选）

```php
$this->app->singleton(PermissionManagerInterface::class, PermissionManager::class);
```

---

**说明**：第一步只做 Contract + canCurrent + 异常基类，不铺空类，代码风格符合当前仓库（中文注释、`declare(strict_types=1)`、命名空间 `DBCore\`）。
