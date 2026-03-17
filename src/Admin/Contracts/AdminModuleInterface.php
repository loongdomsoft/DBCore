<?php

declare(strict_types=1);

namespace DBCore\Admin\Contracts;

use DBCore\Admin\AdminContext;

/**
 * 后台模块基础能力接口
 *
 * 定义所有可接入 DBCore Admin 基础设施的模块所必须实现的基础契约。
 * 每个实现该接口的模块代表一个可注册进后台的功能单元（如设置中心、审计中心、通知中心等）。
 *
 * 接口职责：
 * - 提供模块唯一标识与可读名称
 * - 声明模块是否可用（启用/禁用控制）
 * - 定义模块在后台注册阶段与 boot 阶段的生命周期回调
 * - 声明模块所需的权限标识列表（用于面板级权限检查）
 *
 * 扩展说明：
 * - 后台模块不等同于 Plugin，核心基础设施模块（如 Setting、Audit）也实现此接口
 * - NavigationProviderInterface 作为可选扩展，模块按需实现以提供导航项注入能力
 */
interface AdminModuleInterface
{
    /**
     * 返回模块唯一标识符
     *
     * 建议格式：小写 snake_case，例如 "setting"、"audit"、"notification"
     * 该标识符在整个 Admin 模块系统中必须唯一。
     *
     * @return string
     */
    public function getIdentifier(): string;

    /**
     * 返回模块可读名称
     *
     * 面向后台界面展示的名称，可使用 __() 国际化函数返回翻译后的名称。
     *
     * @return string
     */
    public function getName(): string;

    /**
     * 判断当前模块是否处于可用状态
     *
     * 模块注册时，AdminPanelRegistry 会调用此方法判断是否应激活该模块。
     * 可基于配置、许可证、功能开关等逻辑实现。
     *
     * @return bool
     */
    public function isEnabled(): bool;

    /**
     * 模块注册阶段回调
     *
     * 在 ServiceProvider::register() 阶段由 AdminManager 调用，
     * 用于注册该模块自身的 IoC 绑定、config、migration 路径等基础设施资源。
     * 此时其他模块的服务可能尚未绑定，不应依赖其他模块实例。
     *
     * @return void
     */
    public function register(): void;

    /**
     * 模块 boot 阶段回调
     *
     * 在 ServiceProvider::boot() 阶段由 AdminManager 调用，
     * 用于注册路由、加载视图、挂载导航、声明权限等操作。
     * 此时所有核心服务已完成绑定，可安全依赖其他模块。
     *
     * @param AdminContext $context 当前后台上下文
     * @return void
     */
    public function boot(AdminContext $context): void;

    /**
     * 返回模块所需的权限标识列表
     *
     * 格式遵循 DBCore 权限命名规范：core.resource.action
     * 例如：["core.setting.view", "core.audit.view"]
     * AdminPanelRegistry 在进行面板级权限检查时会引用此列表。
     *
     * @return list<string>
     */
    public function requiredPermissions(): array;
}
