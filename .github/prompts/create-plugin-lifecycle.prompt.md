请为 **DBCore for Laravel + Filament** 设计或实现 Plugin Lifecycle 支持。

重点覆盖：
- register
- boot
- install
- uninstall
- enable
- disable
- upgrade

要求：
1. 严格遵守仓库中的 Copilot instructions。
2. 优先使用明确的 Contracts、Managers、Registrars、Installers。
3. 菜单、权限、路由、配置、迁移、widgets 必须通过受控扩展点注册。
4. 插件不能直接修改 core 代码。
5. 需要考虑依赖检查、版本检查、幂等性。
6. 分步骤生成代码，并简要说明取舍。
7. 补充 lifecycle 状态转换与失败路径测试。
8. 新增 PHP 文件时，类注释、方法注释、必要行内注释均使用中文说明。
