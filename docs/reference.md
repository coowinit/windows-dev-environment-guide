# 18 命令速查、资源与版本记录

**开始前**　区分本机历史记录、当前模板与此次恢复的实测值。

## 配套文件校验

从指南根目录运行，检查发布清单内的文件。哈希用于发现内容变化，还需核对下载来源。只读检查，不将新环境配置强行改回旧值。

```powershell
.\scripts\verify-package.ps1
```

## 官方下载与参考

下载前核对 Windows 架构、项目版本限制和发布者。原机版本见第 02 章。链接需要联网，指南和示例报告可离线使用。

| 环境 | 官方入口 |
|---|---|
| 基础工具 | [Git](https://git-scm.com/download/win) · [VS Code](https://code.visualstudio.com/download) · [PowerShell](https://learn.microsoft.com/powershell/scripting/install/installing-powershell-on-windows) |
| 运行环境 | [Python](https://www.python.org/downloads/windows/) · [Node.js](https://nodejs.org/en/download/) · [XAMPP](https://www.apachefriends.org/download.html) · [VC++ 运行库](https://learn.microsoft.com/cpp/windows/latest-supported-vc-redist) |
| PHP 开发 | [Composer](https://getcomposer.org/download/) · [Xdebug](https://xdebug.org/download) · [WP-CLI](https://make.wordpress.org/cli/handbook/guides/installing/) |
| VS Code | [Markdown 预览](https://code.visualstudio.com/docs/languages/markdown) · [HTML 预览](https://code.visualstudio.com/docs/languages/html) · [Live Preview](https://marketplace.visualstudio.com/items?itemName=ms-vscode.live-server) |
| 项目恢复 | [venv](https://docs.python.org/3/library/venv.html) · [npm ci](https://docs.npmjs.com/cli/commands/npm-ci/) · [Composer install](https://getcomposer.org/doc/01-basic-usage.md) · [地址替换](https://developer.wordpress.org/cli/commands/search-replace/) · [虚拟主机](https://httpd.apache.org/docs/2.4/vhosts/examples.html) |

## 重装后先查路径 · 待验证

```powershell
Get-Command python,node,npm,git,code,php,mysql,composer -All | Select-Object Name,Source
python -c "import sys; print(sys.executable)"
php --ini
php -m
```

## 常用操作 · 待验证

| 任务 | 操作 | 判断依据 |
|---|---|---|
| 当前项目状态 | `git status -sb`、`git remote -v` | 路径、分支和远程正确 |
| Python 环境 | `python -m pip --version` | 指向当前 .venv |
| 前端脚本 | `npm.cmd run` | 对照 package.json |
| PHP 语法 | `php -l test.php` | No syntax errors detected |
| PHP 依赖 | `composer check-platform-reqs` | PHP 与扩展满足项目要求 |
| WordPress | `wp --info` | 解释器和 ini 正确 |
| 预览 | Markdown 按 Ctrl+K 再按 V；HTML 使用 Show Preview | 源码和结果并排核对 |
| 终端停止服务 | 前台运行的开发服务器按 Ctrl+C | 确认端口释放 |

## 2026-12-22 · Windows 联合验收

V1.5.4 沿用原机实测的 V1.5.3 检测脚本及配置。报告中的 1.5.3 是检测工具版本。186 条记录含阶段汇总项，计数按明细复算。

| 阶段 | 通过 | 警告 | 失败 | 跳过 |
|---|---:|---:|---:|---:|
| 包校验 | 1 | 0 | 0 | 0 |
| Windows Full | 59 | 0 | 0 | 4 |
| PHP、WordPress 与调试 | 118 | 0 | 0 | 3 |
| 清理盘点 | 1 | 0 | 0 | 0 |
| 合计 | 179 | 0 | 0 | 7 |

VS Code CLI 及四个扩展版本读取正常，基准扩展 16/16。PHP CLI 和 Web 各 48 项通过。Xdebug 第 7 行至第 9 行，total 为 240。首页、登录页匿名请求均为 HTTP 200。数据库实际连接与配置一致，未提供独立预期库名。

七项跳过包括 WP-CLI、GitHub 实际认证与推送、全机阶段的 Web PHP / WordPress、Codex、独立库名、WordPress 汇总及人工交互。后续专项已检查 Web PHP 和站点运行。清理盘点不证明外部备份可还原。完整重装、真实数据还原和业务操作仍需目标机器验证。

## 历史实测 · 2026-12-22 · PHP 专项与清理记录

| 检查范围 | 本机结果 |
|---|---|
| Windows XAMPP | Apache 重启正常，80/443。MySQL 面板端口 3306 |
| PHP | 8.5.13 TS x64 VS17。CLI 和 apache2handler 共用 E:\xampp\php\php.ini，Asia/Shanghai，扩展各 17/17，47 项无意外差异 |
| C01–C05 | 补建日志目录，双端写入与时区通过。Session 跨请求读写及销毁、临时目录读写、缓存变更 A → B 通过 |
| Composer | 2.11.4，psr/log 3.0.2。仅复制清单和锁文件后 install、平台检查及自动加载通过。为同机模拟恢复 |
| Xdebug | 3.5.3，PHP Debug 1.40.2。第 7 行命中，F10 到第 9 行得到 240。最终配置复核了参数，未重复断点测试 |
| 最终检测 | 工具 V1.0.1，--full --wp，36 项通过、0 警告、0 失败，退出码 0。WordPress 7.2 首页、内页、后台正常 |
| C10 | 移除 4 个旧文件，3 个项目共 52 个文件经逐文件哈希比对后归档，原目录移除。正式配置、配置副本、工具哈希通过。5 份备份仍在，清理后按名称及大小盘点 |

归档目录 D:\dev-test\archive-20261222 下保留 php-test（2 个文件）、composer-test 和 composer-restore-test（各 25 个文件）。运行浏览器断点示例时复制回独立测试目录。归档目录无法直接通过 localhost 访问。

已移除 htdocs 下的 php-env-audit.php、xdebug-env-check.php，以及 D:\dev-test 下的 php-local-check.php 和旧 php.ini。保留 .venv、php-final.ini、php-local-check-1.0.1.php、正式日志及共享临时目录。这里记录的是原机操作，其他机器先盘点，不按同名批量删除。历史工具升级为 V1.2.0，配置保持原机版本，真实项目归档和机器备份未打包。

## 2026-12-22 · Windows 实机验收与适用范围

下表依次为通过、警告、失败、跳过。原机使用 V1.5.1 Hotfix 和联合工具 1.0。V1.5.2 收录这次实测，并改进子进程调用；目前未在重装后的 Windows 上复现整套流程。

| 项目 | 实测 | 判断 |
|---|---|---|
| T04 Full | 59 / 0 / 0 / 4 | PowerShell 5.1、VS Code 1.151.1，参考扩展 16/16。端口及模块三组测试符合预期。 |
| T05–T06 合并 | 115 / 1 / 0 / 1 | 共 117 项。原始明细独立复算与汇总一致。 |
| T05 PHP | CLI 48、Web 48 均通过 | 8.5.13，17/17 扩展，47 项无意外差异，日志、Session、临时文件和 Web 缓存刷新正常。 |
| T05 WordPress | 核心 10 项通过；首页、登录页 HTTP 200 | 7.2，库名与连接一致、前缀及两个 URL 通过。站点 +00:00，请求时区 UTC，PHP 启动上海。内存 512M，限制常量 40M / 512M。 |
| T06 自动部分 | 7 → 9，total=240，最终价格 220 | 调试协议和清理通过。PHP 子进程调用 VS Code CLI 报警。T04 已独立确认安装清单，不据此断言编辑器已激活。 |
| T06 人工部分 | 1 项合并跳过 | 历史实测有编辑器断点、首页、内页及后台记录。此次未自动验证编辑器界面、登录后台、布局、媒体上传及真实表单。 |

版本变动后按实际项目复验。以上只保留汇总，无需把个人报告或数据库提交到仓库。

## 维护与记录

本版为 V1.5.4，联合工具已通过原机实测。跨机器完整恢复仍待复验。历史结果不预填。将本次日期、组件版本、安装来源、跳过原因、待办和回滚位置写入私人档案。更新应用前先备份，确认通过后再更新基线。详见[28 项复验索引](review-map.md)、[版本记录](../CHANGELOG.md)、[实测范围](validation.md)及[回归测试](../tests/README.md)。

## GitHub 发布核对

在空的临时仓库中放入解压后的内容，包含 .gitignore 和 .gitattributes。按[发布复验说明](../tests/release.md)检查首次提交和重新克隆。不要在已有工作仓库重复初始化。上传前核对私人文件已排除。核对提交并登记实测边界，建议使用独立标签 v1.5.4。源码、附带的完整 ZIP 和 ZIP 的 SHA-256 分别登记，下载后重新解压校验。

**完成标准**　本次恢复记录可追溯，下一次重装所需资料已在网站目录和仓库之外妥善保存。

[上一章 · 临时文件清理与维护](cleanup.md)　·　[选择路线](quick-start.md)
