# 第 14 章：Admin 模块使用指南

---

## 14.1 定位

Admin 模块提供后台基础设施：Filament Panel 注册、导航容器、页面壳层、Widget 注入点。作为 Setting、Plugin、Audit、Notification 等模块的挂载点，不实现业务后台页面。

**职责边界**：提供共性后台支撑能力，不负责商城后台、ERP 后台等业务页面。业务页面由宿主实现并注册。

---

## 14.2 后台基础能力 / 业务后台模块 二者边界

| 类型 | 归属 | 说明 |
|------|------|------|
| 后台基础能力 | DBCore Admin | Panel 注册、导航容器、页面壳层；认证与权限由 Auth、Permission 提供 |
| 业务后台模块 | 宿主 / 插件 | 商品管理、订单管理、商户管理等业务后台页面的实现与注册 |

| 承载 | 不承载 |
|------|--------|
| Panel 注册、导航容器、页面壳层 | 商品管理、订单管理、商户管理等业务页面实现 |
| 导航注册、页面定义注册 | 业务后台页面的具体逻辑、表单、列表 |
| 设置页、插件管理页、审计列表页等基础设施挂载点 | 商城后台、ERP 后台等业务专属页面 |

**分层**：Admin 提供壳层与注册机制；宿主通过 NavigationProvider、PageProvider 注册业务菜单和页面。核心层不直接承载业务后台页面。

**导航与布局**：Admin 提供导航容器与注册机制；宿主和插件通过 Provider 注入菜单项。Panel 壳层、侧边栏结构由 Filament 与 Admin 配置决定。

---

## 14.3 宿主扩展方式

### 14.3.1 注册导航

实现 `AdminNavigationProviderInterface`，`getNavigationItems()` 返回 `AdminNavigationItem` 数组。在 ServiceProvider 的 `boot()` 中 `AdminManagerInterface::registerNavigationProvider($this)`。

```php
use DBCore\Admin\Contracts\AdminManagerInterface;
use DBCore\Admin\Contracts\AdminNavigationProviderInterface;
use DBCore\Admin\Data\AdminNavigationItem;

class MyNavigationProvider implements AdminNavigationProviderInterface
{
    public function getNavigationItems(): array
    {
        return [
            new AdminNavigationItem(
                key:    'order.list',
                label:  '订单管理',
                icon:   'heroicon-o-shopping-cart',
                sort:   100,
                group:  'business',
                url:    '/admin/orders',
            ),
        ];
    }
}

$this->app->make(AdminManagerInterface::class)
    ->registerNavigationProvider(new MyNavigationProvider());
```

### 14.3.2 注册页面

实现 `AdminPageProviderInterface`，`getPages()` 返回 `AdminPageDefinition` 数组。在 ServiceProvider 的 `boot()` 中 `AdminManagerInterface::registerPageProvider($this)`。

### 14.3.3 配置

`config('dbcore.admin')`：`panel_id`、`panel_path`、`navigation_enabled`。`navigation_enabled` 为 false 时宿主可完全接管 Filament 导航。

---

## 14.4 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 扩展后台 | 实现 AdminNavigationProviderInterface、AdminPageProviderInterface，boot 中 registerProvider |
| 业务菜单 | 宿主在 Provider 中注册业务菜单 |
| 业务页面 | 宿主实现业务页面并注册到 Admin，路由、组件由宿主定义 |
| 权限 | 业务页面的权限点由宿主在 Permission 模块注册 |
| 导航 key | 同一 Panel 内 key 唯一 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 业务逻辑放 DBCore | 在 DBCore 中实现商品、订单管理逻辑 | 业务逻辑属于宿主 |
| 直接修改 Admin | 修改 Admin 内部实现以适配业务 | 应通过 Provider 扩展 |
| 重复 key | 多个 Provider 注册相同 key 的导航项 | 会冲突 |
| 绕过 Provider | 直接操作导航注册表 | 应通过 registerNavigationProvider |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 在 DBCore 中实现商品管理、订单管理、商户管理等业务后台页面 | 业务后台页属于宿主 |
| 在 DBCore 中实现商城后台、ERP 后台等业务专属功能 | 业务功能属于宿主 |
| 核心层直接承载业务后台页面逻辑 | Admin 提供壳层，业务由宿主实现 |
| 修改 Admin 内部实现以适配业务需求 | 应通过 Provider 扩展 |
