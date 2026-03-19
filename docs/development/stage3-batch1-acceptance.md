# DBCore 第三阶段第一批（Support / Plugin / Setting）验收清单（修订正式版）

**文档版本**: 修订正式版  
**验收日期**: 2026 年 3 月 18 日  
**适用分支**: `main`

---

## 1. 范围说明

本文档为 DBCore 第三阶段第一批开发成果的正式验收清单，覆盖以下三个模块：

- **Support** — 平台公共基础层（契约、上下文、结果对象、异常基线）
- **Plugin** — 插件生命周期管理中心
- **Setting** — 定义驱动的多作用域设置系统

本文档 **不** 涉及 Admin、Auth、Permission、Filesystem、Audit、Notification 等模块。

文档所有路径、类名、方法签名、测试数字均基于当前仓库 `main` 分支真实代码逐一核对，不包含任何未实现的预期能力。

**核对说明**：本版修订对以下旧文档口径进行了纠正：

| 项目 | 旧 checklist 口径 | 真实代码 |
|------|-------------------|----------|
| OperationResult 路径 | `src/Support/Data/OperationResult.php` | `src/Support/Results/OperationResult.php` |
| 结果工厂方法归属 | `SupportManager::success()` / `SupportManager::error()` | `OperationResult::success()` / `failure()` / `skipped()` 静态方法 |
| Setting 作用域枚举值 | `global` / `user` / `plugin` | `system` / `app` / `plugin`（`SettingScopeType`） |
| `registerProvider` 参数类型 | `registerProvider(string $providerClass)` | `registerProvider(SettingDefinitionProviderInterface $provider)` |
| Setting 新版 Manager 方法集 | 含 `setMany` / `getGroup` / `all` / `clearCache` | 仅 `SettingManagerInterface` 定义的 8 个方法 |
| SettingRepositoryInterface 方法集（新版） | 含 `all()` / `clearCache()` | 仅 `get()` / `set()` / `has()` / `forget()`（作用域感知版） |
| 生命周期事件 | 仅提及 `PluginInstalling` | 完整 8 个事件类（4 对 before/after） |

---

## 2. 第一批目标回顾

第三阶段第一批的核心目标是将 Support、Plugin、Setting 模块从"可运行内核"升级为"健壮的平台能力"：

| 模块 | 目标定位 |
|------|----------|
| Support | 为所有模块提供统一的结果封装、上下文抽象、异常基线和模块元数据管理 |
| Plugin | 提供完整的插件发现、注册、生命周期管理（install / enable / disable / uninstall），基于事件驱动 |
| Setting | 提供定义驱动、多作用域、类型安全的配置管理系统，供平台及插件使用 |

---

## 3. Support 模块验收项

Support 模块作为平台公共内核，不承载业务逻辑，仅为其他模块提供基础抽象和共享数据结构。

### 3.1 公共契约

- [x] `ResultInterface`（`src/Support/Contracts/ResultInterface.php`）— 操作结果契约，定义 `isSuccess()` / `getStatus()` / `getMessage()` / `getData()` / `getMeta()` / `toArray()`
- [x] `ContextInterface`（`src/Support/Contracts/ContextInterface.php`）— 上下文契约，定义 `toArray()`
- [x] `ManagerInterface`（`src/Support/Contracts/ManagerInterface.php`）— Manager 标记接口
- [x] `LifecycleInterface`（`src/Support/Contracts/LifecycleInterface.php`）— 生命周期契约，定义 `install()` / `enable()` / `disable()` / `uninstall()`
- [x] `HasIdentifierInterface`（`src/Support/Contracts/HasIdentifierInterface.php`）— 标识符契约
- [x] `HasStatusInterface`（`src/Support/Contracts/HasStatusInterface.php`）— 状态契约

### 3.2 OperationResult

- [x] `OperationResult`（`src/Support/Results/OperationResult.php`）— 实现 `ResultInterface`
- [x] 提供三个静态工厂方法：`success()` / `failure()` / `skipped()`
- [x] 内部状态字段值为 `'success'` / `'failure'` / `'skipped'`
- [x] 支持 `data` 和 `meta` 附加数据
- [x] Plugin、Setting 的 Manager 操作均统一返回 `OperationResult`

> **纠正**：OperationResult 实际位于 `src/Support/Results/`，而非旧 checklist 中标注的 `src/Support/Data/`。结果工厂方法直接通过 `OperationResult::success()` / `failure()` / `skipped()` 调用，SupportManager 不承担此职责。

### 3.3 AppContext / ModuleContext

- [x] `AppContext`（`src/Support/Contexts/AppContext.php`）— 实现 `ContextInterface`，封装 `appName` / `environment` / `debug` / `extra`，提供 `isProduction()` 判断
- [x] `ModuleContext`（`src/Support/Contexts/ModuleContext.php`）— 实现 `ContextInterface`，封装 `module` / `source` / `operator` / `extra`

### 3.4 ModuleManifest 与 ModuleStatus

- [x] `ModuleManifest`（`src/Support/ModuleManifest.php`）— 模块元数据对象，提供 `identifier()` / `name()` / `version()` / `description()` / `status()` / `isAvailable()` / `withStatus()`
- [x] `ModuleStatus`（`src/Support/Enums/ModuleStatus.php`）— 枚举，包含 `Active` / `Inactive` / `Disabled` / `Pending`，提供 `isAvailable()` / `label()` 方法

### 3.5 SupportManager

- [x] `SupportManager`（`src/Support/SupportManager.php`）存在，定位为 Support 模块的轻量管理入口
- [x] 职责范围：持有 `AppContext`、管理 `ModuleManifest` 注册集合、提供模块查询
- [x] 公开方法：`context()` / `register(ModuleManifest)` / `manifest(string)` / `allManifests()` / `hasModule(string)` / `manifestsByStatus(ModuleStatus)` / `availableManifests()`
- [x] SupportManager 不包含 `success()` / `failure()` 等结果工厂方法，结果创建由 `OperationResult` 静态方法直接完成

> **纠正**：旧 checklist 中 `SupportManager::success()` / `SupportManager::error()` 不存在。SupportManager 仅管理 AppContext 和 ModuleManifest 集合。

### 3.6 异常基线

- [x] `DBCoreException`（`src/Support/Exceptions/DBCoreException.php`）— 全局基础异常
- [x] `InvalidConfigurationException`（`src/Support/Exceptions/InvalidConfigurationException.php`）— 配置无效异常
- [x] `RuntimeOperationException`（`src/Support/Exceptions/RuntimeOperationException.php`）— 运行时操作异常

### 3.7 通用 Trait

- [x] `HasName`（`src/Support/Concerns/HasName.php`）— 提供 `getName()` / `hasName()`

### 3.8 职责边界

- [x] Support 不持有任何业务逻辑
- [x] Support 不依赖 Plugin / Setting / Admin 等模块
- [x] Support 作为纯基础层，仅被其他模块引用

### 3.9 可测试性

- [x] `AppContextTest`（`tests/Unit/Support/Contexts/AppContextTest.php`）— 覆盖上下文构造、属性访问、`isProduction()` 等
- [x] `ModuleContextTest`（`tests/Unit/Support/Contexts/ModuleContextTest.php`）— 覆盖模块上下文构造、属性访问
- [x] `OperationResultTest`（`tests/Unit/Support/Results/OperationResultTest.php`）— 覆盖三种状态工厂、数据携带、`toArray()` 输出

---

## 4. Plugin 模块验收项

Plugin 模块负责管理插件的完整发现、注册与生命周期流程。

### 4.1 双 Manager 协作架构

当前 Plugin 采用分层双 Manager 设计：

| 类 | 路径 | 职责 |
|----|------|------|
| `PluginManager`（根级） | `src/Plugin/PluginManager.php` | 文件系统扫描与内存注册表管理（`scan()` / `all()` / `find()` / `enable()` / `disable()` / `isEnabled()` / `bootEnabled()`） |
| `PluginManager`（Managers/） | `src/Plugin/Managers/PluginManager.php` | 生命周期持久化管理，实现 `PluginManagerInterface` |

- Managers/ 级 PluginManager 是生命周期操作的统一入口
- 通过注入 `PluginRegistry` 获取发现结果
- 通过 `PluginRepositoryInterface` 完成状态持久化
- 通过可选注入的 `Dispatcher` 实现事件派发（null 时静默跳过，便于单元测试）

### 4.2 生命周期操作

Managers/ 级 `PluginManager` 提供以下生命周期方法，均返回 `OperationResult`：

- [x] `install(string $plugin, array $payload = [])`
  - 检查发现列表 → 幂等检查（已安装返回 `skipped`）→ 依赖检查 → 派发 `PluginInstalling` → 写入 `Installed` 状态 → 派发 `PluginInstalled`
- [x] `enable(string $plugin, array $payload = [])`
  - 检查发现列表 → 前置条件（必须已安装）→ 幂等检查（已启用返回 `skipped`）→ 依赖检查 → 派发 `PluginEnabling` → 更新为 `Enabled` → 派发 `PluginEnabled`
- [x] `disable(string $plugin, array $payload = [])`
  - 检查发现列表 → 幂等检查（未启用返回 `skipped`）→ 派发 `PluginDisabling` → 更新为 `Disabled` → 派发 `PluginDisabled`
- [x] `uninstall(string $plugin, array $payload = [])`
  - 检查发现列表 → 幂等检查（未安装返回 `skipped`）→ 安全检查（启用状态返回 `failure`，必须先禁用）→ 派发 `PluginUninstalling` → 删除持久化状态 → 派发 `PluginUninstalled`

### 4.3 幂等性

- [x] `install()`：已安装时返回 `OperationResult::skipped()`
- [x] `enable()`：已启用时返回 `OperationResult::skipped()`
- [x] `disable()`：未启用时返回 `OperationResult::skipped()`
- [x] `uninstall()`：未安装时返回 `OperationResult::skipped()`
- [x] 所有幂等场景不抛异常，不破坏调用方流程

### 4.4 PluginManifest / PluginState / PluginStatus

- [x] `PluginManifest`（根级 `src/Plugin/PluginManifest.php`）— 完整元数据对象，包含 `identifier` / `name` / `version` / `description` / `author` / `entryClass` / `dependencies` / `status` / `extra`
- [x] `PluginManifest`（Data 级 `src/Plugin/Data/PluginManifest.php`）— 轻量数据对象，包含 `name` / `version` / `description` / `dependencies` / `providers` / `metadata`，提供 `fromArray()` 静态工厂和 `toArray()`
- [x] `PluginState`（`src/Plugin/Data/PluginState.php`）— 状态数据对象，包含 `name` / `status` / `version` / `installedAt` / `enabledAt` / `extra`，提供 `fromArray()` / `withStatus()` / `toArray()` / `isInstalled()` / `isEnabled()`
- [x] `PluginStatus`（`src/Plugin/Enums/PluginStatus.php`）— String-backed 枚举，定义 `Discovered` / `Installed` / `Enabled` / `Disabled` / `Uninstalled`，提供 `isActive()` / `label()`
- [x] `PluginLifecycleAction`（`src/Plugin/Enums/PluginLifecycleAction.php`）— String-backed 枚举，定义 `Register` / `Boot` / `Install` / `Enable` / `Disable` / `Uninstall` / `Upgrade`

### 4.5 契约定义

- [x] `PluginManagerInterface`（`src/Plugin/Contracts/PluginManagerInterface.php`）— 定义 `all()` / `find()` / `getState()` / `isInstalled()` / `isEnabled()` / `install()` / `enable()` / `disable()` / `uninstall()`
- [x] `PluginRepositoryInterface`（`src/Plugin/Contracts/PluginRepositoryInterface.php`）— 定义 `all()` / `find()` / `save()` / `delete()`
- [x] `PluginLifecycleInterface`（`src/Plugin/Contracts/PluginLifecycleInterface.php`）

### 4.6 相关基础设施类

- [x] `AbstractPlugin`（`src/Plugin/AbstractPlugin.php`）— 实现 `PluginInterface`（`src/Contracts/PluginInterface.php`），提供 `register()` / `boot()` / `install()` / `uninstall()` / `upgrade()` 默认实现
- [x] `PluginRegistry`（`src/Plugin/PluginRegistry.php`）— 内存注册表，提供 `set()` / `add()` / `all()` / `find()`
- [x] `PluginManifestReader`（`src/Plugin/PluginManifestReader.php`）— 读取 `plugin.json` 清单文件（常量 `MANIFEST_FILE = 'plugin.json'`）
- [x] `PluginDiscoverer`（`src/Plugin/PluginDiscoverer.php`）— 插件发现器
- [x] `PluginLifecycle`（`src/Plugin/PluginLifecycle.php`）— 生命周期辅助类
- [x] 顶层 `PluginInterface`（`src/Contracts/PluginInterface.php`）— 定义 `getName()` / `getVersion()` / `register()` / `boot()` / `install()` / `uninstall()` / `upgrade(string $fromVersion)`

### 4.7 生命周期事件

当前仓库已实现完整的 8 个生命周期事件类（位于 `src/Plugin/Events/`），覆盖 install / enable / disable / uninstall 的前后配对：

| 事件类 | 路径 | 触发时机 |
|--------|------|----------|
| `PluginInstalling` | `src/Plugin/Events/PluginInstalling.php` | 安装前 |
| `PluginInstalled` | `src/Plugin/Events/PluginInstalled.php` | 安装后 |
| `PluginEnabling` | `src/Plugin/Events/PluginEnabling.php` | 启用前 |
| `PluginEnabled` | `src/Plugin/Events/PluginEnabled.php` | 启用后 |
| `PluginDisabling` | `src/Plugin/Events/PluginDisabling.php` | 禁用前 |
| `PluginDisabled` | `src/Plugin/Events/PluginDisabled.php` | 禁用后 |
| `PluginUninstalling` | `src/Plugin/Events/PluginUninstalling.php` | 卸载前 |
| `PluginUninstalled` | `src/Plugin/Events/PluginUninstalled.php` | 卸载后 |

每个事件携带 `PluginManifest`（Data 级）、`PluginState`（可 null）和 `payload` 数组。

> **纠正**：旧 checklist 仅提及 `PluginInstalling` 一个事件，实际仓库中 8 个事件类全部存在且均被 Managers/ 级 PluginManager 使用。

### 4.8 依赖检查

- [x] `checkDependencies(string $plugin)` 方法存在（Managers/ 级 PluginManager），返回 `OperationResult`
- [x] 检查策略：声明的每个依赖插件必须在已发现列表中存在且已安装
- [x] 不满足时返回 `failure`，`data` 中包含 `missing` 数组
- [x] `install()` 和 `enable()` 流程中均调用依赖检查

### 4.9 异常体系

- [x] `PluginException`（`src/Plugin/Exceptions/PluginException.php`）— 基础异常
- [x] `InvalidPluginException`（`src/Plugin/Exceptions/InvalidPluginException.php`）
- [x] `PluginAlreadyExistsException`（`src/Plugin/Exceptions/PluginAlreadyExistsException.php`）
- [x] `PluginDependencyException`（`src/Plugin/Exceptions/PluginDependencyException.php`）
- [x] `PluginLifecycleException`（`src/Plugin/Exceptions/PluginLifecycleException.php`）
- [x] `PluginNotFoundException`（`src/Plugin/Exceptions/PluginNotFoundException.php`）

### 4.10 可测试性

- [x] `PluginManagerInstallTest`（`tests/Feature/Plugin/PluginManagerInstallTest.php`）— 覆盖安装正常路径、幂等、未发现、依赖缺失等场景
- [x] `PluginManagerEnableTest`（`tests/Feature/Plugin/PluginManagerEnableTest.php`）— 覆盖启用正常路径、幂等、未安装前置条件等场景
- [x] `PluginManagerDisableTest`（`tests/Feature/Plugin/PluginManagerDisableTest.php`）— 覆盖禁用正常路径、幂等场景
- [x] `PluginManagerUninstallTest`（`tests/Feature/Plugin/PluginManagerUninstallTest.php`）— 覆盖卸载正常路径、幂等、启用状态阻止卸载等场景
- [x] `PluginManagerTest`（`tests/Feature/Plugin/PluginManagerTest.php`）— 覆盖根级 PluginManager 扫描与注册功能
- [x] `PluginManifestReaderTest`（`tests/Feature/Plugin/PluginManifestReaderTest.php`）
- [x] `PluginRegistryTest`（`tests/Feature/Plugin/PluginRegistryTest.php`）
- [x] `PluginManifestTest`（`tests/Unit/Plugin/Data/PluginManifestTest.php`）— Data 级 Manifest 单元测试
- [x] `PluginStateTest`（`tests/Unit/Plugin/Data/PluginStateTest.php`）— PluginState 单元测试
- [x] `InMemoryPluginRepository`（`tests/Feature/Plugin/InMemoryPluginRepository.php`）— 测试用内存仓储实现，隔离持久化层

---

## 5. Setting 模块验收项

Setting 模块提供定义驱动、多作用域、类型安全的配置管理系统。

### 5.1 定义驱动机制

- [x] `SettingDefinitionProviderInterface`（`src/Setting/Contracts/SettingDefinitionProviderInterface.php`）— 定义提供者契约，声明 `getGroups(): SettingGroup[]` / `getDefinitions(): SettingDefinition[]`
- [x] `SettingDefinition`（`src/Setting/Data/SettingDefinition.php`）— 设置项定义数据对象
  - 属性：`key` / `group` / `label` / `type` / `default` / `scope` / `nullable` / `visible` / `metadata`
  - 类型支持：`'string'` / `'integer'` / `'boolean'` / `'array'` / `'json'`
- [x] `SettingGroup`（`src/Setting/Data/SettingGroup.php`）— 设置分组数据对象
  - 属性：`code` / `name` / `description` / `sort` / `scope` / `metadata`
- [x] `registerProvider()` 接收 `SettingDefinitionProviderInterface` **实例**（非类名字符串），聚合 provider 的 groups 与 definitions；key 重复时抛出 `SettingDefinitionException`

> **纠正**：旧 checklist 中 `registerProvider(string $providerClass)` 签名错误。真实签名为 `registerProvider(SettingDefinitionProviderInterface $provider): void`，接收接口实例。

### 5.2 SettingManager 架构

当前仓库存在两个 SettingManager：

| 类 | 路径 | 定位 |
|----|------|------|
| `DBCore\Setting\SettingManager` | `src/Setting/SettingManager.php` | 旧版存量 Manager，供过渡使用 |
| `DBCore\Setting\Managers\SettingManager` | `src/Setting/Managers/SettingManager.php` | 新版定义驱动 Manager，实现 `SettingManagerInterface`，为第三阶段标准入口 |

**Managers/ 级 `SettingManager`（新版）** 实现 `SettingManagerInterface`，公开方法如下：

- [x] `registerProvider(SettingDefinitionProviderInterface $provider): void` — 注册定义提供者
- [x] `getDefinitions(?string $group = null): SettingDefinition[]` — 获取定义列表，可按分组过滤
- [x] `getDefinition(string $key): ?SettingDefinition` — 获取单个定义
- [x] `get(string $key, mixed $default = null, array $scope = []): mixed` — 读取设置值，带默认值回退和类型转换
- [x] `set(string $key, mixed $value, array $scope = []): OperationResult` — 写入设置值
- [x] `has(string $key, array $scope = []): bool` — 判断设置是否存在
- [x] `forget(string $key, array $scope = []): OperationResult` — 删除设置值
- [x] `resolveScope(array $scope = []): array` — 规范化作用域

> **纠正**：旧版文档中列出的 `setMany()` / `getGroup()` / `all()` / `clearCache()` 方法**不属于** Managers/ 级新版 SettingManager，它们仅存在于根级旧版 `src/Setting/SettingManager.php` 中。`SettingManagerInterface` 契约未定义这些方法。

**根级 `SettingManager`（旧版）** 提供以下过渡方法（不实现 `SettingManagerInterface`）：

- `get(string $key, mixed $default = null): mixed`
- `getOrFail(string $key): mixed`
- `set(string $key, mixed $value, ?string $type = null): void`
- `setMany(array $items): void`
- `has(string $key): bool`
- `forget(string $key): void`
- `all(?string $prefix = null): array`
- `getGroup(string $group): array`
- `repository(): SettingRepositoryInterface`
- `clearCache(): void`

### 5.3 作用域能力

**当前第一批实际实现口径**：作用域枚举为 `SettingScopeType`（`src/Setting/Enums/SettingScopeType.php`），定义如下三个值：

| 枚举 Case | 值 | 含义 |
|-----------|------|------|
| `System` | `'system'` | 系统全局作用域（默认兜底） |
| `App` | `'app'` | 产品/应用作用域（DBShop / DBMall / DBErp） |
| `Plugin` | `'plugin'` | 插件作用域 |

scope 数组格式约定：
- system 级：`['type' => 'system']`
- app 级：`['type' => 'app', 'app' => 'dbshop']`
- plugin 级：`['type' => 'plugin', 'plugin' => 'example-plugin']`

- [x] `resolveScope()` 在未传入 `type` 时默认补全为 `'system'`
- [x] 支持注入 `SettingScopeResolverInterface`（`src/Setting/Contracts/SettingScopeResolverInterface.php`）自定义规范化策略

> **纠正**：旧 checklist 中写的 `global` / `user` / `plugin` 与真实代码不一致。当前实现为 `system` / `app` / `plugin`。

### 5.4 默认值回退

- [x] 回退优先级（由高到低）：Repository 存储值 → SettingDefinition 定义默认值 → 调用方传入的 `$default`
- [x] definition 不存在时直接返回 `$default`，不抛异常

### 5.5 类型转换

- [x] 内置 Caster：`StringSettingCaster` / `IntegerSettingCaster` / `BooleanSettingCaster`（均位于 `src/Setting/Casters/`）
- [x] 所有 Caster 实现 `SettingCasterInterface`（`src/Setting/Contracts/SettingCasterInterface.php`），声明 `cast()` / `type()` 方法
- [x] 构造时支持通过 `$casters` 参数注入额外 Caster 并覆盖内置实现
- [x] 无匹配 Caster 时原值返回，不强制转换

### 5.6 nullable 语义

- [x] `SettingDefinition` 包含 `nullable` 属性，通过 `isNullable()` 访问
- [x] `set()` 时若 `nullable = false` 且传入 `null`，返回 `OperationResult::failure()`
- [x] nullable 校验在写入阶段执行，读取阶段不阻断

### 5.7 持久化与仓储

**模块级 SettingRepositoryInterface**（新版，作用域感知）：

- [x] `SettingRepositoryInterface`（`src/Setting/Contracts/SettingRepositoryInterface.php`）— 定义 `get(string $key, array $scope = [])` / `set(string $key, mixed $value, array $scope = []): bool` / `has(string $key, array $scope = []): bool` / `forget(string $key, array $scope = []): bool`

> **纠正**：模块级 `SettingRepositoryInterface` 只有 4 个方法（均带 `$scope` 参数），不含 `all()` / `clearCache()`。

**实现类**：

- [x] `DatabaseSettingRepository`（`src/Setting/Repositories/DatabaseSettingRepository.php`）— 基于 `core_settings` 表的数据库实现，内置内存缓存
- [x] `ScopedSettingRepository`（`src/Setting/Repositories/ScopedSettingRepository.php`）— 作用域感知仓储
- [x] `Setting` Model（`src/Setting/Models/Setting.php`）— 关联 `core_settings` 表
- [x] `SettingItem` DTO（`src/Setting/DTOs/SettingItem.php`）

**遗留层**：

- [x] 顶层 `SettingRepositoryInterface`（`src/Contracts/SettingRepositoryInterface.php`）仍保留，与模块级契约独立，供旧版 SettingManager 使用

### 5.8 异常体系

- [x] `SettingException`（`src/Setting/Exceptions/SettingException.php`）— 基础异常
- [x] `SettingDefinitionException`（`src/Setting/Exceptions/SettingDefinitionException.php`）— key 重复等定义错误
- [x] `SettingNotFoundException`（`src/Setting/Exceptions/SettingNotFoundException.php`）
- [x] `SettingScopeException`（`src/Setting/Exceptions/SettingScopeException.php`）

### 5.9 可测试性

- [x] `SettingManagerRegisterProviderTest`（`tests/Feature/Setting/SettingManagerRegisterProviderTest.php`）— 覆盖 provider 注册、key 重复检测
- [x] `SettingManagerGetTest`（`tests/Feature/Setting/SettingManagerGetTest.php`）— 覆盖读取存储值、默认值回退、类型转换
- [x] `SettingManagerSetTest`（`tests/Feature/Setting/SettingManagerSetTest.php`）— 覆盖写入、nullable 校验、未注册 key 拒绝
- [x] `SettingManagerScopeTest`（`tests/Feature/Setting/SettingManagerScopeTest.php`）— 覆盖作用域隔离读写
- [x] `SettingManagerTest`（`tests/Feature/Setting/SettingManagerTest.php`）— 覆盖根级 SettingManager 的 `getOrFail` 等场景
- [x] `DatabaseSettingRepositoryTest`（`tests/Feature/Setting/DatabaseSettingRepositoryTest.php`）— 覆盖数据库层读写
- [x] `SettingContainerBindingTest`（`tests/Feature/Setting/SettingContainerBindingTest.php`）— 覆盖容器绑定正确性
- [x] `SettingDefinitionTest`（`tests/Unit/Setting/Data/SettingDefinitionTest.php`）— 覆盖定义数据对象
- [x] `SettingGroupTest`（`tests/Unit/Setting/Data/SettingGroupTest.php`）— 覆盖分组数据对象

---

## 6. 测试验收项

- [x] **测试总数**：运行 `vendor/bin/pest`，全部 **229 个测试** 通过（459 assertions）
- [x] **Support 测试覆盖**：`AppContextTest` / `ModuleContextTest` / `OperationResultTest` 通过
- [x] **Plugin 测试覆盖**：Install / Enable / Disable / Uninstall / Registry / ManifestReader / Manifest / State 相关测试用例通过
- [x] **Setting 测试覆盖**：RegisterProvider / Get / Set / Scope / ContainerBinding / DatabaseRepository / Definition / Group 相关测试用例通过
- [x] **Baseline 未被破坏**：无回归失败
- [x] **测试隔离**：使用 `InMemoryPluginRepository`（`tests/Feature/Plugin/InMemoryPluginRepository.php`）等 fake 实现，Feature 测试基于 `TestCase` 规范，数据库测试使用 migration 隔离

---

## 7. 文档验收项

| 文档 | 路径 | 状态 |
|------|------|------|
| 核心契约说明 | `docs/architecture/contracts.md` | ✅ 已存在 |
| 模块协作模式 | `docs/architecture/module-collaboration.md` | ✅ 已存在 |
| 核心模块总览 | `docs/architecture/core-modules.md` | ✅ 已存在 |
| 边界定义 | `docs/architecture/dbcore-boundaries.md` | ✅ 已存在 |
| 架构概览 | `docs/architecture/overview.md` | ✅ 已存在 |
| 插件规则 | `docs/architecture/plugin-rules.md` | ✅ 已存在 |
| Manager 使用指南 | `docs/development/manager-guidelines.md` | ✅ 已存在 |
| 插件生命周期指南 | `docs/development/plugin-lifecycle.md` | ✅ 已存在 |
| 配置定义开发指南 | `docs/development/setting-definition-guide.md` | ✅ 已存在 |
| 第一批验收清单（草稿版） | `docs/development/stage3-batch1-checklist.md` | ✅ 已存在 |

- [x] 关键 Manager、Contract、Data 对象的 PHP 文件包含符合规范的中文 PHPDoc 注释
- [x] 文档内容与当前代码一致，不包含未实现的虚构能力

---

## 8. 风险复核项

以下为当前已知的非阻塞风险，不影响本批次验收通过，但需在后续版本中跟进：

- [ ] **Setting 缓存/性能风险**：Managers/ 级 SettingManager 的 `forgetCache()` 为预留空实现，尚未接入外部 Cache 层（如 Redis / Laravel Cache）。在高读取频率场景下，每次 `get()` 都会穿透到 Repository 层。需在后续迭代中评估是否接入缓存机制。
- [ ] **Plugin 生命周期事件扩展边界风险**：8 个事件类灵活度高，但缺少对监听者行为的显式约束文档。恶意或不当的 Listener 可能影响生命周期流程稳定性。建议后续补充 Listener 编写规范示例。
- [ ] **Plugin uninstall 数据备份策略缺失**：当前 `uninstall()` 直接通过 `repository->delete()` 移除状态记录，未提供数据备份或恢复机制。生产环境下需在后续版本评估是否引入卸载前数据快照能力。
- [ ] **Setting scope 演进风险**：当前 `SettingScopeType` 定义 `System` / `App` / `Plugin` 三个作用域。后续若需支持 `User` 级作用域，需评估 `resolveScope()` 和 `ScopedSettingRepository` 的扩展方案。
- [ ] **双 Manager 共存过渡**：Plugin 和 Setting 各存在根级与 Managers/ 级两个同名 Manager。根级定位为存量过渡或文件系统操作入口，Managers/ 级为第三阶段标准入口。需在后续明确废弃时间线或合并策略，避免调用方混淆。

---

## 9. 进入第二批前确认项

- [x] **公共 API 基本稳定**：Support / Plugin / Setting 的 Contracts 和 Manager 方法签名已稳定，不再进行破坏性变更
- [x] **无 `*Service.php` 占位骨架恢复**：仓库中未出现已删除的 `*Service.php` 占位文件
- [x] **无 deprecated 代理文件回流**：未发现已清理的废弃代理文件被重新引入
- [x] **测试与文档已收口**：229 项测试全部通过，文档文件齐全且与代码一致
- [x] **无第二批未明确强耦合**：第一批模块（Support / Plugin / Setting）对 Admin / Auth / Permission / Filesystem / Audit / Notification 无直接强依赖
- [x] **主干同步**：所有已验收代码位于 `main` 分支
- [x] **可回溯**：第一批完成节点可通过当前 `main` 分支 HEAD 确定

---

## 10. 建议通过标准

**通过条件**：

1. 第 3 ~ 5 节所有验收项标记为 `[x]`
2. 第 6 节测试验收全部通过
3. 第 7 节文档验收全部就位
4. 第 8 节风险为非阻塞项，已记录并可追踪
5. 第 9 节进入第二批前确认项全部满足

**结论**：

基于当前仓库 `main` 分支的真实代码、测试结果和文档状态，DBCore 第三阶段第一批（Support / Plugin / Setting）已完成既定目标。公共契约稳定、生命周期操作完备且幂等、设置系统定义驱动且作用域隔离，测试覆盖核心路径（229 tests, 459 assertions），文档与代码一致。风险项均为非阻塞性质，已记录待跟进。

**建议结论：通过验收，第三阶段第一批开发任务完成，可正式启动第二批模块开发。**
