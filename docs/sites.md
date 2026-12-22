# 14 多网站、虚拟主机与 WP-CLI

**开始前**　单一 localhost 原址恢复可跳过。迁往 localhost 但原地址不同时，仅参考本章 WP-CLI 和地址替换，将示例目录和域名改为自己的根站。多个独立站才按全部步骤执行。先完成第 13 章隔离。每个站点对应一个独立站点目录、数据库和本地域名。

## Apache 多站点 · 待验证

以 E 盘、80 端口、IPv4 回环为例。先备份 hosts、httpd.conf 和 conf\extra\httpd-vhosts.conf。将网站入口文件放在 `E:\projects\coowin\public`，与 XAMPP 分开，先用只有站名的 index.html 测试，正式恢复前移除该测试文件。

用管理员权限编辑 `C:\Windows\System32\drivers\etc\hosts`，只增加需要且未重复的名称。请勿映射正式域名。

```text
127.0.0.1 coowin.test evodek.test coodec.test
```

检查 httpd.conf 中 `Include conf/extra/httpd-vhosts.conf` 和 `LoadModule rewrite_module modules/mod_rewrite.so` 各启用一次。核对现有监听地址和虚拟主机。以下 [配置片段](../configs/apache/httpd-vhosts.conf.example) 用于干净的本机环境。已有 *:80 配置时先统一地址组并保留首个默认站，避免匹配到错误站点。虚拟主机声明不能限制 Apache 全局监听，另核对 Listen、SSL 及 Windows 防火墙。

```apache
# 待验证 · 仅用于本机独立测试。已有默认主机时先核对，不要重复添加。
<VirtualHost 127.0.0.1:80>
    ServerName localhost
    DocumentRoot "E:/xampp/htdocs"
    <Location "/">
        Require local
    </Location>
</VirtualHost>

<VirtualHost 127.0.0.1:80>
    ServerName coowin.test
    DocumentRoot "E:/projects/coowin/public"
    <Directory "E:/projects/coowin/public">
        Options -Indexes +FollowSymLinks
        AllowOverride FileInfo
        Require local
    </Directory>
</VirtualHost>
```

复制第二个区块，分别把域名及两处目录改为 evodek.test、coodec.test 和对应的 public 目录。只启用已建目录的站点。先检查语法和主机映射，再重启 Apache。

```powershell
& 'E:\xampp\apache\bin\httpd.exe' -d 'E:\xampp\apache' -f 'conf/httpd.conf' -t
& 'E:\xampp\apache\bin\httpd.exe' -d 'E:\xampp\apache' -f 'conf/httpd.conf' -S
```

应显示 Syntax OK 和正确的域名映射。分别访问 http://localhost/ 和 http://coowin.test/ 等，确认站点没有串用。停用时撤销对应 hosts 行中的域名和虚拟主机区块，复检并重启，保留数据。需要 HTTPS 时使用本机信任的开发证书，证书 SAN 需覆盖测试域名；单独配置 443 虚拟主机和证书路径，验证无证书警告后再切换 URL。不要复制生产私钥。

## 导入独立数据库 · 待验证

1. 在本地 phpMyAdmin 新建 `coowin_local`，选与源站兼容的 utf8mb4 排序规则。创建仅允许 localhost 的独立账号，设置唯一密码，仅授予该库所需权限。
2. 检查 SQL 中的 CREATE DATABASE、USE、DROP、DEFINER 等，确认不会切换或覆盖其他库。选中新建库导入，或按第 13 章使用 CMD。核对表前缀、表数和关键记录。失败时在新的空库重试。
3. 将网站文件复制至 public。检查 wp-config.php 中 DB_NAME、DB_USER、DB_PASSWORD、DB_HOST 和 $table_prefix，替换为本地值，核对自定义配置、环境变量、对象缓存及 mu-plugins。数据库地址与账号授权主机保持一致。
4. 暂时在 wp-config.php 加载 wp-settings.php **之前**调整以下常量，已有定义直接修改。以下按单站根目录示例填写，子目录与多站点另行核对。

```php
define('WP_ENVIRONMENT_TYPE', 'local');
if (!defined('DISABLE_WP_CRON')) { define('DISABLE_WP_CRON', true); }
define('WP_HOME', 'http://coowin.test');
define('WP_SITEURL', 'http://coowin.test');
```

以上常量不会自动阻止追踪、邮件或外部任务。只调整两个 URL 也不会更新正文、媒体和序列化选项。

## WP-CLI · 可选，待验证

联网准备工具时，按 [官方 Windows 说明](https://make.wordpress.org/cli/handbook/guides/installing/) 下载并核验 wp-cli.phar，放入 `E:\tools\wp-cli`，在同一目录建立 wp.bat，内容如下。将该目录加入用户 Path，重开 PowerShell 后执行 `wp --info` 核对 PHP 路径。

```bat
@echo off
"E:\xampp\php\php.exe" "%~dp0wp-cli.phar" %*
```

完成隔离后在网站副本目录确认数据库。先核对路径和库名，再执行其余检查。

```powershell
Set-Location -LiteralPath 'E:\projects\coowin\public' -ErrorAction Stop
```

```powershell
wp config get DB_HOST
wp config get DB_NAME
wp core version
wp plugin list
wp theme list
wp db check
```

## 地址替换与最终验收 · 待验证

先再次导出本地库快照，替换示例中的源地址。以下只预演单站点迁移，保留 guid。

```powershell
wp search-replace 'https://www.example.com' 'http://coowin.test' --skip-columns=guid --dry-run
```

确认命中表、行数及域名正确后，在隔离的本地副本手动去掉 `--dry-run` 执行，复跑预演检查剩余匹配。插件自建表及其他协议需分别检查。也可使用支持序列化的迁移工具，避免直接全库文本替换。核对数据库 home 和 siteurl 后移除临时 URL 常量，确认无跳转。异常时恢复快照。

登录后台 → 设置 → 固定链接，保持原结构保存。访问首页、内页、后台及媒体，上传测试图，检查主题、插件、PHP 日志与表单隔离。404 先查 rewrite_module、.htaccess 和 AllowOverride。对照生产 PHP 版本再做兼容测试。

## 每站单独核对

用 httpd -S 确认实际映射。第 15 章指定 --web-root 和 --host，二者必须对应同一个 DocumentRoot。工具只测试回环 HTTP 根站，HTTPS、反代或子目录单独验收。迁移失败先恢复本地数据库快照，再检查 hosts 和虚拟主机，避免对错误站点重复替换。

**完成标准**　各域名返回自己的内容，后台与数据库不串站，地址替换预演已经复查。

[上一章 · WordPress 与数据库恢复](wordpress.md)　·　[选择路线](quick-start.md)　·　[下一章 · 开发环境综合验收](environment-check.md)
