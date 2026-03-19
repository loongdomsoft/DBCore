# DBCore for Laravel + Filament 开发者使用文档

---

## 文档说明

本套文档面向 DBCore 的开发人员与宿主系统（DBShop、DBMall、DBErp）的接入开发人员，用于建立对 DBCore 架构、模块、接入方式、开发规范的统一理解。

**DBCore 定位**：DB 系列产品的共享核心基础设施层，以 Laravel Package 形式存在，提供认证、权限、配置、审计、文件存储、通知、后台面板、插件体系等跨宿主复用的能力。DBCore 不承载商品、订单、库存、财务、结算、商户等业务域逻辑。

**文档范围**：术语与架构、接入与配置、模块使用、扩展开发、开发规范与边界约束。

---

## 新开发人员建议先读哪些章节

首次接触 DBCore 的开发人员，建议按以下顺序阅读：

| 顺序 | 章节 | 说明 |
|------|------|------|
| 1 | [核心术语说明](DBCore-Developer-Guide-01-Terminology.md) | 建立统一术语，避免沟通歧义 |
| 2 | [架构总览](DBCore-Developer-Guide-02-Architecture-Overview.md) | 建立分层、依赖、职责的整体认知 |
| 3 | [快速上手](DBCore-Developer-Guide-03-QuickStart.md) | 建立最低必要认知，完成从“知道是什么”到“知道如何开始”的过渡 |
| 4 | [安装与宿主接入](DBCore-Developer-Guide-05-Installation.md) | 掌握接入步骤与验证方式 |
| 5 | [基础使用说明](DBCore-Developer-Guide-07-Basic-Usage.md) | 掌握宿主如何调用核心能力 |

**重要**：快速上手不等于跳过架构认知。不得跳过术语与架构直接进入实现细节。

---

## 阅读路径建议

### 路径 A：首次接入（宿主系统接入 DBCore）

1. 核心术语说明
2. 架构总览
3. 快速上手
4. DBCore 简介与定位
5. 安装与宿主接入
6. 配置与启动流程
7. 基础使用说明
8. 核心模块总览
9. 按需阅读具体模块文档（Support、Plugin、Setting、Audit、Notification、Filesystem、Admin、Auth、Permission）
10. 开发规范与边界约束

### 路径 B：模块开发（在 DBCore 内开发或扩展模块）

1. 核心术语说明
2. 架构总览
3. 整体架构与分层关系
4. 核心模块总览
5. 开发规范与边界约束
6. 扩展开发指南
7. 按需阅读具体模块文档

### 路径 C：宿主业务开发（在宿主系统内开发业务功能）

1. 核心术语说明
2. 架构总览
3. 快速上手
4. 基础使用说明
5. 在宿主中的使用方式
6. 按需阅读具体模块文档
7. 开发规范与边界约束

---

## 章节导航

### 一、基础认知

| 章节 | 文件 | 说明 |
|------|------|------|
| 第 1 章：核心术语说明 | [DBCore-Developer-Guide-01-Terminology.md](DBCore-Developer-Guide-01-Terminology.md) | 宿主系统、核心层、宿主层、业务层、插件层、下沉、上浮等术语定义 |
| 第 2 章：架构总览 | [DBCore-Developer-Guide-02-Architecture-Overview.md](DBCore-Developer-Guide-02-Architecture-Overview.md) | 整体架构、分层关系、职责边界、依赖方向、能力归属原则 |
| 第 2 章：DBCore 简介与定位 | [DBCore-Developer-Guide-02-Introduction.md](DBCore-Developer-Guide-02-Introduction.md) | 定义、建设背景、职责、不承载内容、与宿主的分层关系 |
| 第 3 章：快速上手 | [DBCore-Developer-Guide-03-QuickStart.md](DBCore-Developer-Guide-03-QuickStart.md) | 首次接触 DBCore 的最低必要认知与建议路径 |
| 第 3 章：整体架构与分层关系 | [DBCore-Developer-Guide-03-Architecture.md](DBCore-Developer-Guide-03-Architecture.md) | 分层细节、模块协作、Service Provider、共享能力下沉与业务能力上浮 |

### 二、接入与配置

| 章节 | 文件 | 说明 |
|------|------|------|
| 第 4 章：核心模块总览 | [DBCore-Developer-Guide-04-Core-Modules.md](DBCore-Developer-Guide-04-Core-Modules.md) | 各模块定位、协作关系、职责边界速查表 |
| 第 5 章：安装与宿主接入 | [DBCore-Developer-Guide-05-Installation.md](DBCore-Developer-Guide-05-Installation.md) | 环境要求、接入步骤、配置加载、接入验证 |
| 第 6 章：配置与启动流程 | [DBCore-Developer-Guide-06-ConfigAndStartup.md](DBCore-Developer-Guide-06-ConfigAndStartup.md) | 配置、注册、启动三者的关系，配置加载顺序，宿主覆盖配置 |
| 第 7 章：基础使用说明 | [DBCore-Developer-Guide-07-Basic-Usage.md](DBCore-Developer-Guide-07-Basic-Usage.md) | 宿主与 DBCore 的职责划分，核心服务入口，与各模块协作 |

### 三、模块使用指南

| 章节 | 文件 | 说明 |
|------|------|------|
| 第 8 章：Support 模块 | [DBCore-Developer-Guide-08-Support-Module.md](DBCore-Developer-Guide-08-Support-Module.md) | DTO、异常、上下文、Trait、Enum 等公共支撑 |
| 第 9 章：Plugin 模块 | [DBCore-Developer-Guide-09-Plugin-Module.md](DBCore-Developer-Guide-09-Plugin-Module.md) | 插件发现、安装、启用、禁用、生命周期、扩展点 |
| 第 10 章：Setting 模块 | [DBCore-Developer-Guide-10-Setting-Module.md](DBCore-Developer-Guide-10-Setting-Module.md) | 配置定义、读写、分组、作用域 |
| 第 11 章：Audit 模块 | [DBCore-Developer-Guide-11-Audit-Module.md](DBCore-Developer-Guide-11-Audit-Module.md) | 操作审计、日志写入、存储、查询 |
| 第 12 章：Notification 模块 | [DBCore-Developer-Guide-12-Notification-Module.md](DBCore-Developer-Guide-12-Notification-Module.md) | 站内通知、多通道、模板扩展 |
| 第 13 章：Filesystem 模块 | [DBCore-Developer-Guide-13-Filesystem-Module.md](DBCore-Developer-Guide-13-Filesystem-Module.md) | 文件存储抽象、上传、存储、URL 解析 |
| 第 14 章：Admin 模块 | [DBCore-Developer-Guide-14-Admin-Module.md](DBCore-Developer-Guide-14-Admin-Module.md) | Panel 注册、导航容器、页面壳层 |
| 第 15 章：Auth 模块 | [DBCore-Developer-Guide-15-Auth-Module.md](DBCore-Developer-Guide-15-Auth-Module.md) | 管理员认证、登录、身份解析、会话管理 |
| 第 16 章：Permission 模块 | [DBCore-Developer-Guide-16-Permission-Module.md](DBCore-Developer-Guide-16-Permission-Module.md) | 角色、权限点、RBAC、权限检查 |

### 四、开发与扩展

| 章节 | 文件 | 说明 |
|------|------|------|
| 第 17 章：在宿主中的使用方式 | [DBCore-Developer-Guide-17-Host-Usage.md](DBCore-Developer-Guide-17-Host-Usage.md) | 引入与调用、扩展方式、避免污染核心层、边界判断 |
| 第 18 章：扩展开发指南 | [DBCore-Developer-Guide-18-Extension-Guide.md](DBCore-Developer-Guide-18-Extension-Guide.md) | 扩展决策判断清单、扩展设计原则 |
| 第 19 章：开发规范与边界约束 | [DBCore-Developer-Guide-19-Development-Standards.md](DBCore-Developer-Guide-19-Development-Standards.md) | 目录与命名规范、依赖方向、分层边界、Code Review 检查项 |
| 第 20 章：宿主系统协作说明 | [DBCore-Developer-Guide-20-Host-Collaboration.md](DBCore-Developer-Guide-20-Host-Collaboration.md) | DBCore 与宿主的协作、共享能力下沉、新宿主接入检查清单 |
| 第 21 章：FAQ | [DBCore-Developer-Guide-21-FAQ.md](DBCore-Developer-Guide-21-FAQ.md) | 分层关系、概念与定位、扩展与协作等常见问题 |

---

## 完整目录

详细章节目录见 [DBCore-Developer-Guide-TOC.md](DBCore-Developer-Guide-TOC.md)。

---

## 文档构建（MkDocs）

本套文档可使用 MkDocs 打包为静态 HTML。

**安装依赖**：

```bash
pip install -r requirements-docs.txt
```

**本地预览**：

```bash
mkdocs serve
```

访问 http://127.0.0.1:8000 预览。

**构建 HTML**：

```bash
mkdocs build
```

输出目录为 `site/`。
