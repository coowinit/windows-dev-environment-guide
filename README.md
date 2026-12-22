# Windows 开发环境搭建与恢复指南

[本版 8 项阅读体验更新及历史修订](CHANGELOG.md) · [历史 24 项修正](docs/revisions-151.md) · [本地发布复验](tests/release.md) · [实测范围](docs/validation.md)

先读第 01 章并校验完整目录。已合入 Windows 全机检测修复。原机实测与本版回归分开记录，重装时请在目标机器复验。

**V1.5.4 · 独立恢复正式发布版 · 2026-12-22**

完整解压到网站根目录之外，用浏览器打开 [index.html](index.html)。无需 npm install 或启动服务器。安装软件、下载依赖、访问远程仓库以及外部参考资料需要联网。恢复站点前先做隔离。

| 目标 | 操作入口 |
|---|---|
| 只重装系统、整机迁移或全新安装 | [选择恢复路线](docs/quick-start.md) |
| 保护原机资料 | [版本档案](docs/environment-baseline.md) · [备份盘点](docs/backup-checklist.md) |
| 已有站点 | [本机 WordPress](docs/wordpress.md) · [独立虚拟主机](docs/sites.md) |
| 验收 | [两套检测与退出码](docs/environment-check.md) · [Windows 与 PHP 报告](report.html) |
| 脚本清单 | [执行与副作用](scripts/README.md) · [回归测试](tests/README.md) |

**版本范围**　本版沿用经 Windows 实机验证的 1.5.3 检测工具。2026-12-22 联合报告为 179 通过、0 警告、0 失败、7 跳过。VS Code CLI 调用已通过，独立库名核对和人工操作等未验收。新版独立测试范围见[验证记录](docs/validation.md)。Windows 全新重装、真实远程写入及完整跨机器迁移仍需目标机器验证。

本包未包含软件安装包、商业网站代码、SQL、原机私有备份、真实凭据及 Xdebug DLL。configs/php/php-final.ini 是 E 盘本机快照，只在匹配环境使用。私人资料保存在本包之外。对脚本和依赖先审阅再执行。预览脚本不会自动安装或替换配置。不要将整个指南作为网站目录提供服务。

## 阅读操作

滚动时目录标示当前章节，小屏可点顶部「目录」。代码块的「自动换行」仅影响显示，所有代码块共享偏好。首页的继续阅读入口只定位到上次章节，不改变验收清单。浏览器存储不可用时仍可离线阅读。更换目录或浏览器前先导出进度。

## 真机验收

按第 01 章核对发布 ZIP 和脚本后，直接复制[第 15 章](docs/environment-check.md)第一组命令。浏览器打开 report.html 导入 combined.json。此流程在站点根短暂写入测试文件，先确认是本地副本。原机外的路径需要调整。图形界面、真实业务和正式 GitHub 推送仍由操作者核实。

## 章节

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

[28 项复验索引](docs/review-map.md) · [更新记录](CHANGELOG.md) · [文件校验清单](SHA256SUMS.txt)
