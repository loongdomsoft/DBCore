# 第 3 章：整体架构与分层关系

---

## 3.1 DBCore 在整体系统架构中的位置

```
┌───────────────────────────────────────────────────────────────────────────────┐
│  业务层（宿主系统）                                                              │
│  DBShop / DBMall / DBErp                                                      │
│  商品、订单、库存、财务、结算、商户等业务逻辑；业务后台页面（商品管理、订单管理等）         │
└───────────────────────────────────────────────────────────────────────────────┘
                                    │ 依赖
                                    ▼
┌─────────────────────────────────────────────────────────────────────────┐
│  核心层（DBCore）                                                         │
│  Support / Admin / Auth / Permission / Plugin / Setting /               │
│  Filesystem / Audit / Notification                                      │
└─────────────────────────────────────────────────────────────────────────┘
                                    │ 依赖
                                    ▼
┌─────────────────────────────────────────────────────────────────────────┐
│  框架层（Laravel / Filament / Spatie）                                    │
└─────────────────────────────────────────────────────────────────────────┘
```

依赖方向：业务层 → 核心层 → 框架层。核心层不依赖业务层。

---

## 3.2 DBCore 与宿主系统的分层关系


| 层级  | 组成                      | 职责             | 依赖方向         |
| --- | ----------------------- | -------------- | ------------ |
| 业务层 | DBShop、DBMall、DBErp     | 业务逻辑、业务后台、业务模型 | 依赖核心层        |
| 核心层 | DBCore 及其 9 个模块         | 基础设施能力         | 依赖框架层，不依赖业务层 |
| 框架层 | Laravel、Filament、Spatie | 框架与第三方能力       | 无对业务层、核心层的依赖 |


**分层约定**：

- 业务层通过 Manager、Contract、Event 等公开接口调用核心层
- 核心层不 import 业务层的任何类，不读取业务层专属配置
- 核心层可被多个宿主依赖，同一 DBCore 实例服务于单一宿主应用

---

## 3.3 核心层与宿主层职责划分

### 3.3.1 核心层（DBCore）


| 职责     | 说明                         |
| ------ | -------------------------- |
| 后台基础设施 | Panel 注册、导航容器、页面壳层、插件后台接入点 |
| 认证     | 管理员登录、身份解析、会话管理            |
| 权限     | 角色、权限点、RBAC、插件权限注册         |
| 插件体系   | 发现、安装、启用、禁用、卸载、扩展点         |
| 配置     | 配置定义、读写、分组、作用域、缓存          |
| 文件     | 磁盘抽象、上传、存储、URL 解析          |
| 审计     | 操作日志、行为记录、上下文追踪            |
| 通知     | 站内通知、多通道、模板扩展              |
| 公共支撑   | DTO、异常、上下文、枚举、Trait        |


### 3.3.2 业务层（宿主）


| 职责   | 说明                                      |
| ---- | --------------------------------------- |
| 业务模型 | Order、Product、Merchant、Warehouse、Bill 等 |
| 业务规则 | 订单状态机、库存扣减、结算分账、支付回调等                   |
| 业务后台 | 商品管理、订单管理、商户管理、财务报表等 Filament 页面        |
| 业务路由 | 业务相关 API、Web 路由                         |
| 业务配置 | 业务专属配置（通过 Setting Provider 注册）          |


### 3.3.3 协作示意


| 核心层能力             | 业务层使用方式        |
| ----------------- | -------------- |
| AuthManager       | 业务后台页面使用认证结果   |
| PermissionManager | 订单审核等业务中检查权限   |
| SettingManager    | 注册业务配置项，读写业务配置 |
| FilesystemManager | 商品图片、订单附件等业务文件 |
| AuditManager      | 退款审核等业务中记录审计   |
| PluginManager     | 管理业务相关插件的启用/禁用 |
| AdminManager      | 注册商品、订单等业务菜单项  |


---

## 3.4 模块化组织方式

### 3.4.1 DBCore 内部模块依赖层级

```
                        宿主系统
                           │
    ┌─────────────────────┼─────────────────────┐
    │                     │                     │
    ▼                     ▼                     ▼
  Admin              Audit / Notification   Filesystem
    │                     │                     │
    └─────────────────────┼─────────────────────┘
                          │
                    Plugin / Setting
                          │
                      Support
```


| 层级  | 模块                            | 依赖                                                   |
| --- | ----------------------------- | ---------------------------------------------------- |
| L0  | Support                       | 无                                                    |
| L1  | Plugin、Setting                | Support                                              |
| L2  | Audit、Notification、Filesystem | Support                                              |
| L3  | Admin                         | Support，可选协作 Plugin / Setting / Audit / Notification |
| L4  | 宿主系统                          | 所有 DBCore 模块                                         |


L2 模块互不依赖。Admin 通过 Provider 接口与 L1/L2 协作，不直接 import 实现类。

### 3.4.2 模块边界约束


| 约束               | 说明                                                               |
| ---------------- | ---------------------------------------------------------------- |
| Plugin ↔ Setting | Plugin 不直接调用 Setting；Setting 不感知 Plugin 生命周期；插件配置由插件 Provider 注册 |
| Support          | 不依赖任何上层模块                                                        |
| Manager          | 不跨模块持有引用，只注入本模块所需的 Registry、Repository、Contract                  |
| 事件               | 只做通知，不做跨模块控制；监听方不反向修改 Plugin 状态                                  |


---

## 3.5 Service Provider 在架构中的作用

### 3.5.1 DBCoreServiceProvider 职责


| 阶段         | 方法                       | 职责                                                                             |
| ---------- | ------------------------ | ------------------------------------------------------------------------------ |
| register() | registerConfig()         | 合并包默认配置，宿主发布后覆盖                                                                |
| register() | registerCoreBindings()   | 注册 Setting、Plugin、Filesystem、Auth、Permission、Admin 等 Contract → Implementation |
| register() | registerModuleBindings() | 注册 Audit、Notification 等模块绑定                                                    |
| boot()     | bootPublishing()         | 声明可发布资产（config、migrations、views、lang）                                          |
| boot()     | bootMigrations()         | 按 config('dbcore.modules.*') 加载 Migration                                      |
| boot()     | bootModules()            | 加载视图、语言包、路由；按模块开关注入 Audit Logger、预热 NotificationManager                        |


### 3.5.2 register 与 boot 边界

- **register()**：仅做 IoC 绑定与配置合并，不触发数据库、缓存、文件系统
- **boot()**：所有 Provider 的 register() 完成后执行，可加载路由、视图、Migration

### 3.5.3 宿主协作

宿主在 `config/app.php` 注册 `DBCoreServiceProvider`。宿主可在自身 ServiceProvider 的 register() 中重新绑定 DBCore 的 Contract（如 `AuditLoggerInterface`、`PermissionDriverInterface`）以替换默认实现。

---

## 3.6 配置、注册、启动关系

```
config/dbcore.php（宿主可发布并覆盖）
        │
        ▼
registerConfig() → config('dbcore.*') 可用
        │
        ├── config('dbcore.enabled')  → false 时跳过所有绑定与 boot
        ├── config('dbcore.modules.*')→ 控制 Migration、路由、Logger 是否加载
        └── config('dbcore.setting') 等 → 各模块运行时配置
        │
        ▼
registerCoreBindings() / registerModuleBindings()
        │
        ▼
bootPublishing() / bootMigrations() / bootModules()
        │ 按 config('dbcore.modules.*') 条件加载
        ▼
应用就绪
```

---

## 3.7 依赖方向

### 3.7.1 允许的依赖方向

```
宿主系统  ──依赖──►  DBCore  ──依赖──►  Laravel / Filament / Spatie
```


| 规则   | 说明                                            |
| ---- | --------------------------------------------- |
| 单向依赖 | 依赖只能自上而下                                      |
| 接口依赖 | 宿主依赖 DBCore 的 Contract，不依赖具体实现类               |
| 配置覆盖 | 宿主通过配置覆盖 DBCore 行为，不修改 DBCore 源码              |
| 扩展点  | 宿主通过 Contract 绑定、Event 监听、Plugin 注册扩展，不侵入内部实现 |


### 3.7.2 禁止反向依赖的原因


| 原因     | 后果                       |
| ------ | ------------------------ |
| 循环依赖   | 无法确定加载顺序，单元测试无法隔离 DBCore |
| 产品假设泄漏 | 其他宿主被迫实现相同接口或无法使用 DBCore |
| 发布耦合   | DBCore 无法独立发布、测试和升级      |
| 测试边界   | DBCore 测试被迫依赖宿主环境        |


---

## 3.8 共享能力下沉，业务能力上浮

### 3.8.1 下沉到核心层的准入条件

满足以下**全部**条件的能力应下沉到 DBCore：

- 被至少两个 DB 产品（DBShop / DBMall / DBErp）需要
- 不依赖 Order、Product、Merchant 等业务模型
- 不包含产品专属状态机或业务流程


| 能力        | 准入依据                 |
| --------- | -------------------- |
| 认证、权限     | 所有产品需要，无业务假设         |
| 插件发现、生命周期 | 所有产品使用同一套插件体系        |
| 配置读写、分组   | 所有产品需要系统级配置          |
| 文件存储抽象    | 所有产品需要上传、存储、URL 解析   |
| 审计记录      | 所有产品需要操作审计           |
| 通知通道      | 所有产品需要站内通知等基础通道      |
| 后台面板、导航   | 所有产品需要 Filament 后台壳层 |


### 3.8.2 保留在宿主层的排除条件

满足以下**任一**条件的能力应保留在宿主层：

- 依赖业务模型（Order、Product、Merchant 等）
- 包含产品专属状态机或业务流程
- 仅被单一产品使用且与产品业务强绑定


| 能力          | 排除依据                            |
| ----------- | ------------------------------- |
| 订单状态机、退款流程  | 依赖 Order，DBShop 与 DBMall 流程可能不同 |
| 库存扣减、锁定     | 依赖库存模型，不同产品模型不同                 |
| 结算分账、佣金计算   | 依赖结算规则，不同产品规则不同                 |
| 商品管理、订单管理页面 | 业务后台页面                          |
| 支付回调处理      | 与支付业务强绑定                        |


### 3.8.3 协作方式

核心层提供能力接口，业务层调用并传入业务上下文：

- 审计：`AuditManager::record($action, $context)`，宿主传入订单 ID、操作人等
- 文件：`FilesystemManager::store($file)`，宿主将 `FileReference` 与商品 ID 关联存入业务表

---

## 3.9 典型正确分层示例

### 示例 1：订单退款审核


| 层级  | 职责             | 实现位置                           |
| --- | -------------- | ------------------------------ |
| 核心层 | 审计写入、权限检查      | AuditManager、PermissionManager |
| 业务层 | 退款逻辑、状态更新、调用审计 | RefundManager 或 OrderService   |


```
宿主 RefundManager::approve($orderId)
  ├── 业务逻辑：校验订单状态、更新订单、扣减库存等
  ├── PermissionManager::can() 检查权限
  └── AuditManager::record() 记录操作
```

### 示例 2：商品图片上传


| 层级  | 职责           | 实现位置                         |
| --- | ------------ | ---------------------------- |
| 核心层 | 文件存储、URL 解析  | FilesystemManager            |
| 业务层 | 商品与文件关联、业务校验 | ProductService 或 Filament 表单 |


```
宿主 ProductForm::save()
  ├── 业务逻辑：校验商品数据、保存商品模型
  ├── FilesystemManager::store() 存储图片
  └── 将 FileReference 的 identifier 存入商品表 image_id
```

### 示例 3：后台导航注册


| 层级  | 职责              | 实现位置                                     |
| --- | --------------- | ---------------------------------------- |
| 核心层 | 导航注册容器、Panel 壳层 | AdminManager、NavigationRegistry          |
| 业务层 | 注册业务菜单项         | 宿主 ServiceProvider 或 AdminModuleProvider |


```
宿主 ProductAdminProvider::registerNavigation()
  └── AdminManager::registerNavigationItem() 注册「商品管理」菜单
```

---

## 3.10 典型错误分层示例

### 示例 1：在 DBCore 中实现退款审核


| 错误                                 | 正确做法                           |
| ---------------------------------- | ------------------------------ |
| DBCore 中实现 `RefundApprovalService` | 退款逻辑在宿主实现，审核通过时调用 AuditManager |
| DBCore 的 Filament 页面嵌入「退款审核」表单     | 业务后台页面在宿主实现                    |


### 示例 2：在 DBCore 中定义 Order 模型


| 错误                               | 正确做法                          |
| -------------------------------- | ----------------------------- |
| DBCore 中定义 `DBCore\Models\Order` | Order 在宿主定义                   |
| DBCore Migration 创建 orders 表     | 业务表在宿主定义，DBCore 仅使用 core_ 前缀表 |


### 示例 3：DBCore 依赖宿主配置


| 错误                                     | 正确做法                            |
| -------------------------------------- | ------------------------------- |
| DBCore 读取 `config('dbshop.order.xxx')` | DBCore 只读取 `config('dbcore.*')` |
| AuditManager 依赖宿主的 Order 模型做关联         | 业务关联 ID 由宿主调用时传入，DBCore 不解析业务模型 |


### 示例 4：宿主直接 new DBCore 内部类


| 错误                                                | 正确做法                                    |
| ------------------------------------------------- | --------------------------------------- |
| `new \DBCore\Audit\Loggers\DatabaseAuditLogger()` | 注入 AuditManagerInterface 或 AuditManager |
| 调用 DBCore 内部类的非公开方法                               | 仅通过 Contract 的公开方法调用                    |


---

## 3.11 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法


| 场景             | 做法                                                 |
| -------------- | -------------------------------------------------- |
| 宿主使用 DBCore    | 注入 Manager 或 Contract，通过公开方法调用                     |
| 宿主扩展 DBCore    | 使用 Contract 绑定、Event 监听、Plugin 注册、Setting Provider |
| 宿主覆盖 DBCore 行为 | 发布 config/dbcore.php 并修改；或重新绑定 Contract            |
| 业务需要审计         | 业务代码调用 AuditManager，传入 action、context              |
| 业务需要文件存储       | 业务代码调用 FilesystemManager，业务与文件关联由宿主维护              |
| 判断能力归属         | 按 3.8.1 准入条件与 3.8.2 排除条件判断                         |


### 不推荐做法


| 场景          | 做法                    | 原因                        |
| ----------- | --------------------- | ------------------------- |
| 宿主使用 DBCore | 直接 new 或 import 内部实现类 | 内部实现可能变更，不保证兼容            |
| 宿主扩展 DBCore | 继承 DBCore 内部类并重写方法    | 应使用 Contract 绑定           |
| 判断能力归属      | 仅以「多个产品都用得到」为依据       | 需同时满足 3.8.1 准入条件          |
| DBCore 模块协作 | Manager 跨模块直接持有引用     | 应通过 Provider 接口或 Event 解耦 |


### 禁止做法


| 做法                                       | 说明                           |
| ---------------------------------------- | ---------------------------- |
| DBCore 依赖宿主的类或配置                         | 依赖方向只能为：宿主 → DBCore          |
| DBCore 中定义 Order、Product、Merchant 等业务模型  | 业务模型属于宿主                     |
| DBCore 中实现订单状态机、库存扣减、结算分账                | 业务规则属于宿主                     |
| DBCore Migration 创建 orders、products 等业务表 | 业务表属于宿主，DBCore 仅使用 core_ 前缀表 |
| 宿主直接修改 DBCore 源码                         | 应通过配置覆盖或 Contract 绑定扩展       |
| 插件侵入 DBCore 内部实现                         | 插件只能通过 DBCore 定义的扩展点扩展       |

