# 04 Windows 基础、PowerShell 与 PATH

**开始前**　普通用户打开 Windows PowerShell。编辑 hosts 或处理系统服务时才按需提升权限。

## 哪个窗口，哪个目录

Win+R 输入 powershell 打开 Windows PowerShell，输入 cmd 打开命令提示符。另装 PowerShell 7 时用 pwsh。系统 PATH 的改动需重启终端。以下操作在解压目录执行，路径换成含 index.html 的实际目录。

```powershell
$Guide = 'D:\tools\windows-dev-environment-guide'
Set-Location -LiteralPath $Guide -ErrorAction Stop
Get-Location
Test-Path -LiteralPath '.\scripts\check-environment.ps1'
$PSVersionTable.PSVersion
Get-ExecutionPolicy -List
```

Test-Path 应为 True。后续脚本从此目录运行，切换过项目时先执行 Set-Location -LiteralPath $Guide。新窗口需重设变量。原生命令后立即读取 $LASTEXITCODE。PowerShell 自身命令看错误及 $?。前置工具还没装时跳过对应检查。

## 下载脚本被阻止

审阅并确认脚本可信后，使用 `Unblock-File -LiteralPath ".\scripts\verify-package.ps1"`。不要降低全局执行策略或绕过组织策略。详见 [检测工具](environment-check.md)。


先看有效策略及各作用域。MachinePolicy 或 UserPolicy 有值时服从组织规定。AllSigned 要求可信签名，受管理电脑请联系管理员。Restricted 不允许运行脚本，仅解除下载标记无效。个人电脑获允许时可在当前窗口使用下方临时设置，关闭窗口即失效。已允许执行则跳过。

```powershell
Set-ExecutionPolicy -Scope Process -ExecutionPolicy RemoteSigned
Get-ExecutionPolicy
```

RemoteSigned 下先核对发布 ZIP 的哈希和来源，阅读脚本。对已核实、仍有下载标记的单个文件解除锁定，下例仅用于校验脚本。其他脚本按需逐个替换文件名。再返回第 01 章运行严格校验。红色异常时不要沿用之前的退出码。

```powershell
Unblock-File -LiteralPath .\scripts\verify-package.ps1
```

## 常用命令对照

| 操作 | CMD | PowerShell |
|---|---|---|
| 查找程序 | `where python` | `where.exe python` |
| 切换磁盘与目录 | `cd /d E:\projects` | `cd E:\projects` |
| PATH | `echo %PATH%` | `$env:PATH` |
| 用户目录 | `echo %USERPROFILE%` | `$HOME` |
| 激活 venv | `.venv\Scripts\activate.bat` | `.\.venv\Scripts\Activate.ps1` |
| 外部程序退出码 | `echo %ERRORLEVEL%` | `$LASTEXITCODE` |
| 目录内容 | `dir` | `Get-ChildItem` |

`RemoteSigned` 只建议用于有此需求且允许修改策略的个人机器；CurrentUser 不需要管理员权限，不代表完整的安全边界。组织组策略优先。仅需 npm 时也可直接运行 `npm.cmd` / `npx.cmd`，无需改执行策略。

下载脚本先检查内容与来源；使用以下命令查看是否存在 Zone.Identifier，再按需解除指定文件的锁定。

```powershell
Get-Item -LiteralPath ".\scripts\verify-package.ps1" -Stream *
```

PATH 修改后要重新启动终端；VS Code 可能继承旧环境，需关闭所有窗口重新打开。环境变量中只添加目录，不添加 exe 文件。外部程序 stderr 和退出码的实际案例见 [检测工具](environment-check.md) 与 [验证记录](validation.md)。

## PATH 与终端定位 · 待验证

Win+R → sysdm.cpl → 高级 → 环境变量。系统 Path 影响全机，用户 Path 影响当前用户。先备份两者，保留有用的路径，只添加需要的目录。当前进程继承启动时环境；多版本时检查实际顺序以及别名、函数和脚本的优先级。重开全部 VS Code 窗口再测。

```powershell
$PSVersionTable.PSVersion
$env:Path -split ';'
Get-Command php,python,npm -All
where.exe php
where.exe python
php --ini
python -c "import sys; print(sys.executable)"
```

如果调整过策略，恢复时按事先记录的 CurrentUser 值操作。仅当原值是 Undefined，才用以下命令撤销个人覆盖。组织策略保持不变。

```powershell
Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy Undefined
```

## 安装 Node 后再判断执行策略

如果 npm 在 CMD 正常、PowerShell 报 PSSecurityException，先检查策略。个人开发机可选择 CurrentUser RemoteSigned；组织策略不可绕过。不想改变策略时使用 npm.cmd。

```powershell
Get-ExecutionPolicy -List
Get-ExecutionPolicy -Scope CurrentUser
```

待验证 · 先记录原值，优先直接运行以下命令，成功即可跳过策略修改。

```powershell
npm.cmd --version
npx.cmd --version
```

注意 · 仅在个人电脑确有需要并获允许时单独执行，执行后复查策略并重试 npm --version。

```powershell
Set-ExecutionPolicy -Scope CurrentUser -ExecutionPolicy RemoteSigned
```

**完成标准**　能定位指南根目录，知道如何检查版本、脚本策略和实际可执行文件。

[上一章 · 重装前备份与完整性检查](backup-checklist.md)　·　[选择路线](quick-start.md)　·　[下一章 · Python 与虚拟环境](python.md)
