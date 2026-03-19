# 第 6 章：配置与启动流程

---

## 6.1 配置、注册、启动三者的关系

```
配置（config）   →  决定「用什么」「是否启用」
注册（register） →  Contract → Implementation 绑定到 IoC 容器
启动（boot）     →  加载路由、视图、Migration，按配置执行资源加载
```

| 阶段 | 说明 |
|------|------|
| 配置 | `config/dbcore.php` 及 `.env` 中 `DBCORE_*`，在 register 之前或之中被读取 |
| 注册 | `register()` 中 `mergeConfigFrom` 和 IoC 绑定，不触发数据库、缓存、文件系统 |
| 启动 | `boot()` 中加载 Migration、路由、视图、语言包，按 `config('dbcore.modules.*')` 条件执行 |

**配置驱动**：`config('dbcore.enabled')` 为 false 时跳过注册和启动；`config('dbcore.modules.xxx')` 为 false 时跳过对应模块的 Migration 和资源加载。

---

## 6.2 DBCore 配置体系

### 6.2.1 配置层级

| 层级 | 来源 | 优先级（高→低） |
|------|------|-----------------|
| 环境变量 | `.env` 中 `DBCORE_*` | 最高 |
| 宿主配置 | 宿主 `config/dbcore.php`（发布后） | 中 |
| 包默认配置 | 包内 `config/dbcore.php`，经 `mergeConfigFrom` 合并 | 兜底 |

### 6.2.2 配置分组

| 键 | 说明 |
|------|------|
| `enabled` | 包全局开关，false 时跳过所有绑定与 boot |
| `modules` | 各模块开关（support、admin、auth、permission、plugin、setting、filesystem、audit、notification） |
| `setting` | driver、table、cache_* |
| `plugin` | scan_paths、cache_* |
| `filesystem` | default_disk |
| `auth` | guard |
| `permission` | driver |
| `admin` | panel_id、panel_path、navigation_enabled |
| `audit` | enabled、driver、retention_days |
| `notification` | enabled、default_channel |

---

## 6.3 配置加载顺序

### 6.3.1 加载流程

1. Laravel 加载 `config/` 下所有 PHP 文件（含宿主已发布的 `config/dbcore.php`）
2. 各 ServiceProvider 的 `register()` 按注册顺序执行
3. `DBCoreServiceProvider::register()` 中 `registerConfig()` → `mergeConfigFrom(包内 dbcore.php, 'dbcore')`
4. `mergeConfigFrom`：已存在的键不覆盖，缺失的键用包默认值补充

### 6.3.2 生效顺序

| 场景 | 结果 |
|------|------|
| 宿主已发布 `config/dbcore.php` | Laravel 先加载，`mergeConfigFrom` 仅补充宿主未定义的键 |
| 宿主未发布 | `config['dbcore']` 初始为空，`mergeConfigFrom` 填入包默认值 |
| `.env` 中 `DBCORE_*` | `env()` 在 config 文件加载时执行，环境变量优先于配置文件 |

### 6.3.3 关键时间点

| 时间点 | config 状态 |
|--------|--------------|
| `registerConfig()` 执行前 | 宿主 `config/dbcore.php` 已加载（若已发布） |
| `registerConfig()` 执行后 | `config('dbcore.*')` 完整可用 |
| `register()` 中 `config('dbcore.enabled')` 检查 | 配置已合并 |

---

## 6.4 宿主覆盖配置

| 方式 | 操作 |
|------|------|
| 发布配置 | `php artisan vendor:publish --tag=dbcore-config`，修改生成的 `config/dbcore.php` |
| 环境变量 | `.env` 中设置 `DBCORE_ENABLED`、`DBCORE_MODULE_*` 等 |
| 运行时覆盖 | 宿主 ServiceProvider 中 `config(['dbcore.xxx' => $v])`，不推荐，执行顺序不确定 |

---

## 6.5 register 与 boot 职责

### 6.5.1 register

| 职责 | 说明 |
|------|------|
| 配置合并 | `registerConfig()` → `mergeConfigFrom` |
| IoC 绑定 | `registerCoreBindings()`、`registerModuleBindings()` |
| 约束 | 不连接数据库、不读写缓存、不访问文件系统 |

`register()` 执行时其他 Provider 可能尚未执行，不能依赖路由、中间件、其他包的 boot 结果。

### 6.5.2 boot

| 职责 | 说明 |
|------|------|
| 可发布资产 | `bootPublishing()`，仅 CLI |
| Migration | `bootMigrations()`，按 `config('dbcore.modules.*')` 加载 |
| 视图、语言包、路由 | `bootModules()`，按模块开关加载 |

`boot()` 执行时所有 Provider 的 `register()` 已完成。

### 6.5.3 流程摘要

```
registerConfig() → 若 enabled 为 false 则 return
  → registerCoreBindings()（Support、Setting、Plugin、Filesystem、Auth、Permission、Admin）
  → registerModuleBindings()（Audit、Notification，AuditLogger 按 config 选择实现）
bootPublishing() → bootMigrations() → bootModules()
  → bootMigrations：按 modules.setting/plugin/audit 加载 Migration
  → bootModules：按 modules.admin 加载路由；按 modules.audit 注入 Logger；按 modules.notification 预热
```

---

## 6.6 配置驱动与代码驱动的边界

### 6.6.1 适合配置驱动（config/dbcore.php）

| 类型 | 示例 | 判断依据 |
|------|------|----------|
| 开关 | enabled、modules.xxx、audit.enabled | 宿主可按环境或产品需求开关 |
| 驱动选择 | setting.driver、audit.driver、permission.driver | 可替换实现，通过 Contract 绑定 |
| 路径/标识 | plugin.scan_paths、admin.panel_id、admin.panel_path | 宿主可自定义 |
| 存储 | setting.table、filesystem.default_disk | 与宿主基础设施绑定 |

### 6.6.2 不适合配置驱动（应放在宿主或代码）

| 类型 | 应放置位置 |
|------|------------|
| 订单状态机、库存扣减规则等业务规则 | 宿主业务模块 |
| 订单类型、支付方式等业务枚举 | 宿主 config 或业务模块 |
| Provider 调用顺序、Event 监听关系 | 代码结构 |

### 6.6.3 配置归属边界

| 归属 | 配置 namespace | 说明 |
|------|----------------|------|
| DBCore | `config('dbcore.*')` | 仅 DBCore 基础设施 |
| 宿主 | `config('order.*')`、`config('refund.*')` 等 | 业务配置，或通过 Setting Provider 注册 |

---

## 6.7 典型错误：把业务配置写进核心层

### 错误做法

在 `config/dbcore.php` 中新增：

```php
'order' => [
    'auto_confirm_hours' => 24,
    'refund_deadline_days' => 7,
],
```

或在 DBCore 包内读取 `config('dbshop.order.xxx')`。

### 问题

- DBCore 不承载业务逻辑，不应包含订单、退款等业务配置
- 业务配置与产品强绑定，DBShop 与 DBMall 规则可能不同
- 违背「DBCore 不依赖宿主」的依赖方向

### 正确做法

- 业务配置放在宿主 `config/order.php`、`config/refund.php`，或通过 Setting Provider 注册
- DBCore 只读取 `config('dbcore.*')`

---

## 6.8 避免配置混乱的原则

| 原则 | 说明 |
|------|------|
| 归属清晰 | `config/dbcore.php` 仅 DBCore；业务配置单独文件 |
| 环境变量 | 敏感项、环境差异项放 `.env` |
| 避免重复 | 同一语义不跨 config/dbcore 与 Setting 重复定义 |
| 默认值 | `config('dbcore.xxx', default)` 兜底 |

---

## 6.9 启动问题排查

| 步骤 | 操作 |
|------|------|
| 1 | `config('dbcore.enabled')` 为 true |
| 2 | `app()->getLoadedProviders()` 含 DBCoreServiceProvider |
| 3 | 若 enabled 为 false，检查 `.env` 中 `DBCORE_ENABLED` |
| 4 | 若某模块未加载，检查 `config('dbcore.modules.xxx')` |
| 5 | 若 Contract 解析失败，确认 enabled 非 false，registerCoreBindings 已执行 |
| 6 | 查看 `storage/logs/laravel.log` |

---

## 6.10 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 覆盖 DBCore 配置 | 发布 `config/dbcore.php` 后修改，或 `.env` 中 `DBCORE_*` |
| 业务配置 | 宿主 `config/` 下独立文件，或 Setting Provider 注册 |
| 调试启动 | 按 6.9 排查顺序 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 覆盖配置 | boot() 中 `config(['dbcore.xxx' => $v])` | 执行顺序不确定，可能晚于 DBCore 读取 |
| 业务配置 | 放在 `config/dbcore.php` | 混淆基础设施与业务边界 |
| 配置读取 | register() 中连接数据库 | register 不应触发外部依赖 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| DBCore 读取 `config('dbshop.*')`、`config('order.*')` 等 | DBCore 不依赖宿主业务配置 |
| 在 `config/dbcore.php` 中定义订单、退款、商户等业务配置 | 业务配置属于宿主层 |
| register() 中执行 Migration、访问数据库、读写缓存 | register 仅做 IoC 绑定 |
