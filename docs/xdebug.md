# 12 Xdebug 安装与断点调试

**开始前**　需要做 PHP 断点调试才执行。基础路线可直接进入第 13 或 15 章。

## 先匹配 DLL，再修改配置

```powershell
php -v
php --ini
php -i | Select-String '^(Architecture|Thread Safety|Compiler|PHP API|PHP Extension Build|Zend Extension Build|extension_dir)'
Select-String -LiteralPath 'E:\xampp\php\php.ini' -Pattern '^\s*(zend_extension|extension\s*=.*xdebug|xdebug\.)'
```

确认 Apache conf\extra\httpd-xampp.conf 中的 PHP 模块加载路径与当前 CLI 构建匹配。必要时在第 10 章仅允许本机访问的 test.php 中临时使用 `<?php echo PHP_VERSION, " / TS=", PHP_ZTS, " / bits=", PHP_INT_SIZE*8, " / ", php_ini_loaded_file();`，用后删除。不要凭 Windows 位数推断 PHP 构建。

原机 8.5 / x64 / Thread Safety Enabled / VS17 对应 PHP 8.5 TS x64 VS17。Disabled 对应 NTS，不与 TS 混用。下载后核对来源、架构、版本和发布方提供的校验值，私人记录 Get-FileHash 的结果。先备份同名 DLL。Apache 模块路线按 TS 选择。若站点已能正确加载则跳过安装步骤，直接验收。

## Xdebug 3 · 可选，原机通过

原机使用 PHP 8.5.13 TS x64 VS17、Xdebug 3.5.3、PHP Debug 1.40.2。先用 `php -v` 及上述 Web 信息 分别核对 PHP 主次版本、架构、Thread Safety 和编译器。按 [Xdebug 下载表](https://xdebug.org/download) 选择全部匹配的 Windows DLL，无匹配项就暂停。不要上传完整 PHPInfo。

1. 备份 Web 实际加载的 php.ini。把 DLL 放到对应 ext 目录，以下示例将文件命名为 php_xdebug.dll。已有 Xdebug 时先检查旧配置，避免重复加载。
2. 在 OPcache 后合并 [调试配置](../configs/php/xdebug.ini.example)，只在本机开启。

```ini
; 仅限本机，按实际 DLL 名修改，放在 OPcache 之后
zend_extension="E:/xampp/php/ext/php_xdebug.dll"
xdebug.mode=debug
xdebug.start_with_request=trigger
xdebug.client_host=127.0.0.1
xdebug.client_port=9003
xdebug.discover_client_host=0
```

3. 重启 Apache，用第 15 章开发模式工具检查 Web PHP 的 Xdebug 及 debug 模式。CLI 另用 `php --ri xdebug` 检查。若 Apache 无法启动，恢复备份、查看 Apache error.log，核对 DLL 与 PHP 构建。
## 新建或恢复断点项目

在指南根目录执行。若从归档恢复，先检查 .vscode 和文件内容，跳过新建命令。复用项目时不要覆盖已有文件。

```powershell
& {
 $ErrorActionPreference='Stop'
 $d='E:\xampp\htdocs\php-test'
 if(Test-Path -LiteralPath $d){throw 'Review existing project'}
 New-Item -ItemType Directory -Path "$d\.vscode" | Out-Null
 Copy-Item -LiteralPath .\examples\php-test\debug.php -Destination $d
 Copy-Item -LiteralPath .\configs\vscode\launch.json.example -Destination "$d\.vscode\launch.json"
 php -l "$d\debug.php"
 if ($LASTEXITCODE){throw 'Syntax check failed'}
}
```

VS Code 打开 `E:\xampp\htdocs\php-test`，安装并启用 PHP Debug。已按上述命令创建时直接核对监听项。手工恢复才把 [启动模板](../configs/vscode/launch.json.example) 合入项目 `.vscode/launch.json`，已有配置只追加 configurations 数组中的对象。

```json
{
  "version": "0.2.0",
  "configurations": [
    {"name": "Listen for Xdebug", "type": "php", "request": "launch", "hostname": "127.0.0.1", "port": 9003}
  ]
}
```

## 浏览器断点验收 · 原机通过

1. 核对刚刚创建或恢复的独立项目。启动文件保存为 .vscode/launch.json。仅信任已检查的独立项目。
2. 从左侧图标打开“运行和调试”，选择 Listen for Xdebug 并按 F5。快捷键冲突时使用菜单。用下面命令确认监听进程为 Code、地址为 127.0.0.1。

```powershell
Get-NetTCPConnection -LocalPort 9003 -State Listen |
    Select-Object LocalAddress,LocalPort,OwningProcess,@{Name='Process';Expression={(Get-Process -Id $_.OwningProcess).ProcessName}}
```

3. 先看[普通页面](http://localhost/php-test/debug.php)，应出现 PHP Debug Test OK。在第 7 行乘法处设置断点，打开[触发调试](http://localhost/php-test/debug.php?XDEBUG_TRIGGER=1)。浏览器等待时切回编辑器。第 7 行尚未赋值，price 为 120、quantity 为 2。按一次 F10 到第 9 行，total 为 240。
4. 按 F5 继续，预期最终价格 220。Shift+F5 停止监听。测试完成后将项目移出 Web 根目录。原机记录到第一次 F10，后续计算结果按示例推算。

未命中时依次核对监听、Web 端 DLL 与触发参数、项目绝对路径。若已归档，需要先恢复测试目录。

## 启动失败或无法命中

CLI 执行 php --ri xdebug；无法加载先核对 DLL 名称、编译器、位数、运行库、扩展目录和重复加载行。Apache 失败先撤回新增配置。快捷键冲突可从“查看 → 运行和调试”打开面板，再用“运行 → 启动调试”。工作区受限时核对来源后只信任测试目录。未监听时先解决端口问题。

**完成标准**　能命中第 7 行并单步到第 9 行，调试停止后浏览器可正常完成请求。

[上一章 · Composer 与 PHP 项目恢复](php-tools.md)　·　[选择路线](quick-start.md)　·　[下一章 · WordPress 与数据库恢复](wordpress.md)
