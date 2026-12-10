# DBCore for Laravel + Filament

DBCore 是 DB 系列产品的共享核心基础设施层，服务于以下产品：

- DBShop（单商户商城）
- DBMall（多商户平台）
- DBErp（ERP系统）

统一技术路线：

- Laravel
- Filament
- Plugin System

---

## 项目定位

DBCore 只承载共享基础设施能力，作为三个产品的统一底层核心，不承载具体业务域逻辑。

---

## Core Modules

当前已确定核心模块：

- Support
- Admin
- Auth
- Permission
- Plugin
- Setting
- Filesystem
- Audit
- Notification

---

## Scope Boundary

DBCore 不承载以下业务域逻辑：

- 商品
- 订单
- 库存
- 财务
- 结算
- 商户
- ERP业务流程

Payment 不纳入 DBCore 核心。  
API 当前收缩为后续可扩展的 API Foundation。

---

## Development Principles

- 按 Laravel Package 风格开发
- Filament 只用于后台基础设施
- 插件具备完整生命周期
- 核心模块优先接口化、契约化、可扩展化设计
- 默认提供中文类注释、方法注释、必要中文行内注释

---

## Module Architecture

### Support
提供通用基础工具、辅助类、公共抽象、常量、枚举、上下文能力。

### Admin
提供后台基础设施集成能力，承载 Filament 面板级基础支持。

### Auth
提供认证基础能力，包括用户身份识别、登录上下文、认证扩展接口。

### Permission
提供权限与访问控制基础能力，包括 RBAC 能力与授权扩展接口。

### Plugin
提供插件发现、安装、启用、禁用、卸载、注册、生命周期事件等能力。

### Setting
提供系统配置、分组配置、动态配置读取与写入能力。

### Filesystem
提供统一文件系统抽象、磁盘配置接入、文件元数据基础支撑。

### Audit
提供审计日志、操作追踪、模型行为记录等基础能力。

### Notification
提供系统通知基础设施，支持站内通知、事件通知、可扩展消息通道。

---

## Future Evolution

后续可扩展能力包括但不限于：

- API Foundation
- 多租户支撑能力
- 后台扩展组件
- 插件市场接入标准
- 升级机制基础能力

---

## Implementation Strategy

### 自研核心模块
- Support
- Setting
- Plugin

### 自有抽象层 + 外部底层适配模块
- Filesystem -> Laravel Storage
- Audit -> Database / Queue / Log Channel
- Notification -> Laravel Notification / Custom Channels
- Auth -> Laravel Auth
- Permission -> Laravel Authorization + Spatie Permission
- Admin -> Filament

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
