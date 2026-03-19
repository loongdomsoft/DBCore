# 第 4 章：核心模块总览

---

## 4.1 核心模块概览

| 分组 | 模块 | 实现策略 |
|------|------|----------|
| 自研核心组 | Support、Setting、Plugin | DBCore 自主设计与实现 |
| 抽象层 + 适配组 | Admin、Auth、Permission、Filesystem、Audit、Notification | DBCore 定义抽象层，适配 Laravel / Filament / Spatie |

依赖层级：Support（L0）→ Plugin / Setting（L1）→ Audit / Notification / Filesystem（L2）→ Admin（L3）→ 宿主（L4）。L2 模块互不依赖。

---

## 4.2 各模块定位说明

### 4.2.1 Support

| 维度 | 说明 |
|------|------|
| 职责 | DTO、异常基类、上下文对象、Trait、Enum、操作结果封装、生命周期契约。其他模块依赖 Support，Support 不依赖上层模块。 |
| 适用范围 | 各模块需要统一操作结果格式、异常体系、上下文传递、状态/标识契约时使用 Support 提供的基础类型。 |
| 不适用范围 | 业务逻辑、业务模型、产品专属工具函数。Support 不依赖 Order、Product 等业务模型。 |
| 典型场景 | PluginManager 返回 `OperationResult`；各模块异常继承 `DBCoreException`；`PluginLifecycleInterface` 继承 `LifecycleInterface`；各模块向 SupportManager 注册清单。 |

### 4.2.2 Plugin

| 维度 | 说明 |
|------|------|
| 职责 | 插件发现、安装、启用、禁用、卸载；导航、权限、路由、配置、迁移等扩展注入机制。插件通过 Manifest 声明，通过 Provider 注册扩展。 |
| 适用范围 | 以插件形式扩展系统能力、且插件可在多宿主复用的场景。插件通过 DBCore 扩展点注入，不侵入内部实现。 |
| 不适用范围 | 订单处理、库存扣减等业务逻辑。Plugin 负责生命周期和扩展机制，插件内业务逻辑由插件自身承载，属于宿主或业务模块。 |
| 典型场景 | 宿主扫描 plugins 目录；后台启用/禁用插件；插件通过 Setting Provider 注册配置；插件通过 NavigationProvider 注册菜单；监听 PluginEnabled / PluginDisabled 做审计或缓存清理。 |

### 4.2.3 Setting

| 维度 | 说明 |
|------|------|
| 职责 | 配置定义、读写、分组、作用域隔离、类型转换、缓存。通过 SettingDefinitionProvider 聚合定义，通过 scope 实现 system / app / plugin 隔离。 |
| 适用范围 | 系统级、应用级、插件级配置的存储与读取。配置项由 Provider 注册，读写按 scope 隔离。 |
| 不适用范围 | 订单、商品等业务数据。Setting 存储配置键值，不存储业务实体。业务表由宿主维护。 |
| 典型场景 | 宿主通过 Provider 注册「站点名称」「客服邮箱」；插件注册插件专属配置；后台设置页通过 SettingManager 读写；配置按 scope 隔离。 |

### 4.2.4 Audit

| 维度 | 说明 |
|------|------|
| 职责 | 操作审计的写入、存储、查询。记录操作类型、操作人、上下文、时间，支持多驱动（database、log）。 |
| 适用范围 | 记录「谁在何时做了什么」的可追踪日志。宿主在业务操作（退款审核、权限变更）完成后调用 AuditManager 写入。 |
| 不适用范围 | 订单状态变更、库存变动等业务领域事件流水。Audit 记录操作审计，不记录业务事件。业务日志由宿主实现。 |
| 典型场景 | 宿主在退款审核通过后调用 AuditManager 记录；监听 PluginEnabled 写入「插件 Y 被启用」；后台审计查询页展示记录。 |

### 4.2.5 Notification

| 维度 | 说明 |
|------|------|
| 职责 | 通知通道抽象、消息分发、站内通知存储。支持多通道（database、mail、broadcast），宿主和插件可注册自定义通道。 |
| 适用范围 | 向用户发送站内通知、邮件、广播等。通知内容由调用方构造，Notification 负责分发。 |
| 不适用范围 | 「订单已发货」等业务消息的文案、跳转链接、模板定义。Notification 提供分发能力，业务消息语义由宿主或插件实现。 |
| 典型场景 | 宿主在订单发货后调用 NotificationManager 发送站内通知；插件注册 Webhook 通道；后台系统消息通过 database 通道写入。 |

### 4.2.6 Filesystem

| 维度 | 说明 |
|------|------|
| 职责 | 文件存储抽象、磁盘注册、上传、URL 解析。基于 Laravel Storage 适配，提供 FileReference 等统一结构。文件与业务关联由调用方维护。 |
| 适用范围 | 上传、存储、获取文件 URL。调用方传入文件，FilesystemManager 存储并返回标识，调用方将标识与业务实体关联存入业务表。 |
| 不适用范围 | 商品图片与商品的绑定规则等业务关联逻辑。Filesystem 只负责物理存储与访问，不解析业务模型。 |
| 典型场景 | 宿主在商品编辑表单上传图片，将 FileReference 的 identifier 存入商品表 image_id；订单附件与订单 ID 关联；插件上传资源并获取 URL。 |

### 4.2.7 Admin

| 维度 | 说明 |
|------|------|
| 职责 | Filament Panel 注册、导航容器、页面壳层、Widget 注入点。Admin 提供后台壳层，不实现业务页面。宿主和插件通过 NavigationProvider、AdminPageProvider 注册菜单和页面。 |
| 适用范围 | 统一后台入口、导航结构、认证与权限校验。Admin 提供 Panel 和导航容器，业务页面由宿主注册。 |
| 不适用范围 | 商品管理、订单管理、商户管理等业务后台页面的实现。业务页面由宿主实现并注册到 Admin 导航下。 |
| 典型场景 | 宿主注册 Panel；宿主通过 NavigationProvider 注册「商品管理」「订单管理」菜单；插件注册插件配置页；Admin 提供设置页、插件管理页。 |

### 4.2.8 Auth

| 维度 | 说明 |
|------|------|
| 职责 | 管理员认证的登录、登出、身份解析、当前用户获取。基于 Laravel Auth 适配，定义 CurrentIdentity 供 Permission、Audit 使用。 |
| 适用范围 | 后台管理员登录、会话管理、身份识别。Auth 面向后台管理员，不区分具体业务身份。 |
| 不适用范围 | 前台用户、会员、商户认证。Auth 仅服务后台管理员，上述认证由宿主实现。 |
| 典型场景 | 管理员通过 AuthManager 登录；PermissionManager 通过 IdentityResolver 获取当前身份做权限检查；AuditManager 记录操作人；业务后台页面依赖「已认证管理员」前提。 |

### 4.2.9 Permission

| 维度 | 说明 |
|------|------|
| 职责 | 角色、权限点、RBAC、权限检查、超级管理员、插件权限注册。基于 Laravel Authorization + Spatie Permission 适配。 |
| 适用范围 | 控制「谁可以执行什么操作」。权限点由宿主和插件注册，检查通过 PermissionManager 或 Gate。 |
| 不适用范围 | 「只能审核自己创建的订单」等业务级规则。Permission 提供权限点与角色绑定、检查，不实现数据归属、状态约束等业务规则。业务规则由宿主在 Policy 或业务逻辑中实现。 |
| 典型场景 | 宿主注册「core.order.view」「core.order.approve」；角色与权限绑定；Filament 通过 Gate 控制菜单和按钮；插件注册插件专属权限；超级管理员绕过检查。 |

---

## 4.3 模块协作关系

```
                        宿主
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

| 协作关系 | 说明 |
|----------|------|
| Support → 各模块 | Support 被所有模块依赖，不依赖上层模块 |
| Plugin ↔ Setting | 互不直接依赖；插件配置通过 Setting scope 隔离，由插件 Provider 注册 |
| Auth → Permission / Audit | Permission、Audit 通过 IdentityResolver 获取当前用户 |
| Admin → 各模块 | Admin 通过 Provider 接口与 Plugin、Setting、Audit、Notification 协作，不直接 import 实现类 |
| 宿主 → 各模块 | 宿主通过 Manager、Contract、Event 调用 |

---

## 4.4 模块职责边界速查表

| 模块 | 承载 | 不承载 |
|------|------|--------|
| Support | DTO、异常、上下文、枚举、Trait、操作结果、生命周期契约 | 业务逻辑、业务模型、产品专属工具 |
| Plugin | 插件发现、生命周期、扩展点机制 | 插件内部业务逻辑、业务规则 |
| Setting | 配置定义、读写、分组、作用域、缓存 | 业务数据、业务表 |
| Audit | 操作审计写入、存储、查询 | 业务日志、业务事件流水 |
| Notification | 通知通道、消息分发、站内通知存储 | 业务消息语义、消息模板定义 |
| Filesystem | 文件存储、URL 解析、磁盘抽象 | 文件与业务关联、业务文件规则 |
| Admin | Panel 注册、导航容器、页面壳层、扩展点 | 商品管理、订单管理等业务后台页面 |
| Auth | 管理员登录、身份解析、会话管理 | 前台用户、会员、商户认证 |
| Permission | 角色、权限点、RBAC、权限检查、超级管理员 | 业务级权限规则（数据归属、状态约束） |

---

## 4.5 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 使用各模块能力 | 注入 Manager 或 Contract，通过公开方法调用 |
| 业务需要审计 | 业务操作完成后调用 AuditManager，传入 action、context |
| 业务需要文件存储 | 调用 FilesystemManager 存储，将 FileReference 的 identifier 存入业务表 |
| 业务需要通知 | 调用 NotificationManager 分发，消息内容由业务层构造 |
| 注册配置 | 通过 SettingDefinitionProvider 注册，按 scope 隔离 |
| 注册后台菜单 | 通过 Admin 的 NavigationProvider 注册，业务页面由宿主实现 |
| 插件扩展 | 通过 Plugin 扩展点（Setting Provider、NavigationProvider、Permission 等）注入，不侵入 DBCore 内部 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 使用 Setting | 直接操作 Setting 的 Repository 或内部类 | 应通过 SettingManager 或 Contract |
| 使用 Audit | 在 Audit 模块中实现业务日志逻辑 | Audit 记录操作审计，业务日志由宿主实现 |
| 使用 Filesystem | 在 Filesystem 模块中维护文件与商品的关联 | 关联由宿主存入业务表 |
| 使用 Admin | 在 Admin 模块中实现商品管理页面 | Admin 提供壳层，业务页面由宿主实现 |
| 使用 Auth | 用 Auth 模块服务前台用户或商户 | Auth 仅服务后台管理员 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 在 Support 中放置业务逻辑或业务模型 | Support 不依赖业务模型 |
| 在 Plugin 模块中实现订单处理、库存扣减 | 业务逻辑由宿主或插件自身承载 |
| 在 Setting 中存储订单、商品等业务数据 | Setting 存储配置键值，不存储业务实体 |
| 在 Audit 中记录订单状态变更等业务事件 | Audit 记录操作审计，业务事件由宿主实现 |
| 在 Notification 中定义「订单已发货」等业务消息语义 | 业务消息由调用方定义 |
| 在 Filesystem 中解析业务模型或维护业务关联 | Filesystem 只负责物理存储 |
| 在 Admin 中实现商品管理、订单管理等业务页面 | 业务页面由宿主实现并注册 |
| 用 Auth 服务前台用户、会员、商户 | Auth 仅服务后台管理员 |
| 在 Permission 中实现「只能审核自己创建的订单」 | 业务级规则由宿主在 Policy 或业务逻辑中实现 |
| Plugin 直接调用 Setting 的 Manager 或 Repository | 插件配置由插件 Provider 注册，通过 scope 隔离 |
