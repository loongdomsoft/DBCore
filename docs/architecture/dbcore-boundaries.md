# DBCore for Laravel + Filament 边界说明

## 核心使命
DBCore for Laravel + Filament 是 DBShop、DBMall、DBErp 的共享基础设施层。

## 核心模块
当前统一定义的核心模块为：

- Support
- Admin
- Auth
- Permission
- Plugin
- Setting
- Filesystem
- Audit
- Notification

## 允许放入 DBCore 的域
- support
- admin
- auth
- permission
- plugin
- setting
- filesystem
- audit
- notification

## 默认不允许放入 DBCore 的内容
以下内容应放入 modules 或产品层，而不是 DBCore：
- 商品 / catalog 逻辑
- 订单生命周期逻辑
- promotion / marketing 逻辑
- merchant 入驻与治理
- 平台结算与佣金
- inventory 变动规则
- procurement 流程
- finance 记账逻辑
- CRM / member 业务规则
- payment 业务流程

## 判断规则
一个功能只有在以下情况下才适合进入 DBCore：
1. 它明确属于基础设施；或
2. 它能在多个 DB 产品之间复用，且不会嵌入产品业务假设

## 风险信号
如果某段代码有以下特征，就不要放入 DBCore：
- 依赖某个具体产品流程
- 假设单一业务模型
- 包含产品专属状态机
- 引入 orders、products、warehouses、merchants、bills 等领域表

## 好的 DBCore 示例
- plugin registry
- settings registry
- dynamic admin menu registration
- permission registration
- shared upload service
- audit logging
- admin authentication

## 不好的 DBCore 示例
- 订单退款审核服务
- 商家结算生成器
- 库存扣减服务
- 财务凭证过账服务
- 支付回调业务处理服务
