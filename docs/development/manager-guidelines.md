# Manager 层开发规范

本文档面向 DBCore 后续模块开发者，说明 Manager 层的职责定位、  
设计约定和关键使用规则。

---

## 一、Manager 的定位

Manager 是每个模块的**统一入口**，对外暴露该模块的核心能力。

- 调用方只需注入 Manager（或其 Contract），即可使用模块的全部公开功能
- Manager 通过构造注入协调 Repository、Registry、Dispatcher 等依赖
- Manager 本身不直接操作数据库、不渲染视图、不包含 UI 逻辑

### 当前已落地的 Manager

| Manager | 命名空间 | 职责 |
|---|---|---|
| `SupportManager` | `DBCore\Support\SupportManager` | 持有应用上下文、管理模块清单 |
| `PluginManager` | `DBCore\Plugin\Managers\PluginManager` | 插件生命周期管理（install/enable/disable/uninstall） |
| `SettingManager` | `DBCore\Setting\Managers\SettingManager` | 设置定义注册、带作用域的读写 |

---

## 二、什么时候写 Manager

**需要 Manager 的场景：**

- 模块对外暴露统一 API 入口（如 Plugin 管理、Setting 读写）
- 需要协调多个底层组件协作（如 Registry + Repository + Event）
- 需要返回 `OperationResult` 以传递统一的操作结果

**不需要 Manager 的场景：**

- 纯数据容器类（Data / DTO）→ 用数据对象
- 仅做单一数据读写 → 用 Repository
- 仅做事件派发 → 直接使用 Laravel Event
- 仅做类型转换或格式化 → 用 Caster 或专用工具类
- 临时辅助逻辑 → 放在 Manager 的 protected 方法中，不独立建类

---

## 三、Manager 与其他层的关系

```
            Contract (接口)
                │
                ▼
    ┌───── Manager ──────┐
    │                     │
    ▼         ▼           ▼
Repository  Event     Data Objects
 (存储)    (通知)     (值对象)
    │
    ▼
Exception
 (异常)
```

### 各层职责

| 层 | 职责 | 不应做的事 |
|---|---|---|
| **Contract** | 定义 Manager 的公开方法签名 | 不包含实现逻辑 |
| **Manager** | 协调各层完成操作，返回 `OperationResult` | 不直接操作数据库、不渲染 UI |
| **Repository** | 封装持久化读写 | 不包含业务校验逻辑 |
| **Data** | 承载不可变数据 | 不注入服务、不触发副作用 |
| **Event** | 通知外部系统 | 不反向修改操作流程 |
| **Exception** | 表达不可恢复的失败 | 不做流程控制 |

---

## 四、返回 OperationResult 的约定

### 应使用 OperationResult 的场景

- 生命周期动作（install / enable / disable / uninstall）
- 写入操作（set / forget / save）
- 需要向调用方传递结构化结果的操作

### 不应使用 OperationResult 的场景

- 简单查询（get / find / has）→ 直接返回值或 `null`
- 纯布尔判断（isInstalled / isEnabled）→ 直接返回 `bool`

### 三态使用规则

```php
// 操作成功
return OperationResult::success('安装成功。', $state->toArray());

// 操作失败（不可恢复的业务原因）
return OperationResult::failure('尚未安装，无法启用。');

// 幂等跳过（已是目标状态）
return OperationResult::skipped('已安装，跳过重复操作。');
```

**关键约定**：`skipped` 的 `isSuccess()` 返回 `true`。调用方如需区分 success 和 skipped，应检查 `getStatus()`。

---

## 五、Manager 的构造注入原则

Manager 的依赖一律通过构造方法注入，由 ServiceProvider 在容器中绑定。

```php
public function __construct(
    protected readonly PluginRegistry            $registry,
    protected readonly PluginRepositoryInterface $repository,
    protected readonly ?Dispatcher               $dispatcher = null,
) {}
```

**规则：**

1. 必需依赖使用 `readonly` 类型声明
2. 可选依赖标记为 nullable（如 `?Dispatcher`），不存在时静默跳过
3. 不在构造方法中执行副作用（如数据库查询、文件 I/O）
4. ServiceProvider 中以 singleton 绑定，保证请求内单例

---

## 六、禁止事项

1. **不允许引入 `*Service.php` 占位骨架**  
   所有模块入口统一使用 Manager，不创建空的 Service 类

2. **不允许 Manager 直接 `use Illuminate\Support\Facades\DB`**  
   数据库操作委托给 Repository

3. **不允许 Manager 互相注入**  
   PluginManager 不注入 SettingManager，反之亦然。  
   跨模块交互通过事件或宿主系统的应用层完成

4. **不允许在 Manager 中硬编码菜单、路由或配置**  
   这些应通过 Registry、Provider 或配置文件动态注入

5. **不允许 Manager 直接抛异常来传递可预期的业务失败**  
   使用 `OperationResult::failure()` 代替。  
   只有真正不可恢复的场景（如定义 key 冲突）才抛 Exception

---

## 七、新模块 Manager 开发模板

以下是新建模块 Manager 的推荐结构：

```php
namespace DBCore\NewModule\Managers;

use DBCore\NewModule\Contracts\NewModuleManagerInterface;
use DBCore\NewModule\Contracts\SomeRepositoryInterface;
use DBCore\Support\Results\OperationResult;

class NewModuleManager implements NewModuleManagerInterface
{
    public function __construct(
        protected readonly SomeRepositoryInterface $repository,
    ) {}

    public function doSomething(string $id, array $payload = []): OperationResult
    {
        // 1. 查询前置状态
        // 2. 前置条件检查 → 不满足则 failure / skipped
        // 3. 执行核心操作
        // 4. 返回 OperationResult::success()
    }
}
```

对应的 Contract 接口放在 `Contracts/NewModuleManagerInterface.php`，  
ServiceProvider 中注册 singleton 绑定。
