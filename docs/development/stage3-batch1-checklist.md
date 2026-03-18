# DBCore 第三阶段第一批 (Support, Plugin, Setting) 验收清单

**范围**: 本文档用于验收 DBCore 第三阶段第一批核心模块 (`Support`, `Plugin`, `Setting`) 的开发成果，确保其达到设计目标和质量标准，为进入第二批开发奠定基础。

**验收日期**: 2026年3月18日

---

## 1. 第一批目标回顾

本批次的核心目标是将 `Support`、`Plugin` 和 `Setting` 模块从“可运行内核”升级为“健壮的平台能力”，为后续业务系统和插件生态提供稳定、可扩展的基础设施。

---

## 2. Support 模块验收项

`Support` 模块作为平台公共内核，为其他模块提供基础抽象。

- [x] **契约定义**: `Contracts` 目录中已包含核心抽象。
    - [x] `ResultInterface`: 操作结果契约已定义 (`src/Support/Contracts/ResultInterface.php`)。
    - [x] `ContextInterface`: 上下文契约已定义 (`src/Support/Contracts/ContextInterface.php`)。
- [x] **核心实现**: 提供了标准实现。
    - [x] `OperationResult`: 已实现 `ResultInterface`，用于封装 Manager 操作的成功/失败状态、数据和消息 (`src/Support/Data/OperationResult.php`)。
    - [x] `AppContext` / `ModuleContext`: 已实现 `ContextInterface`，用于提供明确的上下文信息 (`src/Support/Contexts/`)。
- [x] **Manager 集成**: `SupportManager` 作为统一入口，提供创建上下文和结果对象的标准方法。
    - [x] `SupportManager::success()` / `SupportManager::error()` 方法已提供，用于创建标准化的 `OperationResult` 实例。
- [x] **可测试性**: 核心数据对象和上下文逻辑已通过单元测试验证。
    - [x] `AppContextTest` 和 `ModuleContextTest` 已存在并覆盖了基本功能。

---

## 3. Plugin 模块验收项

`Plugin` 模块负责管理插件的完整生命周期和注册机制。

- [x] **生命周期管理**: `PluginManager` 提供了完整的生命周期管理能力。
    - [x] `install(string $name)`: 插件安装逻辑已实现，包括事件分发 (`PluginInstalling`)。
    - [x] `uninstall(string $name)`: 插件卸载逻辑已实现。
    - [x] `enable(string $name)`: 启用插件逻辑已实现。
    - [x] `disable(string $name)`: 禁用插件逻辑已实现。
    - [x] 所有生命周期操作均返回 `OperationResult`，明确表示操作结果。
- [x] **状态管理**: 插件状态通过 `PluginState` DTO 和 `PluginStatus` Enum 进行管理。
    - [x] `PluginState` (`src/Plugin/Data/PluginState.php`) 封装了插件的当前状态。
    - [x] `PluginStatus` (`src/Plugin/Enums/PluginStatus.php`) 定义了所有可能的插件状态。
- [x] **信息获取**: 提供了多种方式获取插件信息。
    - [x] `PluginManager::find(string $name)`: 获取单个插件实例。
    - [x] `PluginManager::getPlugins()`: 获取所有插件列表。
    - [x] `PluginManager::getPluginState(string $name)`: 获取特定插件的状态。
- [x] **数据持久化**: 插件信息和状态通过 `PluginRepositoryInterface` 抽象进行持久化。
    - [x] `PluginRepositoryInterface` (`src/Plugin/Contracts/PluginRepositoryInterface.php`) 定义了数据访问契约。
- [x] **事件驱动**: 关键生命周期节点通过 Laravel 事件进行扩展。
    - [x] `PluginInstalling` 事件在安装前触发，允许其他部分挂载逻辑。
- [x] **可测试性**: 核心生命周期操作已通过特性测试验证。
    - [x] `PluginManagerInstallTest` 和 `PluginManagerEnableTest` 等测试用例已覆盖安装、启用等场景。

---

## 4. Setting 模块验收项

`Setting` 模块提供了一个定义驱动、支持多范围的健壮配置管理系统。

- [x] **定义驱动**: 配置项通过 `SettingDefinitionProviderInterface` 进行注册。
    - [x] `SettingManager::registerProvider(string $providerClass)`: 允许动态注册配置定义提供者。
    - [x] `SettingDefinition` (`src/Setting/Data/SettingDefinition.php`) 和 `SettingGroup` (`src/Setting/Data/SettingGroup.php`) 用于标准化配置项的定义。
- [x] **多范围支持**: 支持 `global`, `user`, `plugin` 等多种范围。
    - [x] `SettingScopeType` Enum (`src/Setting/Enums/SettingScopeType.php`) 定义了所有支持的范围。
    - [x] `SettingManager::get(string $key, mixed $scopeIdentifier = null)`: 获取配置值时可通过 `scopeIdentifier` 区分范围。
    - [x] `SettingManager::set(string $key, mixed $value, mixed $scopeIdentifier = null)`: 设置配置值时可通过 `scopeIdentifier` 区分范围。
- [x] **数据持久化**: 配置值通过 `ScopedSettingRepository` 进行隔离存储和检索。
    - [x] `ScopedSettingRepository` (`src/Setting/Repositories/ScopedSettingRepository.php`) 实现了按范围存取配置的逻辑。
- [x] **类型安全**: 配置项在定义时可指定类型，并在存取时自动转换。
    - [x] `SettingDefinition` 支持 `string`, `int`, `bool`, `array` 等类型。
- [x] **可测试性**: 核心功能如提供者注册、按范围存取等已通过特性测试验证。
    - [x] `SettingManagerRegisterProviderTest` 和 `SettingManagerScopeTest` 等测试用例已覆盖核心场景。

---

## 5. 测试验收项

- [x] **测试覆盖**: `Support`, `Plugin`, `Setting` 模块的核心功能路径已被测试覆盖。
- [x] **测试通过**: 运行 `vendor/bin/pest`，全部 229 个测试用例均已通过。
- [x] **测试隔离**: 测试用例遵循 `TestCase` 规范，确保了数据库等环境的隔离。

---

## 6. 文档验收项

- [x] **架构文档**: 已生成并检入核心架构文档。
    - [x] `docs/architecture/contracts.md`: 核心契约说明。
    - [x] `docs/architecture/module-collaboration.md`: 模块协作模式说明。
- [x] **开发指南**: 已生成并检入关键开发指南。
    - [x] `docs/development/manager-guidelines.md`: Manager 使用指南。
    - [x] `docs/development/plugin-lifecycle.md`: 插件生命周期开发指南。
    - [x] `docs/development/setting-definition-guide.md`: 配置定义开发指南。
- [x] **代码注释**: 主要的 Manager、Contract、Data 对象的 PHP 文件已包含符合规范的中文 PHPDoc 注释。

---

## 7. 风险复核项

- [ ] **性能风险**: `SettingManager` 在每次请求中可能会被多次调用，其内部的缓存机制（如有）需要评估，目前尚未发现性能瓶颈。
- [ ] **扩展点风险**: `Plugin` 模块的事件机制虽然灵活，但需要有明确的文档和示例约束开发者行为，防止滥用。当前文档已初步覆盖。
- [ ] **数据迁移风险**: `Plugin` 模块的 `uninstall` 操作目前仅移除数据，未考虑数据备份和恢复策略。这在生产环境中可能是一个风险点，需在后续版本中明确。

---

## 8. 进入第二批前确认项

- [x] **代码冻结**: 第一批范围内的模块 (`Support`, `Plugin`, `Setting`) 的公共 API (Contracts, Manager 方法) 已稳定，不再进行破坏性变更。
- [x] **主干同步**: 所有已验收代码均已合并到 `main` 分支。
- [x] **依赖清晰**: 第一批模块未对第二批（如 `Audit`, `Notification` 等）产生未明确的强依赖。

---

## 建议通过标准

**全部通过**:
所有 `验收项` 均标记为 `[x]`，`风险复核项` 已被评审并记录，`进入第二批前确认项` 已全部满足。

**结论**:
基于以上清单，DBCore 第三阶段第一批已完成既定目标，代码质量和文档完整性达到预期标准，风险可控。**建议通过验收，可以正式启动第二批模块的开发工作。**
