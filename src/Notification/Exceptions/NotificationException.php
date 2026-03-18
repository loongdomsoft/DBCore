<?php

declare(strict_types=1);

namespace DBCore\Notification\Exceptions;

use RuntimeException;

/**
 * 通知模块基础异常
 *
 * 通知发送失败、渠道未注册等场景的统一异常基类。
 * 通知失败不应中断主业务流程，调用方应捕获并决策是否降级处理。
 */
class NotificationException extends RuntimeException
{
}
