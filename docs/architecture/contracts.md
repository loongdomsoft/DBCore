# 第一批公共契约总览

本文档汇总 DBCore 第三阶段第一批（Support / Plugin / Setting）已落地的全部 Contract 接口，  
面向后续模块开发者和宿主系统（DBShop / DBMall / DBErp）接入方。

---

## 一、Support 模块契约

Support 是 DBCore 的公共基线层，提供所有模块共用的基础契约。

### 1.1 ResultInterface

**命名空间**：`DBCore\Support\Contracts\ResultInterface`

定义操作结果对象的统一方法集合，所有 Manager 的操作返回值应实现此接口。

| 方法 | 返回值 | 说明 |
|---|---|---|
| `isSuccess()` | `bool` | 操作是否成功（`skipped` 也视为成功） |
| `getStatus()` | `string` | 状态标识：`success` / `failure` / `skipped` |
| `getMessage()` | `string` | 可读描述信息 |
| `getData()` | `array` | 操作产出的主体数据 |
| `getMeta()` | `array` | 附加元信息 |

**标准实现**：`DBCore\Support\Results\OperationResult`

三态语义约定：

- `success`：操作正常完成
- `failure`：操作失败，`isSuccess()` 返回 `false`
- `skipped`：幂等跳过（已是目标状态），`isSuccess()` 返回 `true`

### 1.2 ContextInterface

**命名空间**：`DBCore\Support\Contracts\ContextInterface`

约定上下文值对象的公共能力。上下文对象是不可变的，只封装运行时元信息。

| 方法 | 返回值 | 说明 |
|---|---|---|
| `toArray()` | `array` | 以数组形式返回上下文快照 |

**已有实现**：`AppContext`（应用上下文）、`ModuleContext`（模块调用上下文）。

### 1.3 LifecycleInterface

**命名空间**：`DBCore\Support\Contracts\LifecycleInterface`

约定具有完整生命周期的对象必须实现的四个标准动作。

| 方法 | 返回值 | 说明 |
|---|---|---|
| `install(array $payload = [])` | `ResultInterface` | 安装 |
| `enable(array $payload = [])` | `ResultInterface` | 启用 |
| `disable(array $payload = [])` | `ResultInterface` | 禁用 |
| `uninstall(array $payload = [])` | `ResultInterface` | 卸载 |

每个动作返回 `ResultInterface`，调用方通过结果判断状态，而不是依赖异常捕获。

### 1.4 ManagerInterface

**命名空间**：`DBCore\Support\Contracts\ManagerInterface`

空接口，作为平台所有 Manager 类的公共类型标识。  
用于 IoC 容器绑定时的类型检查或 `instanceof` 判断。

### 1.5 HasStatusInterface

**命名空间**：`DBCore\Support\Contracts\HasStatusInterface`

| 方法 | 返回值 | 说明 |
|---|---|---|
| `getStatus()` | `string` | 当前状态标识字符串 |
| `isActive()` | `bool` | 是否处于活跃/可用状态 |

适用于模块、插件等具有状态生命周期的对象。

### 1.6 HasIdentifierInterface

**命名空间**：`DBCore\Support\Contracts\HasIdentifierInterface`

| 方法 | 返回值 | 说明 |
|---|---|---|
| `getIdentifier()` | `string` | 全局唯一标识符 |

适用于需要被注册表寻址的对象（模块、插件、驱动等）。

---

## 二、Plugin 模块契约

### 2.1 PluginManagerInterface

**命名空间**：`DBCore\Plugin\Contracts\PluginManagerInterface`

插件生命周期管理器的统一入口。

| 方法 | 返回值 | 说明 |
|---|---|---|
| `all()` | `array<string, PluginManifest>` | 所有已发现插件 |
| `find(string $plugin)` | `?PluginManifest` | 按标识查找 |
| `getState(string $plugin)` | `?PluginState` | 获取持久化状态 |
| `isInstalled(string $plugin)` | `bool` | 是否已安装 |
| `isEnabled(string $plugin)` | `bool` | 是否已启用 |
| `install(string $plugin, array $payload = [])` | `OperationResult` | 安装 |
| `enable(string $plugin, array $payload = [])` | `OperationResult` | 启用 |
| `disable(string $plugin, array $payload = [])` | `OperationResult` | 禁用 |
| `uninstall(string $plugin, array $payload = [])` | `OperationResult` | 卸载 |

### 2.2 PluginRepositoryInterface

**命名空间**：`DBCore\Plugin\Contracts\PluginRepositoryInterface`

插件状态的持久化读写抽象。

| 方法 | 返回值 | 说明 |
|---|---|---|
| `all()` | `array<string, PluginState>` | 所有已持久化状态 |
| `find(string $plugin)` | `?PluginState` | 按标识查找状态 |
| `save(PluginState $state)` | `PluginState` | 保存（新增或更新） |
| `delete(string $plugin)` | `bool` | 删除状态记录 |

### 2.3 PluginLifecycleInterface

**命名空间**：`DBCore\Plugin\Contracts\PluginLifecycleInterface`

继承 `LifecycleInterface`，不新增方法。  
用于类型标识——在插件域内，将 Support 层的生命周期契约显式收口为 Plugin 专属。

---

## 三、Setting 模块契约

### 3.1 SettingManagerInterface

**命名空间**：`DBCore\Setting\Contracts\SettingManagerInterface`

设置模块的统一入口。

| 方法 | 返回值 | 说明 |
|---|---|---|
| `registerProvider(SettingDefinitionProviderInterface $provider)` | `void` | 注册定义提供者 |
| `getDefinitions(?string $group = null)` | `SettingDefinition[]` | 按分组或全量获取定义 |
| `getDefinition(string $key)` | `?SettingDefinition` | 按 key 获取单个定义 |
| `get(string $key, mixed $default = null, array $scope = [])` | `mixed` | 读取设置值 |
| `set(string $key, mixed $value, array $scope = [])` | `OperationResult` | 写入设置值 |
| `has(string $key, array $scope = [])` | `bool` | 判断是否存在存储值 |
| `forget(string $key, array $scope = [])` | `OperationResult` | 删除设置值 |

### 3.2 SettingDefinitionProviderInterface

**命名空间**：`DBCore\Setting\Contracts\SettingDefinitionProviderInterface`

宿主系统或插件实现此接口，向 SettingManager 注入设置分组和设置项定义。

| 方法 | 返回值 | 说明 |
|---|---|---|
| `getGroups()` | `SettingGroup[]` | 返回设置分组列表 |
| `getDefinitions()` | `SettingDefinition[]` | 返回设置项定义列表 |

### 3.3 SettingRepositoryInterface（作用域感知版）

**命名空间**：`DBCore\Setting\Contracts\SettingRepositoryInterface`

| 方法 | 返回值 | 说明 |
|---|---|---|
| `get(string $key, array $scope = [])` | `mixed` | 按作用域读取 |
| `set(string $key, mixed $value, array $scope = [])` | `bool` | 按作用域写入 |
| `has(string $key, array $scope = [])` | `bool` | 按作用域判断存在 |
| `forget(string $key, array $scope = [])` | `bool` | 按作用域删除 |

### 3.4 SettingCasterInterface

**命名空间**：`DBCore\Setting\Contracts\SettingCasterInterface`

| 方法 | 返回值 | 说明 |
|---|---|---|
| `cast(mixed $value, SettingDefinition $definition)` | `mixed` | 将原始值转换为目标类型 |

内置实现：`StringSettingCaster`、`IntegerSettingCaster`、`BooleanSettingCaster`。  
宿主系统可注册自定义 Caster 扩展更多类型。

### 3.5 SettingScopeResolverInterface

**命名空间**：`DBCore\Setting\Contracts\SettingScopeResolverInterface`

可选的作用域规范化器。若未注入，SettingManager 内置最小策略（空 scope → system）。

---

## 四、后续模块如何复用

第二批模块（Auth / Permission / Admin 等）开发时，应遵循以下原则：

1. **Manager 操作统一返回 `OperationResult`**，不自行定义新的 Result 类型
2. **具有生命周期的对象实现 `LifecycleInterface`**
3. **需要被注册表寻址的对象实现 `HasIdentifierInterface`**
4. **上下文值对象实现 `ContextInterface`**
5. **Manager 类实现 `ManagerInterface`** 作为类型标识
6. **新模块的 Setting 需求通过实现 `SettingDefinitionProviderInterface` 注入**，不直接操作数据库

```php
// 示例：后续模块注册设置定义
class AuthSettingProvider implements SettingDefinitionProviderInterface
{
    public function getGroups(): array
    {
        return [
            new SettingGroup(code: 'auth', name: '认证配置'),
        ];
    }

    public function getDefinitions(): array
    {
        return [
            new SettingDefinition(
                key: 'auth.session_lifetime',
                group: 'auth',
                label: '会话有效期（分钟）',
                type: 'integer',
                default: 120,
            ),
        ];
    }
}
```
