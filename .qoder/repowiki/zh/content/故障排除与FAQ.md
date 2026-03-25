# 故障排除与FAQ

<cite>
**本文引用的文件**
- [composer.json](file://composer.json)
- [config/dbcore.php](file://config/dbcore.php)
- [src/DBCoreServiceProvider.php](file://src/DBCoreServiceProvider.php)
- [docs/README.md](file://docs/README.md)
- [docs/DBCore-Developer-Guide-05-Installation.md](file://docs/DBCore-Developer-Guide-05-Installation.md)
- [docs/DBCore-Developer-Guide-06-ConfigAndStartup.md](file://docs/DBCore-Developer-Guide-06-ConfigAndStartup.md)
- [docs/DBCore-Developer-Guide-21-FAQ.md](file://docs/DBCore-Developer-Guide-21-FAQ.md)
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
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件为 DBCore 的全面故障排除与常见问题解答文档，聚焦安装问题、配置错误、运行时异常与性能问题的诊断与修复。内容基于实际代码与测试用例，提供可操作的排查步骤、错误日志分析要点、调试技巧与最佳实践，帮助宿主系统快速定位并解决问题。

## 项目结构
DBCore 作为 Laravel 包，采用标准的包结构与职责分离：
- 配置与启动：通过 Service Provider 在 register()/boot() 阶段完成配置合并、IoC 绑定与资源加载。
- 模块化：核心模块通过 config('dbcore.modules.*') 开关控制，按需加载迁移、路由与视图。
- 异常体系：统一的异常基类与两类典型异常，便于宿主统一捕获与处理。

```mermaid
graph TB
A["宿主应用(Laravel)"] --> B["DBCoreServiceProvider<br/>register()/boot()"]
B --> C["配置合并<br/>mergeConfigFrom()"]
B --> D["IoC 绑定<br/>registerCoreBindings()/registerModuleBindings()"]
B --> E["资源加载<br/>bootMigrations()/bootModules()"]
D --> F["核心模块管理器<br/>Setting/Plugin/Filesystem/Auth/Permission/Admin"]
E --> G["迁移/路由/视图/语言包"]
```

图表来源
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [src/DBCoreServiceProvider.php:345-361](file://src/DBCoreServiceProvider.php#L345-L361)
- [src/DBCoreServiceProvider.php:370-389](file://src/DBCoreServiceProvider.php#L370-L389)

章节来源
- [docs/README.md:1-146](file://docs/README.md#L1-L146)
- [composer.json:1-68](file://composer.json#L1-L68)

## 核心组件
- 配置体系：全局开关、模块开关、各模块驱动与路径、缓存与存储参数。
- 启动流程：registerConfig → enabled 检查 → registerCoreBindings/registerModuleBindings → bootPublishing/bootMigrations/bootModules。
- 异常体系：DBCoreException 为基类，InvalidConfigurationException 与 RuntimeOperationException 分别对应配置错误与运行期错误。

章节来源
- [config/dbcore.php:26-221](file://config/dbcore.php#L26-L221)
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [src/Support/Exceptions/DBCoreException.php:1-15](file://src/Support/Exceptions/DBCoreException.php#L1-L15)
- [src/Support/Exceptions/InvalidConfigurationException.php:1-18](file://src/Support/Exceptions/InvalidConfigurationException.php#L1-L18)
- [src/Support/Exceptions/RuntimeOperationException.php:1-21](file://src/Support/Exceptions/RuntimeOperationException.php#L1-L21)

## 架构总览
DBCore 通过 Service Provider 实现“配置驱动 + 代码绑定”的启动模式：
- register() 仅做配置合并与 IoC 绑定，不触发外部依赖。
- boot() 安全加载迁移、路由、视图与语言包，按模块开关条件执行。
- 宿主可通过发布配置、环境变量与运行时覆盖进行灵活调整。

```mermaid
sequenceDiagram
participant Host as "宿主应用"
participant SP as "DBCoreServiceProvider"
participant Cfg as "配置系统"
participant IOC as "IoC 容器"
Host->>SP : "自动发现并调用 register()"
SP->>Cfg : "mergeConfigFrom() 合并默认配置"
SP->>IOC : "registerCoreBindings()/registerModuleBindings()"
Host->>SP : "应用启动完成"
SP->>SP : "bootPublishing()/bootMigrations()/bootModules()"
SP->>IOC : "按模块注入管理器/注册资源"
```

图表来源
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [src/DBCoreServiceProvider.php:302-328](file://src/DBCoreServiceProvider.php#L302-L328)
- [src/DBCoreServiceProvider.php:345-361](file://src/DBCoreServiceProvider.php#L345-L361)
- [src/DBCoreServiceProvider.php:370-389](file://src/DBCoreServiceProvider.php#L370-L389)

## 详细组件分析

### 安装与接入
- 环境要求：PHP >= 8.2，Laravel >= 12，必需 illuminate 扩展，可选 filament/filament 与 spatie/laravel-permission。
- 接入步骤：添加依赖 → 保持 Provider 自动发现 → 发布/覆盖配置 → 执行迁移 → 可选发布视图/语言包。
- 接入验证：检查配置可用、Manager 可解析、核心表存在、最小接入闭环通过。

章节来源
- [docs/DBCore-Developer-Guide-05-Installation.md:5-191](file://docs/DBCore-Developer-Guide-05-Installation.md#L5-L191)

### 配置与启动流程
- 配置层级：环境变量 > 宿主配置 > 包默认配置；通过 mergeConfigFrom 合并。
- 启动顺序：enabled 检查 → 核心绑定 → 模块绑定 → 发布资产 → 加载迁移 → 加载模块资源。
- 配置归属：DBCore 仅负责基础设施配置，业务配置应置于宿主 config 或通过 Setting Provider 注册。

章节来源
- [docs/DBCore-Developer-Guide-06-ConfigAndStartup.md:23-227](file://docs/DBCore-Developer-Guide-06-ConfigAndStartup.md#L23-L227)

### 异常与错误分类
- DBCoreException：平台异常基类，统一捕获入口。
- InvalidConfigurationException：配置非法（缺项、格式/类型不合法、依赖定义不完整）。
- RuntimeOperationException：运行时操作失败（生命周期操作、状态不符等）。

章节来源
- [src/Support/Exceptions/DBCoreException.php:1-15](file://src/Support/Exceptions/DBCoreException.php#L1-L15)
- [src/Support/Exceptions/InvalidConfigurationException.php:1-18](file://src/Support/Exceptions/InvalidConfigurationException.php#L1-L18)
- [src/Support/Exceptions/RuntimeOperationException.php:1-21](file://src/Support/Exceptions/RuntimeOperationException.php#L1-L21)

## 依赖分析
- 运行时依赖：illuminate/* 组件，版本 ^12.0。
- 可选依赖：filament/filament（Admin 模块）、spatie/laravel-permission（Permission 模块驱动）。
- 版本兼容：PHP >= 8.2，Laravel >= 12；Admin 模块需 filament/filament；Permission 模块使用 Spatie 驱动需 spatie/laravel-permission。

```mermaid
graph TB
P["PHP >= 8.2"] --> L["Laravel ^12"]
L --> I1["illuminate/auth ^12"]
L --> I2["illuminate/database ^12"]
L --> I3["illuminate/filesystem ^12"]
L --> I4["illuminate/support ^12"]
M1["Admin 模块"] --> F["filament/filament"]
M2["Permission 模块(Spatie)"] --> S["spatie/laravel-permission"]
```

图表来源
- [composer.json:30-52](file://composer.json#L30-L52)

章节来源
- [composer.json:30-52](file://composer.json#L30-L52)

## 性能注意事项
- 启动链路：register() 不触发外部依赖，避免阻塞；boot() 条件加载资源，减少不必要的 I/O。
- 模块开关：禁用未使用模块可减少资源加载与绑定数量。
- 缓存策略：Setting 模块预留缓存键与 TTL，未来可结合内存与 Laravel Cache 实现双层缓存（当前数据库仓储暂无缓存层）。

章节来源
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

排查顺序建议
1. composer show dbcore/dbcore 可输出
2. php artisan package:discover 含 DBCore
3. config('dbcore.enabled') 为 true
4. app()->getLoadedProviders() 含 DBCoreServiceProvider
5. 迁移失败时检查 migrate:status 与数据库连接
6. 模块报错时检查 spatie、filament 等可选依赖
7. 查看 storage/logs/laravel.log

章节来源
- [docs/DBCore-Developer-Guide-05-Installation.md:142-163](file://docs/DBCore-Developer-Guide-05-Installation.md#L142-L163)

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

章节来源
- [docs/DBCore-Developer-Guide-06-ConfigAndStartup.md:189-227](file://docs/DBCore-Developer-Guide-06-ConfigAndStartup.md#L189-L227)
- [docs/DBCore-Developer-Guide-21-FAQ.md:183-275](file://docs/DBCore-Developer-Guide-21-FAQ.md#L183-L275)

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

调试技巧
- 使用冒烟测试验证启动链路：Contract 可解析、Manager 单例有效、依赖解析无异常。
- 使用配置测试验证关键键存在与默认值正确。
- 查看日志：storage/logs/laravel.log 获取异常堆栈与上下文。

章节来源
- [tests/Feature/Bootstrap/SmokeTest.php:17-206](file://tests/Feature/Bootstrap/SmokeTest.php#L17-L206)
- [tests/Feature/Bootstrap/ConfigTest.php:10-153](file://tests/Feature/Bootstrap/ConfigTest.php#L10-L153)
- [src/Support/Exceptions/InvalidConfigurationException.php:1-18](file://src/Support/Exceptions/InvalidConfigurationException.php#L1-L18)
- [src/Support/Exceptions/RuntimeOperationException.php:1-21](file://src/Support/Exceptions/RuntimeOperationException.php#L1-L21)

### 四、性能问题与优化
- 启动阶段避免 I/O：register() 不连接数据库、不读写缓存、不访问文件系统。
- 模块化加载：禁用未使用模块，减少迁移与资源加载。
- 缓存策略：利用 Setting 模块的 cache_enabled/cache_key/cache_ttl 预留配置，结合未来内存+缓存实现降低查询开销。

章节来源
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [config/dbcore.php:94-100](file://config/dbcore.php#L94-L100)

### 五、版本兼容性与依赖冲突
- PHP/Laravel 版本：确保 PHP >= 8.2，Laravel >= 12。
- 可选依赖：Admin 模块需 filament/filament；Permission 模块使用 Spatie 驱动需 spatie/laravel-permission。
- 冲突处理：按模块开关禁用冲突模块；或通过环境变量覆盖驱动与路径。

章节来源
- [composer.json:30-52](file://composer.json#L30-L52)
- [docs/DBCore-Developer-Guide-05-Installation.md:13-16](file://docs/DBCore-Developer-Guide-05-Installation.md#L13-L16)

### 六、常见误解与规避策略
- 误解：将业务配置放入 DBCore。
  - 规避：业务配置置于宿主 config 或通过 Setting Provider 注册。
- 误解：直接修改 vendor 内文件。
  - 规避：通过配置覆盖或 Contract 绑定扩展。
- 误解：在 DBCore 中读取宿主配置。
  - 规避：严格遵守“宿主 → DBCore”的依赖方向。

章节来源
- [docs/DBCore-Developer-Guide-21-FAQ.md:183-275](file://docs/DBCore-Developer-Guide-21-FAQ.md#L183-L275)

### 七、社区支持与问题反馈
- 文档与索引：参阅开发者指南与 FAQ，获取最新安装、配置与使用说明。
- 排查流程：按“安装问题 → 配置问题 → 启动问题 → 运行时异常 → 性能问题”顺序排查。
- 反馈渠道：结合文档中的章节导航与目录，定位问题所属模块，按需提交反馈。

章节来源
- [docs/README.md:68-117](file://docs/README.md#L68-L117)

## 结论
通过规范的安装流程、清晰的配置层级与严格的启动边界，DBCore 能够在宿主系统中稳定运行。遇到问题时，建议优先检查 Provider 注册、配置合并与模块开关，其次关注可选依赖与环境变量，最后结合日志与测试用例定位异常。遵循本文提供的排障步骤与最佳实践，可显著提升问题解决效率。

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
```

图表来源
- [src/DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [src/DBCoreServiceProvider.php:302-328](file://src/DBCoreServiceProvider.php#L302-L328)
- [src/DBCoreServiceProvider.php:345-361](file://src/DBCoreServiceProvider.php#L345-L361)
- [src/DBCoreServiceProvider.php:370-389](file://src/DBCoreServiceProvider.php#L370-L389)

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
```

图表来源
- [src/DBCoreServiceProvider.php:119-125](file://src/DBCoreServiceProvider.php#L119-L125)
- [docs/DBCore-Developer-Guide-06-ConfigAndStartup.md:50-75](file://docs/DBCore-Developer-Guide-06-ConfigAndStartup.md#L50-L75)