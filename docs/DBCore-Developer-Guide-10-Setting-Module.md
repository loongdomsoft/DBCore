# 第 10 章：Setting 模块使用指南

---

## 10.1 定位

Setting 模块提供运行时可编辑的键值配置的存储与读写。采用定义驱动：所有可管理的设置项必须先通过 `SettingDefinitionProviderInterface` 注册定义，才能通过 `SettingManager` 读写。

Setting 存储配置键值，不存储业务实体。

---

## 10.2 配置 / 设置 / 业务数据的区别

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

**Setting 与 config**：config 来自文件，部署时确定；Setting 来自表，运行时可改。驱动启动、环境差异、敏感项用 config；后台可编辑的系统参数用 Setting。

---

## 10.3 承载与不承载

| 承载 | 不承载 |
|------|--------|
| 站点名称、客服邮箱、维护模式等系统参数 | 订单、商品、用户等业务实体 |
| 插件专属配置（plugin scope） | 订单金额、库存数量、结算比例等业务核心数据 |
| 应用级配置（app scope） | 业务流水、审计日志 |
| 运行时可编辑的键值 | 部署时确定的配置（应放 config） |

---

## 10.4 宿主使用方式

### 10.4.1 注册

实现 `SettingDefinitionProviderInterface`，`getGroups()` 返回 `SettingGroup`，`getDefinitions()` 返回 `SettingDefinition`。在 ServiceProvider 的 `boot()` 中 `SettingManager::registerProvider($this)`。

### 10.4.2 读写

| 操作 | 方法 | 未注册时 |
|------|------|----------|
| 读取 | `get($key, $default, $scope)` | 直接返回 $default |
| 写入 | `set($key, $value, $scope)` | 返回 failure |
| 判断 | `has($key, $scope)` | 返回 false |
| 删除 | `forget($key, $scope)` | 返回 skipped |

读取优先级：存储值 > definition default > $default。

### 10.4.3 作用域

| scope | 格式 | 存储键 |
|-------|------|--------|
| system | `['type' => 'system']` | 原始 key |
| app | `['type' => 'app', 'app' => 'dbshop']` | `app:dbshop:{key}` |
| plugin | `['type' => 'plugin', 'plugin' => 'my-plugin']` | `plugin:my-plugin:{key}` |

不传 scope 时默认为 system。不同 scope 下同一 key 互不干扰。

---

## 10.5 何时用 config，何时用 Setting

| 场景 | 使用 |
|------|------|
| 驱动启动、环境差异、敏感项 | config |
| 后台可编辑的系统参数 | Setting |
| 插件专属、运行时可改的参数 | Setting，plugin scope |
| 多产品独立配置 | Setting，app scope |
| 订单、商品、用户等业务实体 | 业务表 |

**判断**：需在后台「系统设置」中编辑且非业务实体 → Setting；仅部署时改 → config。

---

## 10.6 设置项设计原则

| 原则 | 说明 |
|------|------|
| 与业务无关 | 不存储订单、商品等业务数据 |
| 键名唯一 | 建议 `group.item` 格式（如 `site.name`） |
| 类型明确 | SettingDefinition 中指定 type |
| 默认值 | definition 中提供 default |
| 作用域 | 插件用 plugin scope，应用用 app scope |

---

## 10.7 典型场景与错误示例

### 典型场景

| 场景 | 做法 |
|------|------|
| 站点配置 | Provider 注册 site 分组、site.name 等；get/set('site.name') |
| 插件配置 | Provider 注册，scope `['type' => 'plugin', 'plugin' => 'xxx']` |
| 多应用配置 | get/set 时传入 scope `['type' => 'app', 'app' => 'dbshop']` |

### 错误示例：业务数据伪装成设置

| 错误做法 | 正确做法 |
|----------|----------|
| set('order.default_amount', 100) | 订单金额存业务表或由业务逻辑计算 |
| set('product.stock_alert', 10)（单商品） | 单商品阈值存商品表 |
| 用 Setting 存订单、商品、用户、商户 | 存业务表 |
| 用 Setting 存订单金额、库存数量、结算比例 | 存业务表或业务配置模块 |
| 用 Setting 存「当前活动订单数」 | 存业务表或缓存 |

**排除条件**（满足任一即为业务数据，不用 Setting）：参与业务计算、有状态流转、有关联关系、依赖 Order/Product 等业务模型。

---

## 10.8 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 注册设置 | 实现 SettingDefinitionProviderInterface，boot 中 registerProvider |
| 键名 | `group.item` 格式 |
| 作用域 | 插件用 plugin scope，应用用 app scope |
| 读写 | scope 保持一致 |
| 默认值 | definition 中提供 default |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 存储业务数据 | 用 Setting 存订单、商品、库存 | Setting 存配置键值 |
| 配置与设置混用 | 把部署时确定的配置放 Setting | 应放 config |
| 未注册即写入 | 直接 set 未注册的 key | 需先 registerProvider |
| 重复 key | 多个 Provider 注册相同 key | 抛出 SettingDefinitionException |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 在 Setting 中存储订单、商品、用户、商户等业务数据 | 业务数据属于业务表 |
| 在 Setting 中存储订单金额、库存数量、结算比例等业务核心数据 | 业务核心数据属于业务层 |
| 把业务流水、审计日志存 Setting | 应使用 Audit、业务表等专用存储 |
| 在 Setting 中存储未加密的敏感密钥 | 敏感项应放 .env 或加密存储 |
