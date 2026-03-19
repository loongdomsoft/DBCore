# DBCore 第三阶段第三批（Auth / Permission）收尾整理

> 基于当前仓库第三批实际代码产出，适合直接落库和执行。  
> 产出时间：2025-03-19

---

## 一、第三批测试收尾清单

### 1.1 Auth 模块测试（已覆盖）

| 测试文件 | 用例数 | 覆盖内容 |
|----------|--------|----------|
| `tests/Unit/Auth/AuthContextTest.php` | 5 | guest()、forUser()、toArray()、isGuest()、ContextInterface |
| `tests/Unit/Auth/Data/CurrentIdentityTest.php` | 6 | isAuthenticated()、getId()、getters、getMetadata()、toArray() |
| `tests/Feature/Auth/AuthManagerTest.php` | 14 | check/guest/user/id（游客+已认证）、guard()、context()、current() |
| `tests/Feature/Auth/AuthManagerInterfaceTest.php` | 1 | 容器解析 AuthManagerInterface → AuthManager |

**收尾动作**：无，Auth 测试已完整。

### 1.2 Permission 模块测试（已覆盖）

| 测试文件 | 用例数 | 覆盖内容 |
|----------|--------|----------|
| `tests/Unit/Permission/Data/PermissionCheckResultTest.php` | 4 | allowed()、denied()、getMetadata()、toArray() |
| `tests/Feature/Permission/PermissionManagerTest.php` | 12 | can/hasRole/hasPermission/getDriver、allows/denies/check、Spatie 降级路径 |
| `tests/Feature/Permission/PermissionManagerInterfaceTest.php` | 1 | 容器解析 PermissionManagerInterface → PermissionManager |

**收尾动作**：无，Permission 测试已完整。

### 1.3 第三批相关 SmokeTest

| 用例 | 说明 |
|------|------|
| `auth manager resolves` | AuthManager 可从容器解析 |
| `auth manager is singleton` | AuthManager 单例 |
| `permission manager resolves` | PermissionManager 可从容器解析 |
| `permission manager is singleton` | PermissionManager 单例 |

**收尾动作**：无，SmokeTest 已覆盖。

### 1.4 收尾执行命令

```bash
./vendor/bin/pest --filter=Auth
./vendor/bin/pest --filter=Permission
./vendor/bin/pest
```

**预期**：全部通过（当前 286 tests passed）。

---

## 二、第三批 docs 文档建议

### 2.1 已有文档

| 文件 | 状态 | 建议 |
|------|------|------|
| `docs/Auth-Phase3-Batch3-Checklist.md` | 已有 | 更新"待补全项"为"已完成"，补充 CurrentIdentity、IdentityResolver 说明 |
| `docs/Permission-Phase3-Batch3-Checklist.md` | 已有 | 更新为实际实现（allows/denies/check、PermissionResolverInterface、PermissionCheckResult） |

### 2.2 建议新增

| 文件 | 职责 |
|------|------|
| `docs/Phase3-Batch3-Summary.md` | 第三批完成总结：Auth/Permission 能力清单、对外 API、与 Admin 的协作预留点 |

### 2.3 Phase3-Batch3-Summary 建议结构

```markdown
# 第三阶段第三批完成总结

## Auth 模块能力
- AuthManagerInterface::current() → CurrentIdentity
- AuthManagerInterface::user()、id()、check()、guest()、guard()、context()
- IdentityResolverInterface、LaravelIdentityResolver
- AuthContext、CurrentIdentity、AuthException 继承链

## Permission 模块能力
- PermissionManagerInterface::allows()、denies()、check()
- PermissionResolverInterface、LaravelPermissionResolver
- PermissionCheckResult、PermissionException 继承链
- 保留 can/hasRole/hasPermission（Authenticatable 场景）

## 与 Admin 协作预留
- AdminContext.userId 可来自 AuthManager::current()?.getId()
- AdminNavigationItem/AdminPageDefinition.metadata['permission'] 可传给 PermissionManager::allows()
```

---

## 三、第三批 commit 拆分建议

### 3.1 按模块与职责拆分

| 序号 | Commit Message | 包含文件 |
|------|----------------|----------|
| 1 | `feat(auth): add CurrentIdentity and IdentityResolverInterface` | `src/Auth/Data/CurrentIdentity.php`、`src/Auth/Contracts/IdentityResolverInterface.php` |
| 2 | `feat(auth): add LaravelIdentityResolver and AuthManager::current()` | `src/Auth/LaravelIdentityResolver.php`、`src/Auth/AuthManager.php`、`src/Auth/Contracts/AuthManagerInterface.php`、`src/DBCoreServiceProvider.php`（Auth 相关绑定） |
| 3 | `feat(auth): add AuthException and make auth exceptions extend it` | `src/Auth/Exceptions/AuthException.php`、`src/Auth/Exceptions/AuthenticationException.php`、`src/Auth/Exceptions/UnauthenticatedException.php` |
| 4 | `test(auth): add AuthContextTest, CurrentIdentityTest, AuthManagerInterfaceTest` | `tests/Unit/Auth/AuthContextTest.php`、`tests/Unit/Auth/Data/CurrentIdentityTest.php`、`tests/Feature/Auth/AuthManagerInterfaceTest.php`、`tests/Feature/Auth/AuthManagerTest.php`（current 相关） |
| 5 | `feat(permission): add PermissionCheckResult and PermissionResolverInterface` | `src/Permission/Data/PermissionCheckResult.php`、`src/Permission/Contracts/PermissionResolverInterface.php` |
| 6 | `feat(permission): add PermissionManagerInterface and LaravelPermissionResolver` | `src/Permission/Contracts/PermissionManagerInterface.php`、`src/Permission/LaravelPermissionResolver.php` |
| 7 | `feat(permission): add allows/denies/check to PermissionManager` | `src/Permission/PermissionManager.php`、`src/DBCoreServiceProvider.php`（Permission 相关绑定） |
| 8 | `feat(permission): add PermissionException and make permission exceptions extend it` | `src/Permission/Exceptions/PermissionException.php`、`src/Permission/Exceptions/AuthorizationException.php`、`src/Permission/Exceptions/PermissionNotFoundException.php` |
| 9 | `test(permission): add PermissionCheckResultTest and PermissionManagerInterfaceTest` | `tests/Unit/Permission/Data/PermissionCheckResultTest.php`、`tests/Feature/Permission/PermissionManagerInterfaceTest.php`、`tests/Feature/Permission/PermissionManagerTest.php`（allows/denies/check） |
| 10 | `docs: add Phase3-Batch3 closure and summary` | `docs/Phase3-Batch3-Closure.md`、`docs/Phase3-Batch3-Summary.md`、`docs/Auth-Phase3-Batch3-Checklist.md`（更新）、`docs/Permission-Phase3-Batch3-Checklist.md`（更新） |

### 3.2 合并版（若希望减少 commit 数量）

| 序号 | Commit Message |
|------|----------------|
| 1 | `feat(auth): add CurrentIdentity, IdentityResolver, AuthManager::current()` |
| 2 | `feat(auth): add AuthException base class` |
| 3 | `test(auth): add AuthContext, CurrentIdentity, AuthManager tests` |
| 4 | `feat(permission): add PermissionCheckResult, PermissionResolver, allows/denies/check` |
| 5 | `feat(permission): add PermissionException base class` |
| 6 | `test(permission): add PermissionCheckResult and PermissionManager tests` |
| 7 | `docs: Phase3-Batch3 closure and summary` |

---

## 四、第三批验收 Checklist

### 4.1 代码验收

| 项 | 检查内容 | 通过 |
|----|----------|------|
| Auth 契约 | AuthManagerInterface 含 current()、user()、id()、check()、guest()、guard()、context() | ☐ |
| Auth 身份 | CurrentIdentity、IdentityResolverInterface、LaravelIdentityResolver 存在且正确 | ☐ |
| Auth 异常 | AuthException 继承 DBCoreException，AuthenticationException/UnauthenticatedException 继承 AuthException | ☐ |
| Permission 契约 | PermissionManagerInterface 含 allows()、denies()、check() | ☐ |
| Permission 解析 | PermissionResolverInterface、LaravelPermissionResolver、PermissionCheckResult 存在且正确 | ☐ |
| Permission 异常 | PermissionException 继承 DBCoreException，AuthorizationException/PermissionNotFoundException 继承 PermissionException | ☐ |
| IoC 绑定 | AuthManagerInterface、IdentityResolverInterface、PermissionManagerInterface、PermissionResolverInterface 已绑定 | ☐ |

### 4.2 测试验收

| 项 | 检查内容 | 通过 |
|----|----------|------|
| Auth Unit | AuthContextTest、CurrentIdentityTest 全部通过 | ☐ |
| Auth Feature | AuthManagerTest、AuthManagerInterfaceTest 全部通过 | ☐ |
| Permission Unit | PermissionCheckResultTest 全部通过 | ☐ |
| Permission Feature | PermissionManagerTest、PermissionManagerInterfaceTest 全部通过 | ☐ |
| SmokeTest | auth manager、permission manager 解析与单例通过 | ☐ |
| 全量 | `./vendor/bin/pest` 全部通过 | ☐ |

### 4.3 边界验收

| 项 | 检查内容 | 通过 |
|----|----------|------|
| 无登录/登出 | Auth 未实现 attempt/login/logout | ☐ |
| 无用户注册 | Auth 未实现注册、找回密码 | ☐ |
| 无 RBAC 数据管理 | Permission 未实现角色/权限注册、分配、同步 | ☐ |
| 未侵入 Admin | Admin 模块未被本批修改 | ☐ |
| 未侵入其他模块 | Support/Plugin/Setting/Audit/Notification/Filesystem 未被本批修改 | ☐ |

### 4.4 执行命令

```bash
./vendor/bin/pest
```

---

## 五、第三批结束后整体阶段收口建议

### 5.1 更新 .cursor/rules/dbcore-current-phase.mdc

将「当前阶段」从「第三阶段第三批正式启动」改为「第三阶段第三批已完成」：

```markdown
当前阶段：
第三阶段第三批已完成。

当前只处理模块：
- （无，第三批已收口）

已知前提：
- 第三阶段第三批（Auth / Permission）已完成验收
- Auth 提供 current()、context()、CurrentIdentity
- Permission 提供 allows()、denies()、check()、PermissionCheckResult
```

### 5.2 不开启下一批时的收口动作

| 动作 | 说明 |
|------|------|
| 完成上述 commit | 按第三部分建议完成 commit |
| 更新 docs | 按第二部分建议更新/新增文档 |
| 执行验收 | 按第四部分逐项勾选 |
| 更新 dbcore-current-phase.mdc | 标记第三批已完成 |
| 不修改 Admin | 本批不接入 Admin，留待后续批次 |

### 5.3 后续批次（非本批执行）的预留说明

- **Admin 接入 Auth**：在 Admin 构建 AdminContext 时，从 `AuthManager::current()` 获取 userId
- **Admin 接入 Permission**：在 Admin 渲染导航/页面时，从 metadata 取 permission 调用 `PermissionManager::allows()`
- **下一批模块**：待定，不在此展开
