<?php

declare(strict_types=1);

namespace Loongdomsoft\DBCore\Permission\Contracts;

/**
 * 权限契约
 *
 * 定义单条权限记录的基础能力。
 */
interface PermissionContract
{
    /**
     * 获取权限名称（唯一标识）
     */
    public function getName(): string;

    /**
     * 获取权限显示标签
     */
    public function getLabel(): string;

    /**
     * 获取权限分组
     */
    public function getGroup(): ?string;
}
