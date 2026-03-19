# 第 19 章：开发规范与边界约束

---

## 19.1 目录与命名规范


| 类型      | 规范                                                                                |
| ------- | --------------------------------------------------------------------------------- |
| 命名空间    | 应当统一为 `DBCore\`                                                                   |
| 模块目录    | 应当按 Support、Admin、Auth、Permission、Plugin、Setting、Filesystem、Audit、Notification 组织 |
| 迁移文件    | 应当放在 `database/migrations/{module}/` 下                                            |
| PHP 类名  | 应当使用 StudlyCase                                                                   |
| 方法名/属性名 | 应当使用 camelCase                                                                    |
| 数据表名    | 应当使用 snake_case；DBCore 自有表**不得**缺少 `core`_ 前缀                                     |
| 权限标识    | 应当使用 `core.resource.action` 格式                                                    |
| 配置键     | 建议使用 `dbcore.group.key`                                                           |


---

## 19.2 模块与配置规范


| 规范     | 约束                                                                            |
| ------ | ----------------------------------------------------------------------------- |
| 允许的模块  | 仅限 Support、Admin、Auth、Permission、Plugin、Setting、Filesystem、Audit、Notification |
| 业务逻辑入口 | 应当放在 Manager 中                                                                |
| 数据访问   | 应当隔离在 Repository 或 query class                                                |
| 跨模块扩展  | 应当优先使用 Contracts、Events、Listeners                                             |
| 配置根键   | DBCore 配置应当使用 `dbcore`                                                        |
| 业务配置   | **禁止**在 `config/dbcore.php` 中定义订单、退款、商品等业务配置                                  |
| 读取范围   | DBCore **不得**读取 `config('dbshop.*')`、`config('order.*')` 等宿主业务配置              |


**禁止放入 DBCore**：catalog、order、cart、payment、promotion、merchant、settlement、inventory、procurement、finance、CRM 业务逻辑。

---

## 19.3 Service Provider 与扩展点规范


| 规范          | 约束                                                         |
| ----------- | ---------------------------------------------------------- |
| register()  | 应当仅做 IoC 绑定与配置合并，不得触发数据库、缓存、文件系统                           |
| boot()      | 可加载路由、视图、Migration                                         |
| Provider 注册 | 宿主应当在 boot() 中注册 Provider                                  |
| Contract 替换 | 宿主可在 register() 中 bind(Contract::class, CustomImpl::class) |
| 扩展点         | 应当以 Contract 定义，通过 registerProvider、registerChannel 等注册    |
| 不侵入内部       | 扩展**不得**修改 DBCore 内部实现                                     |


---

## 19.4 依赖方向与分层边界


| 规范        | 约束                                               |
| --------- | ------------------------------------------------ |
| 依赖方向      | 宿主 → DBCore → 框架层；**禁止** DBCore 依赖宿主             |
| import 限制 | DBCore **不得** import 宿主类                         |
| 模块间       | Manager **不得**跨模块直接持有引用，应当通过 Provider 或 Event 解耦 |
| 循环依赖      | **禁止**                                           |



| 层级  | 应当                                                    | 不得                                        |
| --- | ----------------------------------------------------- | ----------------------------------------- |
| 核心层 | 提供认证、权限、配置、文件、审计、通知、Panel、导航、插件扩展点                    | 定义业务模型；实现订单状态机、库存扣减、结算分账；创建业务表            |
| 宿主层 | 通过 Contract、Manager 调用；通过 Contract 绑定、Event、Plugin 扩展 | 直接 new 或 import DBCore 内部类；直接修改 DBCore 源码 |


---

## 19.5 常见越界场景


| 场景    | 越界表现                                  | 正确做法                               |
| ----- | ------------------------------------- | ---------------------------------- |
| 退款审核  | 在 DBCore 中实现 RefundApprovalService    | 退款逻辑在宿主实现，调用 AuditManager          |
| 商品图片  | 在 DBCore 中定义 Product 与文件的绑定规则         | 宿主调用 FilesystemManager，path 存入商品表  |
| 订单配置  | 在 config/dbcore.php 中定义 order.timeout | 业务配置放宿主 config/ 或 Setting Provider |
| 权限规则  | 在 Permission 中实现「只能审核自己创建的订单」         | 业务规则由宿主 Policy 实现                  |
| 后台页面  | 在 DBCore 中实现商品管理、订单管理页面               | 业务页面由宿主实现并注册到 Admin                |
| 数据读取  | DBCore 读取 config('dbshop.xxx')        | DBCore 只读取 config('dbcore.*')      |
| 内部类依赖 | 宿主 `new DatabaseAuditLogger()`        | 宿主注入 AuditManagerInterface         |


---

## 19.6 违反边界判定与 Code Review 检查项


| 检查项          | 违反判定                                                  |
| ------------ | ----------------------------------------------------- |
| 依赖业务模型       | DBCore 代码中出现 `use App\Models\Order` 等                 |
| 包含业务表        | Migration 创建 orders、products、merchants 等非 core_ 表     |
| 反向依赖         | DBCore 代码中出现 `config('dbshop.*')`、`config('order.*')` |
| 业务逻辑泄漏       | DBCore 中出现订单状态机、库存扣减、结算分账等逻辑                          |
| 表前缀          | DBCore 自有表未使用 core_ 前缀                                |
| 内部类暴露        | 宿主直接 new 或 import DBCore 的 Logger、Driver 等内部实现类       |
| 敏感信息         | 硬编码 secrets；日志中记录密码、Token 等                           |
| migration 回滚 | down() 未正确实现                                          |
| 金额类型         | 金额字段使用 float 而非 decimal                               |


---

## 19.7 开发边界检查清单

**新增 DBCore 代码前**，应当逐项确认：

- 不依赖 Order、Product、Merchant 等业务模型
- 不包含订单状态机、库存扣减、结算分账等产品专属规则
- 被至少两个产品需要，或明确属于基础设施
- 无法通过 Contract/Event/Plugin 在宿主实现（若可则优先宿主）
- 新增表使用 core_ 前缀
- 不读取 config('dbshop.*')、config('order.*') 等宿主配置
- 不 import 宿主类
- Migration 的 down() 可正确回滚
- 金额字段使用 decimal
- 无硬编码 secrets，日志中无敏感信息

**宿主扩展 DBCore 时**，应当逐项确认：

- 通过 Contract 绑定、Provider 注册、Event 监听、Plugin 注册扩展
- 不直接修改 DBCore 源码
- 不直接 new 或 import DBCore 内部类
- 注入 Contract 或 Manager，通过公开方法调用

---

## 19.8 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法


| 场景        | 做法                                             |
| --------- | ---------------------------------------------- |
| 使用 DBCore | 注入 Contract 或 Manager，通过公开方法调用                 |
| 扩展 DBCore | Contract 绑定、Provider 注册、Event 监听、Plugin 注册     |
| 新增能力前     | 按 19.7 检查清单逐项确认                                |
| 业务需要审计    | 业务代码调用 AuditManager，传入 action、context          |
| 业务需要文件    | 业务代码调用 FilesystemManager，path 存入业务表            |
| 业务配置      | 放宿主 config/ 或 Setting Provider                 |
| 废弃方法      | 标记 @deprecated，保留至少一个主版本                       |
| 安全        | 使用 .env 或加密存储敏感信息；执行 authorization；文件上传校验类型与权限 |


### 不推荐做法


| 场景                        | 做法                 | 原因                      |
| ------------------------- | ------------------ | ----------------------- |
| 使用 DBCore                 | 注入具体实现类            | 应注入 Contract            |
| 扩展 DBCore                 | 继承 DBCore 内部类并重写   | 应使用 Contract 绑定         |
| 在 register() 中注册 Provider | 应放在 boot()         |                         |
| 跨模块协作                     | Manager 直接持有其他模块引用 | 应通过 Provider 或 Event 解耦 |
| 修改 Contract               | 直接修改方法签名           | 应保持向后兼容                 |


### 禁止做法


| 做法                                            | 说明                   |
| --------------------------------------------- | -------------------- |
| 在 DBCore 中定义 Order、Product、Merchant 等业务模型     | 业务模型属于宿主             |
| 在 DBCore 中实现订单状态机、库存扣减、结算分账                   | 业务规则属于宿主             |
| 在 DBCore 中 import 宿主类或读取 config('dbshop.*') 等 | 违反依赖方向               |
| 在 DBCore Migration 中创建 orders、products 等业务表   | 业务表属于宿主              |
| 直接修改 `vendor/dbcore/dbcore` 内文件               | 应通过配置覆盖或 Contract 绑定 |
| 硬编码 secrets、tokens、credentials                | 应使用 .env 或加密存储       |
| 跳过 authorization 检查                           | 应执行权限校验              |
| 金额字段使用 float                                  | 应使用 decimal          |
| migration 不可回滚                                | down() 应正确实现         |
| 在日志中记录密码、Token 等敏感信息                          | 应脱敏                  |


