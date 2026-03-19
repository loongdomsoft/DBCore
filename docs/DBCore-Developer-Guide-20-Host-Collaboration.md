# 第 20 章：宿主系统协作说明

---

## 20.1 本章目的与范围

本章说明 DBCore 与宿主系统（DBShop、DBMall、DBErp 及未来宿主）的协作原则、分层边界、能力归属判断及工程化实践。面向开发人员，作为团队内部长期维护文档。

---

## 20.2 分层关系与架构边界

### 20.2.1 层级定义

| 层级 | 组成 | 职责 | 依赖方向 |
|------|------|------|----------|
| 业务层 | DBShop、DBMall、DBErp | 业务模型、业务规则、业务后台、业务路由 | 依赖核心层 |
| 核心层 | DBCore（Support / Admin / Auth / Permission / Plugin / Setting / Filesystem / Audit / Notification） | 认证、权限、配置、文件、审计、通知、插件、后台壳层 | 依赖框架层，**不依赖**业务层 |
| 框架层 | Laravel、Filament、Spatie | 框架与第三方能力 | 无对业务层、核心层的依赖 |

### 20.2.2 依赖与调用方向

```
┌─────────────────────────────────────────────────────────────┐
│  业务层（宿主系统）                                            │
│  DBShop / DBMall / DBErp                                      │
└─────────────────────────────────────────────────────────────┘
                              │ 依赖
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  核心层（DBCore）                                             │
└─────────────────────────────────────────────────────────────┘
                              │ 依赖
                              ▼
┌─────────────────────────────────────────────────────────────┐
│  框架层                                                       │
└─────────────────────────────────────────────────────────────┘
```

| 约束 | 说明 |
|------|------|
| 依赖方向 | 宿主 → DBCore，DBCore **不得**依赖宿主 |
| 调用方式 | 宿主通过 Manager、Contract、Event、Provider 等公开接口调用 |
| 扩展方式 | 宿主通过 Contract 绑定、Event 监听、Plugin 注册扩展，**不得**修改 DBCore 源码 |
| import 限制 | DBCore **不得** import 宿主类；宿主**不得** import DBCore 内部实现类 |

### 20.2.3 边界约束表

| 维度 | 核心层（DBCore）应当 | 核心层不得 |
|------|----------------------|------------|
| 数据表 | 使用 core_ 前缀 | 创建 orders、products、merchants、bills 等业务表 |
| 配置 | 仅读取 config('dbcore.*') | 读取 config('dbshop.*')、config('order.*') 等宿主配置 |
| 模型 | 无 | 定义 Order、Product、Merchant 等业务模型 |
| 逻辑 | 提供认证、权限、配置、文件、审计、通知、Panel、导航、插件扩展点 | 实现订单状态机、库存扣减、结算分账、支付回调、退款审核 |
| 页面 | 提供 Panel 壳层、导航容器 | 实现商品管理、订单管理等业务后台页面 |

| 维度 | 宿主层应当 | 宿主层不得 |
|------|------------|------------|
| 调用 | 依赖 Contract 或 Manager，通过公开方法调用 | 直接 new 或 import DBCore 内部类（如 DatabaseAuditLogger） |
| 扩展 | 通过 Contract 绑定、Event 监听、Plugin 注册 | 修改 DBCore 源码；在 DBCore 中增加宿主专属分支 |
| 业务表 | 宿主自行维护 | 使用 core_ 前缀（与 DBCore 表冲突） |
| 业务配置 | 放宿主 config/ 或通过 Setting Provider 注册 | 在 config/dbcore.php 中定义业务配置 |

### 20.2.4 产品族群定位

DBCore 面向产品族群（DBShop / DBMall / DBErp 及未来宿主），**不得**为单一宿主定制逻辑或配置。同一 DBCore 实例服务于单一宿主应用（一次部署对应一个宿主）。

---

## 20.3 DBCore 与 DBShop 的协作示例

### 20.3.1 宿主对 DBCore 的调用

| 能力 | 入口 | 宿主调用示例 |
|------|------|--------------|
| 认证 | AuthManagerInterface | current()、user()、id()、check() |
| 权限 | PermissionManagerInterface | allows()、denies()、check() |
| 配置 | SettingManagerInterface | registerProvider、get、set |
| 文件 | FilesystemManagerInterface | makeReference、locate、url |
| 审计 | AuditManagerInterface | recordAction、record |
| 通知 | NotificationManagerInterface | send |
| 后台 | AdminManagerInterface | registerNavigationProvider、registerPageProvider |
| 插件 | PluginManagerInterface | 启用、禁用、发现 |

### 20.3.2 业务逻辑归属

| 业务域 | 归属 | 说明 |
|--------|------|------|
| 商品、订单、库存、结算、支付 | 宿主 | 业务模型、业务规则、Filament 页面 |
| 审计记录写入 | DBCore | 宿主调用 AuditManager，传入 context |
| 文件存储与 URL | DBCore | 宿主调用 FilesystemManager，path 存入业务表 |

### 20.3.3 协作示例：订单退款审核

```
宿主 RefundManager::approve($orderId)
  ├── 业务逻辑：校验订单状态、更新订单、扣减库存（宿主）
  ├── PermissionManager::can() 检查权限（DBCore）
  └── AuditManager::record() 记录操作（DBCore）
```

---

## 20.4 共享能力下沉与业务能力上浮

### 20.4.1 下沉准入条件（满足全部）

| 条件 | 工程判断 |
|------|----------|
| 不依赖业务模型 | 代码中不出现 `use ...\Order`、`use ...\Product` 等 |
| 不包含产品专属规则 | 不包含订单状态机、库存扣减、结算分账、退款流程等 |
| 被至少两个产品需要 | DBShop、DBMall、DBErp 中至少两个有明确需求 |
| 属于基础设施范畴 | 认证、权限、配置、文件、审计、通知、插件、Panel、导航 |
| 无法在宿主实现 | 无法通过 Contract 绑定、Event、Plugin 在宿主实现 |

**结论**：全部满足时，可考虑下沉。任一不满足则保留在宿主。

### 20.4.2 上浮排除条件（满足任一）

| 条件 | 工程判断 |
|------|----------|
| 依赖业务模型 | 依赖 Order、Product、Merchant、Warehouse、Bill 等 |
| 包含产品专属规则 | 订单状态机、库存扣减、结算分账、退款流程、支付回调 |
| 仅被单一产品使用 | 且与产品业务强绑定 |
| 可通过扩展点实现 | 可通过 Contract 绑定、Event、Plugin 在宿主实现 |

**结论**：满足任一则保留在宿主。

### 20.4.3 下沉决策流程

```
新能力需求
    │
    ▼
[1] 是否依赖业务模型？ ──是──► 保留在宿主
    │ 否
    ▼
[2] 是否包含产品专属规则？ ──是──► 保留在宿主
    │ 否
    ▼
[3] 是否被至少两个产品需要？ ──否──► 先放宿主，待多产品需求明确后再评估
    │ 是
    ▼
[4] 是否可通过 Contract/Event/Plugin 在宿主实现？ ──是──► 优先宿主扩展
    │ 否
    ▼
可考虑下沉到 DBCore
```

**原则**：先放宿主层，宿主验证通过、多产品复用需求明确后，再考虑下沉。

---

## 20.5 为什么 DBCore 不得迎合单一宿主

### 20.5.1 依赖方向破坏

DBCore 依赖宿主会导致：循环依赖、加载顺序不确定、单元测试无法隔离 DBCore、DBCore 无法独立发布。

### 20.5.2 产品假设泄漏

若 DBCore 为 DBShop 定制订单退款逻辑、定义业务表、import 宿主 Order 模型，则 DBMall、DBErp 无法复用或被迫适配，DBCore 退化为单一宿主专属依赖。

### 20.5.3 发布耦合

DBCore 升级影响所有宿主。单一宿主业务变更进入 DBCore 会迫使其他宿主被动适配，基础设施与业务耦合发布。

### 20.5.4 正确做法

- 宿主差异化需求在宿主层实现，或通过 Contract 绑定、Event、Plugin、配置覆盖实现
- 共性需求经至少两个产品验证后，以抽象、可配置方式下沉
- DBCore 不解析业务上下文含义，仅接收参数（如 `$context = ['order_id' => $id]`）

---

## 20.6 共性能力抽象与个性需求保留

| 需求类型 | 处理方式 |
|----------|----------|
| 多产品共用的基础设施能力 | 抽象后下沉到 DBCore |
| 多产品共用但实现可配置 | 抽象接口 + 默认实现，宿主可绑定自定义实现 |
| 单一产品专属 | 保留在宿主 |
| 多产品需求类似但细节不同 | 抽象共性到 DBCore，差异部分在宿主通过扩展点实现 |

**共性能力抽象**：通过 Contract 暴露、config 驱动、Event/Provider/Plugin 扩展、上下文参数化（宿主传入，DBCore 不解析业务含义）。

**个性需求保留**：在宿主实现；或通过 Contract 绑定、Event 监听、Plugin 注册、config 覆盖；宿主组合 DBCore 能力实现，不修改 DBCore 源码。

---

## 20.7 宿主扩展需求评估

### 20.7.1 评估清单

宿主提出「在 DBCore 中增加某能力」时，按以下清单逐项检查：

| 检查项 | 通过 | 不通过 |
|--------|------|--------|
| 不依赖业务模型 | 继续 | 拒绝，放宿主 |
| 不包含产品专属规则 | 继续 | 拒绝，放宿主 |
| 被至少两个产品需要 | 继续 | 先放宿主，待多产品需求明确后再评估 |
| 属于基础设施范畴 | 继续 | 拒绝，放宿主 |
| 无法通过 Contract/Event/Plugin 在宿主实现 | 可考虑下沉 | 优先宿主扩展 |

**结论**：全部通过且无法在宿主实现时，才考虑在 DBCore 中实现。任一不通过则放宿主。

### 20.7.2 评估结论示例

| 需求 | 结论 | 理由 |
|------|------|------|
| 在 DBCore 中增加订单退款审核逻辑 | 拒绝 | 依赖 Order，产品专属规则 |
| 在 DBCore 中增加「审计支持自定义字段」扩展点 | 可考虑 | 多产品可能需要，属于基础设施扩展，需多产品验证 |
| 在 DBCore 中增加 DBShop 专属配置项 | 拒绝 | 仅单一产品需要 |
| 在 DBCore 中增加通用「操作确认」弹窗组件 | 可考虑 | 不依赖业务模型，需多产品验证 |

---

## 20.8 宿主差异化需求处理

| 策略 | 适用场景 | 做法 |
|------|----------|------|
| 宿主层实现 | 个性需求、业务强绑定 | 在宿主实现，调用 DBCore 能力 |
| Contract 绑定 | 替换默认实现 | 宿主实现接口，在 ServiceProvider 中 bind |
| Event 监听 | 响应核心事件、注入逻辑 | 宿主监听 DBCore 事件 |
| Plugin 注册 | 插件能力、菜单、权限、配置 | 通过 Plugin Manifest + Provider 注册 |
| 配置覆盖 | 调整默认行为 | 宿主发布配置后覆盖 DBCore 默认值 |

| 需求示例 | 处理方式 |
|----------|----------|
| 自定义权限检查逻辑 | 实现 PermissionDriverInterface，绑定到 IoC |
| 插件启用时执行额外初始化 | 监听 PluginEnabled 事件 |
| 不同的审计存储后端 | 实现 AuditLoggerInterface，绑定到 IoC |
| 额外的后台菜单分组 | 通过 AdminNavigationProvider 注册 |

---

## 20.9 推荐做法 / 不推荐做法 / 禁止做法

### 20.9.1 推荐做法

| 场景 | 做法 |
|------|------|
| 新增功能前 | 按 20.4.1、20.4.2 逐项检查，全部满足准入且不满足排除时考虑下沉 |
| 使用 DBCore | 注入 AuthManagerInterface、PermissionManagerInterface 等 Contract，通过公开方法调用 |
| 扩展 DBCore | 使用 Contract 绑定、Event 监听、Plugin 注册 |
| 业务需要审计 | 业务代码调用 AuditManager::record()，传入 context |
| 业务需要文件存储 | 业务代码调用 FilesystemManager，将 path/identifier 存入业务表 |
| 宿主差异化需求 | 在宿主层实现，或通过 Contract 绑定、Event、Plugin、config 覆盖实现 |
| 提出扩展需求 | 先评估是否可通过扩展点实现，再按 20.7.1 清单评估 |

### 20.9.2 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 判断功能归属 | 仅以「多个产品都用得到」为依据 | 需同时满足：属于基础设施、不依赖业务模型、不包含产品专属规则 |
| 使用 DBCore | 依赖 DatabaseAuditLogger、SpatiePermissionDriver 等内部类 | 内部实现可能变更，不保证兼容 |
| 扩展 DBCore | 通过继承 DBCore 内部类扩展 | 应使用 Contract 绑定或 Event |
| 处理差异化需求 | 要求 DBCore 增加 `if (isDBShop())` 等分支 | 破坏多宿主复用 |
| 提出扩展需求 | 未验证多产品需求即要求下沉 | 可能导致不必要的抽象与耦合 |

### 20.9.3 禁止做法

| 做法 | 说明 |
|------|------|
| 在 DBCore 中定义 Order、Product、Merchant 等业务模型 | 业务模型属于宿主 |
| 在 DBCore 中实现订单状态机、库存扣减、结算分账 | 业务规则属于宿主 |
| 在 DBCore 中实现支付回调、退款审核等业务流程 | 业务流程属于宿主 |
| 在 DBCore 的 Filament 页面中嵌入商品管理、订单管理 | 业务后台页面属于宿主 |
| 让 DBCore 依赖宿主（import 宿主类、读取宿主专属配置） | 依赖方向只能为：宿主 → DBCore |
| 在 DBCore 中创建 orders、products、merchants、bills 等业务表 | 业务表属于宿主，DBCore 仅使用 core_ 前缀表 |
| 在 DBCore 中为单一宿主增加专属逻辑或配置 | 破坏多宿主复用 |
| 修改 DBCore 源码以迁就单一宿主需求 | 应通过扩展点或宿主层实现 |
| 宿主直接 new 或 import DBCore 内部类 | 应注入 Contract 或 Manager |

### 20.9.4 常见误解对照

| 误解 | 正确理解 |
|------|----------|
| DBCore 是「商城核心」或「ERP 核心」 | DBCore 是共享基础设施层，不包含商城或 ERP 业务 |
| DBCore 负责「后台功能」 | DBCore 负责后台基础设施（Panel、导航、认证、权限），业务后台由宿主实现 |
| DBCore 提供「订单管理」 | DBCore 不提供订单管理，由宿主实现 |
| 「多个产品都用得到」就可以下沉 | 需同时满足：属于基础设施、不依赖业务模型、不包含产品专属规则 |
| 宿主需求紧急时可以直接改 DBCore | 应通过扩展点或宿主层实现 |
| 差异化需求只能改 DBCore | 应通过 Contract 绑定、Event、Plugin、config 覆盖在宿主实现 |

---

## 20.10 新宿主接入检查清单

| 检查项 | 说明 |
|--------|------|
| 不使 DBCore 依赖宿主 | 不在 DBCore 中 import 宿主类或读取宿主专属配置 |
| 业务表独立 | 业务表由宿主维护，DBCore 仅使用 core_ 前缀表 |
| 业务配置独立 | 业务配置放宿主 config/ 或通过 Setting Provider 注册 |
| 扩展通过扩展点 | 使用 Contract 绑定、Event 监听、Plugin 注册，不修改 DBCore 源码 |

---

## 20.11 小结

| 要点 | 说明 |
|------|------|
| 分层关系 | 宿主 → DBCore → 框架层；DBCore 不依赖宿主 |
| 下沉原则 | 满足 20.4.1 准入条件（全部）才考虑下沉 |
| 上浮原则 | 满足 20.4.2 排除条件（任一）则保留在宿主 |
| 不迎合单一宿主 | DBCore 面向产品族群，差异化需求在宿主或通过扩展点实现 |
| 需求评估 | 按 20.7.1 清单评估，扩展点优先，多产品验证后再下沉 |
| 推荐/禁止 | 遵循 20.9.1，避免 20.9.2，禁止 20.9.3 |
