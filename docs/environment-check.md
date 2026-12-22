# 15 开发环境综合验收

**开始前**　在指南根目录打开 PowerShell。下面两套检查各有用途。先核实路径，纯 PHP 测试不需要 WordPress。

本版指南为 V1.5.4，脚本和报告仍标注 V1.5.3。已验收过同一环境且无配置变化时，无需因阅读界面升级重复检测。

## Windows 真机 · 一组命令完成 T04–T06

在可信本地开发机上，从含 index.html 的原始目录打开普通 Windows PowerShell。完成第 01 章，启动 Apache 和数据库，停止 VS Code 的 Xdebug 监听。联合流程适合完整开发环境；只装部分模块请改用下方单项命令。它不会安装软件、改配置或重启服务。会写入日志、测试会话、临时 PHP 文件及私人报告。

下方整组只运行一次。确认第 13 章的数据库、邮件、支付、统计、第三方接口及网络隔离后才输入 YES。回车跳过站点。预期值来自备份档案，空白保留为 SKIP。仅使用站点副本，不输入密码。默认目标时区为 +00:00。

```powershell
& {
 $ErrorActionPreference='Stop'
 $plan=@{
  XamppRoot='E:\xampp'
  WebRoot='E:\xampp\htdocs'
  WorkRoot='D:\dev-test'
  ReportDirectory='D:\dev-reports\V1.5.4'
  SiteHost='localhost'
  SiteTimezone='+00:00'
  HttpPort=80
  HttpsPort=443
  DbPort=3306
  DebugPort=9003
 }
 .\scripts\run-windows.ps1 @plan -Interactive
 Write-Host "Exit code $LASTEXITCODE"
}
```

输出目录按时间和随机编号新建。使用 report.html 导入 combined.json。它合并全机、联合验收与清理结果，保留各阶段 SKIP，含有分项和汇总项。不要叠加各文件计数。environment-*.md 为 Windows 阶段，finish.json 含 php.json，cleanup.txt 为只读盘点。若启动前失败，先看终端首条错误。默认检查 HTTPS 端口归属，无 HTTPS 可加 -NoHttps。该端口检查不验证 TLS 或网站内容。

主机限 localhost、127.0.0.1 或 .test 根站，通过本机 HTTP 直连。HTTPS 强制跳转、子目录和多站网络需单独人工验收。自定义端口要与服务配置一致。报告保存到站点外的私人普通目录，不用链接目录。完整模式仍与原机基准对照，兼容重建的差异需要人工记录。未运行 Windows 时不可用示例替代。

每项可填 300 字以内的备注，导出进度会包含备注，勿填凭据。旧进度来自其他机器时先重置或逐条复核。完成联合检查后直接处理异常与人工项，下方命令仅用于分项复测。

## 选择检查范围

| 模式 | 实际检测 | 不包含 |
|---|---|---|
| 全机 PowerShell | PATH、工具、扩展、PHP CLI、Composer、可选端口及 Apache 语法 | 不验证数据库登录、断点、真实站点 |
| PHP base 默认 | XAMPP 的 PHP、8 个基础扩展、日志、临时目录和 Session | 不强制 Xdebug、OPcache |
| PHP dev | 原机 17 项扩展、Xdebug 参数、OPcache 实际刷新 | 不执行 VS Code 断点或 Composer 安装 |
| 加 --wp | 当前模式再加载本地 WordPress、核对主机、地址与可选业务目标 | 不证明数据库内容或全部插件可用 |

原机完整开发目标使用全机检查、PHP dev 加 --wp，再做断点及网站人工验证。只需要部分工具时在下方勾选适用范围。清单和脚本分别选择范围。下方进度可导入、导出。接受 V1.5.1 至 V1.5.4 清单 JSON，报告请另用报告查看器。

## PHP 专项 · V1.2.1

启动 Apache，确认网站目录是 localhost 或自定义 .test 的真实根目录，仅在本机执行。脚本必须在 Web 目录外。会写入两条日志，创建并尝试清理临时入口、测试 Session、缓存与临时文件。强制中断时按第 17 章检查残留。只测试 PHP 的第一条命令如下。

```powershell
$php = 'E:\xampp\php\php.exe'
& $php .\scripts\php-local-check.php --profile=base --full
$LASTEXITCODE
```

完成调试环境后选 dev。**只有已隔离的根站才加 --wp**，它会运行插件初始化，可能产生写入。运行前先人工确认数据库是本地副本。工具中指定的期望库名用于加载之后的比对，不会切换数据库。用实际值替换 wp_local 和 +00:00。没有业务目标时去掉对应参数，结果显示 SKIP。

```powershell
& 'E:\xampp\php\php.exe' .\scripts\php-local-check.php --profile=dev --full --wp --expect-db=wp_local --expect-prefix=wp_ --site-tz=+00:00 --baseline
$LASTEXITCODE
```

多站点示例。更换 XAMPP 根目录也要修改 php.exe 路径。站点根目录直接包含 wp-config.php 和 wp-load.php。只允许 localhost、127.0.0.1 和 .test，本机 HTTP 直连，不跟随跳转。工具先检查 Host 与 DocumentRoot，WordPress 加载后再核对 home 和可选 DB_NAME。

```powershell
& 'D:\xampp\php\php.exe' .\scripts\php-local-check.php --xampp-root=D:\xampp --web-root=E:\projects\coowin\public --host=coowin.test --port=80 --profile=base --wp --expect-db=coowin_local --full
```

基础扩展为 mysqli、pdo_mysql、curl、mbstring、openssl、fileinfo、dom、SimpleXML。开发模式还检查 pdo_sqlite、sqlite3、gd、intl、zip、exif、Phar、Xdebug、Zend OPcache。

工具面向 Apache 模块、PHP 8.2+、Asia/Shanghai、XAMPP 目录结构和 files 会话。--full 展开 47 项参数和扩展。扫描只覆盖简单 INI 赋值及根 .htaccess。检查 Local/Master、异常差异与 SKIP，人工确认时区、内存和插件。看到 A → B 通过后，确认 Tracked temporary files removed。第 18 章的 36 项通过属于 V1.0.1 历史记录，新版不强求同一计数。

## 全机检查与报告 · V1.5.3

```powershell
.\scripts\check-environment.ps1 -XamppRoot 'E:\xampp' -CheckLocalServices -ReportDirectory "$env:TEMP\dev-environment-reports"
$LASTEXITCODE
```

按需加 -CheckHttps。默认端口 80、3306，可选 443。TCP 连通后尝试核对监听 PID 和程序路径，权限不足或 MariaDB 使用其他程序名时需人工核对。需保留完整目录供脚本读取扩展清单。Composer 探测 composer.bat，WP-CLI 探测 wp.bat。项目采用其他启动器时另行核实。

打开 [报告查看器](../report.html) 选择输出目录最新 environment-*.json。报告保存在本机临时目录，长期留档请复制到私人目录。可分别打开全机和 PHP JSON，每次查看一份。报告按明细重新统计，可筛选，打印完整报告。真实报告分享前检查路径和账号信息。

## 如何判断恢复完成

| 返回值 | 本版全机与 PHP 工具 | 下一步 |
|---|---|---|
| 0 | 已执行检测没有 FAIL 或 WARN | 复核跳过项、手动项目和目标站点 |
| 1 | 有 WARN，无 FAIL | 确认环境差异或需修正项 |
| 2 | 存在 FAIL 或参数错误 | 先解决首个相关失败 |
| 无 SUMMARY 或脚本异常 | 运行未完成 | 检查路径、执行策略、模块或权限 |

历史全机 V1.3 的 1 代表失败，勿混用。手动勾选只表示本人复核。切换模块会改变分母，工具输出不会自动改变清单。进度取决于当前浏览器本地存储，迁移设备前另存结果。

## 数据协议

Version、GeneratedAt、Summary、Results；每项包含 Name、Status、Detail、Advice。页面依据明细重新计算统计，支持 UTF-8 BOM，未知模块归入其他，未知状态或缺失明细字段拒绝导入。报告大小限制 5 MB、最多 10000 条。PASS/WARN/FAIL/SKIP 分别为通过/警告/失败/跳过。

## T04 · 选择 Windows 模块

Full 检查原机工具，Basic 检查 Git 和编辑器，Web 增加 PHP、Composer、Apache、数据库和可选 WP-CLI。自选时 -Modules 取代预设，支持 Python、Node、Git、Editor、PHP、Composer、Apache、Database、WPCLI。Xdebug、WordPress 运行和断点仍按 T05、T06 验收。指定 -Exact 可将 PHP 路径、Apache 语法、目录和端口归属异常升级为失败。Git 凭据管理器未安装可跳过，需自行验证认证方式。

```powershell
.\scripts\check-environment.ps1 -Profile Web -XamppRoot 'E:\xampp' -HttpPort 80 -DbPort 3306 -CheckLocalServices -Exact -ReportDirectory "$env:TEMP\dev-environment-reports"
$LASTEXITCODE
```

自选示例只检两项。HTTPS 检查需另外加 -CheckHttps 和 -HttpsPort 443。检查进程不证明证书或数据库登录成功。

```powershell
.\scripts\check-environment.ps1 -Modules @('Git','Editor')
```

## T05 · 站点与原机基准

确认站点是隔离副本，已核实真实连接和表前缀，禁用外部业务与 WP Cron。替换下方库名、表前缀和时区。--baseline 在两端逐项显示原机资源、错误报告和会话等目标差异，版本差异提示 WARN。基础模式仍要求 XAMPP 路径、日志和上海时区，默认跳过原机资源限制。47 项跨端比较与基准核对分别判断。目标是重现历史本地环境，旧配置不作为公网推荐。

```powershell
$report=Join-Path $env:TEMP ('php-check-'+[guid]::NewGuid().ToString('N')+'.json')
& 'E:\xampp\php\php.exe' .\scripts\php-local-check.php --profile=dev --full --baseline --wp --expect-db=wp_local --expect-prefix=wp_ --site-tz=+00:00 "--json=$report"
$LASTEXITCODE
$report
```

仅写入新文件。报告中的 WordPress overall 汇总启动、当前连接的 SELECT DATABASE()、配置库名、前缀、home/site URL、时区、计划任务及启动期间最后一条 PHP 错误变化。缺少目标会产生 SKIP；该汇总不代表 PHP 全部通过。加载未到达 WordPress 时查 Web suite incomplete，不能判通过。检查期间仍需人工查看日志，工具不保证识别每条警告。

## 可选捷径 · 一份报告复核 T05 与部分 T06

适配原机 E:\xampp、localhost 的 HTTP 根站、80 端口、9003 调试端口及站点时区 +00:00。可改用参数 --xampp-root、--web-root、--host、--port、--db-port、--debug-port、--report-dir、--expect-db、--expect-prefix、--site-tz，均用 --名称=值，含空格时给整个参数加引号。独立调用只查编辑器用 --editor-only。先关闭 VS Code 的调试监听。自动测试会短暂监听本机 9003、创建并清理随机测试入口、写入日志及测试会话。仅在可信的本地开发副本执行。先在指南根目录完成第 01 章校验。

```powershell
& 'E:\xampp\php\php.exe' .\scripts\finish-check.php
```

默认跳过 WordPress。**仅在第 13 章的本地数据库、业务接口和外部网络隔离确认完成后**，才改用下方命令。两者选一。--isolated 只表示操作者已确认，不能自动隔离插件或阻止邮件。

```powershell
& 'E:\xampp\php\php.exe' .\scripts\finish-check.php --isolated --site-tz=+00:00
```

联合工具从 wp-config.php 的常规字面量判定本机连接。只有显式传入预期库名、前缀和时区时才分别核验这些目标。明确不匹配会在加载站点前停止。无法识别的配置或非本地库地址会提醒并跳过。数据内容按第 13 章对照。报告写入 D:\dev-reports\V1.5.3\Finish 的独立子目录。用 report.html 导入 finish.json，包含 PHP 分项。同目录 php.json 是未合并的 PHP 结果，不要相加。PHP report 通过只证明计数与退出码匹配。真实界面与登录等保留为 SKIP。

协议测试命中第 7 行、单步至第 9 行读取 240，与 VS Code 界面测试分开。若要在编辑器复测，等脚本结束后按第 12 章操作。

## T06 · 实机收尾

按第 12 章验证第 7 行命中和 F10 后 total 为 240。按第 13 章验证登录、文章、媒体、表单及业务隔离。第 17 章清理后导出进度到私人介质。不适用项写明原因，异常和待验证项不算完成。

**完成标准**　记录环境、工具版本、实际已测、跳过与待确认项。通过后再清理。

[上一章 · 多网站、虚拟主机与 WP-CLI](sites.md)　·　[选择路线](quick-start.md)　·　[下一章 · 故障排查与解决方法](troubleshooting.md)
