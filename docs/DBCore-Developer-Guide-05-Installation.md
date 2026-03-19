# 第 5 章：安装与宿主接入

---

## 5.1 环境要求

| 项目 | 要求 |
|------|------|
| PHP | ^8.2 |
| Laravel | ^12.0 |
| 扩展依赖 | illuminate/auth、config、console、database、filesystem、http、routing、support、view |

**可选依赖**（启用对应模块时安装）：
- `filament/filament`：Admin 模块
- `spatie/laravel-permission`：Permission 模块且使用 Spatie 驱动

---

## 5.2 接入前提

- 宿主项目为 Laravel 应用
- 已配置数据库连接（`config/database.php`）
- 启用 Setting、Plugin、Audit 时，需执行 Migration 创建 `core_settings`、`core_plugins`、`core_audit_logs` 表

---

## 5.3 宿主接入步骤

### 步骤 1：添加 Composer 依赖

**path 仓库（本地开发）**

宿主 `composer.json`：

```json
{
    "repositories": [{"type": "path", "url": "../DBCore"}],
    "require": {"dbcore/dbcore": "@dev"}
}
```

执行 `composer update dbcore/dbcore`。

**vcs 仓库或 Packagist**：在 `repositories` 中配置仓库，在 `require` 中指定版本。需结合项目实际实现。

**验证**：`vendor/dbcore/dbcore` 存在，`composer show dbcore/dbcore` 可输出。

---

### 步骤 2：Service Provider 注册

DBCore 通过 `extra.laravel.providers` 自动注册，无需在 `config/app.php` 中手动添加。

**验证**：`php artisan package:discover` 输出含 `DBCore\DBCoreServiceProvider`。

禁用自动发现：在 `extra.laravel.dont-discover` 中添加 `"dbcore/dbcore"`，再在 `config/app.php` 中按需手动注册。

---

### 步骤 3：配置

**发布配置（需覆盖时）**：

```bash
php artisan vendor:publish --tag=dbcore-config
```

生成 `config/dbcore.php`。

**不发布**：`mergeConfigFrom` 提供默认值，`config('dbcore.*')` 可用。

**验证**：`php artisan tinker` → `config('dbcore.enabled')` 返回 `true` 或 `.env` 中 `DBCORE_ENABLED` 的值。

---

### 步骤 4：数据库迁移

```bash
php artisan migrate
```

DBCore 通过 `loadMigrationsFrom` 注册 Migration 路径，创建 `core_settings`、`core_plugins`、`core_audit_logs` 表。加载受 `config('dbcore.modules.setting')`、`config('dbcore.modules.plugin')`、`config('dbcore.modules.audit')` 控制。

**验证**：数据库中存在上述三张表。

---

### 步骤 5：可选资产

| 资产 | 命令 |
|------|------|
| 配置 | `--tag=dbcore-config` |
| 迁移 | `--tag=dbcore-migrations`（复制到宿主，便于修改） |
| 视图 | `--tag=dbcore-views` |
| 语言包 | `--tag=dbcore-lang` |

---

## 5.4 配置加载与启动流程

### 配置加载

1. `registerConfig()` 调用 `mergeConfigFrom` 合并包默认配置
2. 宿主已发布 `config/dbcore.php` 时，其值优先于包默认值
3. `.env` 中 `DBCORE_ENABLED`、`DBCORE_MODULE_*` 等可覆盖配置

### 启动流程

```
Laravel 启动
  → 自动发现 DBCoreServiceProvider
  → register(): registerConfig() → 若 enabled 为 false 则跳过 → registerCoreBindings()、registerModuleBindings()
  → boot(): bootPublishing()、bootMigrations()、bootModules()
  → 应用就绪
```

---

## 5.5 接入验证

| 验证项 | 操作 |
|--------|------|
| 配置 | `config('dbcore.enabled')`、`config('dbcore.modules.setting')` 非 null |
| Manager 解析 | `app(\DBCore\Setting\SettingManager::class)`、`app(\DBCore\Plugin\PluginManager::class)` 无异常 |
| 表存在 | `php artisan migrate:status` 显示 `core_settings`、`core_plugins`、`core_audit_logs` 已迁移 |

---

## 5.6 最小接入闭环

| 步骤 | 操作 | 验证 |
|------|------|------|
| 1 | Composer 添加 `dbcore/dbcore` | `vendor/dbcore/dbcore` 存在 |
| 2 | 保持 Provider 自动发现 | `php artisan package:discover` 含 DBCore |
| 3 | `php artisan migrate` | 三张 core_ 表存在 |
| 4 | tinker 解析 SettingManager、PluginManager | 无异常 |

不发布配置即可运行，默认各模块启用。

---

## 5.7 常见问题与排查

### 常见问题

| 现象 | 原因 | 处理 |
|------|------|------|
| Class "Spatie\Permission\..." not found | 未安装 spatie/laravel-permission | `composer require spatie/laravel-permission` 或 `permission.driver` 设为 `laravel` |
| Filament 相关报错 | 未安装或版本不兼容 filament/filament | `composer require filament/filament` 或 `config('dbcore.modules.admin', false)` |
| 迁移失败、表不存在 | 数据库连接异常或模块开关为 false | 检查 `DB_*`、`config('dbcore.modules.setting')` 等 |
| config('dbcore.xxx') 为 null | Provider 未注册或 enabled 为 false | `package:discover` 确认 Provider；检查 `DBCORE_ENABLED` |

### 排查顺序

1. `composer show dbcore/dbcore` 可输出
2. `php artisan package:discover` 含 DBCore
3. `config('dbcore.enabled')` 为 true
4. `app()->getLoadedProviders()` 含 DBCoreServiceProvider
5. 迁移失败时检查 `migrate:status`、数据库连接
6. 模块报错时检查 spatie、filament 等可选依赖
7. 查看 `storage/logs/laravel.log`

---

## 5.8 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 覆盖配置 | 发布 `config/dbcore.php` 后修改 |
| 禁用模块 | `config('dbcore.modules.xxx')` 设为 false |
| 启用/禁用 DBCore | `DBCORE_ENABLED` 环境变量 |
| 验证接入 | 按 5.5 执行三项验证 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 覆盖配置 | 直接修改包内 `config/dbcore.php` | 包内文件随 composer update 更新，修改丢失 |
| 禁用 Provider | 在 dont-discover 中禁用且不手动注册 | DBCore 能力不可用 |
| 迁移前使用 Setting/Plugin/Audit 持久化 | 未执行 migrate 即调用 | 依赖表不存在，会报错 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 直接修改 `vendor/dbcore/dbcore` 内文件 | 应通过配置覆盖或 Contract 绑定扩展 |
| 在 `config/app.php` 中重复注册 DBCoreServiceProvider | 自动发现已注册，重复注册可能导致重复绑定 |
| 发布 Migration 后删除或移动包内 Migration 路径 | 破坏 loadMigrationsFrom 逻辑 |
