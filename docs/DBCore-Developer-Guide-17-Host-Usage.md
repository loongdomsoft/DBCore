# 第 17 章：在宿主中的使用方式

---

## 17.1 引入与调用

### 17.1.1 引入步骤

| 步骤 | 操作 |
|------|------|
| 1 | Composer 添加 `dbcore/dbcore` 依赖 |
| 2 | 保持 Provider 自动发现（或按需手动注册） |
| 3 | `php artisan migrate` 创建 core_ 表 |
| 4 | 可选：`vendor:publish --tag=dbcore-config` 发布配置后覆盖 |

### 17.1.2 调用方式

| 能力 | 入口 | 宿主调用 |
|------|------|----------|
| 认证 | AuthManagerInterface | current()、user()、id()、check() |
| 权限 | PermissionManagerInterface | allows()、denies()、check()；或 Gate |
| 配置 | SettingManagerInterface | registerProvider、get、set |
| 文件 | FilesystemManagerInterface | makeReference、locate、url |
| 审计 | AuditManagerInterface | recordAction、record |
| 通知 | NotificationManagerInterface | send |
| 后台 | AdminManagerInterface | registerNavigationProvider、registerPageProvider |
| 插件 | PluginManagerInterface | 启用、禁用、发现 |

**原则**：依赖 Contract 或 Manager，不 new 或 import 内部实现类。

---

## 17.2 扩展方式

| 方式 | 说明 |
|------|------|
| Contract 绑定 | register() 中 bind(Contract::class, CustomImpl::class) |
| Provider 注册 | 实现 SettingDefinitionProvider、AdminNavigationProvider 等，boot 中 registerProvider |
| Event 监听 | 监听 PluginEnabled、PluginDisabled 等 |
| Plugin 注册 | 通过 Manifest、Provider 注册导航、权限、配置、迁移 |
| 驱动替换 | 实现 PermissionDriverInterface、NotificationChannelInterface 等，绑定到 IoC |

**原则**：通过 DBCore 定义的扩展点扩展，不侵入内部实现。

---

## 17.3 避免污染核心层

| 做法 | 说明 |
|------|------|
| 不修改 DBCore 源码 | 不直接修改 `vendor/dbcore/dbcore` 内文件 |
| 不 import 内部类 | 不依赖 DatabaseAuditLogger、SpatiePermissionDriver 等 |
| 不反向依赖 | 不使 DBCore 依赖宿主类或配置 |
| 业务配置独立 | 业务配置放宿主 config/ 或 Setting Provider |
| 业务表独立 | 业务表由宿主维护，DBCore 仅使用 core_ 前缀表 |

**禁止做法**：反向修改核心层迁就单一宿主：在 DBCore 中为 DBShop 增加订单退款特殊逻辑、在 DBCore 中定义业务表、在 DBCore 中 import 宿主 Order 模型。导致 DBCore 无法被 DBMall、DBErp 复用。

---

## 17.4 典型协作链路

```
订单退款审核（DBShop）
  ├── PermissionManager::allows('core.order.approve')
  ├── 业务逻辑：宿主校验、更新状态、调用支付网关
  ├── AuditManager::recordAction('order', 'refund.approve', 'Order', $orderId, ...)
  └── NotificationManager::send($message)（可选）

商品编辑保存（DBMall）
  ├── Gate::allows('core.product.edit')
  ├── 业务逻辑：宿主校验、保存商品模型
  ├── FilesystemManager 存储，path 存入商品表
  └── AuditManager::recordAction('product', 'update', 'Product', $productId, ...)

后台菜单注册
  └── ServiceProvider::boot() → AdminManager::registerNavigationProvider($this)
```

---

## 17.5 适合放在宿主的能力

| 类型 | 示例 |
|------|------|
| 业务模型 | Order、Product、Merchant、Warehouse、Bill |
| 业务规则 | 订单状态机、库存扣减、结算分账、退款审核流程 |
| 业务后台 | 商品管理、订单管理、商户管理、财务报表等 Filament 页面 |
| 业务配置 | 订单超时、退款规则、结算周期（Setting Provider 或 config） |
| 业务路由 | 业务 API、Web 路由 |
| 业务权限点 | core.order.view、core.order.approve（宿主注册到 Spatie/Gate） |
| 业务审计 | 退款审核、订单审核完成后调用 AuditManager |
| 业务通知 | 订单发货、退款通知（宿主构造消息，NotificationManager 分发） |

---

## 17.6 边界判断

**准入条件**（满足全部即放 DBCore）：多产品复用、不依赖业务模型、不包含产品专属规则。

**排除条件**（满足任一即放宿主）：依赖 Order/Product/Merchant 等业务模型、包含订单状态机/库存规则等产品专属逻辑、仅被单一产品使用且与产品业务强绑定。

**判断顺序**：依赖业务模型？→ 放宿主；包含产品专属规则？→ 放宿主；多产品复用且无业务假设？→ 考虑 DBCore；仅为基础设施能力？→ 放 DBCore。

---

## 17.7 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 使用 DBCore | 注入 Contract 或 Manager，通过公开方法调用 |
| 注册扩展 | boot() 中 registerProvider、监听 Event |
| 业务操作后审计 | 业务逻辑完成后 AuditManager::recordAction() |
| 业务文件 | FilesystemManager 存储，path 存入业务表 |
| 业务配置 | 宿主 config/ 或 Setting Provider |
| 权限与业务规则 | 权限由 PermissionManager 检查；业务规则由 Policy 或业务逻辑实现 |
| 业务需要适配 | Contract 绑定、Event、Plugin 扩展，不修改 DBCore 源码 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 使用 DBCore | 注入具体实现类 | 应注入 Contract |
| 在 register() 中注册 Provider | 应放在 boot() |
| 用 config('dbcore.*') 驱动业务逻辑 | 业务配置应独立 |
| 在 Permission 中实现业务规则 | 业务规则应在 Policy 或业务逻辑中实现 |
| 反向修改 DBCore 迁就单一业务 | 应通过扩展点扩展 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 直接修改 `vendor/dbcore/dbcore` 内文件 | 应通过配置覆盖或 Contract 绑定 |
| 在 DBCore 中实现退款审核、订单管理等业务逻辑 | 业务逻辑属于宿主 |
| 直接 new 或 import DBCore 内部类 | 应注入 Contract |
| 在 config/dbcore.php 中定义订单、退款等业务配置 | 业务配置属于宿主 |
| 用 Auth 服务前台用户、会员、商户 | Auth 仅服务后台管理员 |
| 在 Admin 中实现商品管理、订单管理等业务页面 | Admin 提供壳层，业务页面由宿主实现并注册 |
| 在 Setting 中存储订单、商品等业务数据 | Setting 存储配置键值 |
| 使 DBCore 依赖宿主的代码或配置 | 依赖方向只能为：宿主 → DBCore |
