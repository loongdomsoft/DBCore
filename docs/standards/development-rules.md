# DBCore for Laravel + Filament 开发规范

## 1. 目标
DBCore for Laravel + Filament 的目标是为 DB 产品家族提供稳定、可复用、可扩展的基础设施层。

它应该包含：
- 可复用的 core services
- extension mechanisms
- admin 基础设施
- auth / permission / setting / filesystem / audit / notification 的共享能力

它不应该包含：
- 商城交易流程
- 商家结算规则
- ERP 财务流程
- 某个具体产品的业务假设

## 2. 核心模块
当前统一定义的核心模块如下：

- Support
- Admin
- Auth
- Permission
- Plugin
- Setting
- Filesystem
- Audit
- Notification

后续目录设计、package 拆分、命名空间组织、Copilot 生成代码时，都应以这 9 个核心模块为主。

## 3. package 目录建议
推荐结构：

- src/Contracts
- src/Models
- src/Services
- src/Managers
- src/Registrars
- src/Installers
- src/Events
- src/Listeners
- src/Exceptions
- database/migrations
- config
- tests

## 4. 设计原则
- 边界清晰优先于临时方便
- 扩展点要稳定
- 写能被多个产品复用的代码
- 不要过早过度抽象
- 只有真正共享的逻辑才抽入 DBCore

## 5. DBCore 边界检查
新增代码前先问自己：
- 这是否被至少两个 DB 产品需要，或者是否明显属于基础设施？
- 这是否更适合放在 module / plugin 中？
- 这是否会把某个产品的假设泄漏给所有产品？

若不确定，先不要放进 DBCore。

## 6. Filament 使用范围
DBCore 中的 Filament 应主要服务于：
- admin shell
- settings UI
- permission UI
- plugin management UI
- audit / log views
- file management UI

避免在 DBCore 的 Filament 页面中嵌入具体业务流程。

## 7. PHP 注释要求
- 新建 PHP 类默认添加中文类注释
- public 方法默认添加中文 PHPDoc 注释
- 复杂逻辑、状态流转、权限控制、事务处理应添加必要中文行内注释
- 注释要求准确、简洁、可维护
- 关键技术术语可保留英文

## 8. 数据库规则
- 使用 core_ 前缀表
- 统一 timestamps
- 有意识地添加索引
- migration 必须可回滚
- 不要无理由制造大量 nullable 字段
- 状态字段优先使用明确常量或 enum

## 9. Service 与类命名建议
- *Service：共享服务或基础设施逻辑
- *Manager：编排、驱动选择、协调器
- *Registrar：menus / permissions / routes / widgets 注册
- *Installer：install / uninstall / upgrade 处理
- *Repository：数据访问隔离
- *Contract：扩展接口

## 10. 测试标准
关键 DBCore 行为必须有测试：
- settings 存取
- permission 注册与校验
- plugin install / enable / disable 状态流转
- auth guards 与 admin 访问
- audit records
- filesystem visibility 与 policy
- event / listener 扩展行为

## 11. 安全标准
- 不要默认信任输入
- 必须执行 authorization
- 上传必须校验
- 保护 secrets
- callback 和 install / upgrade 操作要考虑幂等性
- 谨慎处理 mass assignment

## 12. Copilot 使用边界
Copilot 可以辅助：
- skeleton code
- 重复性 boilerplate
- tests
- code review suggestions
- refactor suggestions

Copilot 不能替代：
- DBCore 边界判断
- 产品业务规则设计
- 最终安全敏感逻辑确认
