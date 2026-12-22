# 03 重装前备份与完整性检查

**开始前**　需要可读的私人备份介质。已重装时将本章当作缺失项清单，不写入旧盘。

本清单是重装前的人工准备指南，不是本次已经执行的自动备份记录。备份应放在不会被格式化的磁盘和另一个独立介质中；不要只依赖同一硬盘。真实配置、网站数据及报告不得放入公开仓库。

| 检查 | 对象 | 位置示例 | 恢复原则 |
|---|---|---|---|
| [ ] | 开发项目 | `E:\projects`（实际项目路径为准） | 保留隐藏的 `.git`、未提交文件和本地分支 |
| [ ] | Python 项目 | 源码、requirements.txt 或 pyproject.toml 与锁文件 | 重建 .venv，不复制旧解释器环境 |
| [ ] | Node.js 项目 | 源码、package.json、package-lock.json | 按项目要求恢复依赖，不备份 node_modules |
| [ ] | Git | `%USERPROFILE%\.gitconfig`、其他 include 配置 | 检查路径与身份后合并；重新认证 |
| [ ] | VS Code | `%APPDATA%\Code\User\settings.json`、keybindings.json、snippets | 先备份新环境配置，再按需合并 |
| [ ] | VS Code 扩展 | vscode-extensions.txt | 记录 ID，按需重装 |
| [ ] | XAMPP | 程序目录及 Apache、PHP、MariaDB 配置 | 同版本迁移；检查绝对路径、服务与依赖 |
| [ ] | PHP | `E:\xampp\php\php.ini` | 按目标版本合并，不盲目覆盖 |
| [ ] | Apache | `E:\xampp\apache\conf` | 核对虚拟主机、证书路径、端口及 DocumentRoot |
| [ ] | MariaDB | 实际使用的 my.ini、SQL 导出 | 优先逻辑备份，验证可导入 |
| [ ] | WordPress | 网站文件、uploads、wp-config.php、数据库 SQL | 文件和数据库同批次备份，保护密码 |
| [ ] | Windows PATH | 用户和系统 PATH、工具实际路径 | 仅恢复需要且存在的目录 |
| [ ] | 登录与密钥 | GitHub、主机、SSH、API 等 | 使用安全渠道单独保管，重新认证 |

## 已重装 · 只读取旧备份

不要将新环境导出到旧盘。先在另一介质复制现有备份。通过第 01 章检查后，在指南根目录对备份副本执行下列只读示例。站点目录应直接包含 wp-config.php。每站依次对应一份 SQL；按自己的目录和批次替换。

```powershell
$plan=@{
 Root='F:\private-backup'
 WordPressSites=@('projects/demo')
 SqlFiles=@('demo.sql')
}
.\scripts\check-backup.ps1 @plan
$LASTEXITCODE
```

核对 wp-config.php 非空，主题、插件和 uploads 目录存在，比较文件数与字节数。外部存储或确认无本地媒体的站点可加 `-ExternalMediaSites @('projects/demo')`，另核对远端备份。空目录会提醒复核。按下方 ExpectedHashes 示例加入独立记录的 SQL 哈希。将[站点对照表](../configs/site-recovery.csv)复制到私人目录填写。无原始记录时标记未知，不用现有文件反推原始哈希。第 13 章试导入后再核实业务数据。

## 重装前 · 生成独立备份

下方导出和保存清单的动作在原机完成。已重装者仅参考目录布局及只读核对命令，跳过写入备份盘的命令。

## 实用命令（PowerShell）

在私人备份目录中执行，勿在公开仓库运行导出命令：

```powershell
code --list-extensions | Set-Content -Encoding UTF8 vscode-extensions.txt
[Environment]::GetEnvironmentVariable('Path','User')
[Environment]::GetEnvironmentVariable('Path','Machine')
```

在各 Git 项目根目录使用 `git status`、`git branch -vv` 检查未提交内容与未推送提交。仅远程仓库不能替代这些本地数据的备份。数据库导出方法见 [数据库恢复](wordpress.md)。

## 重装前最终确认

- [ ] 核对安装目标磁盘和分区，避免误格式化数据盘。
- [ ] 在独立介质打开几个实际文件，核对大小和目录数量；重要数据库在独立测试库验证导入。
- [ ] 确认能够登录 GitHub 等必要账户，保留双因素认证恢复方式。
- [ ] 私人配置和密钥加密存放；不要上传完整 phpinfo、数据库 SQL、Token 或真实报告。
- [ ] 记录软件版本、安装路径及项目最低运行版本。



## 保管位置

| 处理方式 | 数据和位置 |
|---|---|
| 私人加密备份 | .env、.env.local、wp-config.php、SQL、SSH 私钥和 config、私有证书、认证恢复方式。不要提交，即使仓库私有。 |
| 审核后随项目保存 | .editorconfig、composer.json、应用的 composer.lock、脱敏 .env.example、项目 .vscode/launch.json 和 settings.json。排除凭据与个人绝对路径。 |
| 系统配置单独备份 | C:\Windows\System32\drivers\etc\hosts、Apache conf\extra\httpd-vhosts.conf、SSL 配置、证书路径、Xdebug 配置。恢复时比对后合并。 |
| 可重建 | 有完整依赖声明、锁文件和可用来源时重建 vendor、node_modules 和 .venv。手工改过的依赖先保留差异。 |

## 私人介质布局示例

```text
F:\private-backup
  projects\demo\                 含隐藏文件和同批 uploads
  xampp\php\php.ini              及完整程序和 ext
  xampp\apache\conf\httpd.conf
  database\demo.sql
  settings\extensions-versioned.txt
  settings\recovery-inventory.csv
```

先用 Get-FileHash 对原始导出文件取值，存到独立介质。将示例哈希替换为原始值，多个站点将所有文件名列入 SqlFiles，并为每个文件加一项哈希。目录和哈希键相对备份根，SqlFiles 只写所选数据库目录直属文件名。压缩 SQL 的哈希必须取自同一压缩文件。

```powershell
$plan = @{
 Root='F:\private-backup'
 DatabaseDir='database'
 RequireSql=$true
 SqlFiles=@('demo.sql')
 ExpectedHashes=@{'database\demo.sql'='YOUR_SOURCE_SHA256'}
}
.\scripts\check-backup.ps1 @plan
$LASTEXITCODE
```

目录外的示例 SQL 不计数。未列出站点名时仅盘点并提示 WARN。0 只证明所选项目满足文件检查，不能证明备份可导入。先按第 13 章在隔离空库试恢复并比对数据，再决定是否重装。

## 只读盘点 · 先验证再格式化

建议在备份根目录建立 projects、xampp、database、settings 四个子目录。先停止站点业务写入并导出数据库，再退出数据库及 Apache 后复制程序目录。不要在唯一副本上直接启动服务。下面路径都相对备份根目录，按实际布局调整。先读第 04 章的脚本说明，先确认根目录和子目录不是链接。脚本只在终端列出结果，路径也属于私人信息。

```powershell
$root = 'F:\private-backup'
.\scripts\check-backup.ps1 -Root $root -Required @('projects','xampp','database','settings','xampp\php\php.ini') -HashFiles @('xampp\php\php.ini','xampp\apache\conf\httpd.conf') -RequireSql -SqlFiles @('demo.sql')
$LASTEXITCODE
```

脚本统计文件、大小、依赖清单、非空 SQL/SQL.GZ 和选定文件哈希，跳过链接。项目不含数据库时去掉 -RequireSql、-SqlFiles 和 SQL 哈希项，并调整 -Required 清单。压缩包需先解压到私有位置。0 表示所列检查通过，1 需复核，2 有缺失，红色异常代表检查中断。对比源文件哈希，检查隐藏文件和未提交改动，按第 13 章在隔离空库试导入。另存版本清单。

```powershell
& {
 $file='F:\private-backup\settings\extensions-versioned.txt'
 $ids=@(code.cmd --list-extensions --show-versions)
 if($LASTEXITCODE -or !$ids.Count){throw 'Inventory unavailable'}
 $ids | Out-File -LiteralPath $file -Encoding UTF8 -NoClobber -ErrorAction Stop
}
```

**完成标准**　已在另一介质验证项目文件、数据库恢复和账号找回方式。缺失项记录清楚。

[上一章 · 原机环境档案与目录规划](environment-baseline.md)　·　[选择路线](quick-start.md)　·　[下一章 · Windows 基础、PowerShell 与 PATH](powershell.md)
