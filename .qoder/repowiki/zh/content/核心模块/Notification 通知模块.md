# Notification 通知模块

<cite>
**本文引用的文件**   
- [NotificationManager.php](file://src/Notification/Managers/NotificationManager.php)
- [NotificationChannelInterface.php](file://src/Notification/Contracts/NotificationChannelInterface.php)
- [NotificationManagerInterface.php](file://src/Notification/Contracts/NotificationManagerInterface.php)
- [DatabaseNotificationChannel.php](file://src/Notification/Channels/DatabaseNotificationChannel.php)
- [ArrayNotificationChannel.php](file://src/Notification/Channels/ArrayNotificationChannel.php)
- [NotificationMessage.php](file://src/Notification/Data/NotificationMessage.php)
- [NotificationStatus.php](file://src/Notification/Enums/NotificationStatus.php)
- [Notification.php](file://src/Notification/Models/Notification.php)
- [NotificationSendException.php](file://src/Notification/Exceptions/NotificationSendException.php)
- [DBCore-Developer-Guide-12-Notification-Module.md](file://docs=DBCore-Developer-Guide-12-Notification-Module.md)
- [NotificationManagerSendTest.php](file://tests/Feature/Notification/NotificationManagerSendTest.php)
- [NotificationMessageTest.php](file://tests/Unit/Notification/Data/NotificationMessageTest.php)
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
本文件为 DBCore 通知模块的权威技术文档，聚焦 NotificationManager 多渠道通知系统、消息封装与发送管理，详解数据库通知通道与数组通知通道的实现机制，阐释通知消息数据结构与通知状态枚举的设计理念，并提供邮件通知、站内信、推送通知的完整 API 使用指南与最佳实践。读者可据此快速理解并正确集成通知能力，实现解耦、可观测、可扩展的通知体系。

## 项目结构
通知模块采用“契约 + 管理器 + 渠道 + 数据对象 + 枚举 + 模型 + 异常”的分层设计，遵循依赖倒置原则，调用方仅依赖契约接口，便于替换与测试。

```mermaid
graph TB
subgraph "通知模块"
NM["NotificationManager<br/>管理器"]
NMI["NotificationManagerInterface<br/>管理器契约"]
NC["NotificationChannelInterface<br/>渠道契约"]
DNC["DatabaseNotificationChannel<br/>数据库通道"]
ANC["ArrayNotificationChannel<br/>数组通道"]
NM --> NMI
NM --> NC
NM --> DNC
NM --> ANC
DNC --> NC
ANC --> NC
end
subgraph "数据与模型"
MSG["NotificationMessage<br/>消息数据对象"]
STAT["NotificationStatus<br/>状态枚举"]
M["Notification<br/>Eloquent 模型"]
end
NM --> MSG
DNC --> MSG
DNC --> M
MSG --> STAT
```

图表来源
- [NotificationManager.php:18-80](file://src/Notification/Managers/NotificationManager.php#L18-L80)
- [NotificationChannelInterface.php:15-31](file://src/Notification/Contracts/NotificationChannelInterface.php#L15-L31)
- [NotificationManagerInterface.php:16-42](file://src/Notification/Contracts/NotificationManagerInterface.php#L16-L42)
- [DatabaseNotificationChannel.php:29-90](file://src/Notification/Channels/DatabaseNotificationChannel.php#L29-L90)
- [ArrayNotificationChannel.php:16-60](file://src/Notification/Channels/ArrayNotificationChannel.php#L16-L60)
- [NotificationMessage.php:22-113](file://src/Notification/Data/NotificationMessage.php#L22-L113)
- [NotificationStatus.php:24-64](file://src/Notification/Enums/NotificationStatus.php#L24-L64)
- [Notification.php:34-84](file://src/Notification/Models/Notification.php#L34-L84)

章节来源
- [NotificationManager.php:18-80](file://src/Notification/Managers/NotificationManager.php#L18-L80)
- [NotificationChannelInterface.php:15-31](file://src/Notification/Contracts/NotificationChannelInterface.php#L15-L31)
- [NotificationManagerInterface.php:16-42](file://src/Notification/Contracts/NotificationManagerInterface.php#L16-L42)
- [DatabaseNotificationChannel.php:29-90](file://src/Notification/Channels/DatabaseNotificationChannel.php#L29-L90)
- [ArrayNotificationChannel.php:16-60](file://src/Notification/Channels/ArrayNotificationChannel.php#L16-L60)
- [NotificationMessage.php:22-113](file://src/Notification/Data/NotificationMessage.php#L22-L113)
- [NotificationStatus.php:24-64](file://src/Notification/Enums/NotificationStatus.php#L24-L64)
- [Notification.php:34-84](file://src/Notification/Models/Notification.php#L34-L84)

## 核心组件
- NotificationManager：统一通知入口，负责渠道注册、消息路由与发送结果封装，返回标准化 OperationResult。
- NotificationChannelInterface：通知渠道契约，约束 send 与 name 方法，确保多渠道一致性。
- DatabaseNotificationChannel：数据库通知通道，将消息持久化写入 core_notifications 表，支持逐人通知与广播。
- ArrayNotificationChannel：数组通知通道，用于测试与调试，不进行实际投递。
- NotificationMessage：通知消息数据对象，承载 code、channel、recipients、subject、content、data、metadata。
- NotificationStatus：通知状态枚举，描述 pending/sent/failed/read 四种状态节点。
- Notification：站内通知 Eloquent 模型，映射 core_notifications 表，提供 read_at 等便捷判定。
- NotificationSendException：通知发送失败异常，由通道实现抛出，交由管理器决策处理。

章节来源
- [NotificationManager.php:18-80](file://src/Notification/Managers/NotificationManager.php#L18-L80)
- [NotificationChannelInterface.php:15-31](file://src/Notification/Contracts/NotificationChannelInterface.php#L15-L31)
- [DatabaseNotificationChannel.php:29-90](file://src/Notification/Channels/DatabaseNotificationChannel.php#L29-L90)
- [ArrayNotificationChannel.php:16-60](file://src/Notification/Channels/ArrayNotificationChannel.php#L16-L60)
- [NotificationMessage.php:22-113](file://src/Notification/Data/NotificationMessage.php#L22-L113)
- [NotificationStatus.php:24-64](file://src/Notification/Enums/NotificationStatus.php#L24-L64)
- [Notification.php:34-84](file://src/Notification/Models/Notification.php#L34-L84)
- [NotificationSendException.php:26-57](file://src/Notification/Exceptions/NotificationSendException.php#L26-L57)

## 架构总览
通知系统遵循“调用方只依赖契约”的设计，通过 NotificationManager 将业务侧构造的 NotificationMessage 按 channel 路由到具体 Channel 实现，最终完成发送与持久化。

```mermaid
sequenceDiagram
participant Caller as "调用方"
participant NM as "NotificationManager"
participant CH as "具体渠道实现"
participant DB as "数据库/存储"
Caller->>NM : 构造 NotificationMessage 并调用 send()
NM->>NM : 根据 message.channel 查找已注册渠道
alt 未注册渠道
NM-->>Caller : 返回失败的 OperationResult
else 渠道存在
NM->>CH : send(message)
alt 渠道内部异常
CH-->>NM : 抛出 NotificationSendException
NM-->>Caller : 返回失败的 OperationResult含异常上下文
else 发送成功
CH->>DB : 持久化/投递
CH-->>NM : 返回 true
NM-->>Caller : 返回成功的 OperationResult
end
end
```

图表来源
- [NotificationManager.php:30-63](file://src/Notification/Managers/NotificationManager.php#L30-L63)
- [NotificationChannelInterface.php:23-30](file://src/Notification/Contracts/NotificationChannelInterface.php#L23-L30)
- [NotificationSendException.php:26-57](file://src/Notification/Exceptions/NotificationSendException.php#L26-L57)

## 详细组件分析

### NotificationManager 管理器
- 职责：注册渠道、按 channel 路由、调用渠道 send、捕获异常并封装为 OperationResult。
- 关键点：
  - 通过 message->getChannel() 获取目标渠道名，若未注册则返回失败。
  - 成功路径返回成功 OperationResult，失败路径返回失败 OperationResult，异常路径携带异常类名与原始信息。
  - 提供 channel(name) 与 registerChannel(channel) 以查询与注册渠道。

```mermaid
flowchart TD
Start(["进入 send"]) --> GetChan["读取 message.channel"]
GetChan --> Lookup{"是否存在已注册渠道？"}
Lookup --> |否| FailNotRegistered["返回失败 OperationResult未注册"]
Lookup --> |是| TrySend["调用 channel->send(message)"]
TrySend --> SendOK{"send 返回 true？"}
SendOK --> |是| Success["返回成功 OperationResult含 message.toArray"]
SendOK --> |否| FailReturn["返回失败 OperationResult渠道返回失败"]
TrySend --> Throw{"是否抛出异常？"}
Throw --> |是| WrapEx["封装为失败 OperationResult含异常类名与原始信息"]
Throw --> |否| Continue["正常流程"]
Success --> End(["结束"])
FailReturn --> End
WrapEx --> End
FailNotRegistered --> End
```

图表来源
- [NotificationManager.php:30-63](file://src/Notification/Managers/NotificationManager.php#L30-L63)

章节来源
- [NotificationManager.php:18-80](file://src/Notification/Managers/NotificationManager.php#L18-L80)

### DatabaseNotificationChannel 数据库通知通道
- 职责：将通知消息持久化写入 core_notifications 表，支持逐人通知与广播。
- 关键点：
  - 无接收者时写入一条 notifiable_type/notifiable_id 为空的广播记录。
  - 逐条遍历 recipients，每条生成一条记录，状态自动标记为 Sent。
  - 写入异常统一包装为 NotificationSendException 上抛。
  - 通过构造函数注入模型类名，便于测试替换。

```mermaid
flowchart TD
Enter(["进入 send"]) --> ReadR["读取 message.recipients"]
ReadR --> Empty{"recipients 是否为空？"}
Empty --> |是| WriteBroadcast["写入一条广播记录接收者为空"]
Empty --> |否| Loop["遍历 recipients"]
Loop --> Extract["提取 type/id"]
Extract --> WriteOne["写入一条通知记录状态=Sent"]
WriteOne --> Next{"还有下一位接收者？"}
Next --> |是| Loop
Next --> |否| Done["返回 true"]
WriteBroadcast --> Done
```

图表来源
- [DatabaseNotificationChannel.php:69-90](file://src/Notification/Channels/DatabaseNotificationChannel.php#L69-L90)
- [DatabaseNotificationChannel.php:99-112](file://src/Notification/Channels/DatabaseNotificationChannel.php#L99-L112)

章节来源
- [DatabaseNotificationChannel.php:29-114](file://src/Notification/Channels/DatabaseNotificationChannel.php#L29-L114)
- [Notification.php:34-84](file://src/Notification/Models/Notification.php#L34-L84)

### ArrayNotificationChannel 数组通知通道
- 职责：将消息存入内存数组，用于测试或调试，不进行持久化或投递。
- 关键点：
  - 保存到 $messages 数组，提供 getMessages/clear 辅助测试。
  - name 返回 'array'，便于与 NotificationManager 注册键名一致。

章节来源
- [ArrayNotificationChannel.php:16-60](file://src/Notification/Channels/ArrayNotificationChannel.php#L16-L60)

### NotificationMessage 通知消息数据对象
- 职责：承载通知编码、渠道、接收者、主题、内容、模板数据与元数据。
- 关键点：
  - 所有字段均为只读，通过构造函数注入。
  - 提供 toArray 以便统一序列化与结果返回。
  - 推荐 code 使用 module.event 格式，recipients 包含 id/type 与 notifiable 多态对应。

章节来源
- [NotificationMessage.php:22-113](file://src/Notification/Data/NotificationMessage.php#L22-L113)

### NotificationStatus 通知状态枚举
- 职责：描述通知生命周期中的状态节点（pending/sent/failed/read）。
- 关键点：
  - 使用 string-backed Enum，便于数据库存储与 JSON 序列化。
  - 提供 label 与 isTerminal 辅助展示与终态判断。

章节来源
- [NotificationStatus.php:24-64](file://src/Notification/Enums/NotificationStatus.php#L24-L64)

### Notification 站内通知模型
- 职责：映射 core_notifications 表，提供 read_at 判定与字段类型转换。
- 关键点：
  - data 自动 cast 为数组，status cast 为 NotificationStatus 枚举。
  - isRead 便捷方法判断是否已读。

章节来源
- [Notification.php:34-84](file://src/Notification/Models/Notification.php#L34-L84)

### NotificationSendException 通知发送异常
- 职责：当通道内部发生不可恢复错误时抛出，交由调用方决策处理。
- 关键点：
  - 继承 RuntimeException，携带 channel 名称与底层异常。
  - 由 NotificationManager 捕获并封装为失败 OperationResult。

章节来源
- [NotificationSendException.php:26-57](file://src/Notification/Exceptions/NotificationSendException.php#L26-L57)

## 依赖关系分析
- 依赖倒置：调用方依赖 NotificationManagerInterface，不依赖具体 Channel 实现。
- 渠道注册：通过 NotificationManager::registerChannel 注册，键名为 channel->name()。
- 错误传播：通道内部异常统一包装为 NotificationSendException，由管理器捕获并返回失败结果。
- 数据一致性：DatabaseNotificationChannel 写入 Notification 模型，模型对 data/status/read_at 进行类型转换。

```mermaid
classDiagram
class NotificationManagerInterface {
+send(message) OperationResult
+channel(name) NotificationChannelInterface?
+registerChannel(channel) void
}
class NotificationManager {
-channels : map
+send(message) OperationResult
+channel(name) NotificationChannelInterface?
+registerChannel(channel) void
}
class NotificationChannelInterface {
+send(message) bool
+name() string
}
class DatabaseNotificationChannel {
-modelClass : class-string
+name() string
+send(message) bool
}
class ArrayNotificationChannel {
-messages : array
+name() string
+send(message) bool
+getMessages() array
+clear() void
}
class NotificationMessage {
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
+label() string
+isTerminal() bool
}
class Notification {
+isRead() bool
}
NotificationManager ..|> NotificationManagerInterface
DatabaseNotificationChannel ..|> NotificationChannelInterface
ArrayNotificationChannel ..|> NotificationChannelInterface
NotificationManager --> NotificationChannelInterface : "路由"
DatabaseNotificationChannel --> NotificationMessage : "消费"
DatabaseNotificationChannel --> Notification : "持久化"
NotificationMessage --> NotificationStatus : "使用"
```

图表来源
- [NotificationManagerInterface.php:16-42](file://src/Notification/Contracts/NotificationManagerInterface.php#L16-L42)
- [NotificationManager.php:18-80](file://src/Notification/Managers/NotificationManager.php#L18-L80)
- [NotificationChannelInterface.php:15-31](file://src/Notification/Contracts/NotificationChannelInterface.php#L15-L31)
- [DatabaseNotificationChannel.php:29-90](file://src/Notification/Channels/DatabaseNotificationChannel.php#L29-L90)
- [ArrayNotificationChannel.php:16-60](file://src/Notification/Channels/ArrayNotificationChannel.php#L16-L60)
- [NotificationMessage.php:22-113](file://src/Notification/Data/NotificationMessage.php#L22-L113)
- [NotificationStatus.php:24-64](file://src/Notification/Enums/NotificationStatus.php#L24-L64)
- [Notification.php:34-84](file://src/Notification/Models/Notification.php#L34-L84)

章节来源
- [NotificationManager.php:18-80](file://src/Notification/Managers/NotificationManager.php#L18-L80)
- [NotificationChannelInterface.php:15-31](file://src/Notification/Contracts/NotificationChannelInterface.php#L15-L31)
- [NotificationManagerInterface.php:16-42](file://src/Notification/Contracts/NotificationManagerInterface.php#L16-L42)
- [DatabaseNotificationChannel.php:29-114](file://src/Notification/Channels/DatabaseNotificationChannel.php#L29-L114)
- [ArrayNotificationChannel.php:16-60](file://src/Notification/Channels/ArrayNotificationChannel.php#L16-L60)
- [NotificationMessage.php:22-113](file://src/Notification/Data/NotificationMessage.php#L22-L113)
- [NotificationStatus.php:24-64](file://src/Notification/Enums/NotificationStatus.php#L24-L64)
- [Notification.php:34-84](file://src/Notification/Models/Notification.php#L34-L84)

## 性能考量
- 数据库通道写入：每条接收者写入一条记录，适合逐人标记已读；如需高吞吐，可在通道层引入批量写入或异步队列策略（当前实现预留扩展空间）。
- 异常处理：统一包装为领域异常并返回失败结果，避免阻塞主业务流程，有利于上层降级与重试。
- 测试友好：Array 通道提供 getMessages/clear，便于在测试中验证消息流转。

## 故障排查指南
- 未注册渠道：send 返回失败，message 包含“未注册”提示；请确认已在启动阶段注册对应渠道。
- 渠道返回失败：send 返回失败，message 包含“渠道返回失败”提示；检查渠道实现与外部依赖。
- 渠道抛出异常：捕获 NotificationSendException，查看异常类名与原始信息，定位底层问题。
- 数据库写入失败：DatabaseNotificationChannel 将异常包装为 NotificationSendException 上抛；检查数据库连接、权限与表结构。

章节来源
- [NotificationManager.php:30-63](file://src/Notification/Managers/NotificationManager.php#L30-L63)
- [NotificationSendException.php:26-57](file://src/Notification/Exceptions/NotificationSendException.php#L26-L57)

## 结论
通知模块通过清晰的契约与管理器路由，实现了多渠道通知的统一出口；数据库通道满足站内通知场景，数组通道便于测试与调试；消息对象与状态枚举提供了强一致的数据结构与状态语义。结合开发者指南中的最佳实践，可构建解耦、可观测、可扩展的通知体系。

## 附录

### API 与使用示例

- 依赖注入与发送
  - 通过 NotificationManagerInterface 注入，构造 NotificationMessage 后调用 send()。
  - 示例参考：[DBCore-Developer-Guide-12-Notification-Module.md:48-63](file://docs=DBCore-Developer-Guide-12-Notification-Module.md#L48-L63)

- 注册自定义渠道
  - 实现 NotificationChannelInterface，在 ServiceProvider 的 boot() 中调用 NotificationManager::registerChannel($channel)。
  - 示例参考：[DBCore-Developer-Guide-12-Notification-Module.md:65-67](file://docs=DBCore-Developer-Guide-12-Notification-Module.md#L65-L67)

- 默认渠道
  - DBCore 默认注册 database（站内通知）与 array（测试）渠道；调用方需显式指定 channel。
  - 示例参考：[DBCore-Developer-Guide-12-Notification-Module.md:69-71](file://docs=DBCore-Developer-Guide-12-Notification-Module.md#L69-L71)

- 最佳实践
  - 业务层只负责决策，不耦合渠道实现；将构造通知消息封装为独立服务或 Listener。
  - code 命名采用 module.event 格式；recipients 含 id/type 与 notifiable 多态对应。
  - 通知失败不应中断业务，应检查 OperationResult 并按需降级。
  - 禁止在 Notification 模块中定义业务消息文案、模板、跳转链接与业务触发规则。
  - 参考：[DBCore-Developer-Guide-12-Notification-Module.md:75-115](file://docs=DBCore-Developer-Guide-12-Notification-Module.md#L75-L115)

- 测试用例参考
  - NotificationManager send 正常发送、未注册渠道返回 failure、Array 通道收到消息。
  - 参考：[NotificationManagerSendTest.php:14-64](file://tests/Feature/Notification/NotificationManagerSendTest.php#L14-L64)
  - NotificationMessage 构造、getter、toArray。
  - 参考：[NotificationMessageTest.php:12-56](file://tests/Unit/Notification/Data/NotificationMessageTest.php#L12-L56)