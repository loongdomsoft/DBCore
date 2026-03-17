<?php

declare(strict_types=1);

namespace DBCore\Support\Contracts;

/**
 * 标识符访问接口
 *
 * 约定实现类必须提供一个全局（或模块内）唯一的字符串标识符，
 * 适用于模块、插件、驱动、服务提供者等需要被注册表寻址的对象。
 *
 * 标识符约定：
 * - 使用 snake_case 或 vendor/name 格式
 * - 在同一注册表范围内唯一
 * - 创建后不可变更（值对象语义）
 *
 * 当前为最小骨架，不包含验证规则或格式约束。
 */
interface HasIdentifierInterface
{
    /**
     * 返回对象的唯一标识符
     *
     * @return string 非空字符串，格式建议为 snake_case 或 vendor/name
     */
    public function getIdentifier(): string;
}
