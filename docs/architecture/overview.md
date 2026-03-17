# DBCore Architecture Overview

## 项目定位

DBCore 是 DB 系列产品的共享核心基础设施层，服务于以下产品：

- DBShop（单商户商城）
- DBMall（多商户平台）
- DBErp（ERP系统）

统一技术路线：

- Laravel
- Filament
- Plugin System

DBCore 的核心职责是为多个产品提供统一、稳定、可扩展的基础设施能力，而不是承载具体业务系统逻辑。

---

## 架构边界

DBCore 只承载共享基础设施能力，不承载以下业务域逻辑：

- 商品
- 订单
- 库存
- 财务
- 结算
- 商户
- ERP业务流程

同时：

- Payment 不纳入 DBCore 核心
- API 当前只保留为后续可扩展的 API Foundation
- Filament 只用于后台基础设施，不用于具体业务后台

---

## 核心模块

当前已确定的 DBCore 核心模块如下：

- Support
- Admin
- Auth
- Permission
- Plugin
- Setting
- Filesystem
- Audit
- Notification

这些模块共同构成 DBShop、DBMall、DBErp 的共享核心基础设施层。

---

## 架构原则

### 1. Package First
DBCore 必须按 Laravel package 风格开发，作为独立可复用核心包存在。

### 2. 模块化
每个模块边界清晰，避免跨模块职责混乱，避免将业务逻辑写入基础设施层。

### 3. 接口优先
优先通过 Contracts / Interfaces 定义能力边界，降低模块耦合度，提高可替换性。

### 4. 可扩展性优先
所有核心模块都应考虑未来扩展能力，尤其是插件系统、权限系统、后台系统、通知系统。

### 5. 中文工程规范
PHP 文件默认带中文类注释、方法注释、必要中文行内注释，以适应当前团队开发习惯。

### 6. Filament 作为基础设施表现层
Filament 仅用于后台基础设施接入，不承载商品、订单、商户、ERP 等业务后台页面。

---

## 模块实现策略

DBCore 不是业务系统，而是 DBShop / DBMall / DBErp 的共享核心基础设施层。  
因此模块实现应分为两类：

### 一类：自研核心
这些模块是 DBCore 的长期核心资产，应由 DBCore 自主设计与实现。

### 一类：自有抽象层 + 外部底层适配
这些模块不建议从零重造底层，而应由 DBCore 定义统一标准层，再适配 Laravel / Filament / Spatie 等成熟底层能力。

### 模块实现策略总表

| 模块 | 模块定位 | 实现策略 | 底层依赖方向 | 备注 |
|---|---|---|---|---|
| Support | 通用基础支撑层 | 自研核心 | 无 | DBCore 最底层公共能力 |
| Setting | 系统配置基础设施 | 自研核心 | Laravel DB / Cache 可辅助 | 建议自己掌控 |
| Plugin | 插件体系基础设施 | 自研核心 | Laravel Container / Filesystem 可辅助 | DBCore 核心竞争力之一 |
| Filesystem | 文件系统抽象层 | 自有抽象层 + 适配 | Laravel Storage | 不重造存储底层 |
| Audit | 审计基础设施 | 自有抽象层 + 部分自研 | DB / Queue / Log Channel | 记录模型可自研，通道可适配 |
| Notification | 通知基础设施 | 自有抽象层 + 适配 | Laravel Notification / 自定义通道 | 统一消息标准层 |
| Auth | 认证基础设施 | 自有抽象层 + 适配 | Laravel Auth | 不自研完整认证底座 |
| Permission | 权限基础设施 | 自有抽象层 + 适配 | Laravel Authorization + Spatie Permission | 推荐方案 |
| Admin | 后台基础设施集成层 | 自有抽象层 + 适配 | Filament | 不承载业务后台 |

---

## 各模块实施说明

### Support
Support 是 DBCore 的最底层公共支撑模块，用于承载公共值对象、模块元数据、上下文对象、Trait、Enum 及通用抽象能力。  
该模块属于 DBCore 的核心基础，不依赖第三方业务能力，必须由 DBCore 自主实现并长期掌控。

### Setting
Setting 模块负责统一配置读取、写入、配置分组、动态配置等基础能力。  
虽然底层可借助 Laravel 的 DB / Cache / Config 能力，但模块本身应由 DBCore 自主掌控，以便未来支撑插件配置注册、后台设置中心和配置缓存机制。

### Plugin
Plugin 模块是 DBCore 最重要的核心竞争力之一。  
其职责包括插件发现、注册、生命周期管理、启用、禁用、卸载等。  
Laravel 可辅助容器注册、文件扫描、配置加载，但插件规范、插件生命周期和插件接入机制必须由 DBCore 定义和实现。

### Filesystem
Filesystem 模块负责统一文件系统抽象和多磁盘/多驱动接入。  
不建议自行重造底层存储能力，应由 DBCore 定义统一抽象层，再适配 Laravel Storage / Flysystem。

### Audit
Audit 模块负责操作审计、行为记录、上下文日志追踪能力。  
建议由 DBCore 自主定义记录对象、上下文对象和日志接口；底层写入通道则可适配数据库、队列、日志服务或其他外部通道。

### Notification
Notification 模块负责统一系统通知、站内通知以及未来多通道通知能力。  
建议由 DBCore 定义统一消息对象、通知状态和通道标准，再适配 Laravel Notification 或自定义通道体系。

### Auth
Auth 模块负责统一认证基础能力与身份识别基础设施。  
不建议自研完整认证底座，应由 DBCore 定义标准层，再适配 Laravel Auth Guard / Provider 体系。

### Permission
Permission 模块负责统一权限与访问控制基础设施。  
推荐方案为：

- Laravel Authorization 作为授权入口
- Spatie Permission 作为 RBAC 底层能力
- DBCore 作为统一抽象与标准层

DBCore 应重点负责权限命名规范、插件权限注册机制、统一权限上下文与外部适配层，而不是从零重造完整权限底座。

### Admin
Admin 模块作为后台基础设施集成层存在。  
其职责是承载后台面板基础注册、导航扩展、插件后台接入能力，而不是实现业务后台。  
未来应由 DBCore 定义后台标准层，再适配 Filament Panel / Navigation / Resource / Page / Widget 等能力。

---

## 模块分组建议

### 绝对自研核心组
以下模块是 DBCore 的长期内核：

- Support
- Setting
- Plugin

### 自研标准层 + 外部适配组
以下模块应由 DBCore 定义统一抽象层，再适配成熟底层能力：

- Filesystem
- Audit
- Notification
- Auth
- Permission
- Admin

### 后续可演进基础能力
以下能力当前未正式纳入核心模块，但未来可能进入 DBCore 基础设施层：

- API Foundation
- Upgrade Foundation
- Tenant Foundation

---

## 第一阶段完成状态

当前 DBCore 第一阶段已完成以下工作：

1. 已明确 DBCore for Laravel + Filament 的定位与边界
2. 已确定 9 个核心模块
3. 已完成核心目录结构与模块骨架搭建
4. 已完成第一轮结构统一与轻量清理
5. 已统一模块入口以 `*Manager.php` 为主
6. 当前各模块中的 `*Service.php` 仅保留为过渡占位，均应视为后续可删除对象

---

## 第二阶段方向

第二阶段不再继续横向铺设骨架类，而是转向“让骨架活起来”。

优先方向如下：

1. 整理 `DBCoreServiceProvider`
2. 整理 `config/dbcore.php`
3. 跑通 `tests/TestCase.php` 与 package 基础测试基线
4. 优先让 `Setting / Plugin / Filesystem` 具备最小可运行能力
5. 为 `Auth / Permission / Admin` 制定底层适配方案

其中：

- Permission 采用 Laravel Authorization + Spatie Permission + DBCore 适配层方案
- Admin 采用 DBCore 抽象层 + Filament 适配方案
- Filesystem 采用 DBCore 抽象层 + Laravel Storage 适配方案

---

## 当前开发提醒

在后续开发中，应持续坚持以下原则：

- 不在 DBCore 中引入业务域逻辑
- 不在 DBCore 中承载业务后台页面
- 不重造 Laravel / Filament / Spatie 已成熟的底层能力
- 自研 DBCore 的标准层、抽象层和核心竞争力模块
- 控制 Manager 类膨胀
- 保持 Context / DTO / Manifest / Record 等对象尽量不可变
- 保持目录结构、命名空间、注释规范统一