<?php

declare(strict_types=1);

namespace DBCore\Audit\Exceptions;

use RuntimeException;

/**
 * 审计模块基础异常
 *
 * 审计记录写入失败、参数校验失败等场景的统一异常基类。
 * 审计失败不应中断主业务流程，调用方应捕获并决策是否降级处理。
 */
class AuditException extends RuntimeException
{
}
