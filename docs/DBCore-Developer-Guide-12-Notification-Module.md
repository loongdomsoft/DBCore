# 第 12 章：Notification 模块使用指南

---

## 12.1 定位

Notification 模块提供通知渠道抽象、消息分发与站内通知存储。调用方构造 `NotificationMessage`，NotificationManager 按 channel 路由并分发。

**职责边界**：提供分发能力，不负责业务消息内容、模板定义、业务触发规则；不负责 IM/短信平台、营销消息系统。

---

## 12.2 通知基础设施 / 业务消息内容 / 业务规则 三者边界

| 类型 | 归属 | 说明 |
|------|------|------|
| 通知基础设施 | DBCore Notification | 渠道注册、消息路由、分发、存储（如 database 写入 core_notifications） |
| 业务消息内容 | 宿主 / 插件 | 文案、标题、跳转链接、模板定义 |
| 业务规则 | 宿主 / 插件 | 何时触发、发给谁、发什么渠道 |

| 概念 | 归属 | 说明 |
|------|------|------|
| 模板 | 宿主 / 插件 | 调用方传入已渲染的 subject、content，Notification 不提供模板引擎 |
| 渠道 | DBCore + 宿主 / 插件 | DBCore 提供抽象与注册；具体实现由 DBCore 或插件提供 |
| 触发条件 | 宿主 / 插件 | 业务触发决策由宿主实现，Notification 不参与 |

**分层**：宿主决策「何时发、发给谁、发什么」，构造 NotificationMessage 后调用 send()；Notification 只负责按 channel 分发。

---

## 12.3 承载与不承载

| 承载 | 不承载 |
|------|--------|
| 渠道抽象、注册、路由 | 业务消息文案、模板、跳转链接定义 |
| 消息分发、站内通知存储 | 何时触发、发给谁、发什么渠道的决策 |
| 宿主/插件可注册自定义渠道 | 复杂营销规则、IM/短信平台完整能力 |
| subject、content、data、recipients 透传 | 业务层直接耦合渠道实现 |

---

## 12.4 宿主接入方式

### 12.4.1 依赖注入

通过 `NotificationManagerInterface` 注入，构造 `NotificationMessage` 后调用 `send()`。

```php
use DBCore\Notification\Contracts\NotificationManagerInterface;
use DBCore\Notification\Data\NotificationMessage;

$message = new NotificationMessage(
    code:       'order.shipped',
    channel:    'database',
    recipients: [['id' => $userId, 'type' => 'user']],
    subject:    '订单已发货',
    content:    '您的订单 #' . $orderId . ' 已发货。',
    data:       ['order_id' => $orderId, 'link' => '/orders/' . $orderId],
    metadata:   [],
);

$result = $manager->send($message);
```

### 12.4.2 注册自定义渠道

实现 `NotificationChannelInterface`，在 ServiceProvider 的 `boot()` 中 `NotificationManager::registerChannel($channel)`。渠道名称与 `NotificationMessage::channel` 对应。

### 12.4.3 默认渠道

DBCore 默认注册 `database` 渠道（站内通知）和 `array` 渠道（测试用）。调用方需显式指定 channel。

---

## 12.5 避免通知逻辑污染业务层

| 做法 | 说明 |
|------|------|
| 业务层只负责决策 | 决定「何时发、发给谁、发什么」，构造 NotificationMessage 后调用 send() |
| 不耦合渠道实现 | 业务层依赖 NotificationManagerInterface，不依赖具体 channel 实现类 |
| 事件驱动 | 业务层派发事件，Listener 中构造消息并调用 send() |
| 集中封装 | 将「构造通知消息」封装为独立服务或 Listener |

---

## 12.6 推荐做法 / 不推荐做法 / 禁止做法

### 推荐做法

| 场景 | 做法 |
|------|------|
| 发送通知 | 业务逻辑完成后构造 NotificationMessage，调用 send() |
| 解耦 | 业务层决定触发条件，Listener 或独立服务负责构造并发送 |
| code 命名 | `module.event` 格式，如 `order.shipped` |
| 接收者 | recipients 含 `id`、`type`，与 notifiable 多态对应 |
| 扩展渠道 | 实现 NotificationChannelInterface，boot 中 registerChannel |

### 不推荐做法

| 场景 | 做法 | 原因 |
|------|------|------|
| 业务层耦合渠道 | 直接依赖 DatabaseNotificationChannel 等 | 应依赖 NotificationManagerInterface |
| 业务层内嵌大量通知逻辑 | 业务方法内直接构造并发送多条通知 | 应抽离到 Listener 或服务 |
| 通知失败中断业务 | send() 失败时抛异常 | 应检查 OperationResult，按需降级 |
| 未注册即发送 | 向未注册的 channel 发送 | send() 返回 failure |

### 禁止做法

| 做法 | 说明 |
|------|------|
| 在 Notification 模块中定义业务消息文案、模板、跳转链接 | 业务消息内容属于宿主/插件 |
| 在 Notification 模块中实现业务触发规则 | 业务规则属于宿主 |
| 业务层直接操作 core_notifications 表或 Notification 模型 | 应通过 NotificationManager::send() |
| 在 NotificationMessage 中传入敏感信息（密码、Token 等） | 通知内容可能被持久化或投递，需脱敏 |
