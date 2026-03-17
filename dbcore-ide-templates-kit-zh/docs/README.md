# DBCore IDE 模板说明

这套文件用于配合 GitHub Copilot，让 VS Code 或 PhpStorm 在创建 PHP 文件时，更稳定地生成：

- 中文类注释
- 中文方法注释
- 必要的中文行内注释

同时建议与以下仓库规则一起使用：

- `.github/copilot-instructions.md`
- `.github/instructions/php-comments.instructions.md`
- `.github/prompts/create-php-file-with-comments.prompt.md`

---

## 一、VS Code 使用方式

文件位置：

- `vscode/php.code-snippets`

导入方式：

1. 打开 VS Code
2. 按 `Ctrl+Shift+P`
3. 输入 `Preferences: Configure User Snippets`
4. 选择 `php.json` 或新建全局 snippets 文件
5. 将 `php.code-snippets` 里的内容复制进去

常用触发词：

- `dbcore-class`
- `dbcore-service`
- `dbcore-repository`

建议做法：

1. 先用 snippet 创建基础骨架
2. 再使用 GitHub Copilot 补全实际逻辑
3. 生成后检查中文注释是否准确

---

## 二、PhpStorm File Template 使用方式

文件位置：

- `phpstorm/file-templates/DBCore PHP Class.php`
- `phpstorm/file-templates/DBCore Service.php`
- `phpstorm/file-templates/DBCore Repository.php`

导入方式：

1. 打开 PhpStorm
2. 进入 `Settings / Editor / File and Code Templates`
3. 新建模板
4. 将对应模板内容复制进去
5. 模板名称建议保持原样，方便团队统一

建议模板变量：

- `${NAME}`
- `${NAMESPACE}`
- `${DESCRIPTION}`

使用建议：

- 新建类时优先选用自定义模板
- 用模板保证中文注释结构稳定
- 再让 Copilot 补方法与实现细节

---

## 三、PhpStorm Live Template 使用方式

文件位置：

- `phpstorm/live-templates/dbcore-phpdoc.xml`

导入方式：

1. 打开 PhpStorm
2. 进入 `Settings / Editor / Live Templates`
3. 新建一个模板组，例如 `DBCore`
4. 按 XML 中的内容手工创建模板，或参考内容逐项复制
5. 设置适用语言为 PHP

建议快捷词：

- `dbcoreClassDoc`
- `dbcoreMethodDoc`
- `dbcoreInlineComment`

适合场景：

- 已有类，需要快速补中文类注释
- 已有方法，需要快速补中文方法注释
- 关键分支、事务、权限判断处，需要快速补行内注释

---

## 四、推荐组合方式

最稳的组合不是只靠 Copilot，而是：

1. **模板负责结构**
2. **Copilot 负责补内容**
3. **仓库规则负责约束风格**
4. **人工 review 负责最终准确性**

推荐顺序：

1. 用 File Template 或 snippet 创建文件
2. 用 Copilot 生成实际代码
3. 用 prompt file 要求补齐中文注释
4. 提交前人工检查注释是否与代码一致

---

## 五、注释建议

推荐注释重点：

- 类职责
- 方法作用
- 参数含义
- 返回值含义
- 权限判断原因
- 状态流转原因
- 事务边界说明
- 插件生命周期说明

不建议的注释：

- “定义变量”
- “循环数组”
- “返回结果”
- 与代码表面意思完全重复的空洞注释

---

## 六、推荐与你当前的 DBCore 规则一起使用

如果你已经在仓库中放入以下文件，这套 IDE 模板会更稳定：

- `.github/copilot-instructions.md`
- `.github/instructions/php-comments.instructions.md`
- `.github/prompts/create-dbcore-package.prompt.md`
- `.github/prompts/create-php-file-with-comments.prompt.md`

这样可以形成：

- 仓库规则
- IDE 模板
- Copilot 提示
- 人工检查

四层配合。
