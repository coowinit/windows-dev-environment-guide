# Windows 开发环境搭建与恢复指南

**Windows Development Environment Guide**

面向 Windows 本地开发者，尤其是 PHP、WordPress 与 Web 开发人员的独立恢复手册。将环境搭建、配置管理、项目备份、迁移恢复、综合验收与日常维护串联起来，减少系统重装或更换电脑时的重复工作。

[![Release](https://img.shields.io/badge/Release-v1.5.4-blue)](https://github.com/coowinit/windows-dev-environment-guide/releases/tag/v1.5.4)
![Platform](https://img.shields.io/badge/Platform-Windows-blue)
![Guide](https://img.shields.io/badge/Guide-18%20Chapters-green)

[最新正式版](https://github.com/coowinit/windows-dev-environment-guide/releases/latest) · [快速开始](docs/quick-start.md) · [更新记录](CHANGELOG.md) · [实测记录](docs/validation.md)

## 项目定位

本项目不是一键安装器，而是一套可独立保存、离线阅读、按步骤执行并复验的开发环境恢复指南。

| 使用场景 | 恢复目标 |
| --- | --- |
| 系统重装 | 保留项目与备份，重建系统工具及运行环境 |
| 整机迁移 | 在新机器恢复工具、配置、项目和数据库 |
| 全新安装 | 从零搭建开发环境，并建立新的环境基线 |
| 日常维护 | 检查配置、排查故障、维护备份和验证环境 |

## 核心能力

- **基础开发环境**：Windows、PowerShell、PATH、Python、Node.js、npm、Git、GitHub、VS Code。
- **PHP 开发环境**：XAMPP、Apache、PHP、MariaDB、Composer、Xdebug。
- **网站恢复**：WordPress、数据库、多站点、虚拟主机及 WP-CLI。
- **配置与备份**：环境档案、配置模板、备份盘点、PHP 配置预演及回滚。
- **综合验收**：Windows 全机检测、PHP 专项检测、联合报告及只读清理盘点。
- **离线工作台**：18 章指南、11 个验收模块、24 项验收清单，支持进度、备注、导入与导出。

## 快速开始

1. 前往 [Releases](https://github.com/coowinit/windows-dev-environment-guide/releases)，获取对应版本的完整文件。若独立发布 ZIP 尚未上传，可下载对应标签的 Source code ZIP。
2. 如使用独立发布 ZIP，先核对 Release 中对应的外部 SHA-256；GitHub 自动生成的源码 ZIP 不使用该外部哈希。
3. 完整解压到网站根目录之外的独立目录，保留目录结构。
4. 从解压目录打开 PowerShell，审阅校验脚本后执行：

   ```powershell
   .\scripts\verify-package.ps1 -Strict
   ```

5. 使用浏览器打开 [index.html](index.html)，先阅读第 01 章，选择恢复路线。
6. 按章节操作，最后完成[综合验收](docs/environment-check.md)。

阅读指南不需要 npm install 或本地服务器。安装软件、下载依赖、访问远程仓库和外部资料仍需联网。

## V1.5.4 正式版

发布日期：2026-12-22。独立恢复正式发布版，沿用已经过 Windows 原机实测的 V1.5.3 核心检测工具及配置。

本次主要改善阅读体验：目录滚动高亮与自动跟随、当前章节定位、顶部阅读进度、返回顶部、代码视觉换行及偏好记忆、移动端目录和继续阅读。

阅读位置与验收进度独立保存；代码换行不改变复制的原始命令。浏览器存储不可用时仍可离线阅读，更换目录或浏览器前建议导出验收进度。

详见 [V1.5.4 Release](https://github.com/coowinit/windows-dev-environment-guide/releases/tag/v1.5.4) 与 [CHANGELOG.md](CHANGELOG.md)。

## 文档导航

01. [使用说明与恢复路线选择](docs/quick-start.md)
02. [原机环境档案与目录规划](docs/environment-baseline.md)
03. [重装前备份与完整性检查](docs/backup-checklist.md)
04. [Windows 基础、PowerShell 与 PATH](docs/powershell.md)
05. [Python 与虚拟环境](docs/python.md)
06. [Node.js 与 npm](docs/nodejs.md)
07. [Git 与 GitHub](docs/git-github.md)
08. [VS Code 安装、配置与扩展](docs/vscode.md)
09. [XAMPP 安装与原环境迁移](docs/xampp-php.md)
10. [PHP 配置、扩展与性能优化](docs/php-config.md)
11. [Composer 与 PHP 项目恢复](docs/php-tools.md)
12. [Xdebug 安装与断点调试](docs/xdebug.md)
13. [WordPress 与数据库恢复](docs/wordpress.md)
14. [多网站、虚拟主机与 WP-CLI](docs/sites.md)
15. [开发环境综合验收](docs/environment-check.md)
16. [故障排查与解决方法](docs/troubleshooting.md)
17. [临时文件清理与维护](docs/cleanup.md)
18. [命令速查、资源与版本记录](docs/reference.md)

## 配套工具

| 工具 | 用途 |
| --- | --- |
| [verify-package.ps1](scripts/verify-package.ps1) | 文件完整性校验 |
| [check-backup.ps1](scripts/check-backup.ps1) | 只读备份盘点 |
| [install-extensions.ps1](scripts/install-extensions.ps1) | VS Code 扩展检查及按需安装 |
| [php-config.ps1](scripts/php-config.ps1) | PHP 配置预演、备份、替换与回滚 |
| [check-environment.ps1](scripts/check-environment.ps1) | Windows 全机检测 |
| [php-local-check.php](scripts/php-local-check.php) | PHP 专项检测 |
| [finish-check.php](scripts/finish-check.php) | PHP、WordPress 与调试联合验收 |
| [run-windows.ps1](scripts/run-windows.ps1) | Windows 一键联合验收 |
| [check-cleanup.ps1](scripts/check-cleanup.ps1) | 只读清理盘点 |
| [report.html](report.html) | 离线查看 JSON 检测报告 |

具体参数、默认行为及副作用见 [脚本使用说明](scripts/README.md)。联合验收请使用第 15 章第一组命令，按实际路径调整，并在隔离的本地站点副本运行。完成后打开 report.html 导入 combined.json。

## 验收与验证边界

2026-12-22 Windows 原机联合验收记录：

| 阶段 | PASS | WARN | FAIL | SKIP |
| --- | ---: | ---: | ---: | ---: |
| 包校验 | 1 | 0 | 0 | 0 |
| Windows Full | 59 | 0 | 0 | 4 |
| PHP、WordPress 与调试 | 118 | 0 | 0 | 3 |
| 清理盘点 | 1 | 0 | 0 | 0 |
| **合计** | **179** | **0** | **0** | **7** |

186 条记录包含阶段汇总项。已执行项目通过率为 100%，不代表全部恢复场景均已验证。VS Code CLI 已通过，独立预期数据库名、真实 GitHub 推送及人工业务操作等仍需复核。

V1.5.4 的离线界面、内部链接、报告解析、脚本语法和本地发布复验范围见 [实测记录](docs/validation.md)、[测试说明](tests/README.md) 与 [发布复验](tests/release.md)。完整 Windows 重装、真实数据恢复和跨机器迁移仍需在目标机器验收。

## 仓库结构

```text
windows-dev-environment-guide/
├── index.html          # 离线指南首页
├── report.html         # 检测报告查看器
├── assets/             # 页面样式与交互资源
├── docs/               # 专项文档与验证记录
├── configs/            # 配置模板、快照及恢复清单
├── scripts/            # 检测与辅助恢复脚本
├── examples/           # 脱敏示例
├── tests/              # 回归测试与发布复验
├── SHA256SUMS.txt      # 文件完整性清单
├── CHANGELOG.md        # 版本更新记录
└── README.md           # 项目入口
```

## 安全与使用边界

- 本项目不包含第三方软件安装包、商业网站源码、真实 SQL、私人备份、真实凭据或 Xdebug DLL。
- [php-final.ini](configs/php/php-final.ini) 是 E 盘原机配置快照，仅在匹配环境使用；其他机器应按实际版本、路径及扩展调整。
- 恢复前保留独立备份；加载 WordPress 前隔离外部连接和计划任务。验收可能在站点根短暂写入测试文件。
- 先审阅脚本与依赖。预览不会自动安装或替换配置，清理盘点不会删除文件。
- 不要将整个指南部署为网站目录，也不要提交个人报告、凭据及业务数据。

## 版本管理与长期维护

V1.5.4 为当前正式发布基线。后续以实际使用反馈、软件版本变化、故障修复及恢复验证为主，不盲目扩展自动安装功能。

主分支文档可继续维护；已发布标签及原始发布包保持独立。修改受校验文件时同步更新文件清单，并按发布流程重新复验；原 ZIP 的外部哈希不得用于修改后的文件。

[历史 24 项修正](docs/revisions-151.md) · [28 项复验索引](docs/review-map.md) · [文件校验清单](SHA256SUMS.txt) · [全部 Releases](https://github.com/coowinit/windows-dev-environment-guide/releases)
