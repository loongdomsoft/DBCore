<?php

declare(strict_types=1);

namespace DBCore\Support\Contracts;

/**
 * 生命周期契约
 *
 * 约定具有完整生命周期（安装、启用、禁用、卸载）的对象必须实现的方法。
 *
 * 主要用于插件（Plugin）生命周期管理，也可用于具备生命周期的模块扩展。
 *
 * 每个动作均返回 ResultInterface，调用方通过结果对象判断执行状态，
 * 而不是依赖异常捕获来判断是否成功。
 *
 * 设计原则：
 * - payload 为可选追加参数，具体含义由实现类定义
 * - 实现类可在动作内部抛出 DBCoreException 子类表示不可恢复的失败
 */
interface LifecycleInterface
{
    /**
     * 执行安装动作
     *
     * 典型场景：运行迁移、写入初始配置、注册默认权限。
     *
     * @param  array<string, mixed> $payload 可选安装参数
     */
    public function install(array $payload = []): ResultInterface;

    /**
     * 执行启用动作
     *
     * 典型场景：将插件/模块状态切换为 enabled，激活路由与菜单注入。
     *
     * @param  array<string, mixed> $payload 可选启用参数
     */
    public function enable(array $payload = []): ResultInterface;

    /**
     * 执行禁用动作
     *
     * 典型场景：将插件/模块状态切换为 disabled，暂停路由与菜单注入。
     *
     * @param  array<string, mixed> $payload 可选禁用参数
     */
    public function disable(array $payload = []): ResultInterface;

    /**
     * 执行卸载动作
     *
     * 典型场景：回滚迁移、清理配置、移除权限记录。
     *
     * @param  array<string, mixed> $payload 可选卸载参数
     */
    public function uninstall(array $payload = []): ResultInterface;
}
