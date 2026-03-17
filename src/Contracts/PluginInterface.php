<?php

namespace DBCore\Contracts;

/**
 * 插件契约接口
 *
 * 定义 DBCore 插件系统中所有插件必须遵循的标准契约。
 * 每个插件入口类均须实现本接口，以保证插件生命周期
 * （register → boot → install → enable → disable → upgrade → uninstall）
 * 的可预测性与可管理性。
 *
 * 插件不得直接修改或覆盖 Core 代码，
 * 只能通过本接口定义的扩展点向系统注入能力。
 */
interface PluginInterface
{
    /**
     * 返回插件唯一标识名称
     *
     * 建议采用 vendor/plugin-name 格式，全局唯一，
     * 用于插件注册表、状态存储及日志追踪。
     */
    public function getName(): string;

    /**
     * 返回插件当前版本号
     *
     * 遵循语义化版本规范（SemVer），例如 "1.0.0"。
     * 升级流程中将与已安装版本进行比对。
     */
    public function getVersion(): string;

    /**
     * 注册插件服务绑定
     *
     * 对应 Laravel ServiceProvider 的 register() 阶段，
     * 仅做 IoC 容器绑定，不触发依赖外部基础设施的操作。
     * 此方法在应用启动的 register 阶段被调用。
     */
    public function register(): void;

    /**
     * 引导插件资源
     *
     * 对应 Laravel ServiceProvider 的 boot() 阶段，
     * 所有 ServiceProvider 完成 register 后执行。
     * 可在此处注册路由、菜单、权限点、事件监听等扩展点。
     */
    public function boot(): void;
}
