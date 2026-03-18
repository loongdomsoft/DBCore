<?php

declare(strict_types=1);

namespace DBCore\Support\Contracts;

/**
 * Manager 公共标识接口
 *
 * 作为 DBCore 所有 Manager 类的公共标识契约。
 * 第一轮保持轻量，仅作类型标识，不约定具体方法。
 *
 * 后续如有跨模块通用的 Manager 能力（如生命周期、状态查询），
 * 可在此接口中按需扩展，而不影响已有实现类。
 *
 * 使用场景：
 * - IoC 容器中按接口绑定 Manager 单例
 * - 类型检查或 instanceof 判断
 */
interface ManagerInterface {}
