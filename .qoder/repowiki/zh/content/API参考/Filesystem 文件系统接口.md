# Filesystem 文件系统接口

<cite>
**本文档引用的文件**
- [FilesystemManagerInterface.php](file://src/Filesystem/Contracts/FilesystemManagerInterface.php)
- [FileLocatorInterface.php](file://src/Filesystem/Contracts/FileLocatorInterface.php)
- [FileUrlResolverInterface.php](file://src/Filesystem/Contracts/FileUrlResolverInterface.php)
- [PathGeneratorInterface.php](file://src/Filesystem/Contracts/PathGeneratorInterface.php)
- [FilesystemManager.php](file://src/Filesystem/Managers/FilesystemManager.php)
- [DefaultFileLocator.php](file://src/Filesystem/SUPPORT/DefaultFileLocator.php)
- [DefaultFileUrlResolver.php](file://src/Filesystem/SUPPORT/DefaultFileUrlResolver.php)
- [DefaultPathGenerator.php](file://src/Filesystem/SUPPORT/DefaultPathGenerator.php)
- [FileReference.php](file://src/Filesystem/Data/FileReference.php)
- [FileMetadata.php](file://src/Filesystem/DTOs/FileMetadata.php)
- [FileVisibility.php](file://src/Filesystem/Enums/FileVisibility.php)
- [LocalFileStorage.php](file://src/Filesystem/Drivers/LocalFileStorage.php)
- [LaravelFilesystemAdapter.php](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php)
- [FilesystemException.php](file://src/Filesystem/Exceptions/FilesystemException.php)
- [InvalidFilesystemDiskException.php](file://src/Filesystem/Exceptions/InvalidFilesystemDiskException.php)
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
本文件系统模块提供统一的文件路径生成、文件定位与 URL 解析能力，同时定义了文件引用、元数据与可见性控制的数据结构。模块采用契约驱动设计，通过 FilesystemManager 聚合路径生成器、文件定位器与 URL 解析器，形成可扩展的适配层，支持本地存储、远程云存储与自定义驱动。

## 项目结构
文件系统模块位于 src/Filesystem 目录下，按职责划分为 Contracts（契约）、Data/DTOs/Enums（数据模型）、Support（默认实现）、Drivers（驱动）、Adapters（适配器）与 Exceptions（异常）等子目录。

```mermaid
graph TB
subgraph "文件系统模块"
Contracts["Contracts<br/>契约"]
Data["Data<br/>数据对象"]
DTOs["DTOs<br/>值对象"]
Enums["Enums<br/>枚举"]
Support["Support<br/>默认实现"]
Drivers["Drivers<br/>驱动"]
Adapters["Adapters<br/>适配器"]
Exceptions["Exceptions<br/>异常"]
end
Contracts --> Support
Contracts --> Adapters
Contracts --> Drivers
Data --> Support
DTOs --> Support
Enums --> DTOs
Support --> FilesystemManager["FilesystemManager<br/>聚合器"]
Adapters --> FilesystemManager
Drivers --> FilesystemManager
Exceptions --> FilesystemManager
```

图表来源
- [FilesystemManagerInterface.php:15-47](file://src/Filesystem/Contracts/FilesystemManagerInterface.php#L15-L47)
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [DefaultFileLocator.php:18-39](file://src/Filesystem/SUPPORT/DefaultFileLocator.php#L18-L39)
- [DefaultFileUrlResolver.php:17-41](file://src/Filesystem/SUPPORT/DefaultFileUrlResolver.php#L17-L41)
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/SUPPORT/DefaultPathGenerator.php#L16-L77)
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)

章节来源
- [FilesystemManagerInterface.php:15-47](file://src/Filesystem/Contracts/FilesystemManagerInterface.php#L15-L47)
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)

## 核心组件
- 文件系统管理器：聚合路径生成、定位与 URL 解析，提供统一入口。
- 文件定位器：将文件引用解析为本地绝对路径。
- URL 解析器：将文件引用解析为可访问 URL。
- 路径生成器：生成系统、应用与插件目录的统一路径。
- 数据对象：FileReference（文件引用）、FileMetadata（文件元数据）。
- 枚举：FileVisibility（可见性）。
- 异常：FilesystemException、InvalidFilesystemDiskException。

章节来源
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)
- [FileMetadata.php:22-119](file://src/Filesystem/DTOs/FileMetadata.php#L22-L119)
- [FileVisibility.php:18-52](file://src/Filesystem/Enums/FileVisibility.php#L18-L52)
- [FilesystemException.php:14-16](file://src/Filesystem/Exceptions/FilesystemException.php#L14-L16)
- [InvalidFilesystemDiskException.php:21-52](file://src/Filesystem/Exceptions/InvalidFilesystemDiskException.php#L21-L52)

## 架构总览
FilesystemManager 作为聚合器，依赖 FileLocatorInterface 与 FileUrlResolverInterface 进行定位与 URL 解析；路径生成由 PathGeneratorInterface 提供。默认实现分别位于 DefaultFileLocator、DefaultFileUrlResolver 与 DefaultPathGenerator。云存储与本地存储可通过适配器（LaravelFilesystemAdapter）与驱动（LocalFileStorage）接入统一接口。

```mermaid
classDiagram
class FilesystemManagerInterface {
+makeReference(disk, path, visibility, metadata) FileReference
+locate(reference) string
+url(reference) string?
}
class FilesystemManager {
-locator : FileLocatorInterface
-urlResolver : FileUrlResolverInterface
+makeReference(...)
+locate(...)
+url(...)
}
class FileLocatorInterface {
+locate(reference) string
}
class DefaultFileLocator {
+locate(reference) string
}
class FileUrlResolverInterface {
+resolve(reference) string?
}
class DefaultFileUrlResolver {
+resolve(reference) string?
}
class PathGeneratorInterface {
+forSystem(path) string
+forApp(app, path) string
+forPlugin(plugin, path) string
}
class DefaultPathGenerator {
+forSystem(path) string
+forApp(app, path) string
+forPlugin(plugin, path) string
}
class FileReference {
+getDisk() string
+getPath() string
+getVisibility() string
+getMetadata() array
+toArray() array
}
class FileMetadata {
+isPublic() bool
+extension() string
+humanSize() string
+toArray() array
}
class FileVisibility {
+isPublic() bool
+isPrivate() bool
+label() string
}
FilesystemManager ..|> FilesystemManagerInterface
FilesystemManager --> FileLocatorInterface
FilesystemManager --> FileUrlResolverInterface
DefaultFileLocator ..|> FileLocatorInterface
DefaultFileUrlResolver ..|> FileUrlResolverInterface
DefaultPathGenerator ..|> PathGeneratorInterface
```

图表来源
- [FilesystemManagerInterface.php:15-47](file://src/Filesystem/Contracts/FilesystemManagerInterface.php#L15-L47)
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [FileLocatorInterface.php:15-24](file://src/Filesystem/Contracts/FileLocatorInterface.php#L15-L24)
- [DefaultFileLocator.php:18-39](file://src/Filesystem/SUPPORT/DefaultFileLocator.php#L18-L39)
- [FileUrlResolverInterface.php:15-24](file://src/Filesystem/Contracts/FileUrlResolverInterface.php#L15-L24)
- [DefaultFileUrlResolver.php:17-41](file://src/Filesystem/SUPPORT/DefaultFileUrlResolver.php#L17-L41)
- [PathGeneratorInterface.php:13-46](file://src/Filesystem/Contracts/PathGeneratorInterface.php#L13-L46)
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/SUPPORT/DefaultPathGenerator.php#L16-L77)
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)
- [FileMetadata.php:22-119](file://src/Filesystem/DTOs/FileMetadata.php#L22-L119)
- [FileVisibility.php:18-52](file://src/Filesystem/Enums/FileVisibility.php#L18-L52)

## 详细组件分析

### 文件系统管理器（FilesystemManager）
- 职责：聚合路径生成、文件定位与 URL 解析，提供统一入口。
- 关键方法：
  - makeReference(disk, path, visibility='private', metadata=[]): FileReference
  - locate(reference: FileReference): string
  - url(reference: FileReference): ?string
- 依赖：FileLocatorInterface、FileUrlResolverInterface
- 适用场景：业务层通过该管理器进行文件引用创建、本地路径定位与 URL 解析。

章节来源
- [FilesystemManagerInterface.php:15-47](file://src/Filesystem/Contracts/FilesystemManagerInterface.php#L15-L47)
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)

### 文件定位器（DefaultFileLocator）
- 职责：基于 Laravel Storage 获取本地磁盘文件的绝对路径。
- 关键方法：locate(reference: FileReference): string
- 限制：仅支持具备 path() 方法的本地磁盘；云存储磁盘将抛出 FilesystemException。
- 适用场景：需要直接访问文件流的场景（如读取、校验）。

章节来源
- [FileLocatorInterface.php:15-24](file://src/Filesystem/Contracts/FileLocatorInterface.php#L15-L24)
- [DefaultFileLocator.php:18-39](file://src/Filesystem/SUPPORT/DefaultFileLocator.php#L18-L39)
- [FilesystemException.php:14-16](file://src/Filesystem/Exceptions/FilesystemException.php#L14-L16)

### URL 解析器（DefaultFileUrlResolver）
- 职责：基于 Laravel Storage 的 url() 方法解析文件访问 URL。
- 关键方法：resolve(reference: FileReference): ?string
- 行为：私有磁盘或解析失败时返回 null。
- 适用场景：生成可访问 URL，支持公开资源的直链访问。

章节来源
- [FileUrlResolverInterface.php:15-24](file://src/Filesystem/Contracts/FileUrlResolverInterface.php#L15-L24)
- [DefaultFileUrlResolver.php:17-41](file://src/Filesystem/SUPPORT/DefaultFileUrlResolver.php#L17-L41)

### 路径生成器（DefaultPathGenerator）
- 职责：生成系统、应用与插件目录的统一路径，遵循 DBCore 约定的目录结构。
- 关键方法：
  - forSystem(path=''): string
  - forApp(app, path=''): string
  - forPlugin(plugin, path=''): string
- 安全：规范化路径与标识，防止路径穿越。
- 适用场景：统一管理 storage/app、插件目录等位置。

章节来源
- [PathGeneratorInterface.php:13-46](file://src/Filesystem/Contracts/PathGeneratorInterface.php#L13-L46)
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/SUPPORT/DefaultPathGenerator.php#L16-L77)

### 文件引用（FileReference）
- 职责：表示平台内对某个文件的统一引用，包含磁盘、路径、可见性与元数据。
- 关键方法：
  - getDisk(): string
  - getPath(): string
  - getVisibility(): string
  - getMetadata(): array
  - toArray(): array
- 适用场景：作为路径生成、定位、URL 解析的输入载体。

章节来源
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)

### 文件元数据（FileMetadata）
- 职责：以不可变值对象封装文件的基础元数据描述。
- 关键方法：
  - fromArray(data): static（工厂方法）
  - toArray(): array
  - isPublic(): bool
  - extension(): string
  - humanSize(): string
- 适用场景：文件上传成功后的描述信息、跨模块传递文件信息。

章节来源
- [FileMetadata.php:22-119](file://src/Filesystem/DTOs/FileMetadata.php#L22-L119)

### 文件可见性（FileVisibility）
- 职责：描述文件在存储层的访问可见性策略。
- 枚举值：Public、Private
- 关键方法：
  - isPublic(): bool
  - isPrivate(): bool
  - label(): string（中文标签）

章节来源
- [FileVisibility.php:18-52](file://src/Filesystem/Enums/FileVisibility.php#L18-L52)

### 本地文件存储驱动（LocalFileStorage）
- 职责：基于 Laravel Filesystem 封装的本地磁盘驱动实现。
- 关键方法：
  - exists(path): bool
  - put(path, contents): bool
  - get(path): string（不存在时抛出 FileNotFoundException）
  - delete(path): bool（幂等）
  - url(path): string
  - getDisk(): string
- 适用场景：本地磁盘文件操作，作为 FileStorageInterface 的基础实现。

章节来源
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)

### Laravel 文件系统适配器（LaravelFilesystemAdapter）
- 职责：将 Laravel 原生 Filesystem 适配为 DBCore FileStorageInterface 契约。
- 关键方法：
  - exists(path): bool
  - put(path, contents): bool
  - get(path): string（不存在时抛出 FileNotFoundException）
  - delete(path): bool（幂等）
  - url(path): string
  - getDisk(): string
  - getLaravelDisk(): Cloud（底层磁盘实例）
- 适用场景：统一接入 local、s3、oss 等磁盘，作为自定义云存储适配器的参考基类。

章节来源
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)

### API 接口与使用示例

#### 文件系统管理器 API
- makeReference(disk, path, visibility='private', metadata=[]): FileReference
  - 参数
    - disk: string，磁盘名称（对应配置文件中的磁盘键）
    - path: string，相对于磁盘根的路径
    - visibility: string，可见性，'public' 或 'private'
    - metadata: array<string, mixed>，附加元数据
  - 返回：FileReference
  - 异常：无（构造引用对象）
  - 使用场景：创建文件引用对象，用于后续定位与 URL 解析
- locate(reference: FileReference): string
  - 参数：reference: FileReference
  - 返回：string，本地绝对路径
  - 异常：当磁盘不支持本地路径定位时抛出 FilesystemException
  - 使用场景：需要直接访问文件流的场景
- url(reference: FileReference): ?string
  - 参数：reference: FileReference
  - 返回：string|null，可访问 URL；无法解析时返回 null
  - 异常：无（解析失败返回 null）
  - 使用场景：生成公开资源的直链访问 URL

章节来源
- [FilesystemManagerInterface.php:15-47](file://src/Filesystem/Contracts/FilesystemManagerInterface.php#L15-L47)
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [FilesystemException.php:14-16](file://src/Filesystem/Exceptions/FilesystemException.php#L14-L16)

#### 文件定位器 API
- locate(reference: FileReference): string
  - 参数：reference: FileReference
  - 返回：string，本地绝对路径
  - 异常：当磁盘不支持本地路径定位时抛出 FilesystemException
  - 使用场景：需要直接访问文件流的场景

章节来源
- [FileLocatorInterface.php:15-24](file://src/Filesystem/Contracts/FileLocatorInterface.php#L15-L24)
- [DefaultFileLocator.php:18-39](file://src/Filesystem/SUPPORT/DefaultFileLocator.php#L18-L39)
- [FilesystemException.php:14-16](file://src/Filesystem/Exceptions/FilesystemException.php#L14-L16)

#### URL 解析器 API
- resolve(reference: FileReference): ?string
  - 参数：reference: FileReference
  - 返回：string|null，可访问 URL；无法解析时返回 null
  - 异常：无（解析失败返回 null）
  - 使用场景：生成公开资源的直链访问 URL

章节来源
- [FileUrlResolverInterface.php:15-24](file://src/Filesystem/Contracts/FileUrlResolverInterface.php#L15-L24)
- [DefaultFileUrlResolver.php:17-41](file://src/Filesystem/SUPPORT/DefaultFileUrlResolver.php#L17-L41)

#### 路径生成器 API
- forSystem(path=''): string
  - 参数：path: string，相对子路径
  - 返回：string，绝对路径
  - 使用场景：生成 storage、cache 等标准目录下的路径
- forApp(app, path=''): string
  - 参数：app: string，应用标识；path: string，相对子路径
  - 返回：string，绝对路径
  - 使用场景：按应用标识划分的目录
- forPlugin(plugin, path=''): string
  - 参数：plugin: string，插件标识；path: string，相对子路径
  - 返回：string，绝对路径
  - 使用场景：按插件标识划分的目录
- 安全：规范化路径与标识，防止路径穿越

章节来源
- [PathGeneratorInterface.php:13-46](file://src/Filesystem/Contracts/PathGeneratorInterface.php#L13-L46)
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/SUPPORT/DefaultPathGenerator.php#L16-L77)

#### 文件引用 API
- getDisk(): string
- getPath(): string
- getVisibility(): string
- getMetadata(): array
- toArray(): array
- 使用场景：作为路径生成、定位、URL 解析的输入载体

章节来源
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)

#### 文件元数据 API
- fromArray(data): static
- toArray(): array
- isPublic(): bool
- extension(): string
- humanSize(): string
- 使用场景：文件上传成功后的描述信息、跨模块传递文件信息

章节来源
- [FileMetadata.php:22-119](file://src/Filesystem/DTOs/FileMetadata.php#L22-L119)

#### 文件可见性 API
- isPublic(): bool
- isPrivate(): bool
- label(): string
- 使用场景：UI 展示与访问控制判断

章节来源
- [FileVisibility.php:18-52](file://src/Filesystem/Enums/FileVisibility.php#L18-L52)

#### 本地文件存储驱动 API
- exists(path): bool
- put(path, contents): bool
- get(path): string（不存在时抛出 FileNotFoundException）
- delete(path): bool（幂等）
- url(path): string
- getDisk(): string
- 使用场景：本地磁盘文件操作

章节来源
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)

#### Laravel 文件系统适配器 API
- exists(path): bool
- put(path, contents): bool
- get(path): string（不存在时抛出 FileNotFoundException）
- delete(path): bool（幂等）
- url(path): string
- getDisk(): string
- getLaravelDisk(): Cloud
- 使用场景：统一接入 local、s3、oss 等磁盘

章节来源
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)

### 最佳实践
- 使用 FilesystemManager 的 makeReference 创建文件引用，再通过 locate 或 url 获取本地路径或 URL。
- 对于私有文件，URL 解析可能返回 null，需在业务层处理降级方案（如服务端代理下载）。
- 路径生成统一使用 DefaultPathGenerator，避免硬编码路径。
- 本地与云存储通过适配器统一接入，保持上层调用一致性。
- 文件操作前先检查可见性与权限，避免不必要的异常。

## 依赖关系分析
- FilesystemManager 依赖 FileLocatorInterface 与 FileUrlResolverInterface。
- DefaultFileLocator 依赖 Laravel 应用容器与 Storage 磁盘实例。
- DefaultFileUrlResolver 依赖 Laravel 应用容器与 Storage 磁盘实例。
- DefaultPathGenerator 依赖 Laravel 应用容器与配置项。
- LaravelFilesystemAdapter 依赖 Cloud 契约的磁盘实例。
- LocalFileStorage 依赖 Laravel Filesystem 磁盘实例。

```mermaid
graph LR
FilesystemManager["FilesystemManager"] --> Locator["FileLocatorInterface"]
FilesystemManager --> UrlResolver["FileUrlResolverInterface"]
DefaultFileLocator["DefaultFileLocator"] --> App["Application"]
DefaultFileUrlResolver["DefaultFileUrlResolver"] --> App
DefaultPathGenerator["DefaultPathGenerator"] --> App
DefaultFileLocator --> Storage["Storage Disk"]
DefaultFileUrlResolver --> Storage
LaravelFilesystemAdapter["LaravelFilesystemAdapter"] --> Cloud["Cloud Disk"]
LocalFileStorage["LocalFileStorage"] --> LaravelFS["Laravel Filesystem"]
```

图表来源
- [FilesystemManager.php:18-52](file://src/Filesystem/Managers/FilesystemManager.php#L18-L52)
- [DefaultFileLocator.php:18-39](file://src/Filesystem/SUPPORT/DefaultFileLocator.php#L18-L39)
- [DefaultFileUrlResolver.php:17-41](file://src/Filesystem/SUPPORT/DefaultFileUrlResolver.php#L17-L41)
- [DefaultPathGenerator.php:16-77](file://src/Filesystem/SUPPORT/DefaultPathGenerator.php#L16-L77)
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)

## 性能考量
- URL 解析与本地路径定位均为轻量操作，建议在批量处理时复用 FileReference 以减少重复构造。
- 云存储 URL 解析可能涉及网络请求，建议缓存公开资源的 URL。
- 文件读取与写入建议使用流式处理大文件，避免一次性加载至内存。
- 路径生成器已做路径规范化，避免重复拼接导致的性能损耗。

## 故障排查指南
- 磁盘不支持本地路径定位：DefaultFileLocator 在磁盘不支持 path() 方法时抛出 FilesystemException。请确认磁盘配置为本地磁盘且具备 root 路径。
- URL 解析失败：DefaultFileUrlResolver 在磁盘不支持 url() 方法或解析为空时返回 null。请检查磁盘配置与文件可见性。
- 无效磁盘名称：当传入未注册的磁盘名称时抛出 InvalidFilesystemDiskException。请核对配置文件中的磁盘键名。
- 文件不存在：LocalFileStorage 与 LaravelFilesystemAdapter 在读取不存在文件时抛出 FileNotFoundException。请在调用前先检查 exists()。

章节来源
- [DefaultFileLocator.php:18-39](file://src/Filesystem/SUPPORT/DefaultFileLocator.php#L18-L39)
- [DefaultFileUrlResolver.php:17-41](file://src/Filesystem/SUPPORT/DefaultFileUrlResolver.php#L17-L41)
- [InvalidFilesystemDiskException.php:21-52](file://src/Filesystem/Exceptions/InvalidFilesystemDiskException.php#L21-L52)
- [LocalFileStorage.php:26-135](file://src/Filesystem/Drivers/LocalFileStorage.php#L26-L135)
- [LaravelFilesystemAdapter.php:28-161](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php#L28-L161)

## 结论
本文件系统模块通过契约与默认实现分离、适配器与驱动解耦的设计，提供了统一的文件路径生成、定位与 URL 解析能力，并支持本地与远程存储的无缝接入。开发者可基于此模块快速实现文件管理功能，同时保持良好的扩展性与可维护性。

## 附录

### 数据结构与关系图
```mermaid
erDiagram
FILE_REFERENCE {
string disk
string path
string visibility
array metadata
}
FILE_METADATA {
string path
string disk
string name
int size
string mimeType
enum visibility
}
FILE_VISIBILITY {
enum Public
enum Private
}
FILE_REFERENCE ||--|| FILE_METADATA : "描述"
FILE_METADATA ||--|| FILE_VISIBILITY : "使用"
```

图表来源
- [FileReference.php:19-76](file://src/Filesystem/Data/FileReference.php#L19-L76)
- [FileMetadata.php:22-119](file://src/Filesystem/DTOs/FileMetadata.php#L22-L119)
- [FileVisibility.php:18-52](file://src/Filesystem/Enums/FileVisibility.php#L18-L52)

### 流程图：URL 解析过程
```mermaid
flowchart TD
Start(["开始"]) --> Resolve["调用 DefaultFileUrlResolver::resolve"]
Resolve --> GetDisk["获取 Storage 磁盘实例"]
GetDisk --> HasUrl{"磁盘支持 url() ?"}
HasUrl --> |否| ReturnNull["返回 null"]
HasUrl --> |是| CallUrl["调用 disk.url(path)"]
CallUrl --> EmptyUrl{"返回 URL 是否为空?"}
EmptyUrl --> |是| ReturnNull
EmptyUrl --> |否| ReturnUrl["返回 URL"]
ReturnNull --> End(["结束"])
ReturnUrl --> End
```

图表来源
- [DefaultFileUrlResolver.php:17-41](file://src/Filesystem/SUPPORT/DefaultFileUrlResolver.php#L17-L41)

### 流程图：文件定位过程
```mermaid
flowchart TD
Start(["开始"]) --> Locate["调用 DefaultFileLocator::locate"]
Locate --> GetDisk["获取 Storage 磁盘实例"]
GetDisk --> HasPath{"磁盘支持 path() ?"}
HasPath --> |否| ThrowEx["抛出 FilesystemException"]
HasPath --> |是| CallPath["调用 disk.path(path)"]
CallPath --> ReturnPath["返回绝对路径"]
ThrowEx --> End(["结束"])
ReturnPath --> End
```

图表来源
- [DefaultFileLocator.php:18-39](file://src/Filesystem/SUPPORT/DefaultFileLocator.php#L18-L39)
- [FilesystemException.php:14-16](file://src/Filesystem/Exceptions/FilesystemException.php#L14-L16)