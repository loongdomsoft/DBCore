# 模块协作关系

本文档说明 DBCore 第三阶段第一批与第二批模块（Support / Plugin / Setting / Audit / Notification / Filesystem / Admin）的职责分工、  
依赖关系和协作方式，帮助后续开发者理解模块间的边界。

---

## 一、模块依赖关系

```
┌────────────────────────────────────────────────────────────┐
│                       宿主系统                               │
│              (DBShop / DBMall / DBErp)                      │
└──┬──────┬──────┬──────┬──────────────────────────────────┘
   │      │      │      │
   ▼      ▼      ▼      ▼
Admin  Audit  Notification  Filesystem
   │      │      │
   └──────┴──────┴──────────────────┐
                                    │
                         ┌──────────▼──────────┐
                         │  Plugin   │ Setting  │
                         └──────────┬──────────┘
                                    │
                              ┌─────▼─────┐
                              │  Support  │
                              └───────────┘
```

**依赖层级（从底到顶）**：

| 层级 | 模块 | 依赖 |
|------|------|------|
| L0 | Support | 无 |
| L1 | Plugin、Setting | Support |
| L2 | Audit、Notification、Filesystem | Support（`OperationResult`）|
| L3 | Admin | Support + 可选协作 Plugin / Setting / Audit / Notification |
| L4 | 宿主系统 | 所有 DBCore 模块 |

**关键规则**：
- L2 模块（Audit / Notification / Filesystem）互不依赖
- Admin（L3）通过 Provider 接口与 L1/L2 协作，不直接 import 其实现类
- Plugin 与 Setting 互不直接依赖

---

## 二、Support 提供的能力

Support 模块为其他模块提供以下公共基础设施：

| 能力 | 类/接口 | 消费方 |
|---|---|---|
| 统一操作结果 | `OperationResult` / `ResultInterface` | Plugin、Setting 的 Manager 返回值 |
| 生命周期契约 | `LifecycleInterface` | Plugin 的 `PluginLifecycleInterface` 继承 |
| 上下文值对象 | `AppContext` / `ModuleContext` / `ContextInterface` | SupportManager 持有，后续模块可读取 |
| 模块注册表 | `SupportManager` / `ModuleManifest` | 各模块向 SupportManager 注册自身清单 |
| 基础异常 | `DBCoreException` | 所有模块的异常基类 |
| 状态/标识契约 | `HasStatusInterface` / `HasIdentifierInterface` | 数据对象和枚举复用 |
| 模块状态枚举 | `ModuleStatus` | 模块可用性判断 |

---

## 三、Plugin 模块协作方式

Plugin 围绕 **Manager + Registry + Repository + Event** 四层协作。

### 3.1 核心协作流程

```
                        PluginManager (Managers/)
                              │
              ┌───────────────┼───────────────┐
              ▼               ▼               ▼
       PluginRegistry   PluginRepository   Dispatcher
       (内存注册表)     (持久化存储)       (事件派发)
```

- **PluginRegistry**：持有所有已发现插件的 Manifest 元信息，由扫描型 PluginManager 填充
- **PluginRepositoryInterface**：负责插件状态（`PluginState`）的持久化读写
- **Managers\PluginManager**：接收注册表和仓储的注入，执行 install / enable / disable / uninstall
- **Laravel Event Dispatcher**：在每个生命周期动作前后派发事件

### 3.2 数据对象

| 数据对象 | 产出方 | 消费方 |
|---|---|---|
| `PluginManifest` | PluginManifestReader 从文件系统读取 | PluginRegistry 存储、PluginManager 查询 |
| `PluginState` | PluginManager 在生命周期操作中创建 | PluginRepository 持久化、事件对象携带 |

### 3.3 事件

每个生命周期动作触发**前后两个事件**，共 8 个事件类：

| 动作 | 前置事件 | 后置事件 |
|---|---|---|
| install | `PluginInstalling` | `PluginInstalled` |
| enable | `PluginEnabling` | `PluginEnabled` |
| disable | `PluginDisabling` | `PluginDisabled` |
| uninstall | `PluginUninstalling` | `PluginUninstalled` |

每个事件携带 `PluginManifest`、`PluginState`（可为 null）和 `$payload`。  
监听方可用于审计日志、缓存清理、与宿主系统的联动等。

---

## 四、Setting 模块协作方式

Setting 围绕 **Provider + Definition + Scope + Repository** 四层协作。

### 4.1 核心协作流程

```
 SettingDefinitionProvider          SettingManager (Managers/)
        │                                 │
        │  registerProvider()              │
        └────────────────────►   definitions[] / groups[]
                                          │
                                ┌─────────┼──────────┐
                                ▼         ▼          ▼
                           Repository   Casters   ScopeResolver
                           (存储层)    (类型转换)  (作用域规范化)
```

- **SettingDefinitionProviderInterface**：宿主系统或插件实现此接口，注入分组和定义
- **SettingManager**：在 boot 阶段经 `registerProvider()` 聚合所有定义，运行期提供读写门面
- **SettingRepositoryInterface**：作用域感知的底层存储读写
- **SettingCasterInterface**：按定义类型执行自动转换
- **SettingScopeResolverInterface**：可选的作用域规范化委托

### 4.2 数据对象

| 数据对象 | 产出方 | 消费方 |
|---|---|---|
| `SettingDefinition` | Provider 实现类 | SettingManager 注册、读写时查询 |
| `SettingGroup` | Provider 实现类 | SettingManager 注册、管理界面展示 |

### 4.3 作用域隔离

Setting 模块通过 `scope` 数组实现键值的命名空间隔离：

| 类型 | scope 格式 | 存储键编码 |
|---|---|---|
| system | `['type' => 'system']` | 原始 key |
| app | `['type' => 'app', 'app' => 'dbshop']` | `app:dbshop:{key}` |
| plugin | `['type' => 'plugin', 'plugin' => 'my-plugin']` | `plugin:my-plugin:{key}` |

`ScopedSettingRepository` 负责将 scope 转换为前缀编码后委托旧版仓储存取。

---

## 五、模块边界约束

### 不允许跨越的边界

1. **Plugin 不直接调用 Setting 的 Manager 或 Repository**  
   插件自有配置通过 scope（`['type' => 'plugin', 'plugin' => 'xxx']`）隔离，  
   由宿主系统或插件自己的 ServiceProvider 注册 SettingDefinitionProvider。

2. **Setting 不感知 Plugin 生命周期**  
   Setting 不监听 Plugin 事件、不维护插件特有的配置初始化逻辑。  
   插件安装后的配置初始化由插件自身 Provider 中完成。

3. **Support 不依赖任何上层模块**  
   `OperationResult`、`ContextInterface`、`LifecycleInterface` 均不 import Plugin 或 Setting 的类。

4. **Manager 不跨模块持有引用**  
   `PluginManager` 只注入 `PluginRegistry` + `PluginRepositoryInterface`；  
   `SettingManager` 只注入 `SettingRepositoryInterface` + 可选的 `ScopeResolver` 和 `Casters`。

5. **事件只做通知，不做跨模块控制**  
   Plugin 事件的监听方可以执行副作用（如日志），但不应反向修改 Plugin 的状态流转。
