# DBCore 宿主接入最小指南

本文档提供 DBCore for Laravel + Filament 的最小接入说明，帮助宿主开发者快速完成首次接入和基础排查。

---

## 一、DBCore 定位与边界

### 1.1 定位

DBCore 是 **共享基础设施层**，为 DBShop / DBMall / DBErp 等宿主系统提供：

- 认证与权限管理（Auth / Permission）
- 系统配置管理（Setting）
- 插件生命周期（Plugin）
- 文件系统抽象（Filesystem）
- 审计日志（Audit）
- 通知分发（Notification）
- 后台管理基础设施（Admin / Filament 集成）

### 1.2 明确不属于 DBCore 的内容

以下内容 **不应** 在 DBCore 中实现，应由宿主层承载：

- 商品、订单、购物车、库存、结算等业务域逻辑
- Payment 支付渠道适配、支付回调、退款处理
- 会员体系、营销活动、促销规则
- 配送、运费、售后等业务流程
- 在线更新、授权域名绑定校验等商业化能力

---

## 二、基础安装流程

### 2.1 环境要求

| 项目 | 版本要求 |
|------|----------|
| PHP | ^8.2 |
| Laravel | ^12.0 |
| Filament | 以宿主实际依赖为准（Admin 模块依赖） |

### 2.2 添加 Composer 依赖

**方式一：本地 path 仓库（开发环境）**

在宿主 `composer.json` 中添加：

```json
{
    "repositories": [
        {"type": "path", "url": "../DBCore"}
    ],
    "require": {
        "dbcore/dbcore": "@dev"
    }
}
```

执行：

```bash
composer update dbcore/dbcore
```

**方式二：私有 VCS 仓库**

```json
{
    "repositories": [
        {"type": "vcs", "url": "https://github.com/your-org/DBCore.git"}
    ],
    "require": {
        "dbcore/dbcore": "^1.0"
    }
}
```

### 2.3 验证安装

```bash
# 确认包已安装
composer show dbcore/dbcore

# 确认目录存在
ls vendor/dbcore/dbcore
```

---

## 三、发布与迁移

### 3.1 发布配置文件

```bash
php artisan vendor:publish --tag=dbcore-config
```

发布后配置文件位于：`config/dbcore.php`

### 3.2 发布迁移文件（可选）

```bash
php artisan vendor:publish --tag=dbcore-migrations
```

> 注意：通常无需手动发布迁移，DBCore 会自动加载包内迁移。

### 3.3 执行数据库迁移

```bash
php artisan migrate
```

迁移将创建以下核心表：

| 表名 | 用途 | 所属模块 |
|------|------|----------|
| `core_settings` | 系统配置存储 | Setting |
| `core_plugins` | 插件状态注册 | Plugin |
| `core_audit_logs` | 操作审计日志 | Audit |

---

## 四、关键配置说明

配置文件 `config/dbcore.php` 关键段落：

### 4.1 全局开关

```php
'enabled' => env('DBCORE_ENABLED', true),
```

设为 `false` 可完全禁用 DBCore 包。

### 4.2 模块启停

```php
'modules' => [
    'support'      => env('DBCORE_MODULE_SUPPORT', true),
    'admin'        => env('DBCORE_MODULE_ADMIN', true),
    'auth'         => env('DBCORE_MODULE_AUTH', true),
    'permission'   => env('DBCORE_MODULE_PERMISSION', true),
    'plugin'       => env('DBCORE_MODULE_PLUGIN', true),
    'setting'      => env('DBCORE_MODULE_SETTING', true),
    'filesystem'   => env('DBCORE_MODULE_FILESYSTEM', true),
    'audit'        => env('DBCORE_MODULE_AUDIT', true),
    'notification' => env('DBCORE_MODULE_NOTIFICATION', true),
],
```

**典型场景**：不需要插件系统时，在 `.env` 中设置：

```
DBCORE_MODULE_PLUGIN=false
```

### 4.3 插件扫描路径

```php
'plugin' => [
    'scan_paths' => [
        env('DBCORE_PLUGIN_PATH', 'plugins'),
    ],
],
```

默认扫描 `base_path('plugins')` 目录。

### 4.4 权限驱动

```php
'permission' => [
    'driver' => env('DBCORE_PERMISSION_DRIVER', 'spatie'),
],
```

可选值：`spatie`（推荐）、`laravel`

---

## 五、诊断命令

### 5.1 运行诊断

```bash
php artisan dbcore:check
```

### 5.2 诊断检查项

| 检查项 | 说明 |
|--------|------|
| 配置检查 | 验证 `config/dbcore.php` 是否可读取 |
| 全局开关 | 检查包是否处于启用状态 |
| 模块状态 | 显示各模块的启用/禁用情况 |
| 核心绑定 | 验证关键 Manager 和 Contract 是否可解析 |
| 数据表 | 检查 `core_settings`、`core_plugins`、`core_audit_logs` 是否存在 |
| 插件扫描 | 执行插件目录扫描并报告结果 |

### 5.3 输出示例

```
╔══════════════════════════════════════════════════════╗
║           DBCore 接入状态诊断                        ║
╚══════════════════════════════════════════════════════╝

【配置检查】
  ✓ 配置文件可读取
  ✓ 全局开关已启用

【模块开关状态】
  ✓ 已启用 9 个模块

【核心绑定检查】
  ✓ 基础支持管理器
  ✓ 配置管理器
  ...

【数据表检查】
  ✓ core_settings
  ✓ core_plugins
  ✓ core_audit_logs

══════════════════════════════════════════════════════════
检查完成: 共 15 项 | ✓ 通过 15 | ⚠ 警告 0 | ✗ 失败 0

DBCore 接入状态良好！
```

---

## 六、插件扫描错误排查

### 6.1 通过命令行查看

```bash
php artisan dbcore:check
```

如存在扫描错误，会输出详细信息。

### 6.2 通过代码查看

```php
use DBCore\Plugin\PluginManager;

$manager = app(PluginManager::class);
$manager->scan();

// 获取原始错误数组
$errors = $manager->scanErrors();

// 获取格式化的可读输出
$formatted = $manager->formatScanErrors();
foreach ($formatted as $line) {
    echo $line . PHP_EOL;
}

// 获取一行式摘要
$summary = $manager->scanErrorsSummary();
```

### 6.3 常见扫描错误

| 错误类型 | 可能原因 | 解决方案 |
|----------|----------|----------|
| 文件缺失 | `plugin.json` 不存在 | 确保插件目录包含 `plugin.json` |
| JSON 解析 | JSON 格式错误 | 检查 JSON 语法（逗号、引号等） |
| 必填字段 | 缺少 `alias`、`name` 等字段 | 补全必填字段 |
| 格式错误 | 字段值类型不正确 | 检查字段值是否符合要求 |

---

## 七、常见接入问题排查

### 7.1 配置文件未生效

**症状**：修改 `config/dbcore.php` 后配置未生效

**排查**：
```bash
# 清除配置缓存
php artisan config:clear

# 重新缓存（生产环境）
php artisan config:cache
```

### 7.2 Manager 解析失败

**症状**：`Target class [xxx] does not exist`

**排查**：
1. 确认 DBCore 全局开关为 `true`
2. 确认对应模块已启用
3. 运行 `php artisan dbcore:check` 检查绑定状态

### 7.3 数据表不存在

**症状**：`SQLSTATE[42S02]: Base table or view not found`

**排查**：
```bash
# 检查迁移状态
php artisan migrate:status

# 执行迁移
php artisan migrate
```

### 7.4 插件目录未扫描

**症状**：插件存在但未被发现

**排查**：
1. 确认 `plugins/` 目录存在且有读取权限
2. 确认 `config('dbcore.plugin.scan_paths')` 配置正确
3. 确认插件子目录包含有效的 `plugin.json`

### 7.5 权限检查失败

**症状**：权限判断始终返回 `false`

**排查**：
1. 确认权限驱动配置正确
2. 如使用 `spatie` 驱动，确认已安装 `spatie/laravel-permission`
3. 确认已为用户分配相应角色/权限

---

## 八、快速接入检查清单

在首次接入 DBCore 时，按以下清单逐项确认：

- [ ] Composer 依赖已安装 (`composer show dbcore/dbcore`)
- [ ] 配置文件已发布 (`config/dbcore.php` 存在)
- [ ] 数据库迁移已执行 (`core_settings` 等表存在)
- [ ] 诊断命令通过 (`php artisan dbcore:check`)
- [ ] 可正常解析 Manager (`app(SettingManager::class)`)

---

## 九、获取更多帮助

- 详细开发文档：`docs/DBCore-Developer-Guide-*.md`
- Manager 开发规范：`docs/development/manager-guidelines.md`
- 插件生命周期：`docs/development/plugin-lifecycle.md`
- 宿主协作说明：`docs/DBCore-Developer-Guide-20-Host-Collaboration.md`

---

*文档版本: 1.0 | 适用于 DBCore v1.x*
