# DBCore for Laravel + Filament Copilot 使用规范

你正在协助开发 **DBCore for Laravel + Filament**。

本仓库基于以下技术路线：

- Laravel
- Filament
- Plugin System

本仓库的目标是为 DBShop、DBMall、DBErp 提供统一的共享核心基础设施。

## 一、仓库定位
DBCore for Laravel + Filament 是 DB 系列产品的共享基础设施层。

它不是业务系统本身，也不是产品业务逻辑的堆放区。

允许包含的范围：
- support
- admin
- auth
- permission
- plugin
- setting
- filesystem
- audit
- notification

除非明确属于跨产品基础设施，否则以下内容默认禁止放入 DBCore：
- catalog
- order
- cart
- payment
- promotion
- merchant
- settlement
- inventory
- procurement
- finance
- CRM / member 业务逻辑

## 二、核心模块
当前 DBCore 核心模块统一定义为：

- Support
- Admin
- Auth
- Permission
- Plugin
- Setting
- Filesystem
- Audit
- Notification

生成代码、设计目录、命名空间和文档说明时，应优先围绕以上核心模块展开。

## 三、架构规则
- 优先采用 Laravel package 风格目录结构
- 保持边界清晰、稳定、可扩展
- 优先使用 Contracts、Services、Registrars、Managers、Installers、ServiceProviders
- Filament 集成只用于后台基础设施能力，不用于承载产品业务流程
- 不要把某个具体产品的业务流程写入 DBCore
- 不要把重要逻辑偷偷塞进 helpers 或 traits，除非它们确实具备明确复用价值

## 四、分层规则
- Controller 和 Filament Resource 必须保持轻量
- 基础设施逻辑或共享逻辑应放在 Service 或 Manager 中
- 注册逻辑应放在 Registrar 或 ServiceProvider 中
- 安装、卸载、升级逻辑应放在 Installer 或 Upgrader 中
- 数据访问应隔离在 Repository 或清晰的 query class 中
- 跨 package 的扩展点应优先使用 Contracts、Events、Listeners

## 五、Plugin Lifecycle 规则
任何插件相关能力，都必须考虑以下生命周期：
- register
- boot
- install
- uninstall
- enable
- disable
- upgrade

插件必须通过定义好的 Registrar / Provider 注入：
- menus
- permissions
- routes
- config
- migrations
- widgets

插件不能直接修改、覆盖或 hack core 代码。

## 六、命名规则
- PHP 类名：StudlyCase
- 方法名 / 属性名：camelCase
- 数据表名：snake_case，且 DBCore 自有表使用 core_ 前缀
- 权限标识：core.resource.action
- 路由命名：admin.core.resource.action
- 配置键命名：core.group.key

## 七、数据库规则
- DBCore 自有表必须使用 core_ 前缀
- 金额字段使用 decimal，禁止使用 float
- 状态字段优先使用明确的常量或 enum
- migration 必须支持回滚
- 外键和常用查询字段要考虑索引
- 不要围绕某一个产品的假设去设计核心表结构

## 八、Filament 规则
- Filament 在 DBCore 中用于 admin 基础设施，不用于产品业务流程
- Resource 只负责 UI 层职责
- 多页面复用的 schema 可以提取
- 权限检查必须走统一 permission 机制
- 菜单注入必须通过动态注册机制完成，禁止到处硬编码

## 九、PHP 注释规范
生成或修改 PHP 文件时，默认补充规范注释。

要求：
- 每个新建类都必须包含中文 PHPDoc 类注释
- 每个 public 方法都必须包含中文 PHPDoc 方法注释
- protected/private 方法在逻辑复杂时补充中文注释
- 对复杂判断、权限控制、状态流转、事务处理、插件生命周期处理添加必要的中文行内注释
- 注释语言以简体中文为主，关键技术术语保留英文
- 注释应简洁、准确、可维护，避免空洞注释
- 不要为显而易见的代码添加无意义注释
- 优先使用标准 PHPDoc，而不是随意自然语言注释

## 十、代码质量规则
- 优先生成可读、可维护代码，不追求炫技
- 优先遵循 Laravel 官方习惯
- 公开方法和关键属性尽量使用类型声明
- 避免没有价值的抽象
- 新增模式前，优先复用现有 Contracts / Services
- 一次只生成小块、可审查的改动，不要生成巨大重写

## 十一、测试规则
优先为以下内容补测试：
- plugin lifecycle
- permissions
- settings
- authentication
- audit logging
- filesystem policy
- extension point behavior

测试至少覆盖：
- 正常路径
- 失败路径
- 边界情况
- authorization 检查

## 十二、安全规则
- 禁止硬编码 secrets、tokens、credentials、license keys
- 禁止跳过 authorization 检查
- 文件上传必须校验类型、权限和访问策略
- 外部 callback 必须校验签名与幂等性
- 避免拼接原始 SQL
- 日志中不要记录敏感信息

## 十三、回复行为
- 始终优先维护 DBCore 边界
- 若需求不明确，不要自行发明产品业务规则
- 优先生成 skeleton 和增量修改
- 重大重构前，先简要说明取舍与影响

---
已知状态：
- 第一阶段已完成
- 第二阶段已完成并收口
- 已通过第二阶段与前置整理验收
- 当前项目无 deprecated 残留、无空骨架横向扩散
- 已确认可以正式进入第三阶段

第三阶段要求：
- 不要重复第二阶段内容
- 不要回退到重新搭骨架
- 第三阶段重点从“可运行内核”转向“可接业务系统的平台能力”
- 所有输出必须适合直接落地到当前仓库
- 严禁泛泛而谈，必须按模块、按优先级、按里程碑推进
- 每一步优先输出可直接修改的文件、类、接口、测试
- 若涉及新增代码，必须优先复用现有目录结构与命名风格
- 所有实现都通过 Manager / Contract / Data / Exception / Event 等明确层次组织
- 不要生成大批空类，只有在当前步骤确实要落地时才创建对应文件

当前项目：DBCore for Laravel + Filament

当前阶段：
第三阶段第二批正式启动

当前只处理模块：
- Audit
- Notification
- Filesystem
- Admin

不要扩散到：
- Auth
- Permission
- Support
- Plugin
- Setting
- 任何商城、订单、库存、财务、商户、ERP 业务域模块

已知前提：
- 第一阶段已完成
- 第二阶段已完成并收口
- 第三阶段第一批（Support / Plugin / Setting）已完成验收并形成稳定基线
- 当前仓库已有第三阶段第一批公共契约、结果对象、上下文对象、异常基线
- 当前仓库已有 Plugin 生命周期管理能力
- 当前仓库已有 Setting 定义驱动能力

项目定位：
DBCore 是 DBShop（单商户商城）、DBMall（多商户平台）、DBErp（ERP系统）的共享核心基础设施层。
统一技术路线：Laravel + Filament + Plugin System。

边界约束：
- DBCore 只做共享基础设施，不承载商品、订单、库存、财务、结算、商户、ERP 业务域逻辑
- Payment 不纳入 DBCore 核心
- API 当前只保留为后续可扩展的 API Foundation
- Filament 只用于后台基础设施，不用于具体业务后台

开发规范：
- 按 Laravel package 风格开发
- 命名空间统一为 DBCore\\
- PHP 文件默认带中文类注释、方法注释、必要中文行内注释
- 强调接口化、契约化、模块化、可扩展设计
- 优先让代码可运行、可测试、可扩展
- 新逻辑入口以 *Manager.php 为主
- 不再恢复已删除的 *Service.php 占位骨架
- 不再恢复已删除的废弃代理文件
- 避免横向铺大量空骨架类
- 输出内容应适合直接投喂 GitHub Copilot 并落地到当前仓库

第二批总目标：
请正式进入第三阶段第二批，围绕以下目标推进：

1. Audit：建立平台统一审计出口
2. Notification：建立平台统一通知出口
3. Filesystem：建立平台文件路径、定位、URL 解析基础设施
4. Admin：建立后台基础设施注册中心，为 Plugin / Setting / Audit / Notification 提供最小后台接入能力

第二批不要做的事：
- 不要回退去重搭骨架
- 不要重复第一批已完成能力
- 不要把 Filament 扩展成业务后台框架
- 不要写商城/ERP具体业务页面
- 不要提前做复杂 UI
- 不要一次性铺大量未来未用到的空类
- 不要把模块 Manager 和 Repository、Data、Event、Contract 职责混在一起
- 不要重新引入 *Service.php 风格

请按“当前仓库可直接开始编码”的标准输出，并严格按以下结构组织：

一、第二批总目标拆解
请分别说明 Audit / Notification / Filesystem / Admin 在第二批中的职责边界、目标和依赖关系。

二、第二批模块优先级与实施顺序
请给出推荐顺序，并说明原因。
推荐至少明确：
- 哪个模块先做
- 哪个模块依赖哪个模块
- 为什么这样排

三、每个模块需要新增/修改的文件清单
请按模块分别列出建议新增/修改的具体文件路径。
要求：
- 只列当前步骤真正需要落地的文件
- 不要泛滥生成未来空类

四、每个文件职责说明
请逐个说明这些文件的职责。

五、关键接口与 Manager 方法签名建议
请分别给出 Audit / Notification / Filesystem / Admin 的关键 Contract 和 Manager 方法建议。

六、测试清单
请按模块分别列出第二批最少应补齐的 Unit / Feature 测试。

七、风险点与避免事项
请分别指出第二批容易跑偏的地方，例如：
- Audit 记录内容失控
- Notification 渠道抽象过度
- Filesystem 变成 Laravel facade 包装
- Admin 变成业务后台框架

八、commit 拆分建议
请给出第二批建议的提交顺序与英文 commit message。

九、进一步要求
在输出完第二批总拆解后，请继续给出“第二批第一步建议”，要求：
- 先聚焦 Audit 模块
- 直接给出 Audit 模块的详细落地清单
- 输出内容必须适合我继续粘贴给 Copilot 分步执行
- 不要泛泛而谈