# DBCore 第三阶段第三批（Auth / Permission）验收清单（修订正式版）

**文档版本**: 修订正式版  
**验收日期**: 2026 年 3 月 19 日  
**适用分支**: `main`

---

## 1. 范围说明

本文档为 DBCore 第三阶段第三批开发成果的正式验收清单，覆盖以下两个模块：

- **Auth** —— 后台基础认证适配能力
- **Permission** —— 后台基础授权解析能力

本文档 **不** 涉及以下内容：

- 第一批、第二批已验收模块：`Support`、`Plugin`、`Setting`、`Audit`、`Notification`、`Filesystem`、`Admin`
- 任何业务系统域逻辑：商城、ERP、会员、订单、库存、财务、商户等

文档中涉及的路径、类名、方法签名、测试数字，均应以 `main` 分支当前真实代码为准。

---

## 2. 第三批目标回顾

第三阶段第三批的目标，不是构建用户系统，也不是搭建完整 RBAC 平台，而是在前两批公共基础设施之上，补齐后台最小认证与授权解析能力：

| 模块 | 目标定位 |
|------|----------|
| Auth | 后台基础认证适配：当前身份解析、统一入口、最小认证上下文 |
| Permission | 后台基础授权解析：权限码判断、统一入口、最小授权判定 |

第三批完成后，DBCore 应具备为后台基础设施提供“当前身份来源”和“最小权限判断入口”的能力，但仍不进入具体业务账号体系与复杂权限平台建设。

---

## 3. Auth 模块验收项

Auth 模块在第三批中的定位，是后台基础认证适配层，而不是用户系统本体。

### 3.1 契约

- [x] `AuthManagerInterface` 已存在。  
  文件：`src/Auth/Contracts/AuthManagerInterface.php`
- [x] 当前契约已覆盖以下最小后台认证适配能力：
  - [x] `current(): ?CurrentIdentity`
  - [x] `user(?string $guard = null): ?Authenticatable`
  - [x] `id(?string $guard = null): int|string|null`
  - [x] `check(?string $guard = null): bool`
  - [x] `guest(?string $guard = null): bool`
  - [x] `guard(?string $name = null): Guard`
  - [x] `context(?string $guard = null): AuthContext`
- [x] `IdentityResolverInterface` 已存在。  
  文件：`src/Auth/Contracts/IdentityResolverInterface.php`
  - [x] `resolve(): ?CurrentIdentity`

### 3.2 当前身份对象

- [x] `CurrentIdentity` 已建立后台当前身份数据对象。  
  文件：`src/Auth/Data/CurrentIdentity.php`
- [x] 当前对象至少覆盖以下字段：
  - [x] `id`
  - [x] `name`
  - [x] `email`
  - [x] `guard`
  - [x] `provider`
  - [x] `metadata`
- [x] 已具备以下基础行为：
  - [x] `getId()`
  - [x] `getName()`
  - [x] `getEmail()`
  - [x] `getGuard()`
  - [x] `getProvider()`
  - [x] `getMetadata()`
  - [x] `isAuthenticated()`
  - [x] `toArray()`
- [x] 当前对象保持轻量，没有直接演变为用户模型封装器。

### 3.3 AuthManager

- [x] `AuthManager` 已作为 Auth 模块统一入口存在。  
  文件：`src/Auth/AuthManager.php`
- [x] `AuthManager` 已实现 `AuthManagerInterface`。
- [x] `current()` 通过 `IdentityResolverInterface` 获取当前身份。
- [x] `user()`、`id()`、`check()`、`guest()` 通过当前用户解析能力进行适配。
- [x] `context()` 可构建最小认证上下文。
- [x] `guard()` 可透传 Laravel 认证体系中的最小 guard 访问能力。

### 3.4 最小 Laravel 认证适配说明

- [x] 当前第三批中的 `AuthManagerInterface` 与 `AuthManager`，已在最小身份来源基础上，补充了与 Laravel 认证体系协作所需的最小适配方法。
- [x] 上述扩展仍服务于“后台基础认证适配”，并未进入完整认证流程实现。
- [x] 当前实现未扩展到登录、登出、注册、找回密码、用户资料等用户系统能力。

### 3.5 默认 Resolver / 当前实现

- [x] 若当前仓库存在默认 Resolver 实现（如 `LaravelIdentityResolver`），其职责边界明确。  
  例如：`src/Auth/LaravelIdentityResolver.php`
- [x] 默认 Resolver 可基于当前 guard / 当前用户解析能力，将 `Authenticatable` 转换为 `CurrentIdentity`。
- [x] 当前实现未将 Laravel 用户模型直接暴露为平台契约。
- [x] 若当前仓库已有 `CurrentUserResolverInterface` 或等价已有实现，第三批已完成接管与整合，而不是重复重建。

### 3.6 异常

- [x] `AuthException` 已作为模块异常基类存在。  
  文件：`src/Auth/Exceptions/AuthException.php`
- [x] 若存在 `AuthenticationException`、`UnauthenticatedException` 等异常，其职责边界清晰。
- [x] `AuthException` 继承自第一批建立的统一异常基线（如 `DBCoreException`），保持整体异常体系一致。

### 3.7 ServiceProvider 绑定

- [x] `AuthManagerInterface` 已完成容器绑定。
- [x] `IdentityResolverInterface` 已完成容器绑定。
- [x] 若存在当前用户解析器绑定（如 `CurrentUserResolverInterface` → `LaravelCurrentUserResolver`），绑定关系与当前仓库实现一致。
- [x] 绑定逻辑保持轻量，没有引入完整认证流程依赖。

### 3.8 可测试性

- [x] `AuthContext` 已有单元测试覆盖（如当前对象真实存在）。
- [x] `CurrentIdentity` 已有单元测试覆盖。
- [x] `AuthManager` 核心行为（如 `check`、`guest`、`user`、`id`、`guard`、`context`、`current`）已有特性测试覆盖。
- [x] 容器解析行为已有最小测试覆盖（如 `AuthManagerInterfaceTest`）。
- [x] 当前测试足以证明 Auth 已具备“后台基础认证适配”的最小标准。

### 3.9 当前未纳入范围

以下内容不属于本批实现范围：

- [x] 登录（attempt / login）
- [x] 登出（logout）
- [x] 注册
- [x] 找回密码
- [x] 用户资料管理
- [x] 业务用户模型管理

---

## 4. Permission 模块验收项

Permission 模块在第三批中的定位，是后台基础授权解析层，而不是复杂 RBAC 平台。

### 4.1 契约

- [x] `PermissionManagerInterface` 已存在。  
  文件：`src/Permission/Contracts/PermissionManagerInterface.php`
- [x] 当前契约已覆盖以下最小授权判断能力：
  - [x] `allows(string $permission, array $context = []): bool`
  - [x] `denies(string $permission, array $context = []): bool`
  - [x] `check(string $permission, array $context = []): PermissionCheckResult`
- [x] `PermissionResolverInterface` 已存在。  
  文件：`src/Permission/Contracts/PermissionResolverInterface.php`
  - [x] `resolve(string $permission, array $context = []): PermissionCheckResult`

### 4.2 权限判断结果对象

- [x] `PermissionCheckResult` 已建立权限判断结果对象。  
  文件：`src/Permission/Data/PermissionCheckResult.php`
- [x] 当前对象至少覆盖以下字段：
  - [x] `permission`
  - [x] `allowed`
  - [x] `reason`
  - [x] `metadata`
- [x] 已具备以下基础行为：
  - [x] `getPermission()`
  - [x] `isAllowed()`
  - [x] `isDenied()`
  - [x] `getReason()`
  - [x] `getMetadata()`
  - [x] `toArray()`
- [x] 若存在 `allowed()`、`denied()` 等工厂方法，其行为已通过测试固定。

### 4.3 PermissionManager

- [x] `PermissionManager` 已作为 Permission 模块统一入口存在。  
  文件：`src/Permission/PermissionManager.php`
- [x] `PermissionManager` 已实现 `PermissionManagerInterface`。
- [x] `allows()`、`denies()`、`check()` 已通过 `PermissionResolverInterface` 统一解析权限判断结果。

### 4.4 现有权限实现的接管与兼容

- [x] 当前 `PermissionManager` 在最小统一入口 `allows/denies/check` 基础上，兼容保留了现有驱动适配方法。
- [x] 若当前仓库中存在以下方法：
  - [x] `can()`
  - [x] `hasRole()`
  - [x] `hasPermission()`
  - [x] `getDriver()`
  则它们的存在应理解为对仓库中既有权限实现的接管与兼容，而不是第三批新增一个复杂 RBAC 平台。
- [x] 当前实现未扩展到角色管理、权限同步、策略注册、组织架构权限等复杂能力。

### 4.5 默认 Resolver / 当前实现

- [x] 若当前仓库存在默认 Resolver 实现（如 `LaravelPermissionResolver`），其职责边界明确。  
  例如：`src/Permission/LaravelPermissionResolver.php`
- [x] 默认 Resolver 可通过 `context['user']` 或 `AuthManagerInterface` 提供的当前用户来源进行权限判断。
- [x] 未认证场景下，默认返回 denied 风格结果。
- [x] 已认证场景下，可委托当前权限驱动（如 `PermissionDriverInterface`）进行实际判断。
- [x] 当前实现未直接绑定具体业务域用户模型。

### 4.6 异常

- [x] `PermissionException` 已作为模块异常基类存在。  
  文件：`src/Permission/Exceptions/PermissionException.php`
- [x] 若存在 `AuthorizationException`、`PermissionNotFoundException` 等异常，其职责边界清晰。
- [x] `PermissionException` 继承自第一批建立的统一异常基线（如 `DBCoreException`），保持整体异常体系一致。

### 4.7 ServiceProvider 绑定

- [x] `PermissionManagerInterface` 已完成容器绑定。
- [x] `PermissionResolverInterface` 已完成容器绑定。
- [x] 若存在默认驱动绑定（如 `PermissionDriverInterface` → `SpatiePermissionDriver`），绑定关系与当前仓库实现一致。
- [x] 当前绑定逻辑保持在“最小授权解析”边界内，没有演变为完整权限平台装配中心。

### 4.8 可测试性

- [x] `PermissionCheckResult` 已有单元测试覆盖。
- [x] `PermissionManager` 核心行为（如 `allows`、`denies`、`check`）已有特性测试覆盖。
- [x] 兼容方法（如 `can`、`hasRole`、`hasPermission`、`getDriver`）如真实存在，已有测试覆盖。
- [x] 容器解析行为已有最小测试覆盖（如 `PermissionManagerInterfaceTest`）。
- [x] 当前测试足以证明 Permission 已具备“后台基础授权解析”的最小标准。

### 4.9 当前未纳入范围

以下内容不属于本批实现范围：

- [x] 角色注册
- [x] 权限注册
- [x] 角色/权限分配与同步
- [x] 权限后台管理
- [x] 数据权限
- [x] 组织层级权限
- [x] 租户权限体系
- [x] 复杂策略系统

---

## 5. 第三批与前两批协作验收项

### 5.1 Auth 复用第一批公共基线

- [x] `AuthException` 继承第一批建立的统一异常基线。
- [x] 若当前存在 `AuthContext`，其设计与第一批上下文契约风格保持一致。
- [x] Auth 模块未重新发明新的结果对象或异常体系，而是复用第一批公共基线。

### 5.2 Permission 依赖 Auth 当前身份来源

- [x] Permission 的默认解析实现通过 `AuthManagerInterface` 或等价当前身份来源获取当前用户。
- [x] 未认证场景下的行为已明确，并通过测试固定。
- [x] Permission 未直接依赖具体业务用户模型或业务身份实现。

### 5.3 未破坏前两批已稳定接口

- [x] 第三批未对 `Plugin`、`Setting`、`Audit`、`Notification`、`Filesystem`、`Admin` 等模块造成破坏性变更。
- [x] 第三批未要求前两批模块进行反向结构性改造。
- [x] 第三批在现有公共基线之上增量建设，而非重写前两批能力。

### 5.4 与 Admin 的协作边界

- [x] Admin 未被第三批反向改造。
- [x] Auth 可为 Admin 后续提供当前身份来源（如当前用户 ID / 上下文）。
- [x] Permission 可为 Admin 后续提供菜单/页面最小授权判断入口。
- [x] 当前第三批未直接深度耦合具体 Admin 页面实现。

---

## 6. 第三批总测试数字

| 类别 | 数量 |
|------|------|
| Auth 相关测试 | 26 |
| Permission 相关测试 | 17 |
| 全量回归测试 | 286 tests passed（732 assertions） |

说明：

- 上述数字应以当前仓库测试结果为准。
- 若后续测试数量发生变化，应同步更新本文档。
- 当前全量测试通过，且未破坏前两批与既有 baseline。

---

## 7. 职责边界确认

### 7.1 Auth 未越界成用户系统

- [x] 无 `attempt/login/logout` 等认证流程实现
- [x] 无注册、找回密码、用户资料管理
- [x] 仅提供当前身份解析、统一入口与最小认证上下文
- [x] 不承载用户 CRUD 或业务账号体系

### 7.2 Permission 未越界成复杂 RBAC 平台

- [x] 无角色/权限注册、分配、同步 API
- [x] 无权限后台、数据权限、组织层级、租户权限体系
- [x] 仅提供权限码判断与统一入口
- [x] 不承载复杂 RBAC 数据管理

---

## 8. 遗留说明

以下内容为有意识后置，属于后续演进方向，不计入当前批次缺陷：

- 更完整的 guard 适配（如多 guard 切换、panel 级 guard）
- 更细粒度的后台权限挂载（导航/页面与 permission 的显式绑定）
- 与 Admin 页面/导航的深度授权协作
- 更复杂的角色/策略体系（若后续业务确有需要）

---

## 9. 进入阶段收口前确认项

- [x] 第三批范围内公共 API（如 `AuthManagerInterface`、`PermissionManagerInterface`）已基本稳定。
- [x] 未恢复 `*Service.php` 占位骨架。
- [x] 未出现 deprecated 代理文件回流。
- [x] 未横向铺大量空骨架类。
- [x] 第三批测试已收口并通过。
- [x] 第三批文档已完成基本收口。
- [ ] 已合并主干或稳定分支（发布/归档前确认）
- [ ] 已建立第三批完成节点（tag / milestone / release note，发布/归档前确认）

---

## 10. 建议通过标准

### 通过条件

满足以下条件即可判定第三阶段第三批通过验收：

1. 上述验收项全部满足；
2. `./vendor/bin/pest` 或当前仓库等价测试命令全量通过；
3. 未恢复 `*Service.php` 占位骨架，未出现 deprecated 回流；
4. Auth 未越界成用户系统，Permission 未越界成复杂 RBAC 平台；
5. 第三批与前两批协作关系清晰，未破坏既有公共基线。

### 结论

基于以上清单，DBCore 第三阶段第三批已完成既定目标，整体质量达到第三阶段总收口前的验收标准。  

**建议结论：通过验收，第三阶段第三批开发任务完成，并可进入第三阶段总收口验收。**