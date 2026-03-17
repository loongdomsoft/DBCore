请为 **DBCore for Laravel + Filament** 创建一个新的 package skeleton。

要求：
1. 严格遵守仓库中的 Copilot instructions。
2. 使用 Laravel package 风格目录结构。
3. 该 package 必须处于 DBCore 允许的基础设施边界内。
4. 核心模块应优先围绕以下范围组织：
   - Support
   - Admin
   - Auth
   - Permission
   - Plugin
   - Setting
   - Filesystem
   - Audit
   - Notification
5. 至少包含：
   - ServiceProvider
   - config 文件
   - 如有需要，提供 migration skeleton
   - Contracts
   - Services
   - 视情况提供 Repositories
   - tests skeleton
6. 禁止加入产品业务逻辑。
7. 优先生成小而清晰、便于 review 的文件。
8. 先列出计划生成的文件，再输出代码。
9. 若存在扩展点，请附简要说明。
10. 新建 PHP 类与 public 方法必须带中文注释。
