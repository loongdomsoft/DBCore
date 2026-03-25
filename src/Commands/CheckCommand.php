<?php

declare(strict_types=1);

namespace DBCore\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use DBCore\Support\SupportManager;
use DBCore\Setting\SettingManager;
use DBCore\Plugin\PluginManager;
use DBCore\Auth\Contracts\AuthManagerInterface;
use DBCore\Permission\Contracts\PermissionManagerInterface;
use DBCore\Contracts\SettingRepositoryInterface;
use DBCore\Contracts\AuditLoggerInterface;
use DBCore\Notification\Contracts\NotificationManagerInterface;
use Throwable;

/**
 * DBCore 诊断检查命令
 *
 * 提供统一入口，帮助宿主快速诊断 DBCore 接入状态。
 * 检查配置、绑定、数据表等基础项，输出清晰的状态报告。
 *
 * 使用方式：
 *   php artisan dbcore:check
 *   php artisan dbcore:check --verbose  （显示详细信息）
 *
 * 设计原则：
 *   - 只检查 DBCore 自身的配置和表，不涉及宿主业务逻辑
 *   - 输出结果可读性优先，使用图标标识状态
 *   - 不依赖任何宿主特有逻辑
 */
class CheckCommand extends Command
{
    /**
     * 命令签名
     */
    protected $signature = 'dbcore:check';

    /**
     * 命令描述
     */
    protected $description = '诊断 DBCore 接入状态，检查配置、绑定、数据表等关键项';

    /**
     * 检查结果统计
     */
    protected int $passCount = 0;
    protected int $warnCount = 0;
    protected int $failCount = 0;

    /**
     * 执行命令
     */
    public function handle(): int
    {
        $this->newLine();
        $this->info('╔══════════════════════════════════════════════════════╗');
        $this->info('║           DBCore 接入状态诊断                        ║');
        $this->info('╚══════════════════════════════════════════════════════╝');
        $this->newLine();

        // 1. 配置检查
        $this->checkConfiguration();

        // 2. 模块开关检查
        $this->checkModuleStatus();

        // 3. 核心绑定检查
        $this->checkCoreBindings();

        // 4. 数据表检查
        $this->checkDatabaseTables();

        // 5. 模块基础可用状态
        $this->checkModulesAvailability();

        // 6. 插件扫描检查
        $this->checkPluginScan();

        // 输出总结
        $this->outputSummary();

        // 全部通过返回 0，有失败返回 1，仅警告返回 0
        return $this->failCount > 0 ? 1 : 0;
    }

    /**
     * 检查配置文件
     */
    protected function checkConfiguration(): void
    {
        $this->section('配置检查');

        // 检查配置是否可读取
        $config = config('dbcore');
        if ($config === null) {
            $this->outputFail('无法读取 dbcore 配置', '请确认已执行 vendor:publish --tag=dbcore-config');
            return;
        }
        $this->outputPass('配置文件可读取');

        // 检查全局开关
        $enabled = config('dbcore.enabled', true);
        if ($enabled === false) {
            $this->outputWarn('DBCore 全局开关已禁用', '当前包处于完全禁用状态');
        } else {
            $this->outputPass('全局开关已启用');
        }
    }

    /**
     * 检查模块启用状态
     */
    protected function checkModuleStatus(): void
    {
        $this->section('模块开关状态');

        $modules = [
            'support'      => '基础支持',
            'admin'        => '后台管理',
            'auth'         => '用户认证',
            'permission'   => '权限控制',
            'plugin'       => '插件系统',
            'setting'      => '系统配置',
            'filesystem'   => '文件系统',
            'audit'        => '审计日志',
            'notification' => '通知系统',
        ];

        $enabledCount = 0;
        $disabledModules = [];

        foreach ($modules as $key => $name) {
            $enabled = config("dbcore.modules.{$key}", true);
            if ($enabled) {
                $enabledCount++;
            } else {
                $disabledModules[] = $name;
            }
        }

        $this->outputPass("已启用 {$enabledCount} 个模块");

        if (count($disabledModules) > 0) {
            $this->info("    已禁用: " . implode(', ', $disabledModules));
        }
    }

    /**
     * 检查核心绑定
     */
    protected function checkCoreBindings(): void
    {
        $this->section('核心绑定检查');

        $bindings = [
            SupportManager::class             => '基础支持管理器',
            SettingManager::class             => '配置管理器',
            SettingRepositoryInterface::class => '配置仓储',
            PluginManager::class              => '插件管理器',
            AuthManagerInterface::class       => '认证管理器',
            PermissionManagerInterface::class => '权限管理器',
            AuditLoggerInterface::class       => '审计日志器',
            NotificationManagerInterface::class => '通知管理器',
        ];

        foreach ($bindings as $abstract => $name) {
            try {
                $resolved = app($abstract);
                if ($resolved !== null) {
                    $this->outputPass("{$name}");
                } else {
                    $this->outputFail("{$name}", '解析结果为 null');
                }
            } catch (Throwable $e) {
                $this->outputFail("{$name}", $this->truncateMessage($e->getMessage()));
            }
        }
    }

    /**
     * 检查数据表
     */
    protected function checkDatabaseTables(): void
    {
        $this->section('数据表检查');

        // 仅检查 DBCore 核心表，不检查宿主业务表
        $tables = [
            'core_settings'   => 'setting',
            'core_plugins'    => 'plugin',
            'core_audit_logs' => 'audit',
        ];

        foreach ($tables as $table => $module) {
            $moduleEnabled = config("dbcore.modules.{$module}", true);

            if (!$moduleEnabled) {
                $this->info("  ○ {$table} — 模块已禁用，跳过检查");
                continue;
            }

            try {
                if (Schema::hasTable($table)) {
                    $this->outputPass($table);
                } else {
                    $this->outputWarn($table, '表不存在，请执行 migrate');
                }
            } catch (Throwable $e) {
                $this->outputFail($table, '检查失败: ' . $this->truncateMessage($e->getMessage()));
            }
        }
    }

    /**
     * 检查模块基础可用状态
     */
    protected function checkModulesAvailability(): void
    {
        $this->section('模块基础状态');

        // Setting 模块
        if (config('dbcore.modules.setting', true)) {
            try {
                $manager = app(SettingManager::class);
                $this->outputPass('Setting 模块可用');
            } catch (Throwable $e) {
                $this->outputFail('Setting 模块', $this->truncateMessage($e->getMessage()));
            }
        }

        // Plugin 模块
        if (config('dbcore.modules.plugin', true)) {
            try {
                $manager = app(PluginManager::class);
                $this->outputPass('Plugin 模块可用');
            } catch (Throwable $e) {
                $this->outputFail('Plugin 模块', $this->truncateMessage($e->getMessage()));
            }
        }

        // Auth 模块
        if (config('dbcore.modules.auth', true)) {
            try {
                $manager = app(AuthManagerInterface::class);
                $this->outputPass('Auth 模块可用');
            } catch (Throwable $e) {
                $this->outputFail('Auth 模块', $this->truncateMessage($e->getMessage()));
            }
        }

        // Permission 模块
        if (config('dbcore.modules.permission', true)) {
            try {
                $manager = app(PermissionManagerInterface::class);
                $driver = config('dbcore.permission.driver', 'spatie');
                $this->outputPass("Permission 模块可用 (驱动: {$driver})");
            } catch (Throwable $e) {
                $this->outputFail('Permission 模块', $this->truncateMessage($e->getMessage()));
            }
        }
    }

    /**
     * 检查插件扫描状态
     */
    protected function checkPluginScan(): void
    {
        if (!config('dbcore.modules.plugin', true)) {
            return;
        }

        $this->section('插件扫描检查');

        try {
            /** @var PluginManager $manager */
            $manager = app(PluginManager::class);
            $discovered = $manager->scan();
            $errors = $manager->scanErrors();

            $this->outputPass("扫描完成，发现 " . count($discovered) . " 个插件");

            if (count($errors) > 0) {
                $this->outputWarn("存在 " . count($errors) . " 个扫描错误");

                // 使用格式化输出
                $formattedErrors = $manager->formatScanErrors();
                if (!empty($formattedErrors)) {
                    $this->newLine();
                    $this->line('    <fg=yellow>插件扫描错误详情:</>');
                    foreach ($formattedErrors as $line) {
                        $this->line("    " . $line);
                    }
                }
            }
        } catch (Throwable $e) {
            $this->outputFail('插件扫描失败', $this->truncateMessage($e->getMessage()));
        }
    }

    /**
     * 输出检查总结
     */
    protected function outputSummary(): void
    {
        $this->newLine();
        $this->info('══════════════════════════════════════════════════════════');

        $total = $this->passCount + $this->warnCount + $this->failCount;

        $summary = sprintf(
            '检查完成: 共 %d 项 | ✓ 通过 %d | ⚠ 警告 %d | ✗ 失败 %d',
            $total,
            $this->passCount,
            $this->warnCount,
            $this->failCount
        );

        if ($this->failCount > 0) {
            $this->error($summary);
            $this->newLine();
            $this->error('存在失败项，请根据上述提示进行修复');
        } elseif ($this->warnCount > 0) {
            $this->warn($summary);
            $this->newLine();
            $this->warn('存在警告项，建议检查后处理');
        } else {
            $this->info($summary);
            $this->newLine();
            $this->info('DBCore 接入状态良好！');
        }

        $this->newLine();
    }

    // -----------------------------------------------------------------------
    // 输出辅助方法
    // -----------------------------------------------------------------------

    /**
     * 输出分段标题
     */
    protected function section(string $title): void
    {
        $this->newLine();
        $this->line("<fg=cyan>【{$title}】</>");
    }

    /**
     * 输出通过项
     */
    protected function outputPass(string $item, ?string $detail = null): void
    {
        $this->passCount++;
        $line = "  <fg=green>✓</> {$item}";
        if ($detail) {
            $line .= " — <fg=gray>{$detail}</>";
        }
        $this->line($line);
    }

    /**
     * 输出警告项
     */
    protected function outputWarn(string $item, ?string $detail = null): void
    {
        $this->warnCount++;
        $line = "  <fg=yellow>⚠</> {$item}";
        if ($detail) {
            $line .= " — <fg=yellow>{$detail}</>";
        }
        $this->line($line);
    }

    /**
     * 输出失败项
     */
    protected function outputFail(string $item, ?string $detail = null): void
    {
        $this->failCount++;
        $line = "  <fg=red>✗</> {$item}";
        if ($detail) {
            $line .= " — <fg=red>{$detail}</>";
        }
        $this->line($line);
    }

    /**
     * 截断过长的错误信息
     */
    protected function truncateMessage(string $message, int $maxLength = 80): string
    {
        $message = str_replace(["\n", "\r"], ' ', $message);
        if (strlen($message) > $maxLength) {
            return substr($message, 0, $maxLength) . '...';
        }
        return $message;
    }
}
