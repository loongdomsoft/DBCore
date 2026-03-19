# 第 21 章：FAQ

---

## 21.1 分层关系速览

| 层级 | 组成 | 职责 | 依赖方向 |
|------|------|------|----------|
| 业务层 | DBShop、DBMall、DBErp | 业务模型、业务规则、业务后台 | 依赖核心层 |
| 核心层 | DBCore | 认证、权限、配置、文件、审计、通知、插件、Panel、导航 | 依赖框架层，**不依赖**业务层 |
| 框架层 | Laravel、Filament、Spatie | 框架与第三方能力 | 无对业务层、核心层的依赖 |

| 约束 | 说明 |
|------|------|
| 依赖方向 | 宿主 → DBCore，DBCore **不得**依赖宿主 |
| import 限制 | DBCore **不得** import 宿主类；宿主**不得** import DBCore 内部实现类 |
| 业务表 | DBCore 仅使用 core_ 前缀表；业务表由宿主维护 |

---

## 21.2 概念与定位

### Q1：为什么某些业务能力不能放进 DBCore？

| 原因 | 工程判断 |
|------|----------|
| 依赖方向 | 业务逻辑依赖 Order、Product、Merchant 等业务模型；业务逻辑进入 DBCore 会导致 DBCore import 宿主类，产生循环依赖 |
| 产品假设泄漏 | DBShop、DBMall、DBErp 业务模型和流程不同；业务逻辑进入 DBCore 会迫使 DBCore 对某一产品做出假设 |
| 发布耦合 | DBCore 升级影响所有宿主；业务逻辑变更频繁，放入 DBCore 会导致基础设施与业务耦合发布 |
| 测试边界 | DBCore 应能在无业务上下文下独立测试；业务逻辑需要业务数据和流程上下文 |

**排除条件**（满足任一即禁止放入 DBCore）：代码中出现 `use ...\Order`、`use ...\Product`、`use ...\Merchant` 等；包含订单状态机、库存扣减、结算分账、退款流程、支付回调；仅被单一产品使用且与产品业务强绑定。

---

### Q2：为什么 DBCore 不能直接做商城模块？

**边界**：DBCore 提供后台基础设施，不实现商城业务。

商城模块包含商品、订单、库存、结算、支付、商户、营销等业务模型、业务规则、业务后台页面。这些能力依赖业务模型，且 DBShop 与 DBMall 形态不同。若放入 DBCore，则违反依赖方向、产品假设泄漏、多宿主无法复用。

**归属**：商城模块由宿主（DBShop、DBMall）实现，调用 DBCore 的 Auth、Permission、Filesystem、Audit、Admin。

---

### Q3：如何判断一个能力是否应该下沉？

**判断顺序**（按序检查，任一不通过则放宿主）：

| 步骤 | 检查项 | 工程判断 |
|------|--------|----------|
| 1 | 是否依赖业务模型？ | 代码中是否出现 `use ...\Order`、`use ...\Product` 等；是 → 放宿主 |
| 2 | 是否包含产品专属规则？ | 是否包含订单状态机、库存扣减、结算分账、退款流程；是 → 放宿主 |
| 3 | 是否被至少两个产品需要？ | DBShop、DBMall、DBErp 中至少两个有明确需求；否 → 先放宿主 |
| 4 | 是否属于基础设施范畴？ | 是否属于认证、权限、配置、文件、审计、通知、插件、Panel、导航；否 → 放宿主 |
| 5 | 是否可通过扩展点在宿主实现？ | 是否可通过 Contract 绑定、Event、Plugin 实现；是 → 优先宿主扩展 |

**结论**：全部通过且无法在宿主实现时，才考虑下沉。

---

## 21.3 扩展与协作

### Q4：宿主如何安全扩展？

| 方式 | 做法 |
|------|------|
| Contract 绑定 | register() 中 `bind(Contract::class, CustomImpl::class)` |
| Provider 注册 | 实现 SettingDefinitionProvider、AdminNavigationProvider 等，boot() 中 registerProvider |
| Event 监听 | 监听 PluginEnabled、PluginDisabled、SettingUpdated 等 |
| Plugin 注册 | 通过 Manifest、Provider 注册导航、权限、配置、迁移 |
| 配置覆盖 | `vendor:publish --tag=dbcore-config` 后覆盖 config/dbcore.php |

**禁止**：修改 DBCore 源码；`new DatabaseAuditLogger()` 或 `use ...\SpatiePermissionDriver`；在 DBCore 中增加 `if (isDBShop())` 等宿主专属分支；使 DBCore import 宿主类或读取 `config('dbshop.*')`。

---

### Q5：为什么不能为某个单一项目修改核心边界？

**边界**：DBCore 面向产品族群，**不得**为单一宿主定制逻辑或配置。

| 后果 | 说明 |
|------|------|
| 产品假设泄漏 | 为 DBShop 定制的逻辑会导致 DBMall、DBErp 无法复用或被迫适配 |
| 依赖方向破坏 | DBCore 依赖宿主会产生循环依赖，无法独立测试和发布 |
| 发布耦合 | 单一宿主业务变更进入 DBCore 会迫使其他宿主被动适配 |

**应当**：宿主差异化需求在宿主层实现，或通过 Contract 绑定、Event、Plugin、配置覆盖实现。共性需求经至少两个产品验证后，以抽象、可配置方式下沉。

---

## 21.4 配置、设置与数据

### Q6：配置、设置、业务数据如何区分？

| 类型 | 存储位置 | 修改时机 | 示例 |
|------|----------|----------|------|
| 配置 | `config/*.php`、`.env` | 部署时 | `config('dbcore.plugin.scan_paths')`、`DB_DATABASE` |
| 设置 | `core_settings` 表 | 运行时可编辑 | 站点名称、客服邮箱、维护模式 |
| 业务数据 | 业务表 | 业务操作产生 | 订单、商品、用户、商户 |

| 判断维度 | 配置 | 设置 | 业务数据 |
|----------|------|------|----------|
| 需后台编辑 | 否 | 是 | 是（业务后台） |
| 有业务关联 | 否 | 否 | 是 |
| 应放置位置 | `config/`、`.env` | Setting 模块 | 业务表 |

| 场景 | 使用 |
|------|------|
| 驱动启动、环境差异、敏感项 | config |
| 后台可编辑的系统参数、插件专属运行时可改参数 | Setting |
| 订单、商品、用户等业务实体 | 业务表；**禁止**放入 Setting |

---

## 21.5 插件与宿主

### Q7：插件能力与宿主能力如何区分？

| 维度 | 插件 | 宿主 |
|------|------|------|
| 依赖方向 | 遵守「宿主 → DBCore → 框架」，通过 DBCore 扩展点注入 | 依赖 DBCore，实现业务逻辑并调用 DBCore |
| 扩展方式 | Manifest、Provider 注册导航、权限、配置、迁移 | Contract 绑定、Provider 注册、Event 监听 |
| 生命周期 | 由 PluginManager 管理（install、enable、disable、uninstall） | 应用启动时加载 |

**共同约束**：不得修改 DBCore 源码；不得 import DBCore 内部类；不得使 DBCore 依赖宿主或插件。插件不得假设宿主必有某业务模型，应通过接口或扩展点与宿主协作。

---

## 21.6 审计、日志与业务流水

### Q8：审计、日志、业务流水有何区别？

| 类型 | 存储位置 | 目的 | 示例 |
|------|----------|------|------|
| 审计记录 | `core_audit_logs` | 操作留痕、追溯、复核 | 插件启用、设置变更、退款审核操作 |
| 调试日志 | `storage/logs/*`、PSR Logger | 排查问题 | 异常堆栈、请求参数、性能耗时 |
| 业务流水 | 业务表 | 状态变更、对账、统计 | 订单状态变更、库存变动、支付流水 |

| 判断维度 | 审计记录 | 调试日志 | 业务流水 |
|----------|----------|----------|----------|
| 参与业务计算 | 否 | 否 | 是 |
| 应放置位置 | Audit 模块 | PSR Logger | 业务表 |

**工程判断**：参与业务计算、有状态流转、需对账统计 → 业务表；仅排查问题 → 调试日志；操作留痕、追溯、复核 → Audit。

---

## 21.7 认证、权限与业务身份

### Q9：认证、权限、业务身份如何区分？

| 类型 | 归属 | 说明 |
|------|------|------|
| 认证 | DBCore Auth | current()、user()、id()、check()；仅服务后台管理员 |
| 权限 | DBCore Permission | can()、allows()、denies()、check()；权限点与角色绑定、检查 |
| 业务身份 | 宿主 | 会员等级、商户身份、角色归属；登录、登出、注册；订单审核、退款审批等业务规则 |

| 不承载 | 归属 |
|--------|------|
| 登录、登出、注册、找回密码 | 宿主 |
| 前台用户、会员、商户认证 | 宿主 |
| 数据归属、组织层级、审批流 | 宿主 Policy 或业务逻辑 |

---

## 21.8 后台能力与业务页面

### Q10：后台基础能力与业务后台页面如何区分？

| 类型 | 归属 | 说明 |
|------|------|------|
| 后台基础能力 | DBCore Admin | Panel 注册、导航容器、页面壳层；设置页、插件管理页、审计列表页 |
| 业务后台页面 | 宿主 / 插件 | 商品管理、订单管理、商户管理等页面的实现与注册 |

| 承载 | 不承载 |
|------|--------|
| DBCore Admin | Panel、导航容器、壳层、基础设施挂载点 | 商品管理、订单管理等业务页面实现 |
| 宿主 | 通过 NavigationProvider、PageProvider 注册业务菜单和页面 | 在 DBCore 中实现业务后台页面 |

---

## 21.9 其他常见问题

### Q11：订单、结算、支付回调能否放入 DBCore？

| 能力 | 结论 | 理由 |
|------|------|------|
| 订单逻辑 | 禁止 | 依赖 Order 模型，包含订单状态机、退款流程 |
| 商户结算逻辑 | 禁止 | 依赖结算规则、商户模型，不同产品规则不同 |
| 支付回调业务处理 | 禁止 | 依赖订单、支付单等业务模型，与支付业务强绑定 |

**应当**：由宿主实现，调用 DBCore 的 AuditManager、PermissionManager、FilesystemManager 等。

---

### Q12：如何替换 Permission Driver 或 Audit 写入通道？

| 能力 | 做法 |
|------|------|
| Permission Driver | 实现 `PermissionDriverInterface`，register() 中 `bind(PermissionDriverInterface::class, CustomDriver::class)` |
| Audit 写入通道 | 实现 `AuditLoggerInterface`，register() 中绑定到 IoC |

DBCore 通过 Contract 解析，自动使用自定义实现。

---

### Q13：接入后报错如何排查？

| 检查项 | 说明 |
|--------|------|
| Provider 注册 | DBCore ServiceProvider 已自动发现或手动注册 |
| 迁移 | `php artisan migrate` 已执行，core_ 表已创建 |
| 配置 | `config/dbcore.php` 存在且键名正确 |
| 依赖方向 | 宿主未 import DBCore 内部类；DBCore 未 import 宿主类 |
| guard | `config('dbcore.auth.guard')` 对应 `config/auth.php` 中的 guard |

---

## 21.10 推荐做法 / 不推荐做法 / 禁止做法

### 21.10.1 推荐做法

| 场景 | 做法 |
|------|------|
| 判断功能归属 | 按 21.2 Q3 判断顺序逐项检查 |
| 使用 DBCore | 注入 AuthManagerInterface、PermissionManagerInterface 等 Contract，通过公开方法调用 |
| 扩展 DBCore | Contract 绑定、Provider 注册、Event 监听、Plugin 注册 |
| 业务需要审计 | 业务逻辑完成后调用 AuditManager::record()，传入 context |
| 业务需要文件存储 | 调用 FilesystemManager，将 path/identifier 存入业务表 |
| 业务配置 | 放宿主 config/ 或通过 Setting Provider 注册 |

### 21.10.2 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 判断功能归属 | 仅以「多个产品都用得到」为依据 | 需同时满足：属于基础设施、不依赖业务模型、不包含产品专属规则 |
| 使用 DBCore | 注入 DatabaseAuditLogger、SpatiePermissionDriver 等内部类 | 应注入 Contract |
| 扩展 DBCore | 继承 DBCore 内部类 | 应使用 Contract 绑定或 Event |
| 业务配置 | 在 config/dbcore.php 中定义 | 业务配置属于宿主 |

### 21.10.3 禁止做法

| 做法 | 说明 |
|------|------|
| 在 DBCore 中定义 Order、Product、Merchant 等业务模型 | 业务模型属于宿主 |
| 在 DBCore 中实现订单状态机、库存扣减、结算分账、支付回调、退款审核 | 业务规则、业务流程属于宿主 |
| 在 DBCore 中实现商品管理、订单管理等业务后台页面 | 业务后台页面属于宿主 |
| 让 DBCore import 宿主类或读取 config('dbshop.*') | 依赖方向只能为：宿主 → DBCore |
| 在 DBCore 中创建 orders、products、merchants、bills 等业务表 | 业务表属于宿主，DBCore 仅使用 core_ 前缀表 |
| 在 DBCore 中为单一宿主增加专属逻辑或配置 | 破坏多宿主复用 |
| 修改 DBCore 源码 | 应通过扩展点或宿主层实现 |
| 宿主直接 new 或 import DBCore 内部类 | 应注入 Contract 或 Manager |

---

## 21.11 一句话判断法

| 场景 | 判断 | 结论 |
|------|------|------|
| 功能归属 | 是否依赖 Order、Product、Merchant 等业务模型？ | 是 → 放宿主 |
| 功能归属 | 是否包含订单状态机、库存扣减、结算分账等产品专属规则？ | 是 → 放宿主 |
| 功能归属 | 是否仅被单一产品使用且与产品业务强绑定？ | 是 → 放宿主 |
| 功能归属 | 是否可通过 Contract、Event、Plugin 在宿主实现？ | 是 → 优先宿主扩展 |
| 使用 DBCore | 是否通过 Contract 或 Manager 调用？ | 否 → 应注入 Contract |
| 扩展 DBCore | 是否通过扩展点扩展？ | 否 → 应使用 Contract 绑定、Event、Plugin |
| 依赖方向 | DBCore 是否 import 宿主类或读取宿主配置？ | 是 → 禁止 |
| 数据归属 | 是否参与业务计算、有状态流转、需对账统计？ | 是 → 业务表 |
| 数据归属 | 是否仅用于排查问题？ | 是 → 调试日志 |
| 配置归属 | 是否后台可编辑且无业务关联？ | 是 → Setting；有业务关联 → 业务表 |
| 认证归属 | 是否前台用户、会员、商户？ | 是 → 宿主实现；Auth 仅服务后台管理员 |
| 权限归属 | 是否数据归属、组织层级、审批流等业务规则？ | 是 → 宿主 Policy 或业务逻辑 |

**越界速记**：依赖业务模型 → 放宿主；产品专属规则 → 放宿主；单一产品专属 → 放宿主；改 DBCore 源码 → 禁止；DBCore 依赖宿主 → 禁止。
