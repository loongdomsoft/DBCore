# 第 8 章：Support 模块使用指南

---

## 8.1 定位

Support 是 DBCore 的**最底层基础支撑层**（L0），为其他 DBCore 模块提供公共能力。Support 不依赖任何上层模块，所有模块均可依赖 Support。

Support 不是杂物箱。只有满足 8.5 准入条件的能力才应放入 Support。

---

## 8.2 承载与不承载

### 8.2.1 承载


| 类型      | 示例                                              |
| ------- | ----------------------------------------------- |
| 统一操作结果  | `OperationResult`、`ResultInterface`             |
| 异常基类    | `DBCoreException`                               |
| 生命周期契约  | `LifecycleInterface`                            |
| 上下文值对象  | `AppContext`、`ModuleContext`、`ContextInterface` |
| 模块注册表   | `SupportManager`、`ModuleManifest`               |
| 状态/标识契约 | `HasStatusInterface`、`HasIdentifierInterface`   |
| 模块状态枚举  | `ModuleStatus`                                  |
| Trait   | `HasName`                                       |


### 8.2.2 不承载


| 类型                           | 应放置位置   |
| ---------------------------- | ------- |
| 业务逻辑（订单处理、库存扣减、退款规则）         | 宿主业务模块  |
| 业务模型（Order、Product、Merchant） | 宿主      |
| 业务工具（订单号生成、金额格式化、SKU 解析）     | 宿主或业务模块 |
| 产品专属能力（仅 DBShop/DBMall 使用）   | 宿主      |
| 仅被单一模块使用的逻辑                  | 对应模块内部  |


---

## 8.3 宿主与 Support 的边界


| 宿主                                                                  | Support                                |
| ------------------------------------------------------------------- | -------------------------------------- |
| 可捕获 `DBCoreException` 及其子类                                          | 各模块异常继承 `DBCoreException`              |
| 可解析 `OperationResult`（PluginManager、SettingManager 返回值）             | 提供 `OperationResult`、`ResultInterface` |
| 可注入 `SupportManager` 查询模块清单                                         | 提供 `SupportManager`、`ModuleManifest`   |
| 不应依赖 `LifecycleInterface`、`ModuleManifest`、`ContextInterface` 做业务开发 | 上述为 DBCore 内部契约                        |


宿主通常不直接使用 Support，Support 主要被 DBCore 内部模块消费。

---

## 8.4 公共能力设计原则


| 原则    | 说明                           |
| ----- | ---------------------------- |
| 与业务无关 | 不 import Order、Product 等业务模型 |
| 多模块复用 | 被至少两个 DBCore 模块使用，或为全平台基础契约  |
| 不可变   | 值对象用 readonly、with* 派生       |
| 契约优先  | 通过 Interface 定义，实现类可替换       |


---

## 8.5 应下沉到 Support 的能力判断标准

### 准入条件（满足全部）


| 条件                | 说明                                |
| ----------------- | --------------------------------- |
| 被至少两个 DBCore 模块使用 | 或为全平台基础契约（如 `DBCoreException`）    |
| 不依赖业务模型           | 不 import Order、Product、Merchant 等 |
| 不包含产品专属规则         | 无 DBShop、DBMall 专属逻辑              |
| 属于基础设施性质          | 操作结果、异常、上下文、契约等                   |


### 排除条件（满足任一）


| 条件       | 应放置位置   |
| -------- | ------- |
| 仅被单一模块使用 | 该模块内部   |
| 依赖业务模型   | 宿主业务层   |
| 包含产品专属逻辑 | 宿主或业务模块 |
| 与具体业务强绑定 | 宿主或业务模块 |


---

## 8.6 典型使用场景


| 场景          | 说明                                                                                              |
| ----------- | ----------------------------------------------------------------------------------------------- |
| Manager 返回值 | PluginManager、SettingManager 返回 `OperationResult`，调用方通过 `isSuccess()`、`getMessage()` 判断         |
| 异常继承        | 各模块异常继承 `DBCoreException`，宿主可统一捕获                                                               |
| 生命周期        | Plugin 的 `PluginLifecycleInterface` 继承 `LifecycleInterface`，约定 install、enable、disable、uninstall |
| 模块注册        | 各模块 boot 阶段向 `SupportManager::register()` 注册 `ModuleManifest`                                   |
| 状态/标识       | 数据对象实现 `HasStatusInterface`、`HasIdentifierInterface`                                            |


---

## 8.7 错误示例：把业务特有逻辑写成公共工具


| 错误做法                                                                     | 问题                           | 正确做法                                  |
| ------------------------------------------------------------------------ | ---------------------------- | ------------------------------------- |
| Support 中新增 `OrderNumberGenerator::generate()`                           | 订单号格式与产品强绑定，Support 不应依赖订单业务 | 宿主业务模块实现                              |
| Support 中新增 `MoneyFormatter::format($amount, $currency)` 且包含人民币、多币种等业务规则 | 依赖业务规则，与产品强绑定                | 业务专属金额规则在宿主实现；纯数字格式化若多模块复用可考虑 Support |
| Support 中新增 `OrderStatusValidator::canRefund($order)`                    | 依赖 Order 模型，包含退款业务规则         | 宿主 RefundPolicy 或业务逻辑实现               |
| Support 中新增 `SkuParser::parse($sku)`                                     | 依赖商品业务模型，SKU 规则与产品强绑定        | 宿主商品模块实现                              |


---

## 8.8 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法


| 场景             | 做法                                                 |
| -------------- | -------------------------------------------------- |
| 各模块返回值         | 使用 `OperationResult` 或 `ResultInterface`           |
| 各模块异常          | 继承 `DBCoreException`                               |
| 具备生命周期的对象      | 实现 `LifecycleInterface` 或继承该契约的接口                  |
| 模块清单           | 向 `SupportManager::register()` 注册 `ModuleManifest` |
| 新增 Support 能力前 | 按 8.5 准入条件与排除条件判断                                  |


### 不推荐做法


| 场景           | 做法                                               | 原因                               |
| ------------ | ------------------------------------------------ | -------------------------------- |
| 宿主使用 Support | 直接依赖 `ModuleManifest`、`LifecycleInterface` 做业务开发 | 上述为 DBCore 内部契约，宿主应通过 Manager 调用 |
| 新增能力         | 仅被单一模块使用仍放入 Support                              | 应放在该模块内部                         |
| 值对象          | 提供 setter 修改内部状态                                 | 应保持不可变，用 with* 派生                |


### 禁止做法


| 做法                                         | 说明                |
| ------------------------------------------ | ----------------- |
| 在 Support 中定义 Order、Product、Merchant 等业务模型 | 业务模型属于宿主          |
| 在 Support 中实现订单号生成、金额格式化、SKU 解析等业务工具       | 业务工具属于宿主或业务模块     |
| 在 Support 中实现订单状态校验、退款规则等业务逻辑              | 业务逻辑属于宿主          |
| Support 依赖 Plugin、Setting、Audit 等上层模块      | Support 不依赖任何上层模块 |
| 不满足 8.5 准入条件即放入 Support                    | 需满足准入条件且不触发排除条件   |


