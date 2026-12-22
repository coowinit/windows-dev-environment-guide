# 11 Composer 与 PHP 项目恢复

**开始前**　第 10 章通过。安装和下载依赖需要网络，先检查代理和证书。

## Composer 安装与检查

用 [Composer 官方安装器](https://getcomposer.org/download/) 的 Composer-Setup.exe，选择 `E:\xampp\php\php.exe`。重开终端，核对输出中的 PHP 版本与路径。diagnose 会联网，代理或证书异常先检查系统时间、代理及 CA 配置，保留 TLS 校验。

```powershell
where.exe php
where.exe composer
composer --version
composer diagnose
```

原机选仅当前用户安装，Developer mode 未勾选。若安装器检测到系统代理，确认它仍可用，不照抄旧端口。

## 在空目录验证依赖

以下示例需要联网，写入当前用户的独立新目录。若目录已存在则停止，另选空目录。PHP 8.1+ 可用此例。看到 `Composer OK` 即说明自动加载成功。

```powershell
$demo = Join-Path $HOME 'composer-demo'
New-Item -ItemType Directory -Path $demo -ErrorAction Stop
Set-Location -LiteralPath $demo -ErrorAction Stop
```

确认提示符在新目录后执行。

```powershell
composer require psr/log
if ($LASTEXITCODE) {throw 'Require failed. Stop before autoload test.'}
php -r "require 'vendor/autoload.php'; echo interface_exists('Psr\Log\LoggerInterface') ? 'Composer OK' : exit(1);"
        if ($LASTEXITCODE) {throw 'Autoload failed'}
```

## 恢复 PHP 项目

原机将 composer.json 和 composer.lock 复制到另一空目录，不复制 vendor。执行下方命令，再运行上方自动加载测试，得到 Composer OK。两次均使用 psr/log 3.0.2。

在可信项目根目录核对 composer.json、composer.lock、scripts 和插件。已有锁文件时用 install 重建 vendor。缺锁时先查仓库或备份，update 会重算版本。若缺 ext- 模块，按 `php --ini` 找配置，启用匹配模块后重试。

```powershell
composer install
if ($LASTEXITCODE) {throw 'Install failed'}
composer check-platform-reqs
if ($LASTEXITCODE) {throw 'Platform mismatch'}
```

## 第二个空目录 · 验证锁文件恢复

如需模拟同机恢复，回到第一个例子的 composer-demo 终端执行。旧目录存在时停止，另选新目录。真实项目应按照自身依赖和测试入口验收。

```powershell
& {
    $ErrorActionPreference = 'Stop'
    $src = Join-Path $HOME 'composer-demo'
    $dst = Join-Path $HOME 'composer-restore-demo'
    New-Item -ItemType Directory -Path $dst | Out-Null
    foreach ($n in 'composer.json','composer.lock') {
        Copy-Item -LiteralPath (Join-Path $src $n) -Destination $dst
    }
    Push-Location -LiteralPath $dst
    try {
        if (Test-Path vendor) { throw 'Target not empty' }
        composer install
        if ($LASTEXITCODE) { throw 'Install failed' }
        composer check-platform-reqs
        if ($LASTEXITCODE) { throw 'Platform mismatch' }
        if ((Get-FileHash .\composer.lock).Hash -ne (Get-FileHash (Join-Path $src 'composer.lock')).Hash) { throw 'Lock changed' }
        php -r "require 'vendor/autoload.php'; echo interface_exists('Psr\Log\LoggerInterface') ? 'Composer OK' : exit(1);"
        if ($LASTEXITCODE) {throw 'Autoload failed'}
    } finally { Pop-Location }
}
```

下载失败保留锁文件，核对实际选用的 PHP、curl、CA 文件及代理是否仍在运行。原机使用每用户安装，安装器检测到的代理只适用于原机。不要依赖旧用户名下的 Composer 路径。

## 业务项目入口

在项目根检查 composer.json 的 scripts、插件和 README。先恢复本地 .env，核对沙盒连接、缓存和密钥来源。用 composer run-script --list 确认入口，按项目要求执行初始化与测试。未核实数据库前不要运行迁移或种子。安装失败查首个缺失扩展和实际 CLI，保留 lock，不用 update 代替 install。自动加载失败或未显示 Composer OK 即停止。

**完成标准**　第二个目录重新生成 vendor，平台检查通过、锁文件一致，显示 Composer OK。

[上一章 · PHP 配置、扩展与性能优化](php-config.md)　·　[选择路线](quick-start.md)　·　[下一章 · Xdebug 安装与断点调试](xdebug.md)
