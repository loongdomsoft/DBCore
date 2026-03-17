# DBCore

**DBCore for Laravel + Filament** — DBShop、DBMall、DBErp 三大产品的共享核心基础设施层。

---

## 项目定位

DBCore 只承载共享基础设施能力，作为三个产品的统一底层核心，不承载具体业务域逻辑。

---

## 核心模块

| 模块 | 职责 |
|---|---|
| **Support** | 通用基础工具、辅助类、公共抽象、常量、枚举、上下文能力 |
| **Admin** | 后台基础设施集成，承载 Filament 面板级基础支持 |
| **Auth** | 认证基础能力，用户身份识别、登录上下文、认证扩展接口 |
| **Permission** | 权限与访问控制（RBAC），授权扩展接口 |
| **Plugin** | 插件发现、安装、启用、禁用、卸载、注册、生命周期事件 |
| **Setting** | 系统配置、分组配置、动态配置读写 |
| **Filesystem** | 统一文件系统抽象、磁盘配置接入、文件元数据支撑 |
| **Audit** | 审计日志、操作追踪、模型行为记录 |
| **Notification** | 系统通知基础设施，站内通知、事件通知、可扩展消息通道 |

---

## 技术栈

- PHP 8.3+
- Laravel 11+
- Filament 3+

---

## 安装

```bash
composer require loongdomsoft/dbcore
```

发布配置文件：

```bash
php artisan vendor:publish --tag=dbcore-config
```

执行数据库迁移：

```bash
php artisan vendor:publish --tag=dbcore-migrations
php artisan migrate
```

---

## 开发规范

- 按 Laravel Package 风格开发
- Filament 只用于后台基础设施
- 插件具备完整生命周期
- 核心模块优先接口化、契约化、可扩展化设计
- 默认提供中文类注释、方法注释、必要中文行内注释

---

## 测试

```bash
composer install
vendor/bin/phpunit
```

---

## 许可证

Commercial / Private — LoongdomSoft
