# Auth 模块第三阶段第三批详细落地清单

> 基于当前仓库真实代码产出，适合直接继续在本仓库执行。  
> 产出时间：2025-03-19  
> **状态说明**：核心实现已大部分完成，本清单侧重验收与补全。

---

## 一、仓库现状检查结论

### 1.1 Auth 相关已有实现

| 路径 | 状态 | 说明 |
|------|------|------|
| `src/Auth/AuthManager.php` | ✅ 已完成 | 实现 AuthManagerInterface，含 `context()` |
| `src/Auth/AuthContext.php` | ✅ 已完成 | 实现 ContextInterface，有 `guest()`、`forUser()`、`toArray()` |
| `src/Auth/Contracts/AuthManagerInterface.php` | ✅ 已完成 | 契约完整，含 `context()` |
| `src/Auth/Contracts/CurrentUserResolverInterface.php` | ✅ 已完成 | 契约完整 |
| `src/Auth/LaravelCurrentUserResolver.php` | ✅ 已完成 | 实现 CurrentUserResolverInterface |
| `src/Auth/Contracts/AuthenticatableInterface.php` | ✅ 已有 | 契约完整 |
| `src/Auth/Contracts/AuthProviderInterface.php` | ✅ 已有 | 契约完整，当前 AuthManager 未使用 |
| `src/Auth/DTOs/LoginCredentials.php` | ✅ 已有 | DTO 完整 |
| `src/Auth/Models/User.php` | ✅ 已有 | 模型完整 |
| `src/Auth/Exceptions/AuthenticationException.php` | ✅ 已完成 | 已继承 DBCoreException |
| `src/Auth/Exceptions/UnauthenticatedException.php` | ✅ 已完成 | 已继承 DBCoreException |
| `src/DBCoreServiceProvider.php` | ✅ 已完成 | 已绑定 AuthManagerInterface → AuthManager |
| `config/dbcore.php` | ✅ 已有 | `dbcore.auth.guard` 已配置 |

### 1.2 Admin 模块与 Auth 接入

- Admin 已有：`AdminContext`（含 `userId`）、`AdminManager`、`AdminManagerInterface`、`AdminModuleInterface::boot(AdminContext $context)`
- Admin 尚未形成从 Auth 获取 `userId` 的显式调用链
- **本批不修改 Admin**：Auth 只负责提供 `context()` 能力，Admin 消费在后续阶段接入

### 1.3 Support 基线

- `ContextInterface`：已有，要求 `toArray(): array`
- `OperationResult` / `ResultInterface`：已有
- `DBCoreException`：已有，Auth 异常已继承

### 1.4 待补全项

| 项目 | 状态 | 说明 |
|------|------|------|
| `tests/Unit/Auth/AuthContextTest.php` | ⚠️ 缺失 | 需补充 AuthContext 单元测试 |
| `tests/Feature/Auth/AuthManagerInterfaceTest.php` | ⚠️ 缺失 | 需验证容器解析 AuthManagerInterface 得到 AuthManager |
| `tests/Feature/Auth/AuthManagerTest.php` | ✅ 已有 | 含 `context()` 测试 |

---

## 二、Auth 模块职责边界

| 负责 | 不负责 |
|------|--------|
| 后台基础认证适配 | 用户系统本体（注册、找回密码、用户资料） |
| 当前身份解析（user/id/check/guest） | 商城/ERP 账号模型 |
| 守卫适配（guard 透传） | 登录/登出实现（由宿主或业务模块实现） |
| 为 Admin / Permission 提供最小身份上下文 | 复杂 RBAC、租户权限 |
| AuthContext 值对象与 ContextInterface 对接 | |
| AuthManagerInterface 契约与 IoC 绑定 | |

---

## 三、需要新增/修改的文件清单

### 3.1 新增（仅测试）

| 文件 | 职责 |
|------|------|
| `tests/Unit/Auth/AuthContextTest.php` | AuthContext 单元测试：`guest()`、`forUser()`、`toArray()`、`isGuest()`、ContextInterface |
| `tests/Feature/Auth/AuthManagerInterfaceTest.php` | 验证 `app(AuthManagerInterface::class)` 解析为 AuthManager 实例 |

### 3.2 修改

| 文件 | 修改内容 |
|------|----------|
| 无 | 核心实现已完整，本批无需修改现有业务代码 |

### 3.3 暂不新增

- `AuthProviderInterface` 实现：当前 Auth 不做 attempt，不实现 `EloquentAuthProvider`
- 登录/登出相关 Controller、Middleware：由宿主或业务模块实现

---

## 四、每个文件职责说明

| 文件 | 职责 |
|------|------|
| `AuthManagerInterface` | 定义 Auth 模块对外能力，供 Admin / Permission 等模块依赖注入 |
| `AuthContext` | 认证上下文值对象，实现 `ContextInterface`，与 Support 基线统一 |
| `AuthManager` | 实现 `AuthManagerInterface`，`context()` 从 resolver 构建 AuthContext |
| `AuthenticationException` | 认证失败异常，继承 DBCoreException |
| `UnauthenticatedException` | 未认证异常，继承 DBCoreException |
| `CurrentUserResolverInterface` | 当前用户解析器契约，AuthManager 依赖此接口 |
| `LaravelCurrentUserResolver` | 基于 Laravel Auth 的解析器实现 |

---

## 五、推荐实施顺序

1. **AuthContextTest**：新增 `tests/Unit/Auth/AuthContextTest.php`，覆盖 `guest()`、`forUser()`、`toArray()`、`isGuest()`、ContextInterface
2. **AuthManagerInterfaceTest**：新增 `tests/Feature/Auth/AuthManagerInterfaceTest.php`，验证 IoC 绑定
3. **验收**：运行 `php artisan test --filter=Auth`，确保全部通过

---

## 六、关键 Contract / Data / Manager 方法签名（当前实现）

### 6.1 AuthManagerInterface

```php
interface AuthManagerInterface
{
    public function user(?string $guard = null): ?Authenticatable;
    public function id(?string $guard = null): int|string|null;
    public function check(?string $guard = null): bool;
    public function guest(?string $guard = null): bool;
    public function guard(?string $name = null): Guard;
    public function context(?string $guard = null): AuthContext;
}
```

### 6.2 AuthContext（已实现 ContextInterface）

```php
final class AuthContext implements ContextInterface
{
    public static function guest(string $guard = 'web'): static;
    public static function forUser(int|string $userId, string $guard = 'web', bool $remember = false, ?DateTimeImmutable $loginAt = null): static;
    public function isGuest(): bool;
    public function toArray(): array;  // 满足 ContextInterface
}
```

### 6.3 AuthManager::context()

```php
public function context(?string $guard = null): AuthContext
{
    $guard = $guard ?? config('dbcore.auth.guard', 'web');
    if ($this->resolver->check($guard)) {
        $id = $this->resolver->id($guard);
        if ($id !== null) {
            return AuthContext::forUser($id, $guard);
        }
    }
    return AuthContext::guest($guard);
}
```

---

## 七、测试清单

| 测试文件 | 用例 | 状态 |
|----------|------|------|
| `tests/Unit/Auth/AuthContextTest.php` | `guest()` 返回游客上下文 | ⚠️ 待新增 |
| | `forUser()` 返回已认证上下文 | ⚠️ 待新增 |
| | `toArray()` 输出结构正确 | ⚠️ 待新增 |
| | `isGuest()` 行为正确 | ⚠️ 待新增 |
| | 实现 ContextInterface | ⚠️ 待新增 |
| `tests/Feature/Auth/AuthManagerInterfaceTest.php` | 容器解析 AuthManagerInterface 得到 AuthManager | ⚠️ 待新增 |
| `tests/Feature/Auth/AuthManagerTest.php` | `context()` 未认证返回 guest | ✅ 已有 |
| | `context()` 已认证返回 forUser | ✅ 已有 |

---

## 八、风险点与避免事项

| 风险 | 避免方式 |
|------|----------|
| Auth 变成完整用户系统 | 不实现 attempt/login/logout，不新增注册、找回密码 |
| 侵入 Admin 模块 | 本批只完善 Auth 自身，Admin 消费在后续阶段 |
| 侵入 Permission 模块 | 本批不修改 Permission |
| 破坏 Support 基线 | 异常已继承 DBCoreException，Context 已实现 ContextInterface |
| 大量空骨架类 | 不新增 AuthProvider 实现，不新增空类 |

---

## 九、Commit 拆分建议

1. `test(auth): add AuthContext unit tests`
2. `test(auth): add AuthManagerInterface IoC binding test`

---

## 十、第一步实际编码建议

**目标**：补全 Auth 模块测试覆盖，确保 AuthContext 与 AuthManagerInterface 绑定可验收。

### 10.1 新增 `tests/Unit/Auth/AuthContextTest.php`

```php
<?php

declare(strict_types=1);

namespace DBCore\Tests\Unit\Auth;

use DBCore\Auth\AuthContext;
use DBCore\Support\Contracts\ContextInterface;
use PHPUnit\Framework\TestCase;

/**
 * AuthContext 单元测试
 *
 * 验证认证上下文值对象的工厂方法、序列化及 ContextInterface 实现。
 */
class AuthContextTest extends TestCase
{
    /**
     * guest() 应返回游客上下文
     */
    public function test_guest_returns_unauthenticated_context(): void
    {
        $context = AuthContext::guest('web');

        $this->assertTrue($context->isGuest());
        $this->assertNull($context->userId);
        $this->assertSame('web', $context->guard);
        $this->assertFalse($context->authenticated);
    }

    /**
     * forUser() 应返回已认证上下文
     */
    public function test_for_user_returns_authenticated_context(): void
    {
        $context = AuthContext::forUser(42, 'web');

        $this->assertFalse($context->isGuest());
        $this->assertSame(42, $context->userId);
        $this->assertSame('web', $context->guard);
        $this->assertTrue($context->authenticated);
    }

    /**
     * toArray() 应返回正确的关联数组结构
     */
    public function test_to_array_returns_expected_structure(): void
    {
        $context = AuthContext::forUser(1, 'admin');

        $arr = $context->toArray();

        $this->assertArrayHasKey('user_id', $arr);
        $this->assertArrayHasKey('guard', $arr);
        $this->assertArrayHasKey('authenticated', $arr);
        $this->assertSame(1, $arr['user_id']);
        $this->assertSame('admin', $arr['guard']);
        $this->assertTrue($arr['authenticated']);
    }

    /**
     * 游客上下文的 toArray() 应包含 null user_id
     */
    public function test_to_array_guest_has_null_user_id(): void
    {
        $context = AuthContext::guest();

        $arr = $context->toArray();

        $this->assertNull($arr['user_id']);
        $this->assertFalse($arr['authenticated']);
    }

    /**
     * AuthContext 应实现 ContextInterface
     */
    public function test_implements_context_interface(): void
    {
        $context = AuthContext::guest();

        $this->assertInstanceOf(ContextInterface::class, $context);
    }
}
```

### 10.2 新增 `tests/Feature/Auth/AuthManagerInterfaceTest.php`

```php
<?php

declare(strict_types=1);

namespace DBCore\Tests\Feature\Auth;

use DBCore\Auth\AuthManager;
use DBCore\Auth\Contracts\AuthManagerInterface;
use DBCore\Tests\TestCase;

/**
 * AuthManagerInterface IoC 绑定测试
 *
 * 验证 DBCoreServiceProvider 正确绑定 AuthManagerInterface，
 * 依赖注入时解析为 AuthManager 实例。
 */
class AuthManagerInterfaceTest extends TestCase
{
    /**
     * 容器解析 AuthManagerInterface 应返回 AuthManager 实例
     */
    public function test_resolves_auth_manager_interface_to_auth_manager(): void
    {
        $manager = $this->app->make(AuthManagerInterface::class);

        $this->assertInstanceOf(AuthManager::class, $manager);
    }
}
```

### 10.3 执行测试

```bash
php artisan test --filter=Auth
```

---

**说明**：Auth 核心实现已完整，本批只需补全上述两个测试文件，代码风格符合当前仓库（中文注释、`declare(strict_types=1)`、命名空间 `DBCore\`）。
