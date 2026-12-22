# 02 原机环境档案与目录规划

**开始前**　在原机仍可使用时补录安装包来源和版本。重装后按实际盘符恢复映射。

## 三类恢复目标

| 目标 | 先找齐 | 有缺口时 |
|---|---|---|
| 精确复原 | 停服备份、原始安装资源、匹配 DLL、证书、锁文件及同批数据 | 找不到相同构建时标为未复原 |
| 兼容恢复 | 满足项目约束的版本、锁文件、站点和数据库 | 在副本测试，记录偏差 |
| 全新开发 | 选定运行时与新建项目 | 缺少历史数据时只验收新环境 |

给每个资源登记「本地已核实 / 可重新取得 / 缺失」，核对架构与哈希。版本档案仅记录当时环境，不保证历史安装包仍可下载。

准确复原要有旧程序目录或对应安装包、项目、配置和数据库。兼容重建可选项目支持的新版本，再按第 15 章重新验收。以下是原机记录，未知版本不要推测。安装程序、数据库、私钥、真实项目和 DLL 均不随指南分发。

| 组件与实测版本 | 来源及位置 | 恢复和验证 |
|---|---|---|
| Windows 10 / Windows PowerShell 5.1 | 原机系统 | 确认系统架构、账号权限和磁盘 |
| Python 3.13.17 | Windows 安装器或管理器 | 用 sys.executable 补录路径，逐项目重建 |
| Node.js 24.22.3 | x64 MSI | 核对 engines 和锁文件 |
| Git 2.56.1.windows.1 | Git for Windows | 另行恢复身份与认证 |
| VS Code 1.151.1 | 原机 D:\Program Files\Microsoft VS Code | 重装后合并设置，扩展版本另存 |
| XAMPP 控制面板 3.3.0 | 原机整目录迁移至 E:\xampp | Apache 2.4.71、MariaDB 10.11.19、phpMyAdmin 5.2.3 |
| PHP 8.5.13 | E:\xampp\php，TS x64 VS17，API 20250925 | CLI 与 apache2handler 应读同一 php.ini |
| Xdebug 3.5.3 / PHP Debug 1.40.2 | php\ext\php_xdebug.dll 与 VS Code 扩展 | 仅开发模式，Intelephense 1.18.5 |
| Composer 2.11.4 | 每用户安装，%LOCALAPPDATA%\ComposerSetup\bin | 用锁文件恢复 psr/log 3.0.2 |
| WordPress 7.2 | 原机 htdocs 根站，localhost | 网站 +00:00，PHP 启动 Asia/Shanghai，具体按业务设定 |

## 私人恢复档案

原机 2026-11-24 基线与 2026-12-22 专项分开记录。原安装包是否保留和哈希未确认。把 [空白档案](../configs/recovery-inventory.csv) 另存到私人介质，记录每个项目的运行版本、来源、目标盘符、归档位置、依赖锁和最近验证日期。[官方入口](reference.md)集中在第 18 章。

| 原机路径或端口 | 换机时联动检查 |
|---|---|
| E:\projects、D:\dev-test | 仓库 remote、虚拟环境、调试目录、脚本位置 |
| E:\xampp | httpd.conf、httpd-xampp.conf、vhosts、my.ini、PHP 路径、CA、编辑器和 Composer |
| 80 / 443 / 3306 | Apache HTTP、可选 HTTPS、数据库。端口已占用先查 PID |
| 9003 / 5500 | Xdebug 与静态预览，避免与其他服务冲突 |

保留旧盘时不要把整份 PATH 覆盖到新系统。原机曾使用本地代理，恢复联网前确认代理实际运行情况。离线安装包集中存放在独立介质，记录版本、来源与哈希。

## 恢复材料逐项核对

参照[已填写示例](../examples/recovery-inventory.csv)另存空表。先在原机记录安装源、SHA-256 和版本。每站单独登记 SQL、站点文件、uploads、表前缀、库名、域名及同批次编号，凭据只记录保管位置。查不到安装包时填「缺失」，不要推测。若已重装，在副本上补录可验证的信息。

- 精确恢复需要停服后完整的 XAMPP、Apache 配置与证书、PHP 及 ext、Xdebug DLL、CA 文件、MariaDB 程序与 my.ini、SQL 和站点文件。另存 VC 运行库安装来源和架构。
- 兼容重建记录每项版本差异。先验证依赖锁、PHP 扩展和站点，再决定是否接受新基线。无数据库或媒体的项目只记录已恢复部分。

**完成标准**　选定准确复原或兼容重建，标记所有变化的盘符、目录和端口。

[上一章 · 使用说明与恢复路线选择](quick-start.md)　·　[选择路线](quick-start.md)　·　[下一章 · 重装前备份与完整性检查](backup-checklist.md)
