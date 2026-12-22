# 01 使用说明与恢复路线选择

**开始前**　确认这是本地开发机，保留旧目录和备份。先核对 ZIP，再完整解压并双击 index.html。示例中的路径按机器替换。

## 阅读提示

左侧目录随当前章节更新。窄屏点顶部「目录」跳转。顶部细线只表示阅读位置，第 15 章清单单独记录验收。代码默认按宽度折行，点击「自动换行」可切换所有代码框，复制始终保留原文。重新打开首页时可选择继续阅读或忽略。浏览器无法保存本地偏好时，换行选择仅在当前页面有效。

## 从零开始 · 先验证下载文件

下载 Release 附件，保留原 ZIP。以下示例假设 ZIP 位于 D:\dev-test。先在普通 Windows PowerShell 中运行，核对独立发布信息中的完整哈希。文件名或路径不同先修改第一行。哈希不同就停止，重新取得原附件。GitHub 自动生成的源码压缩包字节不同。

```powershell
$zip='D:\dev-test\windows-dev-environment-guide-V1.5.4.zip'
(Get-FileHash -LiteralPath $zip -Algorithm SHA256 -ErrorAction Stop).Hash
```

确认一致后，用资源管理器解压到空目录，不与旧版合并。切换到包含 index.html 的文件夹。每次开新窗口都重新定位。运行第 15 章联合检查前无需逐一重复各章已完成的检测。

| 顺序 | 章节 | 进入下一阶段的条件 |
|---|---|---|
| 1 | 01–03 | 包已核实，备份批次及缺失项已记录 |
| 2 | 04 | 终端、权限、实际目录和 PATH 正确 |
| 3 | 05–08 | 所需语言、编辑器及仓库可用 |
| 4 | 09–12 | 服务、PHP、依赖、可选调试通过 |
| 5 | 13–14 | 隔离副本、数据库及媒体对应 |
| 6 | 15 | 保存综合报告，查看异常及跳过项 |
| 7 | 16–17 | 修正并复测，临时入口已清理 |
| 8 | 18 | 私下保存版本、验收记录和回滚位置 |

B 路线缺少旧程序时可直接在第 09 章改走 C。选择路线后勾选「包含多站点」查看第 14 章。第 16 章仍可访问。

## 第一次使用 · 先定位，再校验

完整解压到网站外。打开含 index.html 的文件夹，在资源管理器地址栏输入 powershell 回车。以下命令只读。若第一项为 False，先检查是否多套了一层目录。

```powershell
$Guide = (Get-Location).Path
Test-Path -LiteralPath .\scripts\verify-package.ps1
$PSVersionTable.PSVersion
Get-ExecutionPolicy
Get-ExecutionPolicy -List
```

先检查 MachinePolicy、UserPolicy。受管设备或 AllSigned 环境按组织要求处理。个人机器若为 Restricted 且允许执行本地脚本，可仅在当前窗口运行 `Set-ExecutionPolicy -Scope Process -ExecutionPolicy RemoteSigned`。确认外部哈希、来源及脚本内容后，仅处理本包 scripts 直属的受阻脚本。无下载标记时不做改动。

```powershell
Get-ChildItem -LiteralPath .\scripts -File -Filter '*.ps1' | ForEach-Object {
    if (Get-Item -LiteralPath $_.FullName -Stream Zone.Identifier -ErrorAction SilentlyContinue) {
        Unblock-File -LiteralPath $_.FullName -ErrorAction Stop
    }
}
```

现在执行校验。若无完整汇总，或遇到红色错误，即使旧退出码为 0 也应停止。

```powershell
.\scripts\verify-package.ps1 -Strict
$LASTEXITCODE
```

本版原始目录应为 67 个清单项（加上清单自身共 68 个文件），0 个异常，退出码 0。报告请另存包外。恢复路线筛选突出主要步骤，搜索覆盖全部章节；多站点可单独勾选，排障保留在各路线中。首次验收按第 15 章选择范围，尚未完成 Windows 实测时保留待验证。

## 先选路线，再执行命令

| 手头有什么 | 第一件事 | 恢复顺序 |
|---|---|---|
| 准备重装 | [先备份](backup-checklist.md)，在第二介质试读和试导入 | 02 → 03，验证后再重装 |
| A · 只重装系统，D、E 盘还在 | 记录盘符和目录，保留 .git，不重新初始化 | 02 → 04–08 → 09 迁移 → 10–13 → 15 |
| B · 换电脑，有成套备份 | 核对文件和 SQL 是否来自同一批，先在副本操作 | 02–08 → 09 迁移或新装 → 10–13 → 15 |
| C · 全新电脑，只有源码 | 先找回依赖锁、环境变量、数据库和上传文件 | 02 → 04–08 → 09 新装 → 10–13 → 15 |
| 多站点 | 第 13 章先完成隔离，按第 14 章创建域名映射 | 13 → 14 → 每站分别验收 |
| 环境已可用 | [综合验收](environment-check.md)或[按症状查找](troubleshooting.md) | 15 → 16 → 17 |

没有 SQL、上传文件或未推送的代码时，只能恢复现有资料覆盖的部分。不要用空站覆盖原站。无法确认生产连接是否隔离时停在第 13 章的首次访问之前。

## 重装后快速入口

1. [确认盘符和版本](environment-baseline.md)，[核对 PATH](powershell.md)。没有 E 盘先确定实际安装根目录。
2. 逐项恢复 [Python](python.md)、[Node](nodejs.md)、[Git](git-github.md)、[编辑器](vscode.md)。没有对应项目可跳过语言模块。
3. [启动服务](xampp-php.md) → [PHP 基础配置](php-config.md) → [Composer](php-tools.md) → [可选断点](xdebug.md)。此时先做第 15 章纯 PHP 检查。
4. [恢复站点](wordpress.md)，必要时[建立多站点](sites.md)。最后[检查实际功能](environment-check.md)、[清理临时页面](cleanup.md)、[保存恢复记录](reference.md)。

## 阅读约定

在 PowerShell 中先用 Set-Location 切换到解压后含 index.html 的目录，脚本示例均以此为起点。每个代码框标注执行环境。CMD 与 PowerShell 不混用，INI、JSON、PHP 代码写入指定文件。占位符 YOUR_…、OWNER、REPO 和示例盘符必须替换。复制整段之前先读完，出现失败停止本段。安装器、依赖、远程认证需要网络，阅读指南与查看示例报告可离线完成。

**完成标准**　能说明选择哪条路线、恢复目标及仍缺的资料。

[选择路线](quick-start.md)　·　[下一章 · 原机环境档案与目录规划](environment-baseline.md)
