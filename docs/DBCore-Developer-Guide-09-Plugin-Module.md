# 第 9 章：Plugin 模块使用指南

---

## 9.1 定位

Plugin 模块提供插件发现、安装、启用、禁用、卸载等生命周期管理，以及导航、权限、路由、配置、迁移等扩展注入机制。插件通过 `manifest.json` 或 `plugin.json` 声明元数据，通过 ServiceProvider 注册扩展。

Plugin 是 DBCore 共享核心基础设施层的一部分。插件须遵守「宿主 → DBCore → 框架」的依赖方向，通过 DBCore 定义的扩展点注入能力，不能侵入 DBCore 或宿主内部实现。

---

## 9.2 插件系统能力

| 能力 | 说明 |
|------|------|
| 扩展无需修改 DBCore 源码 | 新能力以插件形式接入，无需 patch DBCore |
| 可在 DBShop、DBMall、DBErp 间复用 | 符合规范的插件可在 DBShop、DBMall、DBErp 中复用 |
| 按需启用 | install、enable、disable、uninstall，宿主按需加载 |
| 依赖声明 | Manifest 声明 dependencies，PluginManager 执行依赖检查 |
| 生命周期可审计 | 各动作前后派发事件，可记录审计 |

---

## 9.3 承载与不承载

| 承载 | 不承载 |
|------|--------|
| 插件发现（scan_paths、manifest 解析） | 插件内部的订单处理、库存扣减等业务逻辑 |
| 生命周期管理（install、enable、disable、uninstall） | 业务后台页面实现（由插件或宿主实现并注册） |
| 依赖检查 | 业务模型、业务表 |
| 事件派发 | |
| 扩展点机制（Setting、Navigation、Permission 等） | |

---

## 9.4 宿主接入方式

| 方式 | 说明 |
|------|------|
| 配置 | `config('dbcore.plugin.scan_paths')` 指定插件目录，默认 `plugins` |
| PluginManager | 注入 `PluginManagerInterface`，调用 all、find、install、enable、disable、uninstall；返回值 `OperationResult`，通过 isSuccess、getMessage、getData 判断 |
| 事件监听 | 监听 PluginInstalled、PluginEnabled、PluginDisabled、PluginUninstalled 等，做审计、缓存清理；监听方不修改 PluginManager 流程 |
| 后台 UI | 宿主实现插件管理页面，调用 PluginManager 执行生命周期动作 |

---

## 9.5 插件与核心层、宿主层的关系

```
宿主层
    │ 调用 PluginManager、监听 Plugin 事件
    ▼
Plugin 模块
    │ 插件通过扩展点注入
    ▼
DBCore 其他模块（Admin、Setting、Permission、Audit）
```

| 关系 | 说明 |
|------|------|
| 插件 → DBCore | 通过扩展点注入，不侵入 DBCore 内部 |
| 插件 → 宿主 | 可依赖宿主暴露的接口，不能假设宿主必有某业务模型 |
| 宿主 → Plugin | 通过 PluginManager 管理，监听 Plugin 事件 |
| 依赖方向 | 插件遵守「宿主 → DBCore → 框架」，不能修改 core、不能绕过权限 |

---

## 9.6 生命周期与扩展点

### 9.6.1 生命周期

| 阶段 | 说明 |
|------|------|
| 发现 | 扫描 scan_paths，解析 manifest，写入 PluginRegistry，不持久化 |
| install | Discovered → Installed，依赖检查，写入 PluginState，派发事件；已安装返回 skipped |
| enable | Installed → Enabled，依赖检查，派发事件；已启用返回 skipped；启用后插件 ServiceProvider 参与引导 |
| disable | Enabled → Disabled，派发事件；未启用返回 skipped |
| uninstall | 删除 PluginState；必须先 disable；启用状态下返回 failure |

### 9.6.2 扩展点原则

| 原则 | 说明 |
|------|------|
| Provider 注入 | 实现 SettingDefinitionProviderInterface、AdminNavigationProviderInterface 等，在 boot 中注册 |
| Event 联动 | 监听事件执行副作用，不反向修改事件源 |
| 不侵入内部 | 不修改 DBCore 或宿主内部类，不覆盖 core 文件 |
| 依赖声明 | Manifest 中声明 dependencies，未声明时不假设安装顺序 |
| 幂等 | 生命周期动作幂等，重复调用安全 |

---

## 9.7 插件与宿主业务代码协作

| 协作方式 | 说明 |
|----------|------|
| 插件注册菜单 | 实现 AdminNavigationProviderInterface，菜单指向的页面由插件或宿主实现 |
| 插件注册配置 | 实现 SettingDefinitionProviderInterface，scope `['type' => 'plugin', 'plugin' => 'xxx']` |
| 插件注册权限 | 通过 Permission 扩展点注册，宿主业务通过 Gate 检查 |
| 插件监听业务事件 | 监听宿主业务事件，执行通知、统计等，不修改业务状态 |
| 宿主调用插件 | 插件暴露 Service 或 Contract 时宿主可注入；不暴露时宿主不依赖插件内部 |

**边界**：插件不直接依赖 Order、Product 等宿主业务模型；若需联动，通过事件或宿主暴露的接口。

---

## 9.8 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 插件扩展配置 | 通过 Setting Provider 注册，scope 隔离 |
| 插件扩展菜单 | 通过 Admin NavigationProvider 注册 |
| 插件扩展权限 | 通过 Permission 扩展点注册 |
| 插件扩展路由、迁移 | 插件注册自身路由、提供 Migration |
| 插件联动 | 监听 Plugin 事件、业务事件，做审计、缓存清理、通知 |
| 依赖其他插件 | 在 Manifest 的 dependencies 中声明 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 扩展能力 | 直接修改 DBCore 或宿主源码 | 应通过扩展点注入 |
| 插件开发 | 假设宿主必有 Order、Product 等模型 | 插件应可独立运行，或通过接口解耦 |
| 依赖其他插件 | 未在 Manifest 中声明 dependencies | 安装顺序不保证 |
| 事件监听 | 在 Plugin 事件监听中修改 PluginManager 状态 | 事件仅作通知 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 覆盖、修改 core 文件 | 插件不能 patch DBCore |
| 绕过权限检查 | 插件必须遵守 Permission 校验 |
| 直接修改无关 package | 插件不能侵入其他包 |
| 在插件中实现订单处理、库存扣减等核心业务逻辑 | 核心业务属于宿主；插件提供扩展能力 |
| 强依赖宿主 Order、Product 等业务模型 | 应通过事件或接口解耦 |

---

## 9.9 插件开发边界

| 边界 | 说明 |
|------|------|
| 依赖方向 | 插件依赖 DBCore 扩展点，不依赖宿主业务模型（或通过接口解耦） |
| 扩展点 | 仅通过 DBCore 定义的 Provider、Event 等注入 |
| 配置隔离 | scope `['type' => 'plugin', 'plugin' => 'xxx']` |
| 依赖声明 | Manifest 的 dependencies 中声明，否则不假设安装顺序 |

---

## 9.10 常见误区

| 误区 | 正确理解 |
|------|----------|
| 插件可随意修改 DBCore | 只能通过扩展点注入 |
| 插件可绕过权限 | 必须遵守 Permission 校验 |
| 插件可写订单、库存等核心业务 | 核心业务属于宿主 |
| 插件可直接调用宿主 Order、Product | 应通过事件或接口解耦 |
| 插件可不声明依赖 | 依赖其他插件时必须在 Manifest 中声明 |
| 事件监听方可修改插件状态 | 事件仅作通知 |

---

## 9.11 风险与缓解

| 风险 | 缓解措施 |
|------|----------|
| 依赖未安装导致 install/enable 失败 | Manifest 声明 dependencies；宿主 UI 提示 |
| 插件 boot 异常导致应用无法启动 | 插件单元测试覆盖；宿主可提供安全模式跳过插件 |
| 多插件路由、权限标识冲突 | 插件使用唯一前缀（如 `plugin-name.xxx`） |
| uninstall 后 Migration、配置残留 | 插件在 PluginUninstalling 中清理；或文档明确宿主需手动清理 |
| 循环依赖（A 依赖 B，B 依赖 A） | 当前无检测；插件开发时避免 |
| 插件注册过高权限 | 宿主审核插件权限；Permission 不提供绕过扩展点 |
