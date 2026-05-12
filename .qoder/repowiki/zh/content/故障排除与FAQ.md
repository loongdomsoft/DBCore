# 故障排除与FAQ

<cite>
**本文引用的文件**
- [composer.json](file://composer.json)
- [config/dbcore.php](file://config/dbcore.php)
- [src/DBCoreServiceProvider.php](file://src/DBCoreServiceProvider.php)
- [src/Commands/CheckCommand.php](file://src/Commands/CheckCommand.php)
- [docs/README.md](file://docs/README.md)
- [docs/DBCore-Developer-Guide-05-Installation.md](file://docs/DBCore-Developer-Guide-05-Installation.md)
- [docs/DBCore-Developer-Guide-06-ConfigAndStartup.md](file://docs/DBCore-Developer-Guide-06-ConfigAndStartup.md)
- [docs/DBCore-Developer-Guide-21-FAQ.md](file://docs/DBCore-Developer-Guide-21-FAQ.md)
- [docs/development/host-integration-minimum-guide.md](file://docs/development/host-integration-minimum-guide.md)
- [tests/Feature/Bootstrap/SmokeTest.php](file://tests/Feature/Bootstrap/SmokeTest.php)
- [tests/Feature/Bootstrap/ConfigTest.php](file://tests/Feature/Bootstrap/ConfigTest.php)
- [src/Support/Exceptions/DBCoreException.php](file://src/Support/Exceptions/DBCoreException.php)
- [src/Support/Exceptions/InvalidConfigurationException.php](file://src/Support/Exceptions/InvalidConfigurationException.php)
- [src/Support/Exceptions/RuntimeOperationException.php](file://src/Support/Exceptions/RuntimeOperationException.php)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖分析](#依赖分析)
7. [性能注意事项](#性能注意事项)
8. [故障排除指南](#故障排除指南)
9. [诊断命令系统](#诊断命令系统)
10. [结论](#结论)
11. [附录](#附录)

## 简介
本文件为 DBCore 的全面故障排除与常见问题解答文档，聚焦安装问题、配置错误、运行时异常与性能问题的诊断与修复。内容基于实际代码与测试用例，提供可操作的排查步骤、错误日志分析要点、调试技巧与最佳实践，帮助宿主系统快速定位并解决问题。**新增的诊断命令系统大大简化了故障排除流程，提供了一站式的接入状态检查功能。**

## 项目结构
DBCore 作为 Laravel 包，采用标准的包结构与职责分离：
- 配置与启动：通过 Service Provider 在 register()/boot() 阶段完成配置合并、IoC 绑定与资源加载。
- 模块化：核心模块通过 config('dbcore.modules.*') 开关控制，按需加载迁移、路由与视图。
- 异常体系：统一的异常基类与两类典型异常，便于宿主统一捕获与处理。
- **诊断命令：新增的 dbcore:check 命令提供全面的接入状态诊断功能。**

```mermaid
graph TB
A["宿主应用(Laravel)"] --> B["DBCoreServiceProvider<br/>register()/boot()"]
B --> C["配置合并<br/>mergeConfigFrom()"]
B --> D["IoC 绑定<br/>registerCoreBindings()/registerModuleBindings()"]
B --> E["资源加载<br/>bootMigrations()/bootModules()"]
D --> F["核心模块管理器<br/>Setting/Plugin/Filesystem/Auth/Permission/Admin"]
E --> G["迁移/路由/视图/语言包"]
H["诊断命令<br/>dbcore:check"] --> I["配置检查"]
H --> J["模块状态验证"]
H --> K["核心绑定解析"]
H --> L["数据库表存在性检查"]
H --> M["模块可用性测试"]
H --> N["插件扫描"]
```

**图表来源**
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [src/DBCoreServiceProvider.php:345-361](file://src/DBCoreServiceProvider.php#L345-L361)
- [src/DBCoreServiceProvider.php:370-389](file://src/DBCoreServiceProvider.php#L370-L389)
- [src/Commands/CheckCommand.php:34-87](file://src/Commands/CheckCommand.php#L34-L87)

**章节来源**
- [docs/README.md:1-146](file://docs/README.md#L1-L146)
- [composer.json:1-68](file://composer.json#L1-L68)

## 核心组件
- 配置体系：全局开关、模块开关、各模块驱动与路径、缓存与存储参数。
- 启动流程：registerConfig → enabled 检查 → registerCoreBindings/registerModuleBindings → bootPublishing/bootMigrations/bootModules。
- 异常体系：DBCoreException 为基类，InvalidConfigurationException 与 RuntimeOperationException 分别对应配置错误与运行期错误。
- **诊断命令：dbcore:check 提供统一的诊断入口，涵盖配置、绑定、数据表、模块状态、插件扫描等检查项。**

**章节来源**
- [config/dbcore.php:26-221](file://config/dbcore.php#L26-L221)
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [src/Commands/CheckCommand.php:19-33](file://src/Commands/CheckCommand.php#L19-L33)
- [src/Support/Exceptions/DBCoreException.php:1-15](file://src/Support/Exceptions/DBCoreException.php#L1-L15)
- [src/Support/Exceptions/InvalidConfigurationException.php:1-18](file://src/Support/Exceptions/InvalidConfigurationException.php#L1-L18)
- [src/Support/Exceptions/RuntimeOperationException.php:1-21](file://src/Support/Exceptions/RuntimeOperationException.php#L1-L21)

## 架构总览
DBCore 通过 Service Provider 实现"配置驱动 + 代码绑定"的启动模式：
- register() 仅做配置合并与 IoC 绑定，不触发外部依赖。
- boot() 安全加载迁移、路由、视图与语言包，按模块开关条件执行。
- 宿主可通过发布配置、环境变量与运行时覆盖进行灵活调整。
- **诊断命令独立于主业务逻辑，专注于基础设施层面的健康检查。**

```mermaid
sequenceDiagram
participant Host as "宿主应用"
participant SP as "DBCoreServiceProvider"
participant Cfg as "配置系统"
participant IOC as "IoC 容器"
participant Cmd as "诊断命令"
Host->>SP : "自动发现并调用 register()"
SP->>Cfg : "mergeConfigFrom() 合并默认配置"
SP->>IOC : "registerCoreBindings()/registerModuleBindings()"
Host->>Cmd : "php artisan dbcore : check"
Cmd->>Cfg : "检查配置文件可读性"
Cmd->>IOC : "验证核心绑定解析"
Cmd->>Cmd : "检查数据表存在性"
Cmd->>Cmd : "验证模块可用状态"
Cmd->>Cmd : "执行插件扫描"
Cmd->>Host : "输出诊断结果"
```

**图表来源**
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [src/DBCoreServiceProvider.php:302-328](file://src/DBCoreServiceProvider.php#L302-L328)
- [src/DBCoreServiceProvider.php:345-361](file://src/DBCoreServiceProvider.php#L345-L361)
- [src/DBCoreServiceProvider.php:370-389](file://src/DBCoreServiceProvider.php#L370-L389)
- [src/Commands/CheckCommand.php:56-87](file://src/Commands/CheckCommand.php#L56-L87)

## 详细组件分析

### 安装与接入
- 环境要求：PHP >= 8.2，Laravel >= 12，必需 illuminate 扩展，可选 filament/filament 与 spatie/laravel-permission。
- 接入步骤：添加依赖 → 保持 Provider 自动发现 → 发布/覆盖配置 → 执行迁移 → 可选发布视图/语言包。
- 接入验证：检查配置可用、Manager 可解析、核心表存在、最小接入闭环通过。
- **诊断命令：使用 `php artisan dbcore:check` 一键完成接入状态检查。**

**章节来源**
- [docs/DBCore-Developer-Guide-05-Installation.md:5-191](file://docs/DBCore-Developer-Guide-05-Installation.md#L5-L191)
- [docs/development/host-integration-minimum-guide.md:183-230](file://docs/development/host-integration-minimum-guide.md#L183-L230)

### 配置与启动流程
- 配置层级：环境变量 > 宿主配置 > 包默认配置；通过 mergeConfigFrom 合并。
- 启动顺序：enabled 检查 → 核心绑定 → 模块绑定 → 发布资产 → 加载迁移 → 加载模块资源。
- 配置归属：DBCore 仅负责基础设施配置，业务配置应置于宿主 config 或通过 Setting Provider 注册。
- **诊断命令：自动检查配置文件可读性和全局开关状态。**

**章节来源**
- [docs/DBCore-Developer-Guide-06-ConfigAndStartup.md:23-227](file://docs/DBCore-Developer-Guide-06-ConfigAndStartup.md#L23-L227)
- [src/Commands/CheckCommand.php:92-111](file://src/Commands/CheckCommand.php#L92-L111)

### 异常与错误分类
- DBCoreException：平台异常基类，统一捕获入口。
- InvalidConfigurationException：配置非法（缺项、格式/类型不合法、依赖定义不完整）。
- RuntimeOperationException：运行时操作失败（生命周期操作、状态不符等）。
- **诊断命令：通过统一的错误输出格式，将异常信息标准化呈现。**

**章节来源**
- [src/Support/Exceptions/DBCoreException.php:1-15](file://src/Support/Exceptions/DBCoreException.php#L1-L15)
- [src/Support/Exceptions/InvalidConfigurationException.php:1-18](file://src/Support/Exceptions/InvalidConfigurationException.php#L1-L18)
- [src/Support/Exceptions/RuntimeOperationException.php:1-21](file://src/Support/Exceptions/RuntimeOperationException.php#L1-L21)

## 依赖分析
- 运行时依赖：illuminate/* 组件，版本 ^12.0。
- 可选依赖：filament/filament（Admin 模块）、spatie/laravel-permission（Permission 模块驱动）。
- 版本兼容：PHP >= 8.2，Laravel >= 12；Admin 模块需 filament/filament；Permission 模块使用 Spatie 驱动需 spatie/laravel-permission。
- **诊断命令：独立于业务依赖，仅依赖 Laravel Console 和 Schema 组件。**

**图表来源**
- [composer.json:30-52](file://composer.json#L30-L52)

**章节来源**
- [composer.json:30-52](file://composer.json#L30-L52)

## 性能注意事项
- 启动链路：register() 不触发外部依赖，避免阻塞；boot() 条件加载资源，减少不必要的 I/O。
- 模块开关：禁用未使用模块可减少资源加载与绑定数量。
- 缓存策略：Setting 模块预留缓存键与 TTL，未来可结合内存与 Laravel Cache 实现双层缓存（当前数据库仓储暂无缓存层）。
- **诊断命令：轻量级检查，不执行耗时操作，适合在开发和生产环境中频繁使用。**

**章节来源**
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [config/dbcore.php:94-100](file://config/dbcore.php#L94-L100)

## 故障排除指南

### 一、安装与接入问题
- 症状：Class "Spatie\Permission\..." not found
  - 原因：未安装 spatie/laravel-permission 或未切换驱动。
  - 处理：安装依赖或将 permission.driver 设为 laravel。
- 症状：Filament 相关报错
  - 原因：未安装或版本不兼容 filament/filament。
  - 处理：安装依赖或将 admin 模块关闭。
- 症状：迁移失败、表不存在
  - 原因：数据库连接异常或模块开关为 false。
  - 处理：检查 DB_* 环境变量与 config('dbcore.modules.setting') 等。
- 症状：config('dbcore.xxx') 为 null
  - 原因：Provider 未注册或 enabled 为 false。
  - 处理：确认 package:discover 输出含 DBCore；检查 DBCORE_ENABLED。
- **诊断命令：使用 `php artisan dbcore:check` 快速定位配置和迁移问题。**

**排查顺序建议**
1. composer show dbcore/dbcore 可输出
2. php artisan package:discover 含 DBCore
3. config('dbcore.enabled') 为 true
4. app()->getLoadedProviders() 含 DBCoreServiceProvider
5. 迁移失败时检查 migrate:status 与数据库连接
6. 模块报错时检查 spatie、filament 等可选依赖
7. 查看 storage/logs/laravel.log
8. **运行 `php artisan dbcore:check` 获取完整的诊断报告**

**章节来源**
- [docs/DBCore-Developer-Guide-05-Installation.md:142-163](file://docs/DBCore-Developer-Guide-05-Installation.md#L142-L163)
- [docs/development/host-integration-minimum-guide.md:276-330](file://docs/development/host-integration-minimum-guide.md#L276-L330)

### 二、配置错误与覆盖问题
- 症状：配置未生效或被覆盖
  - 原因：直接修改包内 config/dbcore.php 或在错误时机覆盖。
  - 处理：发布配置后修改；或使用 DBCORE_* 环境变量；避免在 boot() 中覆盖。
- 症状：模块未加载
  - 原因：config('dbcore.modules.xxx') 为 false。
  - 处理：设置为 true 或通过环境变量覆盖。
- 症状：业务配置写入核心层
  - 原因：将订单、退款等业务配置放入 config/dbcore.php。
  - 处理：移至宿主 config 或通过 Setting Provider 注册。
- **诊断命令：自动检查配置文件可读性和模块开关状态。**

**章节来源**
- [docs/DBCore-Developer-Guide-06-ConfigAndStartup.md:189-227](file://docs/DBCore-Developer-Guide-06-ConfigAndStartup.md#L189-L227)
- [docs/DBCore-Developer-Guide-21-FAQ.md:183-275](file://docs/DBCore-Developer-Guide-21-FAQ.md#L183-L275)
- [src/Commands/CheckCommand.php:92-111](file://src/Commands/CheckCommand.php#L92-L111)

### 三、运行时异常与调试
- 症状：Contract 解析失败
  - 原因：enabled 为 false 或 registerCoreBindings 未执行。
  - 处理：确认 enabled 非 false；检查 Provider 注册链路。
- 症状：插件/模块生命周期操作失败
  - 原因：RuntimeOperationException。
  - 处理：检查状态一致性与依赖完整性。
- 症状：配置非法
  - 原因：InvalidConfigurationException。
  - 处理：补齐必填项、修正格式/类型、完善依赖定义。
- **诊断命令：验证核心绑定解析，包括 SettingManager、PluginManager、AuthManagerInterface 等关键组件。**

**调试技巧**
- 使用冒烟测试验证启动链路：Contract 可解析、Manager 单例有效、依赖解析无异常。
- 使用配置测试验证关键键存在与默认值正确。
- 查看日志：storage/logs/laravel.log 获取异常堆栈与上下文。
- **使用 `php artisan dbcore:check` 获取结构化的诊断报告。**

**章节来源**
- [tests/Feature/Bootstrap/SmokeTest.php:17-206](file://tests/Feature/Bootstrap/SmokeTest.php#L17-L206)
- [tests/Feature/Bootstrap/ConfigTest.php:10-153](file://tests/Feature/Bootstrap/ConfigTest.php#L10-L153)
- [src/Support/Exceptions/InvalidConfigurationException.php:1-18](file://src/Support/Exceptions/InvalidConfigurationException.php#L1-L18)
- [src/Support/Exceptions/RuntimeOperationException.php:1-21](file://src/Support/Exceptions/RuntimeOperationException.php#L1-L21)
- [src/Commands/CheckCommand.php:154-181](file://src/Commands/CheckCommand.php#L154-L181)

### 四、性能问题与优化
- 启动阶段避免 I/O：register() 不连接数据库、不读写缓存、不访问文件系统。
- 模块化加载：禁用未使用模块，减少迁移与资源加载。
- 缓存策略：利用 Setting 模块的 cache_enabled/cache_key/cache_ttl 预留配置，结合未来内存+缓存实现降低查询开销。
- **诊断命令：轻量级检查，不影响应用性能，适合在开发环境中频繁使用。**

**章节来源**
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [config/dbcore.php:94-100](file://config/dbcore.php#L94-L100)

### 五、版本兼容性与依赖冲突
- PHP/Laravel 版本：确保 PHP >= 8.2，Laravel >= 12。
- 可选依赖：Admin 模块需 filament/filament；Permission 模块使用 Spatie 驱动需 spatie/laravel-permission。
- 冲突处理：按模块开关禁用冲突模块；或通过环境变量覆盖驱动与路径。
- **诊断命令：自动检测模块可用性，包括 Permission 模块的驱动类型。**

**章节来源**
- [composer.json:30-52](file://composer.json#L30-L52)
- [docs/DBCore-Developer-Guide-05-Installation.md:13-16](file://docs/DBCore-Developer-Guide-05-Installation.md#L13-L16)
- [src/Commands/CheckCommand.php:254-263](file://src/Commands/CheckCommand.php#L254-L263)

### 六、常见误解与规避策略
- 误解：将业务配置放入 DBCore。
  - 规避：业务配置置于宿主 config 或通过 Setting Provider 注册。
- 误解：直接修改 vendor 内文件。
  - 规避：通过配置覆盖或 Contract 绑定扩展。
- 误解：在 DBCore 中读取宿主配置。
  - 规避：严格遵守"宿主 → DBCore"的依赖方向。
- **误解：诊断命令过于复杂。**
  - **规避：dbcore:check 命令提供简洁明了的输出格式，一键完成所有检查。**

**章节来源**
- [docs/DBCore-Developer-Guide-21-FAQ.md:183-275](file://docs/DBCore-Developer-Guide-21-FAQ.md#L183-L275)

### 七、社区支持与问题反馈
- 文档与索引：参阅开发者指南与 FAQ，获取最新安装、配置与使用说明。
- 排查流程：按"安装问题 → 配置问题 → 启动问题 → 运行时异常 → 性能问题"顺序排查。
- 反馈渠道：结合文档中的章节导航与目录，定位问题所属模块，按需提交反馈。
- **诊断命令：提供标准化的错误输出，便于问题反馈和社区支持。**

**章节来源**
- [docs/README.md:68-117](file://docs/README.md#L68-L117)

## 诊断命令系统

### 命令概述
DBCore 新增的 `dbcore:check` 命令提供了全面的接入状态诊断功能，显著简化了故障排除流程。该命令采用统一的检查框架，涵盖配置、绑定、数据表、模块状态、插件扫描等多个维度。

### 命令特性
- **统一入口**：单一命令完成所有关键检查项
- **结构化输出**：使用图标和颜色标识状态（✓ 通过、⚠ 警告、✗ 失败）
- **自动化检查**：自动识别模块状态和依赖关系
- **错误聚合**：集中显示所有发现问题
- **轻量级设计**：不执行耗时操作，适合频繁使用

### 检查流程
```mermaid
flowchart TD
A["dbcore:check 命令"] --> B["配置检查"]
A --> C["模块开关检查"]
A --> D["核心绑定检查"]
A --> E["数据表检查"]
A --> F["模块基础状态"]
A --> G["插件扫描检查"]
B --> H["配置文件可读性"]
C --> I["模块启用/禁用状态"]
D --> J["关键组件绑定解析"]
E --> K["核心表存在性"]
F --> L["模块可用性验证"]
G --> M["插件目录扫描"]
```

**图表来源**
- [src/Commands/CheckCommand.php:56-87](file://src/Commands/CheckCommand.php#L56-L87)
- [src/Commands/CheckCommand.php:92-301](file://src/Commands/CheckCommand.php#L92-L301)

### 检查项目详解

#### 1. 配置检查
- 验证 `config/dbcore.php` 文件可读取
- 检查全局开关 `enabled` 状态
- 输出配置文件路径和当前状态

#### 2. 模块开关检查
- 显示所有核心模块的启用/禁用状态
- 统计已启用模块数量
- 列出已禁用模块清单

#### 3. 核心绑定检查
- 验证关键 Manager 类可解析
- 检查 Contract → Implementation 绑定
- 包括：SupportManager、SettingManager、PluginManager、AuthManagerInterface、PermissionManagerInterface、AuditLoggerInterface、NotificationManagerInterface

#### 4. 数据表检查
- 检查核心表存在性：`core_settings`、`core_plugins`、`core_audit_logs`
- 仅检查 DBCore 核心表，不涉及宿主业务表
- 模块禁用时跳过对应表检查

#### 5. 模块基础状态
- 验证各模块 Manager 实例可解析
- 检查权限模块驱动类型（spatie/laravel）
- 输出模块可用性状态

#### 6. 插件扫描检查
- 执行插件目录扫描
- 统计发现的插件数量
- 报告扫描错误详情
- 提供格式化的错误输出

### 输出格式
诊断命令采用统一的输出格式，使用不同颜色和图标标识状态：

- **✓ 通过**：绿色图标，表示检查项正常
- **⚠ 警告**：黄色图标，表示潜在问题但不影响基本功能
- **✗ 失败**：红色图标，表示严重问题需要立即处理

### 使用示例
```bash
# 基本使用
php artisan dbcore:check

# 输出示例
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

### 错误排查
当诊断命令检测到问题时，会提供具体的错误信息和解决方案建议：

#### 常见问题及解决方案
- **配置文件不可读**：执行 `php artisan vendor:publish --tag=dbcore-config`
- **模块禁用**：检查对应的 DBCORE_MODULE_* 环境变量
- **绑定解析失败**：确认 DBCore 全局开关为 true
- **数据表不存在**：执行 `php artisan migrate`
- **插件扫描错误**：检查插件目录权限和 plugin.json 格式

### 集成到工作流程
诊断命令适合集成到以下工作流程中：

1. **开发环境**：每次修改配置后运行检查
2. **部署流程**：部署完成后运行检查确保环境正常
3. **问题排查**：遇到异常时先运行诊断命令获取上下文
4. **定期维护**：定期运行检查预防性问题

**章节来源**
- [src/Commands/CheckCommand.php:19-33](file://src/Commands/CheckCommand.php#L19-L33)
- [src/Commands/CheckCommand.php:56-87](file://src/Commands/CheckCommand.php#L56-L87)
- [src/Commands/CheckCommand.php:92-301](file://src/Commands/CheckCommand.php#L92-L301)
- [docs/development/host-integration-minimum-guide.md:183-230](file://docs/development/host-integration-minimum-guide.md#L183-L230)

## 结论
通过规范的安装流程、清晰的配置层级与严格的启动边界，DBCore 能够在宿主系统中稳定运行。**新增的诊断命令系统大大简化了故障排除流程，提供了一站式的接入状态检查功能。**遇到问题时，建议优先使用 `dbcore:check` 命令获取结构化的诊断报告，然后按照报告中的具体建议进行处理。遵循本文提供的排障步骤与最佳实践，可显著提升问题解决效率。

## 附录

### A. 启动流程与关键时间点
```mermaid
flowchart TD
Start(["应用启动"]) --> RegCfg["registerConfig()<br/>合并默认配置"]
RegCfg --> Enabled{"config('dbcore.enabled') 为 true?"}
Enabled --> |否| EndSkip["跳过注册与启动"]
Enabled --> |是| Bindings["registerCoreBindings()<br/>registerModuleBindings()"]
Bindings --> Boot["bootPublishing()<br/>bootMigrations()<br/>bootModules()"]
Boot --> Ready(["应用就绪"])
Ready --> Cmd["dbcore:check<br/>诊断命令"]
Cmd --> Report["输出诊断报告"]
Report --> Fix["问题修复"]
Fix --> Recheck["重新检查"]
Recheck --> Success["问题解决"]
```

**图表来源**
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [src/DBCoreServiceProvider.php:302-328](file://src/DBCoreServiceProvider.php#L302-L328)
- [src/DBCoreServiceProvider.php:345-361](file://src/DBCoreServiceProvider.php#L345-L361)
- [src/DBCoreServiceProvider.php:370-389](file://src/DBCoreServiceProvider.php#L370-L389)
- [src/Commands/CheckCommand.php:56-87](file://src/Commands/CheckCommand.php#L56-L87)

### B. 配置读取与覆盖顺序
```mermaid
flowchart TD
A["Laravel 加载 config/*.php"] --> B["DBCoreServiceProvider::register()"]
B --> C["mergeConfigFrom() 合并默认配置"]
C --> D{"宿主已发布 config/dbcore.php?"}
D --> |是| E["仅补充缺失键"]
D --> |否| F["使用包默认值"]
E --> G["环境变量 DBCORE_* 优先"]
F --> G
G --> H["config('dbcore.*') 完整可用"]
H --> I["dbcore:check 命令检查"]
I --> J["配置文件可读性验证"]
J --> K["模块开关状态检查"]
```

**图表来源**
- [src/DBCoreServiceProvider.php:119-125](file://src/DBCoreServiceProvider.php#L119-L125)
- [docs/DBCore-Developer-Guide-06-ConfigAndStartup.md:50-75](file://docs/DBCore-Developer-Guide-06-ConfigAndStartup.md#L50-L75)
- [src/Commands/CheckCommand.php:92-111](file://src/Commands/CheckCommand.php#L92-L111)

### C. 诊断命令检查项对照表
| 检查类别 | 检查项目 | 作用 | 诊断价值 |
|---------|---------|------|----------|
| 配置检查 | 配置文件可读性 | 验证配置发布成功 | 高 |
| 配置检查 | 全局开关状态 | 检查 DBCore 是否启用 | 高 |
| 模块检查 | 模块开关状态 | 显示各模块启用情况 | 中高 |
| 绑定检查 | 核心绑定解析 | 验证 IoC 绑定正确性 | 高 |
| 数据库检查 | 核心表存在性 | 确认迁移执行成功 | 高 |
| 模块检查 | 模块可用性 | 验证模块功能正常 | 中高 |
| 插件检查 | 插件扫描 | 检查插件系统状态 | 中 |

**章节来源**
- [src/Commands/CheckCommand.php:92-301](file://src/Commands/CheckCommand.php#L92-L301)
- [docs/development/host-integration-minimum-guide.md:191-230](file://docs/development/host-integration-minimum-guide.md#L191-L230)