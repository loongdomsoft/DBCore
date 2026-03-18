# 插件生命周期手册

本文档说明 DBCore Plugin 模块的生命周期动作定义、状态机、幂等规则、  
依赖检查和事件机制。面向插件开发者和宿主系统集成方。

---

## 一、状态机

插件在 DBCore 中经历以下状态流转：

```
                      install()              enable()
  ┌──────────┐     ┌──────────┐          ┌──────────┐
  │Discovered│────►│Installed │─────────►│ Enabled  │
  └──────────┘     └──────────┘          └────┬─────┘
                        ▲                     │
                        │                     │ disable()
                        │                     ▼
                        │              ┌──────────┐
                        │              │ Disabled  │
                        │              └────┬─────┘
                        │                   │
                        │   uninstall()     │
                        │◄──────────────────┘
                        ▼
                  ┌──────────────┐
                  │  Uninstalled │
                  └──────────────┘
```

### 状态枚举

定义于 `DBCore\Plugin\Enums\PluginStatus`：

| 枚举值 | 值 | 含义 |
|---|---|---|
| `Discovered` | `'discovered'` | 文件系统已发现，尚未安装（无持久化记录） |
| `Installed` | `'installed'` | 已安装但未启用 |
| `Enabled` | `'enabled'` | 已启用，参与应用引导 |
| `Disabled` | `'disabled'` | 已禁用，保留安装数据但不参与引导 |
| `Uninstalled` | `'uninstalled'` | 已卸载，安装数据已清理 |

### 状态判断方法

`PluginState` 的判断方法语义：

- `isInstalled()`：`Installed` 或 `Enabled` 时返回 `true`
- `isEnabled()`：仅 `Enabled` 时返回 `true`

> 注意：`Disabled` 状态下 `isInstalled()` 返回 `false`。  
> 这是设计约定——禁用被视为"已退出可用集合"。

---

## 二、生命周期动作

所有动作通过 `DBCore\Plugin\Managers\PluginManager` 执行，  
入口契约为 `PluginManagerInterface`。

### 2.1 install

**行为：** 将插件从 Discovered 状态写入 Installed。

**前置条件：**
- 插件已在注册表中被发现
- 依赖检查通过

**幂等规则：** 已安装（含已启用、已禁用）→ 返回 `skipped`

**副作用：**
- 写入 `PluginState`（status=installed, installed_at=当前时间）
- 派发 `PluginInstalling` 和 `PluginInstalled` 事件

### 2.2 enable

**行为：** 将插件从 Installed 状态切换为 Enabled。

**前置条件：**
- 插件已在注册表中被发现
- 插件已安装（`isInstalled()` 为 true）
- 依赖检查通过

**幂等规则：** 已启用 → 返回 `skipped`

**副作用：**
- 更新 `PluginState`（status=enabled, enabled_at=当前时间）
- 派发 `PluginEnabling` 和 `PluginEnabled` 事件

### 2.3 disable

**行为：** 将插件从 Enabled 状态切换为 Disabled。

**前置条件：**
- 插件已在注册表中被发现

**幂等规则：** 未启用（含未安装、已禁用） → 返回 `skipped`

**副作用：**
- 更新 `PluginState`（status=disabled）
- 派发 `PluginDisabling` 和 `PluginDisabled` 事件

### 2.4 uninstall

**行为：** 删除插件的持久化状态记录。

**前置条件：**
- 插件已在注册表中被发现
- 插件**不处于启用状态**（必须先 disable）

**幂等规则：** 未安装 → 返回 `skipped`

**安全约束：** 启用状态下直接 uninstall → 返回 `failure`（防止运行中插件被破坏）

**副作用：**
- 删除 `PluginState` 持久化记录
- 派发 `PluginUninstalling` 和 `PluginUninstalled` 事件

---

## 三、幂等总结

| 动作 | 已是目标状态 | 返回 |
|---|---|---|
| install | 已安装 | `skipped`（isSuccess = true） |
| enable | 已启用 | `skipped`（isSuccess = true） |
| disable | 未启用 | `skipped`（isSuccess = true） |
| uninstall | 未安装 | `skipped`（isSuccess = true） |

所有 `skipped` 结果的 `isSuccess()` 均为 `true`，调用方可安全忽略。

---

## 四、依赖检查

通过 `PluginManager::checkDependencies(string $plugin)` 执行。

**当前检查策略（最小实现）：**

- 遍历 `PluginManifest::getDependencies()` 中声明的每个依赖标识符
- 每个依赖插件必须：
  1. 在注册表中已被发现
  2. 在仓储中处于 `isInstalled()` 状态

**不满足时：** 返回 `failure`，`getData()` 中包含 `['missing' => [...]]`。

**调用时机：** install 和 enable 两个动作的执行前阶段。

### 当前阶段不包含

- 版本约束检查（如 `>=1.2.0`）
- 循环依赖检测
- 依赖卸载时的反向检查（即 A 依赖 B，卸载 B 不自动阻止）

---

## 五、事件机制

### 事件列表

所有事件位于 `DBCore\Plugin\Events\` 命名空间：

| 事件类 | 触发时机 |
|---|---|
| `PluginInstalling` | install 执行前，依赖检查通过后 |
| `PluginInstalled` | install 执行后，状态已持久化 |
| `PluginEnabling` | enable 执行前，依赖检查通过后 |
| `PluginEnabled` | enable 执行后，状态已持久化 |
| `PluginDisabling` | disable 执行前 |
| `PluginDisabled` | disable 执行后，状态已持久化 |
| `PluginUninstalling` | uninstall 执行前，安全检查通过后 |
| `PluginUninstalled` | uninstall 执行后，状态已删除 |

### 事件携带的数据

每个事件的构造方法签名相同：

```php
public function __construct(
    public readonly PluginManifest $plugin,    // 目标插件 Manifest
    public readonly ?PluginState   $state,     // 当前状态（首次安装时为 null）
    public readonly array          $payload,   // 操作附加参数
)
```

### 监听方使用建议

```php
// 在 ServiceProvider 或 EventServiceProvider 中注册
Event::listen(PluginInstalled::class, function (PluginInstalled $event) {
    // 记录审计日志
    // 发送通知
    // 初始化插件默认配置
});
```

**约束**：监听方不应修改 Manager 的操作流程，事件仅作通知用途。

---

## 六、数据对象

### PluginManifest

描述插件的声明信息（来自 manifest.json 文件）。

| 字段 | 类型 | 说明 |
|---|---|---|
| `name` | `string` | 插件唯一名称 |
| `version` | `string` | 版本号（SemVer） |
| `description` | `string` | 描述 |
| `dependencies` | `array` | 依赖插件标识符列表 |
| `providers` | `array` | ServiceProvider 类名列表 |
| `metadata` | `array` | 扩展元数据 |

### PluginState

描述插件的持久化运行状态。

| 字段 | 类型 | 说明 |
|---|---|---|
| `name` | `string` | 插件名称 |
| `status` | `string` | 状态值（对应 PluginStatus 枚举） |
| `version` | `?string` | 已安装版本 |
| `installedAt` | `?string` | 安装时间（ISO 8601） |
| `enabledAt` | `?string` | 启用时间（ISO 8601） |
| `extra` | `array` | 扩展字段 |

`PluginState` 是不可变值对象，派生新状态使用 `withStatus()` 方法。

---

## 七、当前阶段不包含的能力

以下能力已纳入设计预留，但当前阶段**未实现**：

- 插件 upgrade / 版本升级操作
- 插件依赖版本约束匹配
- 循环依赖检测
- 反向依赖检查（卸载被依赖插件时联动检查）
- 插件沙箱隔离 / 资源隔离
- 插件热加载 / 热卸载
- 远程插件市场下载与安装
- DatabasePluginRepository 持久化实现（当前在测试中使用 InMemoryPluginRepository）
