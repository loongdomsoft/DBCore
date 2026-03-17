# DBCore for Laravel + Filament Plugin 规则

## 目标
Plugin system 必须允许扩展功能接入，而不需要 patch core 代码。

## 关联核心模块
Plugin 模块应与以下核心模块协同工作：

- Support
- Admin
- Permission
- Setting
- Filesystem
- Audit
- Notification

## 必备生命周期
- register
- boot
- install
- uninstall
- enable
- disable
- upgrade

## 插件可贡献的内容
插件可以注入：
- menus
- permissions
- routes
- config
- migrations
- widgets
- listeners
- commands

## 插件约束
插件不能：
- 覆盖 core 文件
- 绕过 permission 检查
- 直接修改无关 package
- 在未声明依赖时假设安装顺序

## 设计要求
- plugin metadata 必须明确
- lifecycle 操作尽量具备幂等性
- 失败后系统应可恢复
- upgrade 路径要有版本意识
- enable / disable 状态应可见、可审计

## 推荐组件
- PluginContract
- PluginManager
- PluginRegistry
- PluginInstaller
- PluginLifecycleService
- MenuRegistrar
- PermissionRegistrar
- RouteRegistrar
- WidgetRegistrar

## 测试期望
至少测试：
- install 成功
- 重复 install 的安全性
- dependency check 失败
- enable / disable 行为
- uninstall 限制
- 从旧版本升级
- menu / permission 注册可见性
