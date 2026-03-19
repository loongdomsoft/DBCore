# 第三阶段第三批完成总结

> 产出时间：2025-03-19

---

## Auth 模块能力


| 能力                                          | 说明                                                       |
| ------------------------------------------- | -------------------------------------------------------- |
| `AuthManagerInterface::current()`           | 返回 `?CurrentIdentity`，未认证为 null                          |
| `AuthManagerInterface::user()`              | 返回 `?Authenticatable`                                    |
| `AuthManagerInterface::id()`                | 返回当前用户主键                                                 |
| `AuthManagerInterface::check()` / `guest()` | 是否已认证 / 是否游客                                             |
| `AuthManagerInterface::guard()`             | 透传 Laravel Guard                                         |
| `AuthManagerInterface::context()`           | 返回 `AuthContext`（实现 ContextInterface）                    |
| `IdentityResolverInterface::resolve()`      | 解析当前身份为 `?CurrentIdentity`                               |
| `LaravelIdentityResolver`                   | 基于 CurrentUserResolver + Auth 的默认实现                      |
| `CurrentIdentity`                           | 轻量身份数据对象（id、name、email、guard、provider、metadata）          |
| `AuthContext`                               | 会话上下文（userId、guard、authenticated、remember、loginAt）       |
| `AuthException`                             | 异常基类，AuthenticationException、UnauthenticatedException 继承 |


---

## Permission 模块能力


| 能力                                                           | 说明                                                         |
| ------------------------------------------------------------ | ---------------------------------------------------------- |
| `PermissionManagerInterface::allows()`                       | 当前上下文是否允许指定权限                                              |
| `PermissionManagerInterface::denies()`                       | 当前上下文是否拒绝指定权限                                              |
| `PermissionManagerInterface::check()`                        | 返回 `PermissionCheckResult`                                 |
| `PermissionResolverInterface::resolve()`                     | 解析权限码 + context → PermissionCheckResult                    |
| `LaravelPermissionResolver`                                  | 基于 AuthManager + PermissionDriver 的默认实现                    |
| `PermissionCheckResult`                                      | 判断结果（permission、allowed、reason、metadata）                   |
| `PermissionManager::can()` / `hasRole()` / `hasPermission()` | 保留，接受 Authenticatable                                      |
| `PermissionException`                                        | 异常基类，AuthorizationException、PermissionNotFoundException 继承 |


---

## 与 Admin 协作预留


| 场景                  | 预留方式                                                                           |
| ------------------- | ------------------------------------------------------------------------------ |
| AdminContext.userId | 可从 `AuthManager::current()?->getId()` 获取                                       |
| 导航可见性               | `AdminNavigationItem.metadata['permission']` 可传给 `PermissionManager::allows()` |
| 页面可访问性              | `AdminPageDefinition.metadata['permission']` 可传给 `PermissionManager::allows()` |


---

## IoC 绑定


| Contract                    | Implementation            |
| --------------------------- | ------------------------- |
| AuthManagerInterface        | AuthManager               |
| IdentityResolverInterface   | LaravelIdentityResolver   |
| PermissionManagerInterface  | PermissionManager         |
| PermissionResolverInterface | LaravelPermissionResolver |


