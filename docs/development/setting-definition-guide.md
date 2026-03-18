# 设置定义机制指南

本文档说明 DBCore Setting 模块的定义驱动机制，包括如何注册设置定义、  
读写行为约定、作用域隔离和类型转换，面向宿主系统和插件开发者。

---

## 一、核心概念

Setting 模块采用**定义驱动**设计：所有可管理的设置项必须先通过  
`SettingDefinitionProviderInterface` 注册定义，才能通过 `SettingManager` 读写。

### 两个核心数据对象

- **SettingGroup**：设置分组，用于在管理界面按分类组织设置项
- **SettingDefinition**：设置项定义，描述一个具体设置的键名、类型、默认值等元信息

---

## 二、SettingGroup 字段说明

| 字段 | 类型 | 说明 |
|---|---|---|
| `code` | `string` | 分组唯一标识，建议 snake_case（如 `mail`、`auth`） |
| `name` | `string` | 可读名称（中文），用于管理界面展示 |
| `description` | `string` | 分组描述 |
| `sort` | `int` | 排序权重，数值越小排越前 |
| `scope` | `array` | 适用的作用域约束，空数组表示不限制 |
| `metadata` | `array` | 附加元数据 |

---

## 三、SettingDefinition 字段说明

| 字段 | 类型 | 默认值 | 说明 |
|---|---|---|---|
| `key` | `string` | — | 设置键名，建议 `group.item` 格式（如 `mail.driver`） |
| `group` | `string` | — | 所属分组 code，对应 SettingGroup 的 code |
| `label` | `string` | — | 可读标签（中文），用于管理界面 |
| `type` | `string` | `'string'` | 值类型：`string` / `integer` / `boolean` / `array` / `json` |
| `default` | `mixed` | `null` | 默认值，存储层无值时的回退 |
| `scope` | `array` | `[]` | 适用的作用域约束 |
| `nullable` | `bool` | `true` | 是否允许值为 null |
| `visible` | `bool` | `true` | 在管理界面是否展示此设置项 |
| `metadata` | `array` | `[]` | 附加元数据（如 UI 控件提示、校验规则等） |

---

## 四、Provider 注册方式

### 4.1 实现 SettingDefinitionProviderInterface

```php
namespace App\Settings;

use DBCore\Setting\Contracts\SettingDefinitionProviderInterface;
use DBCore\Setting\Data\SettingDefinition;
use DBCore\Setting\Data\SettingGroup;

class SiteSettingProvider implements SettingDefinitionProviderInterface
{
    public function getGroups(): array
    {
        return [
            new SettingGroup(
                code: 'site',
                name: '站点配置',
                description: '站点基础信息配置',
                sort: 10,
            ),
        ];
    }

    public function getDefinitions(): array
    {
        return [
            new SettingDefinition(
                key: 'site.name',
                group: 'site',
                label: '站点名称',
                type: 'string',
                default: 'DBShop',
            ),
            new SettingDefinition(
                key: 'site.maintenance',
                group: 'site',
                label: '维护模式',
                type: 'boolean',
                default: false,
                nullable: false,
            ),
            new SettingDefinition(
                key: 'site.max_upload_size',
                group: 'site',
                label: '最大上传大小(MB)',
                type: 'integer',
                default: 10,
            ),
        ];
    }
}
```

### 4.2 在 ServiceProvider 中注册

```php
public function boot(): void
{
    $manager = $this->app->make(SettingManagerInterface::class);
    $manager->registerProvider(new SiteSettingProvider());
}
```

**注册时机**：在各模块 ServiceProvider 的 `boot()` 阶段完成。  
**约束**：同一个 key 只能注册一次，重复注册会抛出 `SettingDefinitionException`。

---

## 五、读取行为（get）

```php
$manager->get(string $key, mixed $default = null, array $scope = []): mixed
```

### 三级回退优先级

1. **存储层已有值**（Repository 中按 scope 隔离读取）
2. **SettingDefinition 定义的 default**
3. **调用方传入的 $default 参数**

### 行为细节

| 场景 | 行为 |
|---|---|
| key 已注册，存储层有值 | 返回存储值（经 Caster 转换） |
| key 已注册，存储层无值，definition 有 default | 返回 definition 的 default（经 Caster 转换） |
| key 已注册，存储层无值，definition 无 default | 返回调用方 `$default` |
| key **未注册** | 直接返回调用方 `$default`，不经过 Caster |

### 使用示例

```php
// 基本读取，有默认值
$siteName = $manager->get('site.name');              // 'DBShop'（来自 definition default）
$unknown  = $manager->get('unknown.key', 'fallback'); // 'fallback'（key 未注册）

// 指定作用域
$appSiteName = $manager->get('site.name', null, ['type' => 'app', 'app' => 'dbshop']);
```

---

## 六、写入行为（set）

```php
$manager->set(string $key, mixed $value, array $scope = []): OperationResult
```

### 行为细节

| 场景 | 返回 |
|---|---|
| key 已注册，写入成功 | `OperationResult::success()` |
| key **未注册** | `OperationResult::failure()` |
| nullable=false 且 value=null | `OperationResult::failure()` |
| 存储层写入失败 | `OperationResult::failure()` |

### 使用示例

```php
$result = $manager->set('site.name', '我的商城');

if ($result->isSuccess()) {
    // 写入成功
}

// 尝试写入未定义的 key
$result = $manager->set('undefined.key', 'value');
// $result->isSuccess() === false
// $result->getMessage() → "设置项 [undefined.key] 未在 SettingManager 中注册定义，无法写入。"
```

---

## 七、删除行为（forget）

```php
$manager->forget(string $key, array $scope = []): OperationResult
```

| 场景 | 返回 |
|---|---|
| key 已注册 | `OperationResult::success()` |
| key **未注册** | `OperationResult::skipped()` |

删除后，下次 `get()` 将回退到 definition 的 default 值。

---

## 八、判断行为（has）

```php
$manager->has(string $key, array $scope = []): bool
```

| 场景 | 返回 |
|---|---|
| key 已注册且存储层有值 | `true` |
| key 已注册但存储层无值 | `false` |
| key **未注册** | `false` |

---

## 九、作用域（Scope）

### 支持的作用域类型

定义于 `DBCore\Setting\Enums\SettingScopeType`：

| 类型 | scope 数组 | 用途 |
|---|---|---|
| System | `['type' => 'system']` | 系统全局，默认作用域 |
| App | `['type' => 'app', 'app' => 'dbshop']` | 应用/产品级隔离 |
| Plugin | `['type' => 'plugin', 'plugin' => 'my-plugin']` | 插件级隔离 |

### 默认行为

不传 scope 或传空数组时，`resolveScope()` 自动补全为 `['type' => 'system']`。

### 隔离机制

`ScopedSettingRepository` 通过键前缀编码实现隔离：

| 作用域 | 存储键 |
|---|---|
| system | `site.name` |
| app:dbshop | `app:dbshop:site.name` |
| plugin:my-plugin | `plugin:my-plugin:site.name` |

**不同作用域下同一 key 互不干扰：**

```php
$manager->set('site.name', '系统名');                                              // system
$manager->set('site.name', 'DBShop 名', ['type' => 'app', 'app' => 'dbshop']);    // app

$manager->get('site.name');                                                        // '系统名'
$manager->get('site.name', null, ['type' => 'app', 'app' => 'dbshop']);           // 'DBShop 名'
```

### SettingScopeResolverInterface

可选的作用域规范化委托。若注入到 SettingManager，所有 scope 参数会先经过 `resolve()` 规范化。  
未注入时使用内置最小策略（空 scope → system）。

---

## 十、类型转换（Caster）

读取时，SettingManager 根据 definition 的 `type` 字段匹配 Caster 进行自动转换。

### 内置 Caster

| type | Caster | 转换规则 |
|---|---|---|
| `string` | `StringSettingCaster` | 非 null 值转字符串，数组/对象 json_encode |
| `integer` | `IntegerSettingCaster` | `(int)` 强转，null 透传 |
| `boolean` | `BooleanSettingCaster` | 支持 `'true'`/`'false'`/`'yes'`/`'no'`/`'on'`/`'off'`/`'1'`/`'0'` |

### 自定义 Caster

实现 `SettingCasterInterface` 并在 SettingManager 构造时注入：

```php
$manager = new SettingManager(
    repository: $repo,
    casters: [
        'json' => new JsonSettingCaster(),  // 自定义类型
    ],
);
```

自定义 Caster 可覆盖内置同名 Caster。无匹配 Caster 时原值直接返回。

---

## 十一、获取定义

```php
// 获取所有已注册定义
$definitions = $manager->getDefinitions();

// 按分组筛选
$siteDefinitions = $manager->getDefinitions('site');

// 获取单个定义
$def = $manager->getDefinition('site.name');
if ($def !== null) {
    echo $def->getLabel(); // '站点名称'
}
```

---

## 十二、当前阶段不包含的能力

以下能力已纳入设计预留，但当前阶段**未实现**：

- 设置值的校验规则（validation rules）
- 设置变更事件（SettingChanged event）
- 设置导入/导出
- 管理后台 Filament 设置页面生成
- 设置值加密存储
- 多租户（tenant / merchant）级作用域
- 外部缓存层集成（Redis / Laravel Cache）
- SettingRegistry 独立提取（当前由 SettingManager 内部维护）
