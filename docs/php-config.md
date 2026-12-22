# 10 PHP 配置、扩展与性能优化

**开始前**　已启动选定的 XAMPP，确认 PHP 版本和配置路径。只有相同构建且依赖齐全时才考虑使用完整快照。

## 选择一条路径

| 当前状态 | 本次动作 |
|---|---|
| 原机配置哈希相同且已运行 | 跳过编辑和替换，检查日志目录并验收 |
| 同路径、同构建且 DLL 和证书齐全 | 仅做完整快照预演，确认后再替换 |
| 新版或不同路径 | 从目标自带配置合并开发片段，核对路径 |
| 少量参数变化 | 先备份，仅编辑对应键 |
| PHP 已无法启动 | 先按本章末尾用已核验备份恢复 |

以下 13 项清理过程为旧机记录。正式快照已经处理，不重复执行。

## PHP 8.5 本机复原 · 2026-12-22

使用 E:\xampp 的本地开发机。先执行下列命令核对路径。原机 WordPress 已占用 htdocs，使用下方独立测试页，无需重建 Dashboard。

```powershell
where.exe php
php -v
php --ini
$ini = 'E:\xampp\php\php.ini'
Select-String -LiteralPath $ini -Pattern '^\s*(date\.timezone|display_startup_errors|pdo_mysql\.default_socket|define_syslog_variables|zend_extension|error_log)\s*='
```

正式配置先留副本，再编辑副本或按下面的预演流程操作。

```powershell
$ini = 'E:\xampp\php\php.ini'
$bak = $ini + '.before-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.bak'
[IO.File]::Copy($ini,$bak,$false)
Get-FileHash -LiteralPath $ini,$bak
```

1. 两项哈希一致才继续。新机器优先合并 PHP 配置片段。完整配置在 configs/php/php-final.ini，仅适用于相同路径、扩展、证书和 DLL 构建。先检查第 12 章的 Xdebug DLL，缺失时不要启用加载行。已正常运行且配置一致时跳过替换。
2. 本机曾有两处时区，文件后部的 Europe/Berlin 覆盖了 Asia/Shanghai。只保留一条上海时区。合并重复 display_startup_errors，注释旧 socket、syslog 及 mysql、sybct、mssql 项。保留 mysqli、pdo_mysql 及其扩展。
3. 旧版遗留的 asp_tags、track_errors、y2k_compliance、allow_call_time_pass_reference、4 条 safe_mode、register_globals、register_long_arrays 和 3 条 magic_quotes 共 13 项逐条注释。按名称定位，保留夹在其中的 error_log 及后续 openssl、ftp 加载行。
4. 确认 E:\xampp\tmp 存在。日志目录缺失时，CLI 能打印测试标记，但日志文件无法生成。创建目录后由 PHP 自动创建文件。

```powershell
$logDir = 'E:\xampp\php\logs'
if (-not (Test-Path -LiteralPath $logDir -PathType Container)) {
    New-Item -ItemType Directory -Path $logDir -ErrorAction Stop
}
```

## PHP 模块核对 · 原机实测

WordPress 先核对 mysqli；其他 PHP 项目按需 pdo_mysql。检查 curl、mbstring、openssl、fileinfo、dom、SimpleXML、exif 及下方四项。pdo_sqlite、sqlite3 按项目选择。部分模块内置，无需重复加载。以下大文件和超时参数为本地参考，时区按项目调整。

## PHP 扩展和参数精修

本次 PHP CLI 中 gd、intl、sqlite3、zip 原未启用。先备份 `E:\xampp\php\php.ini`，搜索对应 `;extension=...`，去掉分号（已启用的不重复添加）。若没有配置或 DLL，先核对 PHP 发行包和扩展兼容性，不下载来源不明的 DLL。

```ini
extension=gd
extension=intl
extension=sqlite3
extension=zip
```

保存后重启 Apache，CLI 检测：

```powershell
php -m | Select-String '^(gd|intl|sqlite3|zip)$'
```

四项实机加载成功：gd 用于图片处理，intl 用于国际化，sqlite3 用于原生 SQLite 接口，zip 用于压缩文件。PDO SQLite 已有。

| 参数 | 修改前 CLI 实测 | 本地开发目标 | 作用 |
|---|---|---|---|
| memory_limit | 512M | 512M | 内存限制 |
| upload_max_filesize | 40M | 256M | 单文件上传 |
| post_max_size | 40M | 300M | 请求体上限 |
| max_input_vars | 1000 | 5000 | 表单输入数量 |
| date.timezone | Europe/Berlin | Asia/Shanghai | 默认时区 |
| max_execution_time | 0 | 300（Web） | 脚本执行时限 |
| max_input_time | -1 | 300（Web） | 输入解析时限 |
| error_reporting | 22527 | E_ALL | 错误报告 |
| log_errors | On | On | 错误日志 |
| display_errors | STDOUT（CLI） | On（Web） | 本地错误显示 |
| display_startup_errors | 未单独记录 | On（本地） | 启动错误显示 |

按 [PHP 配置片段](../configs/php/development.ini.example) 修改已有项，不能覆盖完整 php.ini。第 15 章提供 Web 与 CLI 参数对照。错误显示仅限本地开发。

## 选择配置来源

- 新装或不同版本按 [开发片段](../configs/php/development.ini.example) 修改目标版本已有配置。确认 E:\xampp\tmp、php\ext、php\PEAR、php\extras\browscap.ini 以及 apache\bin\curl-ca-bundle.crt 存在。检查 curl.cainfo、openssl.cafile 两处，路径不同须一起调整。
- 完整快照 configs/php/php-final.ini 含 Xdebug 加载行。没有匹配的 DLL 时，先按第 12 章放置 DLL 或另存候选副本注释该行。路径更改后须核对所有绝对路径，并重新记录候选文件哈希。
- 日志路径为 php\logs\php_error_log，Session 和上传目录为 tmp。Web OPcache 开启，CLI 关闭，validate_timestamps=1，revalidate_freq=0。先用 php -v 看是否已加载，勿重复添加加载行。

## 预演、替换与回滚 · 只在需要更换配置时执行

在指南根目录执行。脚本会使用候选配置启动 PHP，务必先检查 DLL、自动包含路径和来源。示例仅适用于匹配原机的完整快照。自制候选需换成自己核验过的路径及哈希。预演核对实际 INI、启动提示、扩展和参数变化，只输出变化的键名。

```powershell
$plan = @{
    XamppRoot = 'E:\xampp'
    Candidate = '.\configs\php\php-final.ini'
    ExpectedHash = 'D0D521C900785DF3E0E0CF2F9947E3B510D75997C188730DD2254A157FB217DD'
}
.\scripts\php-config.ps1 @plan
```

出现非预期差异先停止。新增模块确属计划内时，可在预演和正式命令均加 -AllowModuleChange。只有确认候选、正式路径、权限、独立备份无误后才执行下一条。工具会再次确认，生成独立备份和回滚文件。

```powershell
.\scripts\php-config.ps1 @plan -Apply
```

记录终端的 Backup、Rollback 和 Original SHA256。原机 Replace 的第三参数传入空值曾失败，现使用同目录唯一回滚路径。检查替换成功后 php --ini 和 php -v，再从 XAMPP 面板 Stop、Start 重启 Apache。异常时停下并查看 error.log。

若需回滚，先停止 Apache，选择刚才核验的备份作为新候选。正式配置仍可启动时，重用预演及 -Apply。若 PHP 无法启动，先将失败的 php.ini 改为唯一的 .failed 文件名，再复制已核验的备份到原路径，逐项对照哈希，检查启动信息后重启。保留原备份。

## 第二阶段 · VS Code 与独立页面

原机有 Dashboard 时可以用本地 PHPInfo 辅助核对。根站已替换时，跳过此入口，使用第 15 章工具。确认路径后将[完整设置](../configs/vscode/settings.json)中的 php.validate.executablePath、php.validate.enable 和 php.validate.run 合并到用户设置。不要覆盖个人修改。使用全新的 htdocs\php-smoke 目录创建 test.php。

```php
<?php
echo "PHP environment OK";
```

```powershell
php -l 'E:\xampp\htdocs\php-smoke\test.php'
php 'E:\xampp\htdocs\php-smoke\test.php'
```

访问 [临时页面](http://localhost/php-smoke/test.php)。仅在本机临时页面中删除分号并保存，核对“查看 → 问题”，立即恢复并重新验证。最后移除自己创建的页面。执行第 15 章基础模式，开发模式留到第 12 章之后。

## OPcache 加载分支

先看 php -v、php --ri "Zend OPcache" 和 Web 检测。若已加载，只核对参数。未加载时检查当前 PHP 构建是否内置，若发行包提供独立 php_opcache.dll，确认对应版本、架构、TS 和编译器后，才在候选副本内、Xdebug 之前启用唯一一条 zend_extension 指向该 DLL。无匹配组件时查同版发行包，暂停 dev 验收。重启后验证 Web 缓存 A → B。不要照搬其他 PHP 版本的加载行。

## 独立回滚演练

先停止 Apache，使用替换前记录的 Original SHA256 和已核实的备份路径。脚本接受 .bak，并跳过损坏的正式配置启动测试。正式 php.ini 文件必须仍存在。

```powershell
$undo=@{
 XamppRoot='E:\xampp'
 Candidate='E:\xampp\php\php.ini.before-YOUR_ID.bak'
 ExpectedHash='YOUR_ORIGINAL_SHA256'
 Rollback=$true
}
.\scripts\php-config.ps1 @undo
```

核对启动输出和两份哈希后，确需回滚才执行下一段。它将保留当前版本的新备份。

```powershell
& {
 $ErrorActionPreference='Stop'
 .\scripts\php-config.ps1 @undo -Apply
 $file=Join-Path $undo.XamppRoot 'php\php.ini'
 if((Get-FileHash -LiteralPath $file).Hash -ne $undo.ExpectedHash){throw 'Rollback not verified'}
}
```

重启 Apache，重新执行第 15 章，验证浏览器、后台和日志。若正式文件丢失，按前文手动恢复。

**完成标准**　命令行与 Web 都能运行，日志和 tmp 可写。重启后核对生效值，异常可回滚。

[上一章 · XAMPP 安装与原环境迁移](xampp-php.md)　·　[选择路线](quick-start.md)　·　[下一章 · Composer 与 PHP 项目恢复](php-tools.md)
