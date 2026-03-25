# Admin 后台管理模块

<cite>
**本文引用的文件**
- [AdminManager.php](file://src/Admin/AdminManager.php)
- [PanelRegistry.php](file://src/Admin/PanelRegistry.php)
- [NavigationRegistry.php](file://src/Admin/NavigationRegistry.php)
- [NavigationItem.php](file://src/Admin/DTOs/NavigationItem.php)
- [NavigationGroup.php](file://src/Admin/DTOs/NavigationGroup.php)
- [AdminNavigationItem.php](file://src/Admin/Data/AdminNavigationItem.php)
- [AdminPageDefinition.php](file://src/Admin/Data/AdminPageDefinition.php)
- [AdminManagerInterface.php](file://src/Admin/Contracts/AdminManagerInterface.php)
- [AdminNavigationProviderInterface.php](file://src/Admin/Contracts/AdminNavigationProviderInterface.php)
- [AdminPageProviderInterface.php](file://src/Admin/Contracts/AdminPageProviderInterface.php)
- [NavigationProviderInterface.php](file://src/Admin/Contracts/NavigationProviderInterface.php)
- [AdminManagerTest.php](file://tests/Feature/Admin/AdminManagerTest.php)
- [AdminNavigationItemTest.php](file://tests/Unit/Admin/Data/AdminNavigationItemTest.php)
- [AdminPageDefinitionTest.php](file://tests/Unit/Admin/Data/AdminPageDefinitionTest.php)
</cite>

## 目录
1. [简介](#简介)
2. [项目结构](#项目结构)
3. [核心组件](#核心组件)
4. [架构总览](#架构总览)
5. [组件详解](#组件详解)
6. [依赖关系分析](#依赖关系分析)
7. [性能考量](#性能考量)
8. [故障排查指南](#故障排查指南)
9. [结论](#结论)
10. [附录](#附录)

## 简介
本文件面向 DBCore Admin 后台管理模块，聚焦于 AdminManager 的 Filament 集成、面板注册与导航管理能力，系统阐述 PanelRegistry 面板注册表、NavigationRegistry 导航注册表的实现机制，并对 NavigationItem 导航项数据结构、AdminNavigationItem 与 AdminPageDefinition 页面定义的数据封装进行深入解析。文档提供后台面板配置、导航菜单构建、页面注册的完整 API 文档与使用示例，涵盖多面板管理、导航层级设计、页面权限控制与 UI 定制的最佳实践。

## 项目结构
Admin 模块采用“管理器 + 注册表 + DTO/数据封装”的分层设计：
- 管理器层：AdminManager 作为统一入口，代理 PanelRegistry 与 NavigationRegistry，提供注册与读取能力。
- 注册表层：PanelRegistry 负责面板配置注册；NavigationRegistry 负责导航条目与分组注册。
- 数据传输层：DTOs 中的 NavigationItem、NavigationGroup 描述导航结构；Data 层的 AdminNavigationItem、AdminPageDefinition 描述模块挂载点。
- 合约层：Contracts 定义 Admin 管理器、导航/页面提供者以及模块级导航提供者的契约。

```mermaid
graph TB
subgraph "管理器层"
AM["AdminManager"]
end
subgraph "注册表层"
PR["PanelRegistry"]
NR["NavigationRegistry"]
end
subgraph "数据传输层"
NI["NavigationItem(DTO)"]
NG["NavigationGroup(DTO)"]
ANI["AdminNavigationItem(Data)"]
APD["AdminPageDefinition(Data)"]
end
subgraph "合约层"
AIM["AdminManagerInterface"]
ANPI["AdminNavigationProviderInterface"]
APPI["AdminPageProviderInterface"]
NPI["NavigationProviderInterface"]
end
AM --> PR
AM --> NR
NR --> NI
NR --> NG
ANPI --> ANI
APPI --> APD
NPI --> NI
NPI --> NG
```

图表来源
- [AdminManager.php:1-171](file://src/Admin/AdminManager.php#L1-L171)
- [PanelRegistry.php:1-121](file://src/Admin/PanelRegistry.php#L1-L121)
- [NavigationRegistry.php:1-171](file://src/Admin/NavigationRegistry.php#L1-L171)
- [NavigationItem.php:1-111](file://src/Admin/DTOs/NavigationItem.php#L1-L111)
- [NavigationGroup.php:1-80](file://src/Admin/DTOs/NavigationGroup.php#L1-L80)
- [AdminNavigationItem.php:1-110](file://src/Admin/Data/AdminNavigationItem.php#L1-L110)
- [AdminPageDefinition.php:1-88](file://src/Admin/Data/AdminPageDefinition.php#L1-L88)
- [AdminManagerInterface.php:1-50](file://src/Admin/Contracts/AdminManagerInterface.php#L1-L50)
- [AdminNavigationProviderInterface.php:1-24](file://src/Admin/Contracts/AdminNavigationProviderInterface.php#L1-L24)
- [AdminPageProviderInterface.php:1-24](file://src/Admin/Contracts/AdminPageProviderInterface.php#L1-L24)
- [NavigationProviderInterface.php:1-66](file://src/Admin/Contracts/NavigationProviderInterface.php#L1-L66)

章节来源
- [AdminManager.php:1-171](file://src/Admin/AdminManager.php#L1-L171)
- [PanelRegistry.php:1-121](file://src/Admin/PanelRegistry.php#L1-L121)
- [NavigationRegistry.php:1-171](file://src/Admin/NavigationRegistry.php#L1-L171)

## 核心组件
- AdminManager：统一入口，代理面板与导航注册表，负责排序与读取。
- PanelRegistry：轻量内存注册中心，维护面板配置。
- NavigationRegistry：维护导航条目与分组，支持覆盖式注册。
- DTOs：NavigationItem/NavigationGroup 描述导航结构；支持 fromArray/toArray。
- Data：AdminNavigationItem/AdminPageDefinition 描述模块挂载点。
- Contracts：Admin 管理器、导航/页面提供者、模块级导航提供者契约。

章节来源
- [AdminManager.php:29-170](file://src/Admin/AdminManager.php#L29-L170)
- [PanelRegistry.php:25-120](file://src/Admin/PanelRegistry.php#L25-L120)
- [NavigationRegistry.php:28-170](file://src/Admin/NavigationRegistry.php#L28-L170)
- [NavigationItem.php:29-110](file://src/Admin/DTOs/NavigationItem.php#L29-L110)
- [NavigationGroup.php:24-79](file://src/Admin/DTOs/NavigationGroup.php#L24-L79)
- [AdminNavigationItem.php:22-109](file://src/Admin/Data/AdminNavigationItem.php#L22-L109)
- [AdminPageDefinition.php:20-87](file://src/Admin/Data/AdminPageDefinition.php#L20-L87)
- [AdminManagerInterface.php:16-49](file://src/Admin/Contracts/AdminManagerInterface.php#L16-L49)
- [AdminNavigationProviderInterface.php:15-23](file://src/Admin/Contracts/AdminNavigationProviderInterface.php#L15-L23)
- [AdminPageProviderInterface.php:15-23](file://src/Admin/Contracts/AdminPageProviderInterface.php#L15-L23)
- [NavigationProviderInterface.php:32-65](file://src/Admin/Contracts/NavigationProviderInterface.php#L32-L65)

## 架构总览
AdminManager 作为 Facade，将面板与导航注册表解耦，既支持直接注册（NavigationRegistry），也支持模块式收集（通过 NavigationProviderInterface）。最终在构建 Filament 面板时，AdminManager 提供排序后的导航条目与分组，交由上层框架完成注入。

```mermaid
sequenceDiagram
participant Host as "宿主/插件"
participant AM as "AdminManager"
participant PR as "PanelRegistry"
participant NR as "NavigationRegistry"
Host->>AM : registerPanel(panelId, config)
AM->>PR : register(panelId, config)
Host->>AM : addNavigationItem(item)
AM->>NR : addItem(item)
Host->>AM : addNavigationGroup(group)
AM->>NR : addGroup(group)
Host->>AM : navigationItems()/navigationGroups()
AM->>NR : allItems()/allGroups()
AM-->>Host : 排序后的导航集合
```

图表来源
- [AdminManager.php:63-145](file://src/Admin/AdminManager.php#L63-L145)
- [PanelRegistry.php:45-86](file://src/Admin/PanelRegistry.php#L45-L86)
- [NavigationRegistry.php:55-134](file://src/Admin/NavigationRegistry.php#L55-L134)

## 组件详解

### AdminManager：统一入口与排序
- 职责
  - 代理 PanelRegistry：register/get/all/forget/flush。
  - 代理 NavigationRegistry：addItem/addGroup/allItems/allGroups/forgetItem/forgetGroup/flush。
  - 在读取导航时按 sort 升序稳定排序，保证菜单顺序一致。
- 关键方法
  - registerPanel/getPanel/panels：面板注册与查询。
  - addNavigationItem/addNavigationGroup/navigationItems/navigationGroups：导航注册与读取。
  - getPanelRegistry/getNavigationRegistry：直接访问注册表（逃生舱口）。

```mermaid
classDiagram
class AdminManager {
-PanelRegistry panelRegistry
-NavigationRegistry navigationRegistry
+registerPanel(panelId, config)
+getPanel(panelId)
+panels()
+addNavigationItem(item)
+addNavigationGroup(group)
+navigationItems()
+navigationGroups()
+getPanelRegistry()
+getNavigationRegistry()
}
class PanelRegistry {
-map panels
+register(panelId, config)
+get(panelId)
+has(panelId)
+all()
+ids()
+forget(panelId)
+flush()
}
class NavigationRegistry {
-map items
-map groups
+addItem(item)
+addGroup(group)
+getItem(identifier)
+getGroup(identifier)
+hasItem(identifier)
+hasGroup(identifier)
+allItems()
+allGroups()
+forgetItem(identifier)
+forgetGroup(identifier)
+flush()
}
AdminManager --> PanelRegistry : "依赖"
AdminManager --> NavigationRegistry : "依赖"
```

图表来源
- [AdminManager.php:29-170](file://src/Admin/AdminManager.php#L29-L170)
- [PanelRegistry.php:25-120](file://src/Admin/PanelRegistry.php#L25-L120)
- [NavigationRegistry.php:28-170](file://src/Admin/NavigationRegistry.php#L28-L170)

章节来源
- [AdminManager.php:47-170](file://src/Admin/AdminManager.php#L47-L170)
- [AdminManagerTest.php:47-178](file://tests/Feature/Admin/AdminManagerTest.php#L47-L178)

### PanelRegistry：面板注册表
- 职责：维护面板配置（键为 panelId，值为配置数组）。
- 特性：禁止重复注册；支持存在性判断、全量读取、按 id 查询、移除与清空。
- 使用场景：为 Filament PanelProvider 预留深度联动（后续版本）。

```mermaid
flowchart TD
Start(["开始"]) --> CheckDup["检查 panelId 是否已存在"]
CheckDup --> |是| ThrowErr["抛出异常：禁止重复注册"]
CheckDup --> |否| Store["保存配置到 panels[panelId]"]
Store --> End(["结束"])
ThrowErr --> End
```

图表来源
- [PanelRegistry.php:45-55](file://src/Admin/PanelRegistry.php#L45-L55)

章节来源
- [PanelRegistry.php:25-120](file://src/Admin/PanelRegistry.php#L25-L120)
- [AdminManagerTest.php:82-91](file://tests/Feature/Admin/AdminManagerTest.php#L82-L91)

### NavigationRegistry：导航注册表
- 职责：维护 NavigationItem 与 NavigationGroup，支持覆盖式注册。
- 特性：按 identifier 存取；支持存在性判断、全量读取、移除与清空；注册顺序保留，排序由 AdminManager 负责。
- 适用场景：插件 boot 阶段直接注入菜单项；与模块式收集（NavigationProviderInterface）并行。

```mermaid
flowchart TD
AddItem["addItem(item)"] --> CheckItem["items[item.identifier] = item"]
AddGroup["addGroup(group)"] --> CheckGroup["groups[group.identifier] = group"]
GetItem["getItem(identifier)"] --> ReturnItem["返回 items[identifier] 或 null"]
GetGroup["getGroup(identifier)"] --> ReturnGroup["返回 groups[identifier] 或 null"]
Flush["flush()"] --> Clear["清空 items 与 groups"]
```

图表来源
- [NavigationRegistry.php:55-134](file://src/Admin/NavigationRegistry.php#L55-L134)

章节来源
- [NavigationRegistry.php:28-170](file://src/Admin/NavigationRegistry.php#L28-L170)
- [AdminManagerTest.php:134-144](file://tests/Feature/Admin/AdminManagerTest.php#L134-L144)

### DTOs：导航数据结构
- NavigationItem：描述导航条目，包含标识、标签、图标、URL、分组标识、排序、徽标、所需权限、是否新标签页等。
- NavigationGroup：描述导航分组，包含标识、标签、图标、是否可折叠、排序。
- 支持 fromArray/toArray，便于从配置/数据库/插件 manifest 构建与序列化。

```mermaid
classDiagram
class NavigationItem {
+identifier : string
+label : string
+icon : ?string
+url : ?string
+groupIdentifier : ?string
+sort : int
+badge : ?string
+requiredPermission : ?string
+openInNewTab : bool
+fromArray(data)
+toArray()
+requiresPermission()
}
class NavigationGroup {
+identifier : string
+label : string
+icon : ?string
+collapsible : bool
+sort : int
+fromArray(data)
+toArray()
}
```

图表来源
- [NavigationItem.php:29-110](file://src/Admin/DTOs/NavigationItem.php#L29-L110)
- [NavigationGroup.php:24-79](file://src/Admin/DTOs/NavigationGroup.php#L24-L79)

章节来源
- [NavigationItem.php:29-110](file://src/Admin/DTOs/NavigationItem.php#L29-L110)
- [NavigationGroup.php:24-79](file://src/Admin/DTOs/NavigationGroup.php#L24-L79)

### Data：模块挂载点封装
- AdminNavigationItem：模块挂载导航条目的数据封装，包含 key、label、icon、sort、group、url、metadata。
- AdminPageDefinition：模块挂载页面的定义封装，包含 key、title、route、component、metadata。
- 两者均提供 toArray，便于序列化与传递。

```mermaid
classDiagram
class AdminNavigationItem {
-key : string
-label : string
-icon : ?string
-sort : int
-group : ?string
-url : ?string
-metadata : array
+getKey()
+getLabel()
+getIcon()
+getSort()
+getGroup()
+getUrl()
+getMetadata()
+toArray()
}
class AdminPageDefinition {
-key : string
-title : string
-route : string
-component : ?string
-metadata : array
+getKey()
+getTitle()
+getRoute()
+getComponent()
+getMetadata()
+toArray()
}
```

图表来源
- [AdminNavigationItem.php:22-109](file://src/Admin/Data/AdminNavigationItem.php#L22-L109)
- [AdminPageDefinition.php:20-87](file://src/Admin/Data/AdminPageDefinition.php#L20-L87)

章节来源
- [AdminNavigationItem.php:22-109](file://src/Admin/Data/AdminNavigationItem.php#L22-L109)
- [AdminPageDefinition.php:20-87](file://src/Admin/Data/AdminPageDefinition.php#L20-L87)
- [AdminNavigationItemTest.php:12-52](file://tests/Unit/Admin/Data/AdminNavigationItemTest.php#L12-L52)
- [AdminPageDefinitionTest.php:12-45](file://tests/Unit/Admin/Data/AdminPageDefinitionTest.php#L12-L45)

### Contracts：提供者与模块契约
- AdminManagerInterface：定义注册导航/页面提供者与聚合读取的能力。
- AdminNavigationProviderInterface/AdminPageProviderInterface：模块向后台注入导航/页面的契约。
- NavigationProviderInterface：模块级导航提供者契约，声明分组/条目与优先级。

```mermaid
classDiagram
class AdminManagerInterface {
+registerNavigationProvider(provider)
+registerPageProvider(provider)
+getNavigationItems()
+getPages()
}
class AdminNavigationProviderInterface {
+getNavigationItems() array
}
class AdminPageProviderInterface {
+getPages() array
}
class NavigationProviderInterface {
+getNavigationGroups() list
+getNavigationItems() list
+getNavigationPriority() int
}
```

图表来源
- [AdminManagerInterface.php:16-49](file://src/Admin/Contracts/AdminManagerInterface.php#L16-L49)
- [AdminNavigationProviderInterface.php:15-23](file://src/Admin/Contracts/AdminNavigationProviderInterface.php#L15-L23)
- [AdminPageProviderInterface.php:15-23](file://src/Admin/Contracts/AdminPageProviderInterface.php#L15-L23)
- [NavigationProviderInterface.php:32-65](file://src/Admin/Contracts/NavigationProviderInterface.php#L32-L65)

章节来源
- [AdminManagerInterface.php:16-49](file://src/Admin/Contracts/AdminManagerInterface.php#L16-L49)
- [AdminNavigationProviderInterface.php:15-23](file://src/Admin/Contracts/AdminNavigationProviderInterface.php#L15-L23)
- [AdminPageProviderInterface.php:15-23](file://src/Admin/Contracts/AdminPageProviderInterface.php#L15-L23)
- [NavigationProviderInterface.php:32-65](file://src/Admin/Contracts/NavigationProviderInterface.php#L32-L65)

## 依赖关系分析
- AdminManager 依赖 PanelRegistry 与 NavigationRegistry，形成“管理器-注册表”双层解耦。
- NavigationRegistry 依赖 DTOs（NavigationItem/NavigationGroup）进行数据存储与检索。
- Data 层（AdminNavigationItem/AdminPageDefinition）与 Contracts 解耦，便于模块扩展。
- 测试覆盖了 AdminManager 的关键行为：面板注册/读取、导航条目/分组注册与排序、重复注册异常。

```mermaid
graph LR
AM["AdminManager"] --> PR["PanelRegistry"]
AM --> NR["NavigationRegistry"]
NR --> NI["NavigationItem(DTO)"]
NR --> NG["NavigationGroup(DTO)"]
ANPI["AdminNavigationProviderInterface"] --> ANI["AdminNavigationItem(Data)"]
APPI["AdminPageProviderInterface"] --> APD["AdminPageDefinition(Data)"]
NPI["NavigationProviderInterface"] --> NI
NPI --> NG
```

图表来源
- [AdminManager.php:29-170](file://src/Admin/AdminManager.php#L29-L170)
- [PanelRegistry.php:25-120](file://src/Admin/PanelRegistry.php#L25-L120)
- [NavigationRegistry.php:28-170](file://src/Admin/NavigationRegistry.php#L28-L170)
- [NavigationItem.php:29-110](file://src/Admin/DTOs/NavigationItem.php#L29-L110)
- [NavigationGroup.php:24-79](file://src/Admin/DTOs/NavigationGroup.php#L24-L79)
- [AdminNavigationItem.php:22-109](file://src/Admin/Data/AdminNavigationItem.php#L22-L109)
- [AdminPageDefinition.php:20-87](file://src/Admin/Data/AdminPageDefinition.php#L20-L87)
- [AdminNavigationProviderInterface.php:15-23](file://src/Admin/Contracts/AdminNavigationProviderInterface.php#L15-L23)
- [AdminPageProviderInterface.php:15-23](file://src/Admin/Contracts/AdminPageProviderInterface.php#L15-L23)
- [NavigationProviderInterface.php:32-65](file://src/Admin/Contracts/NavigationProviderInterface.php#L32-L65)

章节来源
- [AdminManagerTest.php:47-178](file://tests/Feature/Admin/AdminManagerTest.php#L47-L178)

## 性能考量
- 注册表为内存结构，读写复杂度近似 O(1)，适合高频读取场景。
- AdminManager 在读取导航时进行一次排序（usort），时间复杂度 O(n log n)，n 为条目数量，通常规模较小，开销可控。
- 建议：
  - 控制导航条目与分组总量，避免过度膨胀。
  - 在插件/模块中尽量复用已有分组，减少重复注册。
  - 使用 fromArray/toArray 进行批量导入/导出时，注意数据校验与异常处理。

## 故障排查指南
- 重复注册面板
  - 现象：注册同一 panelId 抛出异常。
  - 处理：先调用 forget() 移除再重新注册。
  - 参考
    - [PanelRegistry.php:47-52](file://src/Admin/PanelRegistry.php#L47-L52)
    - [AdminManagerTest.php:82-91](file://tests/Feature/Admin/AdminManagerTest.php#L82-L91)
- 导航条目覆盖
  - 现象：相同 identifier 的条目后注册覆盖先注册。
  - 处理：确保 identifier 唯一，或预期覆盖行为。
  - 参考
    - [NavigationRegistry.php:57](file://src/Admin/NavigationRegistry.php#L57)
    - [AdminManagerTest.php:134-144](file://tests/Feature/Admin/AdminManagerTest.php#L134-L144)
- 导航排序
  - 现象：navigationItems()/navigationGroups() 返回按 sort 升序排列。
  - 处理：调整 sort 值以控制顺序。
  - 参考
    - [AdminManager.php:120-145](file://src/Admin/AdminManager.php#L120-L145)
    - [AdminManagerTest.php:116-130](file://tests/Feature/Admin/AdminManagerTest.php#L116-L130)
- 未注册返回 null
  - 现象：getPanel()/getItem()/getGroup() 未注册时返回 null。
  - 处理：先注册再读取。
  - 参考
    - [PanelRegistry.php:63](file://src/Admin/PanelRegistry.php#L63)
    - [NavigationRegistry.php:78-91](file://src/Admin/NavigationRegistry.php#L78-L91)
    - [AdminManagerTest.php:60-66](file://tests/Feature/Admin/AdminManagerTest.php#L60-L66)

章节来源
- [PanelRegistry.php:45-55](file://src/Admin/PanelRegistry.php#L45-L55)
- [NavigationRegistry.php:55-91](file://src/Admin/NavigationRegistry.php#L55-L91)
- [AdminManager.php:120-145](file://src/Admin/AdminManager.php#L120-L145)
- [AdminManagerTest.php:60-66](file://tests/Feature/Admin/AdminManagerTest.php#L60-L66)

## 结论
Admin 后台管理模块通过 AdminManager 将面板与导航注册表解耦，提供稳定的注册、查询与排序能力。PanelRegistry 与 NavigationRegistry 分别承担面板配置与导航结构的集中管理，结合 DTOs 与 Data 封装，满足多面板、多层级导航与页面挂载的需求。配合 Contracts，模块可灵活扩展导航与页面提供能力，适配 Filament 面板注入与权限控制。

## 附录

### API 文档与使用示例（路径指引）
- 面板注册与读取
  - registerPanel/getPanel/panels：参考
    - [AdminManager.php:63-87](file://src/Admin/AdminManager.php#L63-L87)
    - [PanelRegistry.php:45-86](file://src/Admin/PanelRegistry.php#L45-L86)
    - [AdminManagerTest.php:47-80](file://tests/Feature/Admin/AdminManagerTest.php#L47-L80)
- 导航条目注册与读取
  - addNavigationItem/navigationItems：参考
    - [AdminManager.php:96-128](file://src/Admin/AdminManager.php#L96-L128)
    - [NavigationRegistry.php:55-67](file://src/Admin/NavigationRegistry.php#L55-L67)
    - [AdminManagerTest.php:97-130](file://tests/Feature/Admin/AdminManagerTest.php#L97-L130)
- 导航分组注册与读取
  - addNavigationGroup/navigationGroups：参考
    - [AdminManager.php:108-145](file://src/Admin/AdminManager.php#L108-L145)
    - [NavigationRegistry.php:67-70](file://src/Admin/NavigationRegistry.php#L67-L70)
    - [AdminManagerTest.php:150-169](file://tests/Feature/Admin/AdminManagerTest.php#L150-L169)
- 导航项数据结构
  - NavigationItem.fromArray/toArray：参考
    - [NavigationItem.php:64-99](file://src/Admin/DTOs/NavigationItem.php#L64-L99)
- 导航分组数据结构
  - NavigationGroup.fromArray/toArray：参考
    - [NavigationGroup.php:51-78](file://src/Admin/DTOs/NavigationGroup.php#L51-L78)
- 模块挂载点封装
  - AdminNavigationItem.toArray：参考
    - [AdminNavigationItem.php:97-108](file://src/Admin/Data/AdminNavigationItem.php#L97-L108)
  - AdminPageDefinition.toArray：参考
    - [AdminPageDefinition.php:77-86](file://src/Admin/Data/AdminPageDefinition.php#L77-L86)
- 提供者与模块契约
  - AdminManagerInterface：参考
    - [AdminManagerInterface.php:16-49](file://src/Admin/Contracts/AdminManagerInterface.php#L16-L49)
  - AdminNavigationProviderInterface/AdminPageProviderInterface：参考
    - [AdminNavigationProviderInterface.php:15-23](file://src/Admin/Contracts/AdminNavigationProviderInterface.php#L15-L23)
    - [AdminPageProviderInterface.php:15-23](file://src/Admin/Contracts/AdminPageProviderInterface.php#L15-L23)
  - NavigationProviderInterface：参考
    - [NavigationProviderInterface.php:32-65](file://src/Admin/Contracts/NavigationProviderInterface.php#L32-L65)