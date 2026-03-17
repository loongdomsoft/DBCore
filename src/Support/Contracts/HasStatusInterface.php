<?php

declare(strict_types=1);

namespace DBCore\Support\Contracts;

/**
 * 状态访问接口
 *
 * 约定实现类必须能够返回当前对象的状态标识（字符串形式），
 * 以及判断对象是否处于活跃/可用状态。
 *
 * 适用于模块、插件、任务等具有明确状态生命周期的对象，
 * 使上层代码无需感知具体状态枚举类型即可做通用判断。
 *
 * 当前为最小骨架，实现类可根据需要扩展更具体的状态查询方法。
 */
interface HasStatusInterface
{
    /**
     * 返回当前对象的状态标识字符串
     *
     * 通常对应底层状态 Enum 的 value，例如 "active"、"enabled"。
     *
     * @return string 非空状态标识
     */
    public function getStatus(): string;

    /**
     * 判断当前对象是否处于活跃（可用）状态
     *
     * 具体"活跃"语义由实现类自行定义，
     * 例如插件的 Enabled、模块的 Active 均视为活跃。
     */
    public function isActive(): bool;
}
