<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Auth\Contracts;

/**
 * 可认证实体契约
 *
 * 所有需要参与认证流程的实体类须实现此契约。
 */
interface AuthenticatableContract
{
    /**
     * 获取认证唯一标识字段名
     */
    public function getAuthIdentifierName(): string;

    /**
     * 获取认证唯一标识值
     */
    public function getAuthIdentifier(): mixed;

    /**
     * 获取认证密码哈希
     */
    public function getAuthPassword(): string;
}
