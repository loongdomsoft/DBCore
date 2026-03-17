<?php

namespace DBCore\Contracts;

/**
 * 通知频道契约接口
 *
 * 定义 DBCore Notification 模块中各通知频道必须遵循的标准契约。
 * 每个频道实现类（database、mail、broadcast 等）均须实现本接口，
 * 以确保通知调度器可以统一调用，不感知具体频道细节。
 *
 * 新增自定义频道时，只需实现本接口并向系统注册，
 * 无需修改核心调度逻辑。
 */
interface NotificationChannelInterface
{
    /**
     * 通过当前频道发送通知
     *
     * $notifiable 为通知接收者，通常为实现了 Notifiable trait 的 Model，
     * 也可以是匿名通知对象（on-demand notification）。
     *
     * $message 为频道专属的消息对象，各频道实现类负责自行类型校验。
     * 若消息类型与频道不匹配，实现类应抛出明确的异常而非静默忽略。
     *
     * @param  mixed  $notifiable 通知接收者
     * @param  mixed  $message    频道消息对象
     */
    public function send(mixed $notifiable, mixed $message): void;
}
