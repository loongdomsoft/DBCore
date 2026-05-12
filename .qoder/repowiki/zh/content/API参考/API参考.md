# API参考

<cite>
**本文引用的文件**
- [DBCoreServiceProvider.php](file://src/DBCoreServiceProvider.php)
- [composer.json](file://composer.json)
- [CheckCommand.php](file://src/Commands/CheckCommand.php)
- [PluginManager.php](file://src/Plugin/PluginManager.php)
- [AuditLoggerInterface.php](file://src/Contracts/AuditLoggerInterface.php)
- [PluginInterface.php](file://src/Contracts/PluginInterface.php)
- [AdminManagerInterface.php](file://src/Admin/Contracts/AdminManagerInterface.php)
- [AuditManagerInterface.php](file://src/Audit/Contracts/AuditManagerInterface.php)
- [AuthManagerInterface.php](file://src/Auth/Contracts/AuthManagerInterface.php)
- [PermissionManagerInterface.php](file://src/Permission/Contracts/PermissionManagerInterface.php)
- [NavigationItem.php](file://src/Admin/DTOs/NavigationItem.php)
- [AuditRecord.php](file://src/Audit/DTOs/AuditRecord.php)
- [AuditContext.php](file://src/Audit/DTOs/AuditContext.php)
- [SettingDefinition.php](file://src/Setting/Data/SettingDefinition.php)
- [OperationResult.php](file://src/Support/Results/OperationResult.php)
- [FileMetadata.php](file://src/Filesystem/DTOs/FileMetadata.php)
- [AuditManager.php](file://src/Audit/Managers/AuditManager.php)
- [AdminManager.php](file://src/Admin/Managers/AdminManager.php)
- [AuthManager.php](file://src/Auth/AuthManager.php)
- [PermissionManager.php](file://src/Permission/PermissionManager.php)
- [FilesystemManager.php](file://src/Filesystem/Managers/FilesystemManager.php)
- [SettingManager.php](file://src/Setting/SettingManager.php)
- [PluginManager.php](file://src/Plugin/PluginManager.php)
- [DatabaseAuditLogger.php](file://src/Audit/Loggers/DatabaseAuditLogger.php)
- [DatabaseAuditRepository.php](file://src/Audit/Repositories/DatabaseAuditRepository.php)
- [DatabaseNotificationChannel.php](file://src/Notification/Channels/DatabaseNotificationChannel.php)
- [ArrayNotificationChannel.php](file://src/Notification/Channels/ArrayNotificationChannel.php)
- [LaravelCurrentUserResolver.php](file://src/Auth/LaravelCurrentUserResolver.php)
- [LaravelIdentityResolver.php](file://src/Auth/LaravelIdentityResolver.php)
- [LaravelPermissionResolver.php](file://src/Permission/LaravelPermissionResolver.php)
- [SpatiePermissionDriver.php](file://src/Permission/Drivers/SpatiePermissionDriver.php)
- [LocalFileStorage.php](file://src/Filesystem/Drivers/LocalFileStorage.php)
- [LaravelFilesystemAdapter.php](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php)
- [DefaultPathGenerator.php](file://src/Filesystem/Support/DefaultPathGenerator.php)
- [DefaultFileLocator.php](file://src/Filesystem/Support/DefaultFileLocator.php)
- [DefaultFileUrlResolver.php](file://src/Filesystem/Support/DefaultFileUrlResolver.php)
- [PanelRegistry.php](file://src/Admin/PanelRegistry.php)
- [NavigationRegistry.php](file://src/Admin/NavigationRegistry.php)
- [SupportManager.php](file://src/Support/SupportManager.php)
- [PluginManifest.php](file://src/Plugin/PluginManifest.php)
- [PluginLifecycle.php](file://src/Plugin/PluginLifecycle.php)
- [PluginDiscoverer.php](file://src/Plugin/PluginDiscoverer.php)
- [PluginManifestReader.php](file://src/Plugin/PluginManifestReader.php)
- [Setting.php](file://src/Setting/Models/Setting.php)
- [SettingRepositoryInterface.php](file://src/Setting/Contracts/SettingRepositoryInterface.php)
- [ScopedSettingRepository.php](file://src/Setting/Repositories/ScopedSettingRepository.php)
- [SettingScopeResolverInterface.php](file://src/Setting/Contracts/SettingScopeResolverInterface.php)
- [SettingCasterInterface.php](file://src/Setting/Contracts/SettingCasterInterface.php)
- [BooleanSettingCaster.php](file://src/Setting/Casters/BooleanSettingCaster.php)
- [IntegerSettingCaster.php](file://src/Setting/Casters/IntegerSettingCaster.php)
- [StringSettingCaster.php](file://src/Setting/Casters/StringSettingCaster.php)
- [FilesystemManagerInterface.php](file://src/Filesystem/Contracts/FilesystemManagerInterface.php)
- [PathGeneratorInterface.php](file://src/Filesystem/Contracts/PathGeneratorInterface.php)
- [FileLocatorInterface.php](file://src/Filesystem/Contracts/FileLocatorInterface.php)
- [FileUrlResolverInterface.php](file://src/Filesystem/Contracts/FileUrlResolverInterface.php)
- [FileVisibility.php](file://src/Filesystem/Enums/FileVisibility.php)
- [SettingScopeType.php](file://src/Setting/Enums/SettingScopeType.php)
- [AuditActionType.php](file://src/Audit/Enums/AuditActionType.php)
- [PermissionEffect.php](file://src/Permission/Enums/PermissionEffect.php)
- [ModuleStatus.php](file://src/Support/Enums/ModuleStatus.php)
- [AppContext.php](file://src/Support/Contexts/AppContext.php)
- [HasName.php](file://src/Support/Concerns/HasName.php)
- [ResultInterface.php](file://src/Support/Contracts/ResultInterface.php)
- [ContextInterface.php](file://src/Support/Contracts/ContextInterface.php)
- [LifecycleInterface.php](file://src/Support/Contracts/LifecycleInterface.php)
- [ManagerInterface.php](file://src/Support/Contracts/ManagerInterface.php)
- [HasIdentifierInterface.php](file://src/Support/Contracts/HasIdentifierInterface.php)
- [HasStatusInterface.php](file://src/Support/Contracts/HasStatusInterface.php)
- [NotificationManagerInterface.php](file://src/Notification/Contracts/NotificationManagerInterface.php)
- [NotificationChannelInterface.php](file://src/Notification/Contracts/NotificationChannelInterface.php)
- [NotificationStatus.php](file://src/Notification/Enums/NotificationStatus.php)
- [NotificationMessage.php](file://src/Notification/Data/NotificationMessage.php)
- [PermissionCheckResult.php](file://src/Permission/Data/PermissionCheckResult.php)
- [CurrentIdentity.php](file://src/Auth/Data/CurrentIdentity.php)
- [AdminNavigationItem.php](file://src/Admin/Data/AdminNavigationItem.php)
- [AdminPageDefinition.php](file://src/Admin/Data/AdminPageDefinition.php)
- [AuditRecordData.php](file://src/Audit/Data/AuditRecordData.php)
- [Permission.php](file://src/Permission/Models/Permission.php)
- [Role.php](file://src/Permission/Models/Role.php)
- [AuthContext.php](file://src/Auth/AuthContext.php)
- [AuthException.php](file://src/Auth/Exceptions/AuthException.php)
- [AuthenticationException.php](file://src/Auth/Exceptions/AuthenticationException.php)
- [UnauthenticatedException.php](file://src/Auth/Exceptions/UnauthenticatedException.php)
- [PermissionException.php](file://src/Permission/Exceptions/PermissionException.php)
- [AuthorizationException.php](file://src/Permission/Exceptions/AuthorizationException.php)
- [PermissionNotFoundException.php](file://src/Permission/Exceptions/PermissionNotFoundException.php)
- [FileNotFoundException.php](file://src/Filesystem/Exceptions/FileNotFoundException.php)
- [FilesystemException.php](file://src/Filesystem/Exceptions/FilesystemException.php)
- [InvalidFilesystemDiskException.php](file://src/Filesystem/Exceptions/InvalidFilesystemDiskException.php)
- [SettingException.php](file://src/Setting/Exceptions/SettingException.php)
- [SettingDefinitionException.php](file://src/Setting/Exceptions/SettingDefinitionException.php)
- [SettingNotFoundException.php](file://src/Setting/Exceptions/SettingNotFoundException.php)
- [SettingScopeException.php](file://src/Setting/Exceptions/SettingScopeException.php)
- [AuditException.php](file://src/Audit/Exceptions/AuditException.php)
- [AuditWriteException.php](file://src/Audit/Exceptions/AuditWriteException.php)
- [NotificationException.php](file://src/Notification/Exceptions/NotificationException.php)
- [NotificationSendException.php](file://src/Notification/Exceptions/NotificationSendException.php)
- [PluginException.php](file://src/Plugin/Exceptions/PluginException.php)
- [InvalidPluginException.php](file://src/Plugin/Exceptions/InvalidPluginException.php)
- [PluginAlreadyExistsException.php](file://src/Plugin/Exceptions/PluginAlreadyExistsException.php)
- [PluginDependencyException.php](file://src/Plugin/Exceptions/PluginDependencyException.php)
- [PluginLifecycleException.php](file://src/Plugin/Exceptions/PluginLifecycleException.php)
- [PluginNotFoundException.php](file://src/Plugin/Exceptions/PluginNotFoundException.php)
- [AdminException.php](file://src/Admin/Exceptions/AdminException.php)
- [AdminInitializationException.php](file://src/Admin/Exceptions/AdminInitializationException.php)
- [DBCoreException.php](file://src/Support/Exceptions/DBCoreException.php)
- [InvalidConfigurationException.php](file://src/Support/Exceptions/InvalidConfigurationException.php)
- [RuntimeOperationException.php](file://src/Support/Exceptions/RuntimeOperationException.php)
- [dbcore.php](file://config/dbcore.php)
- [2026_03_17_000001_create_core_settings_table.php](file://database/migrations/setting/2026_03_17_000001_create_core_settings_table.php)
- [2026_03_17_000002_create_core_plugins_table.php](file://database/migrations/plugin/2026_03_17_000002_create_core_plugins_table.php)
- [2026_03_17_000003_create_core_audit_logs_table.php](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php)
- [DatabaseSeeder.php](file://database/seeders/DatabaseSeeder.php)
- [api.php](file://routes/api.php)
- [web.php](file://routes/web.php)
- [core.php](file://resources/lang/zh_CN/core.php)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [详细组件分析](#详细组件分析)
6. [诊断命令 API](#诊断命令-api)
7. [依赖分析](#依赖分析)
8. [性能考虑](#性能考虑)
9. [故障排查指南](#故障排查指南)
10. [结论](#结论)
11. [附录](#附录)

## 简介
本文件为 DBCore 的完整 API 参考文档，面向使用 DBCore 的开发者与集成者，系统梳理并记录以下内容：
- 公共接口与契约方法：包括模块管理器、日志记录器、插件契约等
- 数据传输对象（DTO）与数据模型：字段定义、序列化格式与验证规则
- 调用流程与最佳实践：方法签名、参数说明、返回值类型、异常处理与使用示例
- 接口依赖关系、继承层次与实现要求
- 与 Laravel 生态的集成点与配置项
- **新增**：诊断命令 API，提供统一的 DBCore 接入状态诊断接口

DBCore 通过统一的服务提供者完成模块绑定与引导，采用契约接口隔离实现细节，支持多模块协同与插件化扩展。新增的诊断命令为开发者提供了便捷的故障排查工具。

## 项目结构
DBCore 采用按功能域分层的模块化组织方式，核心模块包括：设置（Setting）、插件（Plugin）、文件系统（Filesystem）、认证（Auth）、权限（Permission）、审计（Audit）、通知（Notification）、后台（Admin）。服务提供者集中管理 IoC 绑定与模块引导。

```mermaid
graph TB
subgraph "核心"
SP["DBCoreServiceProvider<br/>注册/引导协调"]
CFG["配置文件<br/>config/dbcore.php"]
CMD["诊断命令<br/>CheckCommand"]
end
subgraph "模块"
SET["设置模块<br/>SettingManager"]
PLG["插件模块<br/>PluginManager"]
FS["文件系统模块<br/>FilesystemManager"]
AUTH["认证模块<br/>AuthManager"]
PERM["权限模块<br/>PermissionManager"]
AUD["审计模块<br/>AuditManager"]
NOTI["通知模块<br/>NotificationManager"]
ADM["后台模块<br/>AdminManager"]
end
SP --> SET
SP --> PLG
SP --> FS
SP --> AUTH
SP --> PERM
SP --> AUD
SP --> NOTI
SP --> ADM
SP --> CMD
CFG -.-> SP
CMD -.-> PLG
```

图表来源
- [DBCoreServiceProvider.php:71-404](file://src/DBCoreServiceProvider.php#L71-L404)
- [composer.json:23-28](file://composer.json#L23-L28)
- [CheckCommand.php:34-87](file://src/Commands/CheckCommand.php#L34-L87)

章节来源
- [DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [composer.json:13-28](file://composer.json#L13-L28)

## 核心组件
本节概述 DBCore 的关键公共接口与数据对象，帮助快速定位 API 并理解其职责边界。

- 审计相关
  - 契约接口：[AuditLoggerInterface:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)，[AuditManagerInterface:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
  - 数据对象：[AuditRecord:29-124](file://src/Audit/DTOs/AuditRecord.php#L29-L124)，[AuditContext:26-95](file://src/Audit/DTOs/AuditContext.php#L26-L95)，[AuditRecordData](file://src/Audit/Data/AuditRecordData.php)
  - 实现与仓储：[DatabaseAuditLogger](file://src/Audit/Loggers/DatabaseAuditLogger.php)，[DatabaseAuditRepository](file://src/Audit/Repositories/DatabaseAuditRepository.php)

- 插件相关
  - 契约接口：[PluginInterface:16-80](file://src/Contracts/PluginInterface.php#L16-L80)
  - 管理器：[PluginManager](file://src/Plugin/PluginManager.php)
  - 生命周期：[PluginLifecycle](file://src/Plugin/PluginLifecycle.php)
  - 发现与清单：[PluginDiscoverer](file://src/Plugin/PluginDiscoverer.php)，[PluginManifestReader](file://src/Plugin/PluginManifestReader.php)，[PluginManifest](file://src/Plugin/PluginManifest.php)

- 文件系统相关
  - 管理器接口：[FilesystemManagerInterface](file://src/Filesystem/Contracts/FilesystemManagerInterface.php)
  - 基础设施接口：[PathGeneratorInterface](file://src/Filesystem/Contracts/PathGeneratorInterface.php)，[FileLocatorInterface](file://src/Filesystem/Contracts/FileLocatorInterface.php)，[FileUrlResolverInterface](file://src/Filesystem/Contracts/FileUrlResolverInterface.php)
  - 数据对象：[FileMetadata:22-119](file://src/Filesystem/DTOs/FileMetadata.php#L22-L119)
  - 实现：[LocalFileStorage](file://src/Filesystem/Drivers/LocalFileStorage.php)，[LaravelFilesystemAdapter](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php)，[DefaultPathGenerator](file://src/Filesystem/Support/DefaultPathGenerator.php)，[DefaultFileLocator](file://src/Filesystem/Support/DefaultFileLocator.php)，[DefaultFileUrlResolver](file://src/Filesystem/Support/DefaultFileUrlResolver.php)

- 认证与权限相关
  - 契约接口：[AuthManagerInterface:20-81](file://src/Auth/Contracts/AuthManagerInterface.php#L20-L81)，[PermissionManagerInterface:17-45](file://src/Permission/Contracts/PermissionManagerInterface.php#L17-L45)
  - 管理器：[AuthManager](file://src/Auth/AuthManager.php)，[PermissionManager](file://src/Permission/PermissionManager.php)
  - 解析器与驱动：[LaravelCurrentUserResolver](file://src/Auth/LaravelCurrentUserResolver.php)，[LaravelIdentityResolver](file://src/Auth/LaravelIdentityResolver.php)，[LaravelPermissionResolver](file://src/Permission/LaravelPermissionResolver.php)，[SpatiePermissionDriver](file://src/Permission/Drivers/SpatiePermissionDriver.php)
  - 数据对象：[CurrentIdentity](file://src/Auth/Data/CurrentIdentity.php)，[AuthContext](file://src/Auth/AuthContext.php)

- 设置相关
  - 管理器：[SettingManager](file://src/Setting/SettingManager.php)
  - 契约接口：[SettingRepositoryInterface](file://src/Setting/Contracts/SettingRepositoryInterface.php)，[SettingScopeResolverInterface](file://src/Setting/Contracts/SettingScopeResolverInterface.php)，[SettingCasterInterface](file://src/Setting/Contracts/SettingCasterInterface.php)
  - 数据对象：[SettingDefinition:27-151](file://src/Setting/Data/SettingDefinition.php#L27-L151)
  - 装载器：[BooleanSettingCaster](file://src/Setting/Casters/BooleanSettingCaster.php)，[IntegerSettingCaster](file://src/Setting/Casters/IntegerSettingCaster.php)，[StringSettingCaster](file://src/Setting/Casters/StringSettingCaster.php)
  - 仓储：[DatabaseSettingRepository](file://src/Setting/Repositories/DatabaseSettingRepository.php)，[ScopedSettingRepository](file://src/Setting/Repositories/ScopedSettingRepository.php)

- 通知相关
  - 管理器接口：[NotificationManagerInterface](file://src/Notification/Contracts/NotificationManagerInterface.php)
  - 渠道接口：[NotificationChannelInterface](file://src/Notification/Contracts/NotificationChannelInterface.php)
  - 数据对象：[NotificationMessage](file://src/Notification/Data/NotificationMessage.php)，[NotificationStatus](file://src/Notification/Enums/NotificationStatus.php)
  - 实现：[DatabaseNotificationChannel](file://src/Notification/Channels/DatabaseNotificationChannel.php)，[ArrayNotificationChannel](file://src/Notification/Channels/ArrayNotificationChannel.php)

- 后台相关
  - 管理器接口：[AdminManagerInterface:16-49](file://src/Admin/Contracts/AdminManagerInterface.php#L16-L49)
  - 数据对象：[NavigationItem:29-110](file://src/Admin/DTOs/NavigationItem.php#L29-L110)，[AdminNavigationItem](file://src/Admin/Data/AdminNavigationItem.php)，[AdminPageDefinition](file://src/Admin/Data/AdminPageDefinition.php)
  - 注册表：[PanelRegistry](file://src/Admin/PanelRegistry.php)，[NavigationRegistry](file://src/Admin/NavigationRegistry.php)
  - 管理器：[AdminManager](file://src/Admin/Managers/AdminManager.php)

- 支持与通用
  - 结果对象：[OperationResult:30-149](file://src/Support/Results/OperationResult.php#L30-L149)
  - 契约接口：[ResultInterface](file://src/Support/Contracts/ResultInterface.php)，[ContextInterface](file://src/Support/Contracts/ContextInterface.php)，[ManagerInterface](file://src/Support/Contracts/ManagerInterface.php)，[LifecycleInterface](file://src/Support/Contracts/LifecycleInterface.php)，[HasIdentifierInterface](file://src/Support/Contracts/HasIdentifierInterface.php)，[HasStatusInterface](file://src/Support/Contracts/HasStatusInterface.php)
  - 管理器：[SupportManager](file://src/Support/SupportManager.php)，[FilesystemManager](file://src/Filesystem/Managers/FilesystemManager.php)
  - 枚举：[FileVisibility](file://src/Filesystem/Enums/FileVisibility.php)，[SettingScopeType](file://src/Setting/Enums/SettingScopeType.php)，[AuditActionType](file://src/Audit/Enums/AuditActionType.php)，[PermissionEffect](file://src/Permission/Enums/PermissionEffect.php)，[ModuleStatus](file://src/Support/Enums/ModuleStatus.php)
  - 上下文：[AppContext](file://src/Support/Contexts/AppContext.php)
  - 关注点：[HasName](file://src/Support/Concerns/HasName.php)

章节来源
- [AuditManagerInterface.php:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
- [PluginInterface.php:16-80](file://src/Contracts/PluginInterface.php#L16-L80)
- [FilesystemManagerInterface.php](file://src/Filesystem/Contracts/FilesystemManagerInterface.php)
- [AuthManagerInterface.php:20-81](file://src/Auth/Contracts/AuthManagerInterface.php#L20-L81)
- [PermissionManagerInterface.php:17-45](file://src/Permission/Contracts/PermissionManagerInterface.php#L17-L45)
- [SettingRepositoryInterface.php](file://src/Setting/Contracts/SettingRepositoryInterface.php)
- [SettingScopeResolverInterface.php](file://src/Setting/Contracts/SettingScopeResolverInterface.php)
- [SettingCasterInterface.php](file://src/Setting/Contracts/SettingCasterInterface.php)
- [NotificationManagerInterface.php](file://src/Notification/Contracts/NotificationManagerInterface.php)
- [AdminManagerInterface.php:16-49](file://src/Admin/Contracts/AdminManagerInterface.php#L16-L49)
- [OperationResult.php:30-149](file://src/Support/Results/OperationResult.php#L30-L149)

## 架构总览
DBCore 通过服务提供者集中完成配置合并、核心绑定与模块引导。模块间通过契约接口解耦，支持按需启用与替换实现。新增的诊断命令作为 Artisan 命令提供统一的故障排查入口。

```mermaid
classDiagram
class DBCoreServiceProvider {
+register() void
+boot() void
+bootCommands() void
+bootPublishing() void
+bootMigrations() void
+bootModules() void
}
class CheckCommand {
+handle() : int
-checkConfiguration() void
-checkModuleStatus() void
-checkCoreBindings() void
-checkDatabaseTables() void
-checkModulesAvailability() void
-checkPluginScan() void
-outputSummary() void
-outputPass(item, detail) void
-outputWarn(item, detail) void
-outputFail(item, detail) void
-truncateMessage(message, maxLength) string
}
class AuditLoggerInterface
class AuditManagerInterface
class AuditManager
class DatabaseAuditLogger
class DatabaseAuditRepository
class PluginInterface
class PluginManager {
+scanErrors() : array
+formatScanErrors() : array
+scanErrorsSummary() : string
-classifyError(error) : string
}
class PluginLifecycle
class PluginDiscoverer
class PluginManifestReader
class PluginManifest
class FilesystemManagerInterface
class FilesystemManager
class LocalFileStorage
class LaravelFilesystemAdapter
class DefaultPathGenerator
class DefaultFileLocator
class DefaultFileUrlResolver
class AuthManagerInterface
class AuthManager
class LaravelCurrentUserResolver
class LaravelIdentityResolver
class PermissionManagerInterface
class PermissionManager
class LaravelPermissionResolver
class SpatiePermissionDriver
class SettingRepositoryInterface
class SettingManager
class DatabaseSettingRepository
class ScopedSettingRepository
class SettingDefinition
class BooleanSettingCaster
class IntegerSettingCaster
class StringSettingCaster
class NotificationManagerInterface
class NotificationManager
class DatabaseNotificationChannel
class ArrayNotificationChannel
class AdminManagerInterface
class AdminManager
class PanelRegistry
class NavigationRegistry
class SupportManager
class OperationResult
DBCoreServiceProvider --> CheckCommand : "注册命令"
CheckCommand --> PluginManager : "使用"
CheckCommand --> Schema : "数据库检查"
CheckCommand --> SupportManager : "依赖"
CheckCommand --> SettingManager : "依赖"
CheckCommand --> AuthManagerInterface : "依赖"
CheckCommand --> PermissionManagerInterface : "依赖"
CheckCommand --> SettingRepositoryInterface : "依赖"
CheckCommand --> AuditLoggerInterface : "依赖"
CheckCommand --> NotificationManagerInterface : "依赖"
DBCoreServiceProvider --> AuditLoggerInterface : "绑定/解析"
DBCoreServiceProvider --> AuditManagerInterface : "绑定/解析"
DBCoreServiceProvider --> PluginInterface : "绑定/解析"
DBCoreServiceProvider --> FilesystemManagerInterface : "绑定/解析"
DBCoreServiceProvider --> AuthManagerInterface : "绑定/解析"
DBCoreServiceProvider --> PermissionManagerInterface : "绑定/解析"
DBCoreServiceProvider --> SettingRepositoryInterface : "绑定/解析"
DBCoreServiceProvider --> NotificationManagerInterface : "绑定/解析"
DBCoreServiceProvider --> AdminManagerInterface : "绑定/解析"
DBCoreServiceProvider --> SupportManager : "绑定/解析"
AuditManager ..|> AuditManagerInterface
DatabaseAuditLogger ..|> AuditLoggerInterface
DatabaseAuditRepository ..|> AuditRepositoryInterface
PluginManager ..|> PluginManagerInterface
FilesystemManager ..|> FilesystemManagerInterface
LocalFileStorage --> FilesystemManager : "驱动"
LaravelFilesystemAdapter --> FilesystemManager : "适配"
DefaultPathGenerator --> FilesystemManager : "基础设施"
DefaultFileLocator --> FilesystemManager : "基础设施"
DefaultFileUrlResolver --> FilesystemManager : "基础设施"
AuthManager ..|> AuthManagerInterface
LaravelCurrentUserResolver --> AuthManager : "依赖"
LaravelIdentityResolver --> AuthManager : "依赖"
PermissionManager ..|> PermissionManagerInterface
LaravelPermissionResolver --> PermissionManager : "依赖"
SpatiePermissionDriver --> PermissionManager : "依赖"
SettingManager ..|> SettingManagerInterface
DatabaseSettingRepository ..|> SettingRepositoryInterface
ScopedSettingRepository ..|> ScopedSettingRepositoryInterface
NotificationManager ..|> NotificationManagerInterface
DatabaseNotificationChannel ..|> NotificationChannelInterface
ArrayNotificationChannel ..|> NotificationChannelInterface
AdminManager ..|> AdminManagerInterface
PanelRegistry --> AdminManager : "依赖"
NavigationRegistry --> AdminManager : "依赖"
SupportManager --> OperationResult : "支撑"
```

图表来源
- [DBCoreServiceProvider.php:138-287](file://src/DBCoreServiceProvider.php#L138-L287)
- [CheckCommand.php:34-402](file://src/Commands/CheckCommand.php#L34-L402)
- [AuditManager.php](file://src/Audit/Managers/AuditManager.php)
- [DatabaseAuditLogger.php](file://src/Audit/Loggers/DatabaseAuditLogger.php)
- [DatabaseAuditRepository.php](file://src/Audit/Repositories/DatabaseAuditRepository.php)
- [PluginManager.php:224-293](file://src/Plugin/PluginManager.php#L224-L293)
- [FilesystemManager.php](file://src/Filesystem/Managers/FilesystemManager.php)
- [AuthManager.php](file://src/Auth/AuthManager.php)
- [PermissionManager.php](file://src/Permission/PermissionManager.php)
- [SettingManager.php](file://src/Setting/SettingManager.php)
- [NotificationManager.php](file://src/Notification/Managers/NotificationManager.php)
- [AdminManager.php](file://src/Admin/Managers/AdminManager.php)
- [SupportManager.php](file://src/Support/SupportManager.php)

## 详细组件分析

### 审计模块 API 参考
- 契约接口
  - [AuditLoggerInterface::log(action, context):30-30](file://src/Contracts/AuditLoggerInterface.php#L30-L30)
    - 参数
      - action: string，建议格式"模块.资源.操作"，如"core.setting.update"
      - context: array<string, mixed>，不含敏感字段
    - 返回: void
    - 异常: 无显式声明，实现需保证幂等与安全
    - 最佳实践: 在调用前对 context 脱敏，避免记录密码、Token 等
- 管理器接口
  - [AuditManagerInterface::record(record):23-23](file://src/Audit/Contracts/AuditManagerInterface.php#L23-L23)
    - 参数: record: AuditRecordData
    - 返回: OperationResult
  - [AuditManagerInterface::recordAction(module, action, targetType, targetId, operator, context, metadata):38-46](file://src/Audit/Contracts/AuditManagerInterface.php#L38-L46)
    - 参数: 各字段见签名，支持空值
    - 返回: OperationResult
  - [AuditManagerInterface::all(filters):56-56](file://src/Audit/Contracts/AuditManagerInterface.php#L56-L56)
    - 参数: filters: array<string, mixed>
    - 返回: array<AuditRecordData>
- 数据对象
  - [AuditRecord::__construct(...):43-52](file://src/Audit/DTOs/AuditRecord.php#L43-L52)
    - 字段: action, operator, targetType, targetId, context, oldValues, newValues, createdAt
    - 方法: fromArray(data), toArray(), resolvedCreatedAt()
  - [AuditContext::__construct(...):36-41](file://src/Audit/DTOs/AuditContext.php#L36-L41)
    - 字段: ipAddress, userAgent, source, extra
    - 方法: fromRequest(source, extra), fromConsole(source), toArray()
- 实现与仓储
  - [DatabaseAuditLogger](file://src/Audit/Loggers/DatabaseAuditLogger.php)
  - [DatabaseAuditRepository](file://src/Audit/Repositories/DatabaseAuditRepository.php)
  - [AuditManager](file://src/Audit/Managers/AuditManager.php)

使用示例（步骤）
- 记录审计动作
  1) 通过管理器接口调用 recordAction(...) 构建并写入
  2) 或先构造 AuditRecord，再调用 record(...)
- 查询审计列表
  1) 调用 all([...]) 获取列表
- 最佳实践
  - 在调用前对 context 与 old/newValues 脱敏
  - 使用 resolvedCreatedAt() 统一时间来源

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant AM as "AuditManager"
participant AL as "AuditLoggerInterface"
participant AR as "AuditRepositoryInterface"
Caller->>AM : "recordAction(module, action, ...)"
AM->>AL : "log(action, context)"
AL-->>AM : "void"
AM->>AR : "保存记录"
AR-->>AM : "成功/失败"
AM-->>Caller : "OperationResult"
```

图表来源
- [AuditManagerInterface.php:38-46](file://src/Audit/Contracts/AuditManagerInterface.php#L38-L46)
- [AuditLoggerInterface.php:30-30](file://src/Contracts/AuditLoggerInterface.php#L30-L30)
- [AuditManager.php](file://src/Audit/Managers/AuditManager.php)
- [DatabaseAuditRepository.php](file://src/Audit/Repositories/DatabaseAuditRepository.php)

章节来源
- [AuditLoggerInterface.php:15-31](file://src/Contracts/AuditLoggerInterface.php#L15-L31)
- [AuditManagerInterface.php:16-57](file://src/Audit/Contracts/AuditManagerInterface.php#L16-L57)
- [AuditRecord.php:29-124](file://src/Audit/DTOs/AuditRecord.php#L29-L124)
- [AuditContext.php:26-95](file://src/Audit/DTOs/AuditContext.php#L26-L95)
- [DatabaseAuditLogger.php](file://src/Audit/Loggers/DatabaseAuditLogger.php)
- [DatabaseAuditRepository.php](file://src/Audit/Repositories/DatabaseAuditRepository.php)
- [AuditManager.php](file://src/Audit/Managers/AuditManager.php)

### 插件模块 API 参考
- 契约接口
  - [PluginInterface::getName():24-24](file://src/Contracts/PluginInterface.php#L24-L24)
  - [PluginInterface::getVersion():32-32](file://src/Contracts/PluginInterface.php#L32-L32)
  - [PluginInterface::register():41-41](file://src/Contracts/PluginInterface.php#L41-L41)
  - [PluginInterface::boot():50-50](file://src/Contracts/PluginInterface.php#L50-L50)
  - [PluginInterface::install():59-59](file://src/Contracts/PluginInterface.php#L59-L59)
  - [PluginInterface::uninstall():68-68](file://src/Contracts/PluginInterface.php#L68-L68)
  - [PluginInterface::upgrade(fromVersion):79-79](file://src/Contracts/PluginInterface.php#L79-L79)
- 管理器与生命周期
  - [PluginManager](file://src/Plugin/PluginManager.php)
  - [PluginLifecycle](file://src/Plugin/PluginLifecycle.php)
  - [PluginDiscoverer](file://src/Plugin/PluginDiscoverer.php)
  - [PluginManifestReader](file://src/Plugin/PluginManifestReader.php)
  - [PluginManifest](file://src/Plugin/PluginManifest.php)

使用示例（步骤）
- 安装插件
  1) 调用 PluginManager::install(pluginName)
  2) 生命周期内部调用 install()
- 启用/禁用/升级/卸载
  1) 通过 PluginManager 的相应方法触发
  2) 生命周期内部调用对应阶段方法

```mermaid
flowchart TD
Start(["开始"]) --> Install["install()"]
Install --> Enable["enable()"]
Enable --> Upgrade["upgrade(fromVersion)"]
Upgrade --> Disable["disable()"]
Disable --> Uninstall["uninstall()"]
Uninstall --> End(["结束"])
```

图表来源
- [PluginInterface.php:16-80](file://src/Contracts/PluginInterface.php#L16-L80)
- [PluginManager.php](file://src/Plugin/PluginManager.php)
- [PluginLifecycle.php](file://src/Plugin/PluginLifecycle.php)

章节来源
- [PluginInterface.php:16-80](file://src/Contracts/PluginInterface.php#L16-L80)
- [PluginManager.php](file://src/Plugin/PluginManager.php)
- [PluginLifecycle.php](file://src/Plugin/PluginLifecycle.php)
- [PluginDiscoverer.php](file://src/Plugin/PluginDiscoverer.php)
- [PluginManifestReader.php](file://src/Plugin/PluginManifestReader.php)
- [PluginManifest.php](file://src/Plugin/PluginManifest.php)

### 文件系统模块 API 参考
- 管理器接口
  - [FilesystemManagerInterface](file://src/Filesystem/Contracts/FilesystemManagerInterface.php)
- 基础设施接口
  - [PathGeneratorInterface](file://src/Filesystem/Contracts/PathGeneratorInterface.php)
  - [FileLocatorInterface](file://src/Filesystem/Contracts/FileLocatorInterface.php)
  - [FileUrlResolverInterface](file://src/Filesystem/Contracts/FileUrlResolverInterface.php)
- 管理器实现
  - [FilesystemManager](file://src/Filesystem/Managers/FilesystemManager.php)
- 驱动与适配
  - [LocalFileStorage](file://src/Filesystem/Drivers/LocalFileStorage.php)
  - [LaravelFilesystemAdapter](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php)
- 基础设施默认实现
  - [DefaultPathGenerator](file://src/Filesystem/Support/DefaultPathGenerator.php)
  - [DefaultFileLocator](file://src/Filesystem/Support/DefaultFileLocator.php)
  - [DefaultFileUrlResolver](file://src/Filesystem/Support/DefaultFileUrlResolver.php)
- 数据对象
  - [FileMetadata::__construct(...):34-41](file://src/Filesystem/DTOs/FileMetadata.php#L34-L41)
  - 方法: fromArray(data), toArray(), isPublic(), extension(), humanSize()

使用示例（步骤）
- 生成文件路径
  1) 通过 PathGeneratorInterface 生成路径
- 定位文件
  1) 通过 FileLocatorInterface 查找物理路径
- 解析 URL
  1) 通过 FileUrlResolverInterface 生成可访问 URL
- 返回元数据
  1) 使用 FileMetadata 包装并序列化

```mermaid
classDiagram
class FilesystemManagerInterface
class FilesystemManager
class PathGeneratorInterface
class FileLocatorInterface
class FileUrlResolverInterface
class LocalFileStorage
class LaravelFilesystemAdapter
class DefaultPathGenerator
class DefaultFileLocator
class DefaultFileUrlResolver
class FileMetadata
FilesystemManager ..|> FilesystemManagerInterface
DefaultPathGenerator ..|> PathGeneratorInterface
DefaultFileLocator ..|> FileLocatorInterface
DefaultFileUrlResolver ..|> FileUrlResolverInterface
LocalFileStorage --> FilesystemManager : "驱动"
LaravelFilesystemAdapter --> FilesystemManager : "适配"
FileMetadata <-- FilesystemManager : "返回"
```

图表来源
- [FilesystemManagerInterface.php](file://src/Filesystem/Contracts/FilesystemManagerInterface.php)
- [FilesystemManager.php](file://src/Filesystem/Managers/FilesystemManager.php)
- [PathGeneratorInterface.php](file://src/Filesystem/Contracts/PathGeneratorInterface.php)
- [FileLocatorInterface.php](file://src/Filesystem/Contracts/FileLocatorInterface.php)
- [FileUrlResolverInterface.php](file://src/Filesystem/Contracts/FileUrlResolverInterface.php)
- [LocalFileStorage.php](file://src/Filesystem/Drivers/LocalFileStorage.php)
- [LaravelFilesystemAdapter.php](file://src/Filesystem/Adapters/LaravelFilesystemAdapter.php)
- [DefaultPathGenerator.php](file://src/Filesystem/Support/DefaultPathGenerator.php)
- [DefaultFileLocator.php](file://src/Filesystem/Support/DefaultFileLocator.php)
- [DefaultFileUrlResolver.php](file://src/Filesystem/Support/DefaultFileUrlResolver.php)
- [FileMetadata.php:22-119](file://src/Filesystem/DTOs/FileMetadata.php#L22-L119)

章节来源
- [FilesystemManagerInterface.php](file://src/Filesystem/Contracts/FilesystemManagerInterface.php)
- [FilesystemManager.php](file://src/Filesystem/Managers/FilesystemManager.php)
- [DefaultPathGenerator.php](file://src/Filesystem/Support/DefaultPathGenerator.php)
- [DefaultFileLocator.php](file://src/Filesystem/Support/DefaultFileLocator.php)
- [DefaultFileUrlResolver.php](file://src/Filesystem/Support/DefaultFileUrlResolver.php)
- [FileMetadata.php:22-119](file://src/Filesystem/DTOs/FileMetadata.php#L22-L119)

### 认证与权限模块 API 参考
- 认证
  - [AuthManagerInterface::current():30-30](file://src/Auth/Contracts/AuthManagerInterface.php#L30-L30)
  - [AuthManagerInterface::user(guard):38-38](file://src/Auth/Contracts/AuthManagerInterface.php#L38-L38)
  - [AuthManagerInterface::id(guard):46-46](file://src/Auth/Contracts/AuthManagerInterface.php#L46-L46)
  - [AuthManagerInterface::check(guard):54-54](file://src/Auth/Contracts/AuthManagerInterface.php#L54-L54)
  - [AuthManagerInterface::guest(guard):62-62](file://src/Auth/Contracts/AuthManagerInterface.php#L62-L62)
  - [AuthManagerInterface::guard(name):70-70](file://src/Auth/Contracts/AuthManagerInterface.php#L70-L70)
  - [AuthManagerInterface::context(guard):80-80](file://src/Auth/Contracts/AuthManagerInterface.php#L80-L80)
  - 实现: [AuthManager](file://src/Auth/AuthManager.php)
  - 解析器: [LaravelCurrentUserResolver](file://src/Auth/LaravelCurrentUserResolver.php), [LaravelIdentityResolver](file://src/Auth/LaravelIdentityResolver.php)
  - 数据对象: [CurrentIdentity](file://src/Auth/Data/CurrentIdentity.php), [AuthContext](file://src/Auth/AuthContext.php)
- 权限
  - [PermissionManagerInterface::allows(permission, context):26-26](file://src/Permission/Contracts/PermissionManagerInterface.php#L26-L26)
  - [PermissionManagerInterface::denies(permission, context):35-35](file://src/Permission/Contracts/PermissionManagerInterface.php#L35-L35)
  - [PermissionManagerInterface::check(permission, context):44-44](file://src/Permission/Contracts/PermissionManagerInterface.php#L44-L44)
  - 实现: [PermissionManager](file://src/Permission/PermissionManager.php)
  - 解析器与驱动: [LaravelPermissionResolver](file://src/Permission/LaravelPermissionResolver.php), [SpatiePermissionDriver](file://src/Permission/Drivers/SpatiePermissionDriver.php)
  - 数据对象: [PermissionCheckResult](file://src/Permission/Data/PermissionCheckResult.php)
  - 枚举: [PermissionEffect](file://src/Permission/Enums/PermissionEffect.php)

使用示例（步骤）
- 获取当前身份
  1) 调用 current() 或 user()/id()
- 权限判断
  1) 调用 allows()/denies()/check()，传入权限码与上下文
- 最佳实践
  - 权限码建议"模块.资源.动作"格式
  - 在调用前准备上下文数据

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant AM as "AuthManager"
participant PM as "PermissionManager"
participant PR as "PermissionResolverInterface"
participant PD as "PermissionDriverInterface"
Caller->>AM : "current()"
AM-->>Caller : "CurrentIdentity|null"
Caller->>PM : "allows(permission, context)"
PM->>PR : "resolve()"
PR->>PD : "check()"
PD-->>PR : "bool"
PR-->>PM : "bool"
PM-->>Caller : "bool"
```

图表来源
- [AuthManagerInterface.php:30-81](file://src/Auth/Contracts/AuthManagerInterface.php#L30-L81)
- [PermissionManagerInterface.php:26-45](file://src/Permission/Contracts/PermissionManagerInterface.php#L26-L45)
- [AuthManager.php](file://src/Auth/AuthManager.php)
- [PermissionManager.php](file://src/Permission/PermissionManager.php)
- [LaravelPermissionResolver.php](file://src/Permission/LaravelPermissionResolver.php)
- [SpatiePermissionDriver.php](file://src/Permission/Drivers/SpatiePermissionDriver.php)

章节来源
- [AuthManagerInterface.php:20-81](file://src/Auth/Contracts/AuthManagerInterface.php#L20-L81)
- [PermissionManagerInterface.php:17-45](file://src/Permission/Contracts/PermissionManagerInterface.php#L17-L45)
- [AuthManager.php](file://src/Auth/AuthManager.php)
- [PermissionManager.php](file://src/Permission/PermissionManager.php)
- [LaravelPermissionResolver.php](file://src/Permission/LaravelPermissionResolver.php)
- [SpatiePermissionDriver.php](file://src/Permission/Drivers/SpatiePermissionDriver.php)
- [CurrentIdentity.php](file://src/Auth/Data/CurrentIdentity.php)
- [AuthContext.php](file://src/Auth/AuthContext.php)
- [PermissionCheckResult.php](file://src/Permission/Data/PermissionCheckResult.php)

### 设置模块 API 参考
- 管理器
  - [SettingManager](file://src/Setting/SettingManager.php)
- 契约接口
  - [SettingRepositoryInterface](file://src/Setting/Contracts/SettingRepositoryInterface.php)
  - [SettingScopeResolverInterface](file://src/Setting/Contracts/SettingScopeResolverInterface.php)
  - [SettingCasterInterface](file://src/Setting/Contracts/SettingCasterInterface.php)
- 仓储
  - [DatabaseSettingRepository](file://src/Setting/Repositories/DatabaseSettingRepository.php)
  - [ScopedSettingRepository](file://src/Setting/Repositories/ScopedSettingRepository.php)
- 装载器
  - [BooleanSettingCaster](file://src/Setting/Casters/BooleanSettingCaster.php)
  - [IntegerSettingCaster](file://src/Setting/Casters/IntegerSettingCaster.php)
  - [StringSettingCaster](file://src/Setting/Casters/StringSettingCaster.php)
- 数据对象
  - [SettingDefinition::__construct(...):42-52](file://src/Setting/Data/SettingDefinition.php#L42-L52)
  - 方法: getKey(), getGroup(), getLabel(), getType(), getDefault(), getScope(), isNullable(), isVisible(), getMetadata(), toArray()

使用示例（步骤）
- 注册设置定义
  1) 通过 SettingDefinition 描述键、分组、类型、默认值、作用域等
- 读取与写入
  1) 通过 SettingManager 读取/设置值，内部使用 SettingRepositoryInterface
- 类型转换
  1) 使用对应 Caster 将字符串值转换为期望类型

```mermaid
classDiagram
class SettingManager
class SettingRepositoryInterface
class ScopedSettingRepository
class DatabaseSettingRepository
class SettingDefinition
class BooleanSettingCaster
class IntegerSettingCaster
class StringSettingCaster
SettingManager --> SettingRepositoryInterface : "依赖"
ScopedSettingRepository ..|> SettingRepositoryInterface
DatabaseSettingRepository ..|> SettingRepositoryInterface
SettingDefinition --> BooleanSettingCaster : "可配合使用"
SettingDefinition --> IntegerSettingCaster : "可配合使用"
SettingDefinition --> StringSettingCaster : "可配合使用"
```

图表来源
- [SettingManager.php](file://src/Setting/SettingManager.php)
- [SettingRepositoryInterface.php](file://src/Setting/Contracts/SettingRepositoryInterface.php)
- [ScopedSettingRepository.php](file://src/Setting/Repositories/ScopedSettingRepository.php)
- [DatabaseSettingRepository.php](file://src/Setting/Repositories/DatabaseSettingRepository.php)
- [SettingDefinition.php:27-151](file://src/Setting/Data/SettingDefinition.php#L27-L151)
- [BooleanSettingCaster.php](file://src/Setting/Casters/BooleanSettingCaster.php)
- [IntegerSettingCaster.php](file://src/Setting/Casters/IntegerSettingCaster.php)
- [StringSettingCaster.php](file://src/Setting/Casters/StringSettingCaster.php)

章节来源
- [SettingManager.php](file://src/Setting/SettingManager.php)
- [SettingRepositoryInterface.php](file://src/Setting/Contracts/SettingRepositoryInterface.php)
- [ScopedSettingRepository.php](file://src/Setting/Repositories/ScopedSettingRepository.php)
- [DatabaseSettingRepository.php](file://src/Setting/Repositories/DatabaseSettingRepository.php)
- [SettingDefinition.php:27-151](file://src/Setting/Data/SettingDefinition.php#L27-L151)

### 通知模块 API 参考
- 管理器接口
  - [NotificationManagerInterface](file://src/Notification/Contracts/NotificationManagerInterface.php)
- 管理器实现
  - [NotificationManager](file://src/Notification/Managers/NotificationManager.php)
- 渠道接口
  - [NotificationChannelInterface](file://src/Notification/Contracts/NotificationChannelInterface.php)
- 渠道实现
  - [DatabaseNotificationChannel](file://src/Notification/Channels/DatabaseNotificationChannel.php)
  - [ArrayNotificationChannel](file://src/Notification/Channels/ArrayNotificationChannel.php)
- 数据对象
  - [NotificationMessage](file://src/Notification/Data/NotificationMessage.php)
  - [NotificationStatus](file://src/Notification/Enums/NotificationStatus.php)

使用示例（步骤）
- 注册渠道
  1) 在引导阶段通过 NotificationManagerInterface 注册渠道
- 发送通知
  1) 调用 send(message) 由渠道发送

```mermaid
sequenceDiagram
participant Host as "宿主应用"
participant NM as "NotificationManager"
participant DB as "DatabaseNotificationChannel"
participant ARR as "ArrayNotificationChannel"
Host->>NM : "registerChannel(DB)"
Host->>NM : "registerChannel(ARR)"
Host->>NM : "send(message)"
NM->>DB : "send(message)"
NM->>ARR : "send(message)"
DB-->>NM : "结果"
ARR-->>NM : "结果"
NM-->>Host : "完成"
```

图表来源
- [NotificationManagerInterface.php](file://src/Notification/Contracts/NotificationManagerInterface.php)
- [NotificationManager.php](file://src/Notification/Managers/NotificationManager.php)
- [DatabaseNotificationChannel.php](file://src/Notification/Channels/DatabaseNotificationChannel.php)
- [ArrayNotificationChannel.php](file://src/Notification/Channels/ArrayNotificationChannel.php)

章节来源
- [NotificationManagerInterface.php](file://src/Notification/Contracts/NotificationManagerInterface.php)
- [NotificationManager.php](file://src/Notification/Managers/NotificationManager.php)
- [DatabaseNotificationChannel.php](file://src/Notification/Channels/DatabaseNotificationChannel.php)
- [ArrayNotificationChannel.php](file://src/Notification/Channels/ArrayNotificationChannel.php)
- [NotificationMessage.php](file://src/Notification/Data/NotificationMessage.php)
- [NotificationStatus.php](file://src/Notification/Enums/NotificationStatus.php)

### 后台模块 API 参考
- 管理器接口
  - [AdminManagerInterface::registerNavigationProvider(provider):23-23](file://src/Admin/Contracts/AdminManagerInterface.php#L23-L23)
  - [AdminManagerInterface::registerPageProvider(provider):30-30](file://src/Admin/Contracts/AdminManagerInterface.php#L30-L30)
  - [AdminManagerInterface::getNavigationItems():39-39](file://src/Admin/Contracts/AdminManagerInterface.php#L39-L39)
  - [AdminManagerInterface::getPages():48-48](file://src/Admin/Contracts/AdminManagerInterface.php#L48-L48)
- 管理器实现
  - [AdminManager](file://src/Admin/Managers/AdminManager.php)
- 注册表
  - [PanelRegistry](file://src/Admin/PanelRegistry.php)
  - [NavigationRegistry](file://src/Admin/NavigationRegistry.php)
- 数据对象
  - [NavigationItem::__construct(...):44-54](file://src/Admin/DTOs/NavigationItem.php#L44-L54)
  - 方法: fromArray(data), toArray(), requiresPermission()

使用示例（步骤）
- 注册导航与页面提供者
  1) 调用 registerNavigationProvider()/registerPageProvider()
- 获取聚合数据
  1) 调用 getNavigationItems()/getPages() 聚合结果

```mermaid
classDiagram
class AdminManagerInterface
class AdminManager
class PanelRegistry
class NavigationRegistry
class NavigationItem
AdminManager ..|> AdminManagerInterface
PanelRegistry --> AdminManager : "依赖"
NavigationRegistry --> AdminManager : "依赖"
NavigationItem <-- AdminManager : "返回"
```

图表来源
- [AdminManagerInterface.php:16-49](file://src/Admin/Contracts/AdminManagerInterface.php#L16-L49)
- [AdminManager.php](file://src/Admin/Managers/AdminManager.php)
- [PanelRegistry.php](file://src/Admin/PanelRegistry.php)
- [NavigationRegistry.php](file://src/Admin/NavigationRegistry.php)
- [NavigationItem.php:29-110](file://src/Admin/DTOs/NavigationItem.php#L29-L110)

章节来源
- [AdminManagerInterface.php:16-49](file://src/Admin/Contracts/AdminManagerInterface.php#L16-L49)
- [AdminManager.php](file://src/Admin/Managers/AdminManager.php)
- [PanelRegistry.php](file://src/Admin/PanelRegistry.php)
- [NavigationRegistry.php](file://src/Admin/NavigationRegistry.php)
- [NavigationItem.php:29-110](file://src/Admin/DTOs/NavigationItem.php#L29-L110)

### 支持与通用 API 参考
- 结果对象
  - [OperationResult::success()/failure()/skipped():56-86](file://src/Support/Results/OperationResult.php#L56-L86)
  - [OperationResult::isSuccess()/getStatus()/getMessage()/getData()/getMeta()/toArray():91-148](file://src/Support/Results/OperationResult.php#L91-L148)
- 契约接口
  - [ResultInterface](file://src/Support/Contracts/ResultInterface.php)
  - [ContextInterface](file://src/Support/Contracts/ContextInterface.php)
  - [ManagerInterface](file://src/Support/Contracts/ManagerInterface.php)
  - [LifecycleInterface](file://src/Support/Contracts/LifecycleInterface.php)
  - [HasIdentifierInterface](file://src/Support/Contracts/HasIdentifierInterface.php)
  - [HasStatusInterface](file://src/Support/Contracts/HasStatusInterface.php)
- 管理器
  - [SupportManager](file://src/Support/SupportManager.php)
  - [FilesystemManager](file://src/Filesystem/Managers/FilesystemManager.php)
- 枚举
  - [FileVisibility](file://src/Filesystem/Enums/FileVisibility.php)
  - [SettingScopeType](file://src/Setting/Enums/SettingScopeType.php)
  - [AuditActionType](file://src/Audit/Enums/AuditActionType.php)
  - [PermissionEffect](file://src/Permission/Enums/PermissionEffect.php)
  - [ModuleStatus](file://src/Support/Enums/ModuleStatus.php)
- 上下文
  - [AppContext](file://src/Support/Contexts/AppContext.php)
- 关注点
  - [HasName](file://src/Support/Concerns/HasName.php)

使用示例（步骤）
- 统一返回结果
  1) 使用 OperationResult::success()/failure()/skipped() 构造结果
- 依赖注入
  1) 通过契约接口进行依赖注入，便于替换实现

章节来源
- [OperationResult.php:30-149](file://src/Support/Results/OperationResult.php#L30-L149)
- [SupportManager.php](file://src/Support/SupportManager.php)
- [FilesystemManager.php](file://src/Filesystem/Managers/FilesystemManager.php)
- [FileVisibility.php](file://src/Filesystem/Enums/FileVisibility.php)
- [SettingScopeType.php](file://src/Setting/Enums/SettingScopeType.php)
- [AuditActionType.php](file://src/Audit/Enums/AuditActionType.php)
- [PermissionEffect.php](file://src/Permission/Enums/PermissionEffect.php)
- [ModuleStatus.php](file://src/Support/Enums/ModuleStatus.php)
- [AppContext.php](file://src/Support/Contexts/AppContext.php)
- [HasName.php](file://src/Support/Concerns/HasName.php)

## 诊断命令 API

DBCore 提供了统一的诊断命令接口，帮助宿主快速诊断 DBCore 接入状态。该命令通过 Artisan CLI 提供，支持 CLI 和程序化两种诊断方式。

### 命令概览
- 命令类：`DBCore\Commands\CheckCommand`
- 命令签名：`dbcore:check`
- 命令描述：诊断 DBCore 接入状态，检查配置、绑定、数据表等关键项
- 执行方式：
  - CLI：`php artisan dbcore:check`
  - 程序化：通过 `app(CheckCommand::class)->handle()` 调用

### 诊断检查流程
命令按照以下顺序执行全面的诊断检查：

1. **配置检查** - 验证配置文件可读性和全局开关状态
2. **模块开关状态** - 显示已启用的模块数量和禁用模块列表
3. **核心绑定检查** - 验证所有核心契约接口的 IoC 绑定状态
4. **数据表检查** - 检查 DBCore 核心数据表的存在性
5. **模块基础状态** - 验证各模块管理器的可用性
6. **插件扫描检查** - 执行插件扫描并报告扫描错误

### 插件扫描错误 API
插件扫描错误提供了三种不同的输出格式，支持 CLI 和程序化两种使用方式：

#### scanErrors() - 原始错误数组
- 方法签名：`scanErrors(): array<string, list<string>>`
- 返回：原始错误数据结构，键为插件目录路径，值为对应的错误信息数组
- 使用场景：程序化处理，需要精确控制错误展示格式
- 示例：`$errors = app(PluginManager::class)->scanErrors();`

#### formatScanErrors() - 格式化错误输出
- 方法签名：`formatScanErrors(): array<string>`
- 返回：格式化后的可读文本行数组，包含插件名称、错误类型和详细信息
- 特点：使用颜色编码和图标标识，适合 CLI 输出
- 输出示例：
  ```
  [
    "插件: plugin-a (plugins/plugin-a)",
    "  ✗ [文件缺失] plugin.json 文件不存在",
    "插件: plugin-b (plugins/plugin-b)", 
    "  ✗ [JSON 解析] JSON 解析失败: Syntax error"
  ]
  ```

#### scanErrorsSummary() - 简洁摘要
- 方法签名：`scanErrorsSummary(): string`
- 返回：一行式摘要信息，适用于日志记录或简单提示
- 示例：`"插件扫描发现 2 个错误: plugin-a, plugin-b"`
- 使用场景：监控系统集成或自动化脚本

### 错误分类机制
插件扫描错误支持智能分类，根据错误内容自动识别错误类型：

| 错误类型 | 识别关键词 | 说明 |
|---------|-----------|------|
| 文件缺失 | `not exist`, `不存在` | 缺少必需的文件，如 `plugin.json` |
| JSON 解析 | `json`, `parse`, `syntax` | JSON 格式错误或语法问题 |
| 必填字段 | `required`, `必填` | 缺少必需字段，如 `alias`, `name` |
| 格式错误 | `invalid`, `无效` | 字段值类型或格式不符合要求 |
| 权限问题 | `permission`, `权限` | 文件或目录权限不足 |

### CLI 输出格式
诊断命令提供友好的 CLI 输出格式，使用图标和颜色标识不同状态：

- ✓ 通过：绿色勾号，表示检查通过
- ⚠ 警告：黄色感叹号，表示存在潜在问题  
- ✗ 失败：红色叉号，表示严重问题

输出示例：
```
【配置检查】
  ✓ 配置文件可读取
  ✓ 全局开关已启用

【模块开关状态】
  ✓ 已启用 9 个模块

【核心绑定检查】
  ✓ 基础支持管理器
  ✓ 配置管理器
  ...

【数据表检查】
  ✓ core_settings
  ✓ core_plugins
  ✓ core_audit_logs

【插件扫描检查】
  ✓ 扫描完成，发现 2 个插件
  ⚠ 存在 2 个扫描错误

    插件: plugin-a (plugins/plugin-a)
      ✗ [文件缺失] plugin.json 文件不存在
    插件: plugin-b (plugins/plugin-b)
      ✗ [JSON 解析] JSON 解析失败: Syntax error
```

### 使用示例

#### CLI 方式
```bash
# 基本诊断
php artisan dbcore:check

# 获取详细输出（如果实现支持）
php artisan dbcore:check --verbose
```

#### 程序化方式
```php
// 1. CLI 方式
use DBCore\Commands\CheckCommand;
$result = app(CheckCommand::class)->handle();

// 2. 获取插件扫描错误
use DBCore\Plugin\PluginManager;
$manager = app(PluginManager::class);

// 执行扫描
$manager->scan();

// 获取原始错误数组
$errors = $manager->scanErrors();

// 获取格式化可读输出
$formatted = $manager->formatScanErrors();
foreach ($formatted as $line) {
    echo $line . PHP_EOL;
}

// 获取一行式摘要
$summary = $manager->scanErrorsSummary();
```

### 最佳实践
- **定期运行**：建议在部署后和日常维护时定期运行诊断命令
- **监控集成**：将诊断命令集成到 CI/CD 流程中，确保部署质量
- **错误处理**：对于插件扫描错误，建议及时修复或移除有问题的插件
- **配置验证**：确保配置文件正确发布和缓存，避免诊断结果不准确

```mermaid
sequenceDiagram
participant User as "用户/CI系统"
participant CLI as "Artisan CLI"
participant Cmd as "CheckCommand"
participant PM as "PluginManager"
participant DB as "数据库"
User->>CLI : "php artisan dbcore : check"
CLI->>Cmd : "handle()"
Cmd->>Cmd : "checkConfiguration()"
Cmd->>Cmd : "checkModuleStatus()"
Cmd->>Cmd : "checkCoreBindings()"
Cmd->>Cmd : "checkDatabaseTables()"
Cmd->>Cmd : "checkModulesAvailability()"
Cmd->>PM : "scan()"
Cmd->>PM : "scanErrors()"
Cmd->>PM : "formatScanErrors()"
Cmd->>PM : "scanErrorsSummary()"
Cmd->>DB : "Schema : : hasTable()"
Cmd->>Cmd : "outputSummary()"
Cmd-->>CLI : "返回状态码"
CLI-->>User : "诊断结果"
```

图表来源
- [CheckCommand.php:56-87](file://src/Commands/CheckCommand.php#L56-L87)
- [PluginManager.php:224-293](file://src/Plugin/PluginManager.php#L224-L293)

**章节来源**
- [CheckCommand.php:34-402](file://src/Commands/CheckCommand.php#L34-L402)
- [PluginManager.php:224-293](file://src/Plugin/PluginManager.php#L224-L293)

## 依赖分析
- 服务提供者绑定关系
  - DBCoreServiceProvider 在 register() 阶段完成配置合并与核心绑定，boot() 阶段完成引导与模块协调
  - 核心绑定涵盖 Setting、Plugin、Filesystem、Auth、Permission、Admin、Audit、Notification 等模块的契约与实现
  - **新增**：诊断命令通过 `bootCommands()` 方法在 CLI 环境下注册
- 模块间耦合
  - 通过契约接口解耦，模块间仅依赖接口，不直接依赖具体实现
  - 管理器之间通过依赖注入获取所需能力，避免循环依赖
  - **新增**：诊断命令依赖多个模块的管理器和接口进行综合检查
- 外部依赖
  - 基于 Laravel 12.x 的 Illuminate 组件生态
  - 可选依赖 filament/filament（启用 Admin 模块时）
  - **新增**：依赖 Illuminate\Support\Facades\Schema 进行数据库表检查

```mermaid
graph LR
SP["DBCoreServiceProvider"] --> CFG["config/dbcore.php"]
SP --> SET["SettingManager"]
SP --> PLG["PluginManager"]
SP --> FS["FilesystemManager"]
SP --> AUTH["AuthManager"]
SP --> PERM["PermissionManager"]
SP --> AUD["AuditManager"]
SP --> NOTI["NotificationManager"]
SP --> ADM["AdminManager"]
SP --> CMD["CheckCommand"]
CMD --> SCHEMA["Schema Facade"]
CMD --> PM["PluginManager"]
```

图表来源
- [DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [composer.json:30-52](file://composer.json#L30-L52)
- [CheckCommand.php:7-17](file://src/Commands/CheckCommand.php#L7-L17)

章节来源
- [DBCoreServiceProvider.php:79-108](file://src/DBCoreServiceProvider.php#L79-L108)
- [composer.json:30-52](file://composer.json#L30-L52)

## 性能考虑
- IoC 绑定与延迟解析
  - 通过单例绑定减少对象创建开销；延迟绑定（如 AuditLoggerInterface）在首次解析时读取配置，避免启动阶段的阻塞
- 日志与审计
  - 审计上下文与记录对象采用值对象设计，避免共享状态带来的锁竞争
- 文件系统
  - 路径生成、定位与 URL 解析通过基础设施接口抽象，便于替换高性能实现
- 权限判断
  - 权限解析器与驱动分离，Spatie 驱动在不可用时回退至 Gate，避免启动阶段异常
- **新增**：诊断命令优化
  - 仅在 CLI 环境下注册，避免对 HTTP 请求产生不必要的开销
  - 使用延迟绑定策略，按需解析各模块管理器
  - 错误信息截断机制，避免过长错误信息影响输出性能

## 故障排查指南
- 常见异常类型与来源
  - 认证相关：[AuthException](file://src/Auth/Exceptions/AuthException.php), [AuthenticationException](file://src/Auth/Exceptions/AuthenticationException.php), [UnauthenticatedException](file://src/Auth/Exceptions/UnauthenticatedException.php)
  - 权限相关：[PermissionException](file://src/Permission/Exceptions/PermissionException.php), [AuthorizationException](file://src/Permission/Exceptions/AuthorizationException.php), [PermissionNotFoundException](file://src/Permission/Exceptions/PermissionNotFoundException.php)
  - 文件系统相关：[FileNotFoundException](file://src/Filesystem/Exceptions/FileNotFoundException.php), [FilesystemException](file://src/Filesystem/Exceptions/FilesystemException.php), [InvalidFilesystemDiskException](file://src/Filesystem/Exceptions/InvalidFilesystemDiskException.php)
  - 设置相关：[SettingException](file://src/Setting/Exceptions/SettingException.php), [SettingDefinitionException](file://src/Setting/Exceptions/SettingDefinitionException.php), [SettingNotFoundException](file://src/Setting/Exceptions/SettingNotFoundException.php), [SettingScopeException](file://src/Setting/Exceptions/SettingScopeException.php)
  - 审计相关：[AuditException](file://src/Audit/Exceptions/AuditException.php), [AuditWriteException](file://src/Audit/Exceptions/AuditWriteException.php)
  - 通知相关：[NotificationException](file://src/Notification/Exceptions/NotificationException.php), [NotificationSendException](file://src/Notification/Exceptions/NotificationSendException.php)
  - 插件相关：[PluginException](file://src/Plugin/Exceptions/PluginException.php), [InvalidPluginException](file://src/Plugin/Exceptions/InvalidPluginException.php), [PluginAlreadyExistsException](file://src/Plugin/Exceptions/PluginAlreadyExistsException.php), [PluginDependencyException](file://src/Plugin/Exceptions/PluginDependencyException.php), [PluginLifecycleException](file://src/Plugin/Exceptions/PluginLifecycleException.php), [PluginNotFoundException](file://src/Plugin/Exceptions/PluginNotFoundException.php)
  - 后台相关：[AdminException](file://src/Admin/Exceptions/AdminException.php), [AdminInitializationException](file://src/Admin/Exceptions/AdminInitializationException.php)
  - 支持与通用：[DBCoreException](file://src/Support/Exceptions/DBCoreException.php), [InvalidConfigurationException](file://src/Support/Exceptions/InvalidConfigurationException.php), [RuntimeOperationException](file://src/Support/Exceptions/RuntimeOperationException.php)
  - **新增**：诊断命令相关
    - 命令注册失败：检查 `bootCommands()` 方法是否在 CLI 环境下调用
    - 插件扫描错误：使用 `scanErrors()`, `formatScanErrors()`, `scanErrorsSummary()` 方法获取详细信息
    - 配置文件问题：确保已发布配置文件并正确缓存

- 排查建议
  - 检查配置文件 dbcore.php 的模块开关与驱动选择
  - 确认各模块的契约绑定是否正确，避免容器解析失败
  - 审计与通知的渠道实现需在引导阶段完成注册
  - 插件生命周期异常需关注依赖与版本兼容性
  - **新增**：使用诊断命令快速定位问题
    - 运行 `php artisan dbcore:check` 获取全面诊断报告
    - 检查插件扫描错误：`app(PluginManager::class)->formatScanErrors()`
    - 验证配置文件发布：`php artisan vendor:publish --tag=dbcore-config`

**章节来源**
- [AuthException.php](file://src/Auth/Exceptions/AuthException.php)
- [PermissionException.php](file://src/Permission/Exceptions/PermissionException.php)
- [FilesystemException.php](file://src/Filesystem/Exceptions/FilesystemException.php)
- [SettingException.php](file://src/Setting/Exceptions/SettingException.php)
- [AuditException.php](file://src/Audit/Exceptions/AuditException.php)
- [NotificationException.php](file://src/Notification/Exceptions/NotificationException.php)
- [PluginException.php](file://src/Plugin/Exceptions/PluginException.php)
- [AdminException.php](file://src/Admin/Exceptions/AdminException.php)
- [DBCoreException.php](file://src/Support/Exceptions/DBCoreException.php)
- [CheckCommand.php:312-316](file://src/Commands/CheckCommand.php#L312-L316)

## 结论
DBCore 通过清晰的契约接口与模块化设计，提供了可替换、可扩展且易于集成的基础设施能力。新增的诊断命令 API 进一步增强了系统的可观测性和易用性，为开发者提供了便捷的故障排查工具。开发者应优先依赖契约接口进行编程，利用统一的结果对象与上下文对象提升一致性与可观测性。在生产环境中，建议结合配置文件与引导流程，确保模块按需启用与正确绑定。同时，定期使用诊断命令检查系统健康状态，及时发现和解决问题。

## 附录
- 配置与引导
  - 配置文件：[dbcore.php](file://config/dbcore.php)
  - 服务提供者：[DBCoreServiceProvider.php:71-404](file://src/DBCoreServiceProvider.php#L71-L404)
  - Composer 集成：[composer.json:23-28](file://composer.json#L23-L28)
  - **新增**：Artisan 命令注册：[DBCoreServiceProvider.php:309-316](file://src/DBCoreServiceProvider.php#L309-L316)
- 路由与视图
  - 路由：[api.php](file://routes/api.php), [web.php](file://routes/web.php)
  - 视图与语言包：[resources/views](file://resources/views), [resources/lang/zh_CN/core.php](file://resources/lang/zh_CN/core.php)
- 数据库迁移与种子
  - 设置表：[2026_03_17_000001_create_core_settings_table.php](file://database/migrations/setting/2026_03_17_000001_create_core_settings_table.php)
  - 插件表：[2026_03_17_000002_create_core_plugins_table.php](file://database/migrations/plugin/2026_03_17_000002_create_core_plugins_table.php)
  - 审计日志表：[2026_03_17_000003_create_core_audit_logs_table.php](file://database/migrations/audit/2026_03_17_000003_create_core_audit_logs_table.php)
  - 种子：[DatabaseSeeder.php](file://database/seeders/DatabaseSeeder.php)
- **新增**：诊断命令文档
  - 命令实现：[CheckCommand.php](file://src/Commands/CheckCommand.php)
  - 插件扫描错误 API：[PluginManager.php:224-293](file://src/Plugin/PluginManager.php#L224-L293)
  - 开发指南：[host-integration-minimum-guide.md](file://docs/development/host-integration-minimum-guide.md)