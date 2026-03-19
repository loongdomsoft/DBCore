<?php

declare(strict_types=1);

namespace DBCore\Auth\Contracts;

use DBCore\Auth\Data\CurrentIdentity;

/**
 * 当前身份解析器契约
 *
 * 抽象当前身份解析逻辑，为后续接 guard、panel、自定义上下文提供适配点。
 * 调用方（AuthManager）只依赖本接口，不感知底层认证机制。
 *
 * 设计原则：
 * - 只做解析契约，不混入业务逻辑
 * - 返回 CurrentIdentity 轻量数据对象，不返回 Laravel User 模型
 */
interface IdentityResolverInterface
{
    /**
     * 解析当前已认证的身份
     *
     * 未认证时返回 null；已认证时返回包含 id、name、guard 等信息的 CurrentIdentity。
     *
     * @return CurrentIdentity|null
     */
    public function resolve(): ?CurrentIdentity;
}
