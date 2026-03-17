<?php

declare(strict_types=1);

/**
 * @deprecated 此文件已迁移至 DBCore\Admin\AdminPanelRegistry（src/Admin/AdminPanelRegistry.php）。
 *             注册表类统一置于模块根目录，保持与 PluginRegistry、FilesystemRegistry 一致。
 *             将在后续版本中移除。
 */
class_alias(\DBCore\Admin\AdminPanelRegistry::class, 'DBCore\\Admin\\Panel\\AdminPanelRegistry');

// 保留此文件仅为短期向后兼容，后续请直接使用 DBCore\Admin\AdminPanelRegistry
