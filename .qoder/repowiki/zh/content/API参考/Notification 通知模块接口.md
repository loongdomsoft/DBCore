# Notification 通知模块接口

<cite>
**本文档引用的文件**
- [NotificationManagerInterface.php](file://src/Notification/Contracts/NotificationManagerInterface.php)
- [NotificationChannelInterface.php](file://src/Notification/Contracts/NotificationChannelInterface.php)
- [NotificationManager.php](file://src/Notification/Managers/NotificationManager.php)
- [NotificationMessage.php](file://src/Notification/Data/NotificationMessage.php)
- [NotificationStatus.php](file://src/Notification/Enums/NotificationStatus.php)
- [ArrayNotificationChannel.php](file://src/Notification/Channels/ArrayNotificationChannel.php)
- [DatabaseNotificationChannel.php](file://src/Notification/Channels/DatabaseNotificationChannel.php)
- [Notification.php](file://src/Notification/Models/Notification.php)
- [NotificationException.php](file://src/Notification/Exceptions/NotificationException.php)
- [NotificationSendException.php](file://src/Notification/Exceptions/NotificationSendException.php)
- [NotificationManagerRegisterChannelTest.php](file://tests/Feature/Notification/NotificationManagerRegisterChannelTest.php)
- [NotificationManagerSendTest.php](file://tests/Feature/Notification/NotificationManagerSendTest.php)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构概览](#架构概览)
5. [详细组件分析](#详细组件分析)
6. [依赖关系分析](#依赖关系分析)
7. [性能考虑](#性能考虑)
8. [故障排除指南](#故障排除指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介

Notification 通知模块是 DBCore 核心模块之一，提供统一的通知管理系统。该模块实现了通知管理器和通知通道接口，支持多种通知渠道（数据库、数组、自定义），为系统提供灵活的通知发送能力。

该模块的主要目标是：
- 提供统一的通知发送入口
- 支持多种通知渠道的扩展
- 确保通知状态的正确管理
- 为不同模块（Plugin、Setting、Admin 等）提供标准化的通知能力

## 项目结构

Notification 通知模块采用清晰的分层架构，主要包含以下目录结构：

```mermaid
graph TB
subgraph "通知模块结构"
Contracts["Contracts<br/>接口定义"]
Data["Data<br/>数据对象"]
Enums["Enums<br/>枚举类型"]
Exceptions["Exceptions<br/>异常处理"]
Channels["Channels<br/>通知通道"]
Managers["Managers<br/>管理器"]
Models["Models<br/>Eloquent 模型"]
end
Contracts --> Managers
Contracts --> Channels
Data --> Managers
Enums --> Managers
Enums --> Channels
Enums --> Models
Exceptions --> Managers
Exceptions --> Channels
Channels --> Models
```

**图表来源**
- [NotificationManagerInterface.php:1-43](file://src/Notification/Contracts/NotificationManagerInterface.php#L1-L43)
- [NotificationChannelInterface.php:1-32](file://src/Notification/Contracts/NotificationChannelInterface.php#L1-L32)
- [NotificationManager.php:1-81](file://src/Notification/Managers/NotificationManager.php#L1-L81)

**章节来源**
- [NotificationManagerInterface.php:1-43](file://src/Notification/Contracts/NotificationManagerInterface.php#L1-L43)
- [NotificationChannelInterface.php:1-32](file://src/Notification/Contracts/NotificationChannelInterface.php#L1-L32)
- [NotificationManager.php:1-81](file://src/Notification/Managers/NotificationManager.php#L1-L81)

## 核心组件

### 通知管理器接口 (NotificationManagerInterface)

通知管理器接口定义了通知系统的核心功能，是整个通知模块的统一入口点。

**方法签名与参数说明：**

1. **send(NotificationMessage $message)**: 发送通知
   - 参数：NotificationMessage 对象
   - 返回值：OperationResult 对象
   - 功能：根据消息中的 channel 字段路由到对应渠道进行发送

2. **channel(string $name)**: 获取指定名称的渠道实例
   - 参数：渠道名称字符串
   - 返回值：NotificationChannelInterface|null
   - 功能：返回已注册的渠道实例，不存在时返回 null

3. **registerChannel(NotificationChannelInterface $channel)**: 注册通知渠道
   - 参数：NotificationChannelInterface 实例
   - 返回值：void
   - 功能：将渠道实现实例注册到管理器中

**异常处理：**
- 当渠道未注册时返回失败的 OperationResult
- 当渠道发送失败时捕获异常并包装为失败结果
- 通道内部异常统一包装为 NotificationSendException

**章节来源**
- [NotificationManagerInterface.php:16-42](file://src/Notification/Contracts/NotificationManagerInterface.php#L16-L42)

### 通知通道接口 (NotificationChannelInterface)

通知通道接口定义了所有通知渠道的标准行为，确保不同渠道的统一性。

**方法签名与参数说明：**

1. **send(NotificationMessage $message)**: 通过当前渠道发送通知
   - 参数：NotificationMessage 对象
   - 返回值：bool（成功返回 true，失败返回 false）
   - 功能：执行具体的发送逻辑

2. **name()**: 返回渠道名称标识
   - 参数：无
   - 返回值：string
   - 功能：返回与 NotificationManager 中注册键名对应的渠道名称

**设计原则：**
- 调用方只依赖接口，便于测试时替换为 ArrayNotificationChannel
- 各渠道实现类（database、mail、array 等）均需实现本接口

**章节来源**
- [NotificationChannelInterface.php:15-31](file://src/Notification/Contracts/NotificationChannelInterface.php#L15-L31)

### 通知消息数据对象 (NotificationMessage)

通知消息数据对象是平台统一通知出口的轻量消息载体，承载通知编码、渠道、接收者、主题、内容及模板数据。

**属性说明：**
- code: 通知编码，建议格式：module.event，如 core.plugin.enabled
- channel: 目标渠道名称，如 database、mail
- recipients: 接收者列表，格式：[['id' => 1, 'type' => 'user']]
- subject: 通知主题/标题
- content: 通知正文
- data: 模板数据，供渠道渲染使用
- metadata: 附加元数据

**方法签名：**
- getCode(): string - 获取通知编码
- getChannel(): string - 获取目标渠道名称
- getRecipients(): array - 获取接收者列表
- getSubject(): string - 获取通知主题
- getContent(): string - 获取通知正文
- getData(): array - 获取模板数据
- getMetadata(): array - 获取附加元数据
- toArray(): array - 序列化为关联数组

**章节来源**
- [NotificationMessage.php:22-114](file://src/Notification/Data/NotificationMessage.php#L22-L114)

## 架构概览

Notification 通知模块采用接口隔离和依赖注入的设计模式，实现了高度解耦的通知系统。

```mermaid
classDiagram
class NotificationManagerInterface {
<<interface>>
+send(message : NotificationMessage) OperationResult
+channel(name : string) NotificationChannelInterface?
+registerChannel(channel : NotificationChannelInterface) void
}
class NotificationChannelInterface {
<<interface>>
+send(message : NotificationMessage) bool
+name() string
}
class NotificationManager {
-channels : array
+send(message : NotificationMessage) OperationResult
+channel(name : string) NotificationChannelInterface?
+registerChannel(channel : NotificationChannelInterface) void
}
class ArrayNotificationChannel {
-messages : array
+send(message : NotificationMessage) bool
+name() string
+getMessages() array
+clear() void
}
class DatabaseNotificationChannel {
-modelClass : class-string
+__construct(modelClass : class-string)
+send(message : NotificationMessage) bool
+name() string
-writeRecord(message : NotificationMessage, type : string?, id : mixed) void
}
class NotificationMessage {
-code : string
-channel : string
-recipients : array
-subject : string
-content : string
-data : array
-metadata : array
+getCode() string
+getChannel() string
+getRecipients() array
+getSubject() string
+getContent() string
+getData() array
+getMetadata() array
+toArray() array
}
class NotificationStatus {
<<enumeration>>
Pending
Sent
Failed
Read
+label() string
+isTerminal() bool
}
class Notification {
<<Model>>
+table : string
+fillable : array
+casts : array
+isRead() bool
}
NotificationManagerInterface <|.. NotificationManager
NotificationChannelInterface <|.. ArrayNotificationChannel
NotificationChannelInterface <|.. DatabaseNotificationChannel
NotificationManager --> NotificationChannelInterface : "uses"
ArrayNotificationChannel --> NotificationMessage : "sends"
DatabaseNotificationChannel --> NotificationMessage : "sends"
DatabaseNotificationChannel --> Notification : "creates"
NotificationMessage --> NotificationStatus : "uses"
```

**图表来源**
- [NotificationManagerInterface.php:16-42](file://src/Notification/Contracts/NotificationManagerInterface.php#L16-L42)
- [NotificationChannelInterface.php:15-31](file://src/Notification/Contracts/NotificationChannelInterface.php#L15-L31)
- [NotificationManager.php:18-80](file://src/Notification/Managers/NotificationManager.php#L18-L80)
- [ArrayNotificationChannel.php:16-60](file://src/Notification/Channels/ArrayNotificationChannel.php#L16-L60)
- [DatabaseNotificationChannel.php:29-113](file://src/Notification/Channels/DatabaseNotificationChannel.php#L29-L113)
- [NotificationMessage.php:22-114](file://src/Notification/Data/NotificationMessage.php#L22-L114)
- [NotificationStatus.php:24-64](file://src/Notification/Enums/NotificationStatus.php#L24-L64)
- [Notification.php:34-84](file://src/Notification/Models/Notification.php#L34-L84)

## 详细组件分析

### 通知管理器 (NotificationManager)

NotificationManager 是通知系统的中央协调器，负责管理渠道注册、路由消息发送和统一结果处理。

**核心功能：**

1. **渠道管理**：维护渠道注册表，支持动态注册和查询
2. **消息路由**：根据消息的 channel 字段将消息路由到对应渠道
3. **结果统一**：将不同渠道的发送结果统一包装为 OperationResult
4. **异常处理**：捕获并处理渠道发送过程中的各种异常

**发送流程：**

```mermaid
sequenceDiagram
participant Client as "调用方"
participant Manager as "NotificationManager"
participant Channel as "NotificationChannelInterface"
participant Result as "OperationResult"
Client->>Manager : send(NotificationMessage)
Manager->>Manager : 获取消息渠道名称
Manager->>Manager : 查找对应渠道实例
alt 渠道存在
Manager->>Channel : send(message)
alt 发送成功
Channel-->>Manager : true
Manager->>Result : 创建成功结果
Manager-->>Client : OperationResult
else 发送失败
Channel-->>Manager : false
Manager->>Result : 创建失败结果
Manager-->>Client : OperationResult
end
else 渠道不存在
Manager->>Result : 创建失败结果未注册
Manager-->>Client : OperationResult
end
```

**图表来源**
- [NotificationManager.php:30-63](file://src/Notification/Managers/NotificationManager.php#L30-L63)

**实现细节：**
- 使用数组 `$channels` 存储已注册的渠道实例
- 渠道名称与实例的映射关系通过 `$channel->name()` 方法获取
- 发送结果统一使用 OperationResult 类进行封装

**章节来源**
- [NotificationManager.php:18-80](file://src/Notification/Managers/NotificationManager.php#L18-L80)

### 数组通知通道 (ArrayNotificationChannel)

ArrayNotificationChannel 是专门为测试和调试设计的通知通道，将通知消息存储在内存数组中而不进行实际发送。

**核心特性：**
- 不进行任何实际的外部通信
- 将发送的消息存储在 `$messages` 数组中
- 提供测试友好的 API（getMessages、clear）

**使用场景：**
- 单元测试和集成测试
- 开发环境调试
- 验证通知发送流程但不需要真实发送

**方法签名：**
- send(NotificationMessage $message): bool - 存储消息并返回 true
- name(): string - 返回 'array'
- getMessages(): array - 获取已发送消息列表
- clear(): void - 清空消息列表

**章节来源**
- [ArrayNotificationChannel.php:16-60](file://src/Notification/Channels/ArrayNotificationChannel.php#L16-L60)

### 数据库通知通道 (DatabaseNotificationChannel)

DatabaseNotificationChannel 实现了将通知消息持久化到数据库的功能，适用于站内通知场景。

**核心功能：**
- 将通知消息按接收者列表持久化写入 core_notifications 表
- 每个接收者对应一条独立的数据库记录
- 自动设置通知状态为 Sent

**发送逻辑：**

```mermaid
flowchart TD
Start([开始发送]) --> GetRecipients["获取接收者列表"]
GetRecipients --> CheckEmpty{"接收者列表为空?"}
CheckEmpty --> |是| WriteBroadcast["写入广播通知记录"]
CheckEmpty --> |否| LoopRecipients["遍历每个接收者"]
WriteBroadcast --> Success["返回成功"]
LoopRecipients --> ExtractFields["提取 type 和 id 字段"]
ExtractFields --> WriteRecord["写入单条通知记录"]
WriteRecord --> NextRecipient{"还有下一个接收者?"}
NextRecipient --> |是| LoopRecipients
NextRecipient --> |否| Success
Success --> End([结束])
```

**图表来源**
- [DatabaseNotificationChannel.php:69-90](file://src/Notification/Channels/DatabaseNotificationChannel.php#L69-L90)

**数据库写入字段：**
- notifiable_type: 接收者类型（多态）
- notifiable_id: 接收者主键（多态）
- type: 通知类型标识（来自消息 code）
- channel: 发送频道名称
- title: 通知标题
- content: 通知正文
- data: 附加负载（JSON 格式）
- status: 通知状态（默认 Sent）
- read_at: 已读时间戳（初始为 null）

**异常处理：**
- 捕获所有底层异常并包装为 NotificationSendException
- 由 NotificationManager 决策处理策略

**章节来源**
- [DatabaseNotificationChannel.php:29-113](file://src/Notification/Channels/DatabaseNotificationChannel.php#L29-L113)

### 通知状态枚举 (NotificationStatus)

NotificationStatus 枚举定义了通知记录在其生命周期中的状态节点和状态流转规则。

**状态定义：**
- Pending (待发送)：已创建，尚未投递到频道
- Sent (已发送)：频道已接收，等待接收者查看
- Failed (发送失败)：频道投递过程中出现异常
- Read (已读)：接收者已查看该通知

**状态流转图：**

```mermaid
stateDiagram-v2
[*] --> Pending
Pending --> Sent : "发送成功"
Pending --> Failed : "发送失败"
Sent --> Read : "接收者查看"
Failed --> [*]
Read --> [*]
```

**图表来源**
- [NotificationStatus.php:24-64](file://src/Notification/Enums/NotificationStatus.php#L24-L64)

**辅助方法：**
- label(): string - 返回状态的中文标签
- isTerminal(): bool - 判断是否为终态（Sent 或 Read）

**章节来源**
- [NotificationStatus.php:24-64](file://src/Notification/Enums/NotificationStatus.php#L24-L64)

### 通知模型 (Notification)

Notification 模型是数据库表 core_notifications 的 Eloquent 映射，代表系统中一条已持久化的通知记录。

**表结构字段：**
- notifiable_type: 接收者对象类型（多态）
- notifiable_id: 接收者对象 ID（多态）
- type: 通知类型标识（module.event 格式）
- channel: 发送频道名称
- title: 通知标题
- content: 通知正文
- data: 附加负载（JSON）
- status: 通知状态（NotificationStatus 枚举）
- read_at: 已读时间戳
- created_at: 记录创建时间
- updated_at: 记录最后更新时间

**模型特性：**
- 使用 core_notifications 作为表名
- data 字段自动转换为数组
- status 字段自动转换为 NotificationStatus 枚举实例
- read_at 字段自动转换为 Carbon 日期对象

**辅助方法：**
- isRead(): bool - 判断当前通知是否已读

**章节来源**
- [Notification.php:34-84](file://src/Notification/Models/Notification.php#L34-L84)

## 依赖关系分析

Notification 通知模块的依赖关系体现了清晰的分层架构和接口隔离原则。

```mermaid
graph TB
subgraph "外部依赖"
Laravel["Laravel Framework"]
Eloquent["Eloquent ORM"]
PHP["PHP Runtime"]
end
subgraph "通知模块内部"
Contracts["Contracts<br/>接口层"]
Data["Data<br/>数据层"]
Enums["Enums<br/>枚举层"]
Exceptions["Exceptions<br/>异常层"]
Channels["Channels<br/>通道层"]
Managers["Managers<br/>管理器层"]
Models["Models<br/>模型层"]
end
subgraph "支持组件"
Support["Support<br/>通用支持"]
Results["Results<br/>结果封装"]
end
Laravel --> Contracts
Eloquent --> Models
PHP --> Contracts
Contracts --> Managers
Contracts --> Channels
Data --> Managers
Enums --> Managers
Enums --> Channels
Enums --> Models
Exceptions --> Managers
Exceptions --> Channels
Channels --> Models
Managers --> Support
Managers --> Results
```

**图表来源**
- [NotificationManager.php:7-10](file://src/Notification/Managers/NotificationManager.php#L7-L10)
- [DatabaseNotificationChannel.php:7-12](file://src/Notification/Channels/DatabaseNotificationChannel.php#L7-L12)
- [Notification.php:7-8](file://src/Notification/Models/Notification.php#L7-L8)

**依赖特点：**
- 低耦合：通过接口定义实现松耦合
- 可测试性：支持依赖注入和接口模拟
- 可扩展性：新的通知渠道只需实现 NotificationChannelInterface

**章节来源**
- [NotificationManager.php:7-10](file://src/Notification/Managers/NotificationManager.php#L7-L10)
- [DatabaseNotificationChannel.php:7-12](file://src/Notification/Channels/DatabaseNotificationChannel.php#L7-L12)
- [Notification.php:7-8](file://src/Notification/Models/Notification.php#L7-L8)

## 性能考虑

### 发送性能优化

1. **异步处理**：当前实现为同步阻塞，建议在高并发场景下考虑异步队列处理
2. **批量写入**：数据库通道可考虑批量插入优化
3. **缓存机制**：对于频繁重复的通知内容可考虑缓存

### 内存使用

- ArrayNotificationChannel 会累积所有发送的消息，生产环境中应定期清理
- 数据库通道按接收者逐条写入，内存占用相对稳定

### 错误处理性能

- 异常捕获和包装会产生额外开销
- 建议在高频调用场景下进行适当的错误日志控制

## 故障排除指南

### 常见问题及解决方案

**问题1：通知渠道未注册**
- 症状：send() 返回失败结果，消息包含"未注册"提示
- 解决方案：确保在应用启动时注册所需的渠道实例

**问题2：数据库写入失败**
- 症状：抛出 NotificationSendException 异常
- 解决方案：检查数据库连接、表结构和权限设置

**问题3：通知状态异常**
- 症状：通知状态不符合预期
- 解决方案：确认状态流转逻辑和数据库状态字段

**问题4：接收者处理错误**
- 症状：部分接收者未收到通知
- 解决方案：检查 recipients 数组格式和字段完整性

### 调试技巧

1. **启用详细日志**：在开发环境中启用详细的异常信息
2. **使用 Array 通道**：在测试环境中使用 ArrayNotificationChannel 进行验证
3. **检查消息格式**：确保 NotificationMessage 的字段完整性和正确性

**章节来源**
- [NotificationManager.php:36-62](file://src/Notification/Managers/NotificationManager.php#L36-L62)
- [NotificationSendException.php:26-57](file://src/Notification/Exceptions/NotificationSendException.php#L26-L57)

## 结论

Notification 通知模块提供了完整而灵活的通知系统解决方案。通过接口隔离、依赖注入和清晰的分层架构，该模块实现了：

1. **统一的接口设计**：通过 NotificationManagerInterface 提供一致的使用体验
2. **高度的可扩展性**：支持自定义通知渠道的动态注册
3. **完善的异常处理**：提供层次化的异常处理机制
4. **良好的测试支持**：通过接口和模拟对象支持全面的测试

该模块为 DBCore 生态系统中的各个模块提供了标准化的通知能力，是构建企业级应用通知系统的重要基础设施。

## 附录

### API 使用示例

**基本通知发送：**
```php
// 创建通知消息
$message = new NotificationMessage(
    'core.user.registered',
    'database',
    [
        ['type' => 'user', 'id' => 1],
        ['type' => 'user', 'id' => 2]
    ],
    '用户注册成功',
    '欢迎新用户加入我们！',
    ['user_id' => 1, 'username' => 'john']
);

// 发送通知
$result = $notificationManager->send($message);
```

**自定义渠道注册：**
```php
// 创建自定义渠道
$customChannel = new class implements NotificationChannelInterface {
    public function send(NotificationMessage $message): bool {
        // 自定义发送逻辑
        return true;
    }
    
    public function name(): string {
        return 'custom';
    }
};

// 注册渠道
$notificationManager->registerChannel($customChannel);
```

**测试场景：**
```php
// 使用 Array 通道进行测试
$arrayChannel = new ArrayNotificationChannel();
$notificationManager->registerChannel($arrayChannel);

// 发送测试通知
$message = new NotificationMessage('test.code', 'array');
$notificationManager->send($message);

// 验证发送结果
$messages = $arrayChannel->getMessages();
```

### 最佳实践

1. **渠道命名规范**：使用有意义的渠道名称，避免冲突
2. **消息编码规范**：遵循 module.event 格式的编码约定
3. **异常处理策略**：在关键业务流程中适当处理通知发送失败
4. **性能监控**：对通知发送进行性能监控和优化
5. **测试覆盖**：为自定义渠道编写充分的单元测试