# 第 7 章：基础使用说明

---

## 7.1 宿主与 DBCore 的职责划分

| 宿主 | DBCore |
|------|--------|
| 实现业务逻辑（订单、商品、退款等） | 提供认证、权限、配置、文件、审计、通知 |
| 实现业务后台页面 | 提供后台壳层、导航容器、Panel 注册 |
| 注册业务菜单、配置、权限 | 提供注册入口和存储 |
| 业务操作完成后调用审计 | 提供审计写入、存储、查询 |

宿主通过依赖注入获取 Manager 或 Contract，通过公开方法调用，不 new 或 import DBCore 内部实现类。

```php
public function __construct(
    private AuditManagerInterface $audit,
    private PermissionManagerInterface $permission,
) {}
```

---

## 7.2 读取核心配置

| 场景 | 操作 |
|------|------|
| 判断模块是否启用 | `config('dbcore.modules.admin')` |
| 获取后台路径 | `config('dbcore.admin.panel_path')` |
| 获取插件扫描路径 | `config('dbcore.plugin.scan_paths')` |

宿主通常不需要读取 `config('dbcore.*')`。宿主不应读取 `config('dbcore.*')` 来驱动业务逻辑；业务配置放在宿主 `config/` 或 Setting Provider。

---

## 7.3 核心服务入口与使用时机

| 能力 | 入口类 | 用途 |
|------|--------|------|
| 认证 | AuthManagerInterface | 登录、登出、当前身份 |
| 权限 | PermissionManagerInterface | allows()、denies() |
| 配置 | SettingManagerInterface | registerProvider、get、set |
| 文件 | FilesystemManagerInterface | 存储、URL 解析 |
| 审计 | AuditManagerInterface | record、recordAction |
| 通知 | NotificationManagerInterface | 分发 |
| 后台 | AdminManagerInterface | registerNavigationProvider、registerPageProvider |
| 插件 | PluginManagerInterface | 启用、禁用、发现 |

| 阶段 | 操作 |
|------|------|
| boot | 注册 Provider、监听 Event |
| 运行期 | 权限检查、配置读写、文件存储、审计写入、通知分发 |

---

## 7.4 接入后台能力

1. 宿主实现 `AdminNavigationProviderInterface`，`getNavigationItems()` 返回业务菜单项
2. 宿主 ServiceProvider 的 `boot()` 中 `AdminManager::registerNavigationProvider($this)`
3. 业务页面由宿主实现，挂载到对应菜单

| 宿主 | DBCore |
|------|--------|
| 实现商品管理、订单管理等业务页面 | 提供 Panel 壳层、导航容器、认证与权限校验 |
| 注册业务菜单项 | 聚合各 Provider 的导航，注入 Filament |
| 业务页面中控制按钮、表单显示 | 通过 Gate 或 PermissionManager 检查权限 |

---

## 7.5 接入权限能力

1. 宿主在 boot 阶段注册权限点
2. 业务后台、Controller、Policy 中通过 `Gate::allows()` 或 `PermissionManager::allows()` 检查
3. 超级管理员自动绕过权限检查

| 类型 | 负责方 | 示例 |
|------|--------|------|
| 权限 | PermissionManager | 谁可以执行 `core.order.approve` |
| 业务规则 | 宿主 Policy 或业务逻辑 | 只能审核自己创建的订单、订单状态满足条件才能退款 |

---

## 7.6 与 Setting、Audit、Plugin、Filesystem、Notification 协作

| 模块 | 宿主操作 |
|------|----------|
| Setting | 实现 SettingDefinitionProviderInterface，boot 中 registerProvider；get/set 按 scope 隔离 |
| Audit | 业务操作完成后 `AuditManager::recordAction()`，$context 由宿主构造 |
| Plugin | 通过 PluginManager 或后台管理；监听 PluginEnabled/PluginDisabled 做审计或缓存清理 |
| Filesystem | `FilesystemManager::store($file)`，将 FileReference 的 identifier 存入业务表 |
| Notification | NotificationManager 分发，消息内容由宿主构造；boot 中 registerChannel 注册自定义通道 |

---

## 7.7 典型宿主功能调用示意

### 订单退款审核

```
RefundController::approve($orderId)
  ├── PermissionManager::allows('core.order.approve')
  ├── 业务逻辑：校验订单、更新状态、调用支付网关
  ├── AuditManager::recordAction('order', 'refund.approve', 'Order', $orderId, $operator, $context)
  └── NotificationManager 向用户发送（可选）
```

### 商品编辑保存

```
ProductForm::save()
  ├── Gate::allows('core.product.edit')
  ├── 业务逻辑：校验、保存商品模型
  ├── FilesystemManager::store($file)，identifier 存入商品表 image_id
  └── AuditManager::recordAction('product', 'update', 'Product', $productId, ...)
```

### 后台菜单注册

```
宿主 ServiceProvider::boot()
  └── AdminManager::registerNavigationProvider($this)
      └── $this 实现 AdminNavigationProviderInterface，getNavigationItems() 返回菜单项
```

---

## 7.8 核心能力与业务能力的判断

| 判断维度 | 核心能力（DBCore） | 业务能力（宿主） |
|----------|-------------------|------------------|
| 多产品复用 | 是 | 否或仅单一产品 |
| 依赖业务模型 | 否，不依赖 Order、Product 等 | 是 |
| 产品专属规则 | 否 | 是 |
| 放置位置 | DBCore 模块 | 宿主业务模块 |

**准入条件**（满足全部即为核心能力）：多产品复用、不依赖业务模型、不包含产品专属规则。

**排除条件**（满足任一即为业务能力）：依赖 Order/Product 等业务模型、包含订单状态机/库存规则等产品专属逻辑。

---

## 7.9 推荐接入路径

1. 接入 DBCore（Composer、Migration、配置）
2. 宿主 ServiceProvider 的 boot() 中：注册 SettingDefinitionProvider、AdminNavigationProvider、权限点；监听 Plugin 事件（若需）
3. 实现业务后台页面，挂载到 Admin 导航
4. 业务逻辑：权限检查 → 业务处理 → 审计记录（必要时）
5. 涉及文件：FilesystemManager 存储，identifier 存入业务表
6. 涉及通知：NotificationManager 分发

---

## 7.10 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 使用 DBCore 能力 | 注入 Contract 或 Manager，通过公开方法调用 |
| 注册 Provider | 在 ServiceProvider 的 boot() 中完成 |
| 业务操作后审计 | 业务逻辑完成后调用 AuditManager::recordAction() |
| 业务文件存储 | FilesystemManager 存储，将 identifier 存入业务表 |
| 业务配置 | 宿主 config/ 或 Setting Provider 注册 |
| 权限与业务规则 | 权限由 PermissionManager 检查；业务规则由 Policy 或业务逻辑实现 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 使用 DBCore | 注入具体实现类（如 AuditManager） | 应注入 Contract，便于替换 |
| 使用 DBCore | 在 register() 中注册 Provider | 应放在 boot()，register 时其他服务可能未就绪 |
| 读取配置 | 用 config('dbcore.*') 驱动业务逻辑 | 业务配置应独立 |
| 权限检查 | 在 Permission 中实现「只能审核自己的订单」 | 业务规则应在 Policy 或业务逻辑中实现 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 在 DBCore 中实现退款审核等业务逻辑 | 业务逻辑属于宿主 |
| 直接 new 或 import DBCore 内部类（如 DatabaseAuditLogger） | 应注入 Contract |
| 在 config/dbcore.php 中定义订单、退款等业务配置 | 业务配置属于宿主 |
| 用 Auth 服务前台用户、会员、商户 | Auth 仅服务后台管理员 |
| 在 Admin 中实现商品管理、订单管理等业务页面 | Admin 提供壳层，业务页面由宿主实现并注册 |
| 在 Setting 中存储订单、商品等业务数据 | Setting 存储配置键值 |
| DBCore 读取 config('order.*')、config('dbshop.*') 等 | DBCore 不依赖宿主业务配置 |
