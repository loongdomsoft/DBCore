# Filesystem 文件系统模块

<cite>
**本文档引用的文件**
- [FilesystemManager.php](file://src/Filesystem/Managers/FilesystemManager.php)
- [LaravelFilesystemAdapter.php](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php)
- [LocalFileStorage.php](file://src/Filesystem/Drivers/LocalFileStorage.php)
- [DefaultPathGenerator.php](file://src/Filesystem\Support/DefaultPathGenerator.php)
- [DefaultFileLocator.php](file://src/Filesystem\Support/DefaultFileLocator.php)
- [DefaultFileUrlResolver.php](file://src/Filesystem\Support/DefaultFileUrlResolver.php)
- [FilesystemManagerInterface.php](file://src/Filesystem/Contracts/FilesystemManagerInterface.php)
- [FileVisibility.php](file://src/Filesystem/Enums/FileVisibility.php)
- [FileReference.php](file://src/Filesystem/Data/FileReference.php)
- [FileNotFoundException.php](file://src/Filesystem/Exceptions/FileNotFoundException.php)
- [FilesystemManagerTest.php](file://tests/Feature/Filesystem/FilesystemManagerTest.php)
- [DefaultPathGeneratorTest.php](file://tests/Unit/Filesystem/Support/DefaultPathGeneratorTest.php)
- [dbcore.php](file://config/dbcore.php)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能考量](#性能考量)
8. [故障排查指南](#故障排查指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件系统模块围绕统一文件访问接口设计，采用适配器模式整合 Laravel 原生文件系统，提供路径生成、文件定位与 URL 解析的标准化入口。模块包含以下关键能力：
- 统一文件引用对象：FileReference
- 路径生成策略：DefaultPathGenerator
- 文件定位算法：DefaultFileLocator（基于 Laravel Storage::disk()->path）
- URL 解析策略：DefaultFileUrlResolver（基于 Laravel Storage::disk()->url）
- 可见性控制：FileVisibility（public/private）
- 存储驱动适配：LaravelFilesystemAdapter（适配任意 Laravel 磁盘，如 local、s3、oss 等）
- 本地存储驱动：LocalFileStorage（基于 Laravel Filesystem）

该模块不直接承担业务上传流程，而是通过 FilesystemManager 聚合上述组件，为上层服务提供稳定、可扩展的文件访问能力。

## 项目结构
文件系统模块位于 src/Filesystem 下，按职责划分为 Managers、Adapters、Drivers、Support、Contracts、Enums、Data、Exceptions 等子目录，并在 tests 中提供功能与单元测试。

```mermaid
graph TB
subgraph "文件系统模块"
M["Managers<br/>FilesystemManager"]
A["Adapters<br/>LaravelFilesystemAdapter"]
D["Drivers<br/>LocalFileStorage"]
S["Support<br/>DefaultPathGenerator / DefaultFileLocator / DefaultFileUrlResolver"]
C["Contracts<br/>FilesystemManagerInterface"]
E["Enums<br/>FileVisibility"]
T["Data<br/>FileReference"]
X["Exceptions<br/>FileNotFoundException"]
end
M --> S
M --> C
M --> T
A --> C
D --> C
S --> T
E --> T
X --> T
```

图表来源
- [FilesystemManager.php:1-53](file://src/Filesystem/Managers/FilesystemManager.php#L1-L53)
- [LaravelFilesystemAdapter.php:1-162](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L1-L162)
- [LocalFileStorage.php:1-136](file://src/Filesystem/Drivers/LocalFileStorage.php#L1-L136)
- [DefaultPathGenerator.php:1-78](file://src/Filesystem/Support/DefaultPathGenerator.php#L1-L78)
- [DefaultFileLocator.php:1-41](file://src/Filesystem/Support/DefaultFileLocator.php#L1-L41)
- [DefaultFileUrlResolver.php:1-43](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L1-L43)
- [FilesystemManagerInterface.php:1-48](file://src/Filesystem/Contracts/FilesystemManagerInterface.php#L1-L48)
- [FileVisibility.php:1-53](file://src/Filesystem/Enums/FileVisibility.php#L1-L53)
- [FileReference.php:1-77](file://src/Filesystem/Data/FileReference.php#L1-L77)
- [FileNotFoundException.php:1-68](file://src/Filesystem/Exceptions/FileNotFoundException.php#L1-L68)

章节来源
- [FilesystemManager.php:1-53](file://src/Filesystem/Managers/FilesystemManager.php#L1-L53)
- [DefaultPathGenerator.php:1-78](file://src/Filesystem/Support/DefaultPathGenerator.php#L1-L78)
- [DefaultFileLocator.php:1-41](file://src/Filesystem/Support/DefaultFileLocator.php#L1-L41)
- [DefaultFileUrlResolver.php:1-43](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L1-L43)
- [FilesystemManagerInterface.php:1-48](file://src/Filesystem/Contracts/FilesystemManagerInterface.php#L1-L48)
- [FileVisibility.php:1-53](file://src/Filesystem/Enums/FileVisibility.php#L1-L53)
- [FileReference.php:1-77](file://src/Filesystem/Data/FileReference.php#L1-L77)
- [FileNotFoundException.php:1-68](file://src/Filesystem/Exceptions/FileNotFoundException.php#L1-L68)

## 核心组件
- FilesystemManager：聚合路径生成、文件定位、URL 解析，提供统一入口；不直接承担业务上传流程。
- LaravelFilesystemAdapter：将 Laravel 原生 Filesystem（Cloud 契约）适配为 DBCore FileStorageInterface，支持 local、s3、oss 等磁盘。
- LocalFileStorage：本地磁盘驱动，委托 Laravel Filesystem 实现标准文件操作。
- DefaultPathGenerator：基于 Laravel 应用容器生成系统、应用、插件三类路径。
- DefaultFileLocator：基于 Laravel Storage 获取本地磁盘文件的绝对路径，仅支持具备 path() 方法的本地磁盘。
- DefaultFileUrlResolver：基于 Laravel Storage 的 url() 方法解析文件访问 URL，私有磁盘或解析失败时返回 null。
- FileVisibility：文件可见性枚举（public/private），提供 isPublic/isPrivate 与中文标签。
- FileReference：文件引用数据对象，包含磁盘、路径、可见性与元数据。
- FileNotFoundException：文件未找到领域异常，统一错误边界。

章节来源
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/Support/DefaultPathGenerator.php#L16-L77)
- [DefaultFileLocator.php:18-40](file://src/Filesystem/Support/DefaultFileLocator.php#L18-L40)
- [DefaultFileUrlResolver.php:17-42](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L17-L42)
- [FileVisibility.php:18-52](file://src/Filesystem/Enums/FileVisibility.php#L18-L52)
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)
- [FileNotFoundException.php:21-67](file://src/Filesystem/Exceptions/FileNotFoundException.php#L21-L67)

## 架构总览
下图展示 FilesystemManager 如何通过组合 PathGenerator、FileLocator、FileUrlResolver 提供统一文件访问入口，并通过适配器对接 Laravel 磁盘：

```mermaid
graph TB
FM["FilesystemManager"]
PG["DefaultPathGenerator"]
FL["DefaultFileLocator"]
FUR["DefaultFileUrlResolver"]
LFA["LaravelFilesystemAdapter"]
LFS["LocalFileStorage"]
FR["FileReference"]
FM --> PG
FM --> FL
FM --> FUR
FM --> FR
LFA --> |"适配任意 Laravel 磁盘"| FM
LFS --> |"本地磁盘驱动"| FM
```

图表来源
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/Support/DefaultPathGenerator.php#L16-L77)
- [DefaultFileLocator.php:18-40](file://src/Filesystem/Support/DefaultFileLocator.php#L18-L40)
- [DefaultFileUrlResolver.php:17-42](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L17-L42)
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)

## 详细组件分析

### FilesystemManager 统一文件访问接口
- 职责：聚合路径生成、文件定位、URL 解析，提供统一入口；不直接承担业务上传流程。
- 关键方法：
  - makeReference：创建 FileReference，包含磁盘、路径、可见性与元数据。
  - locate：委托 FileLocatorInterface 定位文件绝对路径。
  - url：委托 FileUrlResolverInterface 解析文件访问 URL，可能返回 null。
- 设计理念：通过依赖注入组合三大策略（路径生成、定位、URL 解析），遵循单一职责与开闭原则。

```mermaid
classDiagram
class FilesystemManager {
+makeReference(disk, path, visibility, metadata) FileReference
+locate(reference) string
+url(reference) string?
}
class FileLocatorInterface
class FileUrlResolverInterface
class FileReference
FilesystemManager --> FileLocatorInterface : "依赖"
FilesystemManager --> FileUrlResolverInterface : "依赖"
FilesystemManager --> FileReference : "创建/使用"
```

图表来源
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [FilesystemManagerInterface.php:15-47](file://src/Filesystem/Contracts/FilesystemManagerInterface.php#L15-L47)
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)

章节来源
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [FilesystemManagerInterface.php:15-47](file://src/Filesystem/Contracts/FilesystemManagerInterface.php#L15-L47)
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)

### LaravelFilesystemAdapter 适配器模式实现
- 职责：将 Laravel 原生 Cloud Filesystem 适配为 DBCore FileStorageInterface，使 FilesystemManager 可通过统一接口驱动任意 Laravel 磁盘（local、s3、oss 等）。
- 设计原则：
  - 纯粹适配层，不承载业务逻辑。
  - 所有操作委托给底层 Laravel Filesystem，不做额外处理。
  - 文件类型、大小、权限等校验由上层负责。
- 关键方法：
  - exists/get/put/delete/url：委托底层 disk 实现。
  - get：显式检查文件存在性，抛出 DBCore 领域异常（FileNotFoundException）。
  - delete：文件不存在时视为幂等成功。
  - url：公开磁盘返回可直接访问的 URL；私有磁盘（如 s3 private bucket）需由具体驱动覆盖返回带签名的临时链接。
  - getDisk/getLaravelDisk：返回磁盘标识与底层 Cloud 实例。

```mermaid
classDiagram
class LaravelFilesystemAdapter {
-disk : Cloud
-diskName : string
+__construct(disk, diskName)
+exists(path) bool
+get(path) string
+put(path, contents) bool
+delete(path) bool
+url(path) string
+getDisk() string
+getLaravelDisk() Cloud
}
class FileStorageInterface
LaravelFilesystemAdapter ..|> FileStorageInterface
```

图表来源
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)

章节来源
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)

### LocalFileStorage 本地存储驱动
- 职责：基于 Laravel Filesystem（Flysystem）封装的本地磁盘驱动实现，实现 FileStorageInterface 标准文件操作契约。
- 设计说明：
  - 仅作为第一阶段基础占位实现，逻辑委托给 Laravel 内置 Filesystem。
  - 不处理图片处理、缩略图生成、云同步等业务逻辑。
  - 文件类型校验、大小限制等安全策略由调用方负责。
- 关键方法：与 LaravelFilesystemAdapter 类似，但直接委托 Laravel Filesystem 实例。

```mermaid
classDiagram
class LocalFileStorage {
-storage : Filesystem
-disk : string
+__construct(storage, disk)
+exists(path) bool
+get(path) string
+put(path, contents) bool
+delete(path) bool
+url(path) string
+getDisk() string
}
class FileStorageInterface
LocalFileStorage ..|> FileStorageInterface
```

图表来源
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)

章节来源
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)

### DefaultPathGenerator 路径生成策略
- 职责：基于 Laravel 应用容器生成统一路径，遵循 DBCore 约定的目录结构。
- 方法族：
  - forSystem：生成 storage 目录路径。
  - forApp：生成 app/<app> 子目录路径。
  - forPlugin：根据配置的扫描路径生成插件目录路径。
- 安全措施：规范化路径片段与单段标识，防止路径穿越。

```mermaid
flowchart TD
Start(["开始"]) --> Choose["选择路径类型"]
Choose --> |系统| Sys["storagePath()"]
Choose --> |应用| App["storagePath('app/<app>')"]
Choose --> |插件| Plg["basePath(scan_paths[0]/<plugin>)"]
Sys --> Normalize["规范化路径与片段"]
App --> Normalize
Plg --> Normalize
Normalize --> End(["返回路径"])
```

图表来源
- [DefaultPathGenerator.php:25-58](file://src/Filesystem/Support/DefaultPathGenerator.php#L25-L58)

章节来源
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/Support/DefaultPathGenerator.php#L16-L77)

### DefaultFileLocator 文件定位算法
- 职责：基于 Laravel Storage 获取本地磁盘文件的绝对路径。
- 限制：仅支持配置了 root 的本地磁盘；云存储磁盘将抛出 FilesystemException。
- 算法：通过容器解析指定磁盘，若磁盘实例不支持 path() 方法则抛异常；否则调用 disk->path($path) 返回绝对路径。

```mermaid
flowchart TD
Start(["开始"]) --> Resolve["容器解析磁盘实例"]
Resolve --> Check{"磁盘支持 path() ?"}
Check --> |否| Throw["抛出 FilesystemException"]
Check --> |是| Call["disk->path(path)"]
Call --> Return["返回绝对路径"]
```

图表来源
- [DefaultFileLocator.php:27-39](file://src/Filesystem/Support/DefaultFileLocator.php#L27-L39)

章节来源
- [DefaultFileLocator.php:18-40](file://src/Filesystem/Support/DefaultFileLocator.php#L18-L40)

### DefaultFileUrlResolver URL 解析策略
- 职责：基于 Laravel Storage 的 url() 方法解析文件访问 URL。
- 行为：私有磁盘或解析失败时返回 null。
- 算法：通过容器解析磁盘，若磁盘不支持 url() 或返回空字符串则返回 null。

```mermaid
flowchart TD
Start(["开始"]) --> Resolve["容器解析磁盘实例"]
Resolve --> Check{"磁盘支持 url() 且非空?"}
Check --> |否| ReturnNull["返回 null"]
Check --> |是| ReturnUrl["返回 URL"]
```

图表来源
- [DefaultFileUrlResolver.php:26-41](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L26-L41)

章节来源
- [DefaultFileUrlResolver.php:17-42](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L17-L42)

### FileVisibility 可见性控制
- 职责：描述文件在存储层的访问可见性策略，对应 Laravel Filesystem 的 visibility 参数约定。
- 枚举值：Public（公开）、Private（私有）。
- 工具方法：isPublic/isPrivate、label（中文标签）。

```mermaid
classDiagram
class FileVisibility {
<<enumeration>>
+Public
+Private
+isPublic() bool
+isPrivate() bool
+label() string
}
```

图表来源
- [FileVisibility.php:18-52](file://src/Filesystem/Enums/FileVisibility.php#L18-L52)

章节来源
- [FileVisibility.php:18-52](file://src/Filesystem/Enums/FileVisibility.php#L18-L52)

### FileReference 文件引用对象
- 职责：表示平台内对某个文件的统一引用，包含磁盘、路径、可见性与元数据。
- 字段：disk、path、visibility、metadata。
- 方法：toArray 序列化为关联数组。

```mermaid
classDiagram
class FileReference {
-disk : string
-path : string
-visibility : string
-metadata : array
+getDisk() string
+getPath() string
+getVisibility() string
+getMetadata() array
+toArray() array
}
```

图表来源
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)

章节来源
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)

### FileNotFoundException 文件未找到异常
- 职责：当对指定路径执行读取、删除、获取 URL 等操作而目标文件不存在时抛出。
- 特性：继承 RuntimeException，提供 getFilePath/getDisk 访问器。

```mermaid
classDiagram
class FileNotFoundException {
-filePath : string
-disk : string
+__construct(path, disk, previous)
+getFilePath() string
+getDisk() string
}
class RuntimeException
FileNotFoundException --|> RuntimeException
```

图表来源
- [FileNotFoundException.php:21-67](file://src/Filesystem/Exceptions/FileNotFoundException.php#L21-L67)

章节来源
- [FileNotFoundException.php:21-67](file://src/Filesystem/Exceptions/FileNotFoundException.php#L21-L67)

## 依赖关系分析
- FilesystemManager 依赖 FileLocatorInterface 与 FileUrlResolverInterface，通过构造函数注入，体现依赖倒置。
- LaravelFilesystemAdapter 与 LocalFileStorage 均实现 FileStorageInterface，形成可替换的存储驱动层。
- DefaultPathGenerator/DefaultFileLocator/DefaultFileUrlResolver 分别实现 PathGeneratorInterface/FileLocatorInterface/FileUrlResolverInterface，构成策略层。
- FileReference 作为数据传输对象被上述组件广泛使用。

```mermaid
graph LR
FM["FilesystemManager"] --> FLI["FileLocatorInterface"]
FM --> FURI["FileUrlResolverInterface"]
FM --> FR["FileReference"]
LFA["LaravelFilesystemAdapter"] --> FSI["FileStorageInterface"]
LFS["LocalFileStorage"] --> FSI
DPG["DefaultPathGenerator"] --> FPI["PathGeneratorInterface"]
DFL["DefaultFileLocator"] --> FLI
DFU["DefaultFileUrlResolver"] --> FURI
```

图表来源
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/Support/DefaultPathGenerator.php#L16-L77)
- [DefaultFileLocator.php:18-40](file://src/Filesystem/Support/DefaultFileLocator.php#L18-L40)
- [DefaultFileUrlResolver.php:17-42](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L17-L42)

章节来源
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/Support/DefaultPathGenerator.php#L16-L77)
- [DefaultFileLocator.php:18-40](file://src/Filesystem/Support/DefaultFileLocator.php#L18-L40)
- [DefaultFileUrlResolver.php:17-42](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L17-L42)

## 性能考量
- 幂等删除：LaravelFilesystemAdapter 与 LocalFileStorage 的 delete 在文件不存在时返回成功，避免重复调用导致的性能损耗与副作用。
- URL 解析缓存：DefaultFileUrlResolver 在解析失败时返回 null，建议上层结合业务场景进行缓存（例如对公开资源的 URL 进行短期缓存）。
- 本地路径定位：DefaultFileLocator 仅支持具备 path() 方法的本地磁盘，避免对云存储进行本地路径解析带来的无效调用。
- 路径规范化：DefaultPathGenerator 对路径与片段进行规范化，减少因路径格式问题导致的多次 I/O 与错误重试。

## 故障排查指南
- 文件未找到异常：当调用 get/delete/url 等操作时，若底层磁盘不存在目标文件，将抛出 FileNotFoundException。请确认磁盘名称、路径与可见性设置。
- 无法定位本地路径：DefaultFileLocator 仅支持本地磁盘，若使用云存储磁盘会抛出 FilesystemException。请确保磁盘配置包含 root。
- URL 解析为空：DefaultFileUrlResolver 在私有磁盘或解析失败时返回 null。请确认磁盘支持 url() 方法且路径有效。
- 多存储驱动切换：通过注册不同 FileStorageInterface 实现（如 LaravelFilesystemAdapter 的不同磁盘实例）实现无缝切换。

章节来源
- [FileNotFoundException.php:21-67](file://src/Filesystem/Exceptions/FileNotFoundException.php#L21-L67)
- [DefaultFileLocator.php:33-36](file://src/Filesystem/Support/DefaultFileLocator.php#L33-L36)
- [DefaultFileUrlResolver.php:31-41](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L31-L41)

## 结论
DBCore 文件系统模块通过 FilesystemManager 聚合路径生成、文件定位与 URL 解析三大策略，并以适配器模式对接 Laravel 原生文件系统，实现了统一、可扩展、可维护的文件访问能力。模块遵循单一职责与开闭原则，支持本地与多种云存储驱动，具备良好的安全性与性能表现。建议在实际业务中结合可见性控制与上层校验策略，确保文件操作的安全与稳定。

## 附录

### API 文档与使用示例

- 创建文件引用
  - 接口：makeReference(disk, path, visibility = 'private', metadata = [])
  - 示例：参见功能测试中的创建与断言。
  - 章节来源
    - [FilesystemManager.php:28-35](file://src/Filesystem/Managers/FilesystemManager.php#L28-L35)
    - [FilesystemManagerTest.php:13-23](file://tests/Feature/Filesystem/FilesystemManagerTest.php#L13-L23)

- 定位文件绝对路径
  - 接口：locate(reference)
  - 行为：仅支持本地磁盘；云存储磁盘将抛异常。
  - 示例：参见功能测试中先写入文件再定位的流程。
  - 章节来源
    - [FilesystemManager.php:40-43](file://src/Filesystem/Managers/FilesystemManager.php#L40-L43)
    - [DefaultFileLocator.php:27-39](file://src/Filesystem/Support/DefaultFileLocator.php#L27-L39)
    - [FilesystemManagerTest.php:25-36](file://tests/Feature/Filesystem/FilesystemManagerTest.php#L25-L36)

- 解析文件访问 URL
  - 接口：url(reference)
  - 行为：私有磁盘或解析失败返回 null；公开磁盘返回可访问 URL。
  - 示例：参见功能测试中对返回值的断言。
  - 章节来源
    - [FilesystemManager.php:48-51](file://src/Filesystem/Managers/FilesystemManager.php#L48-L51)
    - [DefaultFileUrlResolver.php:26-41](file://src/Filesystem/Support/DefaultFileUrlResolver.php#L26-L41)
    - [FilesystemManagerTest.php:38-46](file://tests/Feature/Filesystem/FilesystemManagerTest.php#L38-L46)

- 上传/下载/删除/移动（基于适配器）
  - 上传：put(path, contents)
  - 下载：get(path)
  - 删除：delete(path)（幂等）
  - 移动：通过底层磁盘能力实现（如 rename），适配器层不直接暴露移动接口。
  - 章节来源
    - [LaravelFilesystemAdapter.php:79-122](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L79-L122)
    - [LocalFileStorage.php:70-110](file://src/Filesystem/Drivers/LocalFileStorage.php#L70-L110)

- 多存储驱动切换
  - 通过注册不同的 FileStorageInterface 实现（如 LaravelFilesystemAdapter 的不同磁盘实例）实现无缝切换。
  - 章节来源
    - [LaravelFilesystemAdapter.php:28-56](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L56)

- 路径生成策略
  - 系统路径：forSystem(path)
  - 应用路径：forApp(app, path)
  - 插件路径：forPlugin(plugin, path)
  - 章节来源
    - [DefaultPathGenerator.php:25-58](file://src/Filesystem/Support/DefaultPathGenerator.php#L25-L58)
    - [DefaultPathGeneratorTest.php:11-47](file://tests/Unit/Filesystem/Support/DefaultPathGeneratorTest.php#L11-L47)

- 可见性控制
  - 枚举：Public/Private
  - 工具方法：isPublic/isPrivate、label
  - 章节来源
    - [FileVisibility.php:18-52](file://src/Filesystem/Enums/FileVisibility.php#L18-L52)

- 配置项
  - 默认磁盘：config('dbcore.filesystem.default_disk')
  - 章节来源
    - [dbcore.php:132-134](file://config/dbcore.php#L132-L134)