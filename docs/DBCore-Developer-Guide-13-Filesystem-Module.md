# 第 13 章：Filesystem 模块使用指南

---

## 13.1 定位

Filesystem 模块提供文件存储抽象、磁盘注册、路径生成、定位与 URL 解析。调用方传入文件内容或路径，Filesystem 负责物理存储与访问，不解析业务模型。

**职责边界**：提供物理存储与访问能力，不负责文件与业务对象的绑定规则、上传策略、业务级访问权限。文件与业务关联由调用方维护。

---

## 13.2 文件基础设施 / 文件业务语义 / 文件归属关系 三者边界

| 类型 | 归属 | 说明 |
|------|------|------|
| 文件基础设施 | DBCore Filesystem | 磁盘注册、存储驱动、路径生成、定位、URL 解析 |
| 文件业务语义 | 宿主 / 插件 | 商品主图、订单附件等业务含义；上传策略、类型校验、大小限制 |
| 文件归属关系 | 宿主 / 插件 | 文件与 Order、Product 等业务对象的关联；调用方将 path 或 FileReference 存入业务表 |

| 承载 | 不承载 |
|------|--------|
| 磁盘注册、存储驱动抽象 | 商品图片与商品的绑定规则 |
| 路径生成（system/app/plugin） | 上传类型、大小、数量等业务校验 |
| 文件引用、定位、URL 解析 | 文件与业务对象的关联逻辑、业务级访问权限 |

**分层**：宿主负责校验、path 规划、关联存储；Filesystem 负责物理存储与 URL 解析。不在 DBCore 中硬编码业务文件规则。

---

## 13.3 宿主使用方式

### 13.3.1 文件引用与 URL 解析

通过 `FilesystemManagerInterface` 注入，`makeReference()` 创建引用，`locate()` 获取本地路径，`url()` 解析访问 URL。

```php
use DBCore\Filesystem\Contracts\FilesystemManagerInterface;

$ref = $manager->makeReference(
    disk:       'public',
    path:       'products/123/main.jpg',
    visibility: 'public',
    metadata:   ['mime_type' => 'image/jpeg', 'size' => 1024],
);

$absolutePath = $manager->locate($ref);
$url = $manager->url($ref);

// 将 path 或 FileReference::toArray() 存入业务表
$product->image_path = $ref->getPath();
$product->save();
```

### 13.3.2 存储与读写

通过 `FilesystemManager` 的 `disk()` 获取 `FileStorageInterface`，或使用默认磁盘的 `put()`、`get()`、`exists()`、`delete()`。**前置条件**：宿主完成类型、大小校验；path 经清洗，禁止直接使用用户原始输入。

### 13.3.3 路径生成与扩展驱动

`PathGeneratorInterface` 提供 `forSystem()`、`forApp()`、`forPlugin()`。扩展驱动：`FilesystemManager::registerDriver($disk, $factory)`，工厂返回 `FileStorageInterface`。

---

## 13.4 文件元数据与业务数据

| 类型 | 归属 | 说明 |
|------|------|------|
| 文件元数据 | FileReference::metadata | mime_type、size 等，DBCore 透传不解析 |
| 业务数据 | 业务表 | 文件与业务对象的关联，由宿主维护 |

metadata 为附加信息，不替代业务表关联字段。业务表存 path 或引用，关联由宿主定义。

---

## 13.5 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 上传文件 | 宿主校验后 put()，makeReference() 创建引用，将 path 或引用存入业务表 |
| 路径规划 | PathGenerator 或业务约定，如 `products/{id}/main.jpg` |
| 访问 URL | url(FileReference) 解析，私有文件由实现类返回签名链接 |
| 扩展驱动 | 实现 FileStorageInterface，registerDriver 注册 |
| 业务关联 | 业务表存 path 或 FileReference::toArray()，关联由宿主维护 |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 不校验即上传 | 直接 put 用户上传内容 | 需在调用方完成类型、大小校验 |
| 用用户输入作 path | path 来自请求参数未清洗 | 路径穿越风险 |
| 在 DBCore 中定义业务路径规则 | 如「商品图片必须存 products/」 | 业务规则属于宿主 |
| 业务层直接操作存储驱动 | 绕过 FilesystemManager | 应通过统一入口 |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 在 Filesystem 模块中实现商品图片、订单附件等业务绑定规则 | 业务语义属于宿主 |
| 在 Filesystem 模块中实现上传类型、大小、数量等业务校验 | 业务校验属于宿主 |
| path 参数直接使用用户原始输入 | 必须清洗，防止路径穿越 |
| 业务层绕过 FilesystemManager 直接操作存储驱动 | 应通过 FilesystemManager / FileStorageInterface |
