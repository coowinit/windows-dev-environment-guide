# 09 XAMPP 安装与原环境迁移

**开始前**　先按第 13 章隔离已保留的网站，再启动服务。先检查端口和运行库。选择一条路线，不要覆盖已有目录。

## 选择发行包之前

需要与原机完全一致时，先找完整的停服副本及对应运行库。仅有网站源码或 SQL 时，在空目录兼容重建，保留备份并记录版本偏差。不要假定一个 XAMPP 安装程序能同时提供本机记录的 Apache、MariaDB、PHP 和 Xdebug。首次部署新项目可跳过旧数据迁移。

## 安装或迁移前

```powershell
Get-NetTCPConnection -State Listen | Where-Object LocalPort -in 80,443,3306 | Select-Object LocalAddress,LocalPort,OwningProcess
Get-Service | Where-Object Name -Match 'apache|mysql|maria'
```

确认冲突进程归属。缺少 VC 运行库时按构建架构从 [Microsoft 运行库说明](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist) 获取。无需默认注册为服务。测试前保留未修改的旧目录副本。

## A、B、C 的分界与换盘查找

A 保留旧盘，先做第二份副本，再核对盘符与服务。B 先校验备份并还原到空目录，缺程序或 DLL 时转 C。C 用兼容发行包装到新目录，逐项移植配置。仅有源码时不能恢复文章、账号和媒体。先核对 PHP、数据库和插件兼容范围，保留版本差异清单。

以下只查文件和行号。替换目标根目录和旧根目录，先检查不可读文件。禁止全目录自动替换。历史备份、数据库文件和二进制文件不参与修改。

```powershell
$root='D:\xampp'
$conf=@("$root\apache\conf","$root\mysql\bin","$root\php")
Get-ChildItem -LiteralPath $conf -File -Recurse -Include *.conf,*.ini |
 Select-String -SimpleMatch 'E:\xampp','E:/xampp' |
 Select-Object Path,LineNumber
```

| 位置 | 核对后再启用 |
|---|---|
| httpd.conf、httpd-xampp.conf | ServerRoot、DocumentRoot、Directory、PHPIniDir、LoadFile、LoadModule |
| vhosts、httpd-ssl.conf | 站点、日志、证书和私钥文件路径 |
| my.ini | basedir、datadir、tmpdir、端口、日志。核实实际加载的配置 |
| php.ini | ext、Zend 扩展、CA、日志、上传、Session、include_path |
| Windows 和编辑器 | 服务启动路径、PATH、VS Code PHP 配置、Composer、wp.bat |

修改后先用新路径运行 httpd -d 和 -f 指定根目录及配置做 -t、-S 检查。第 15 章同时传新路径给两个工具。

## 路线 C · 全新安装，待验证

1. 从 [Apache Friends](https://www.apachefriends.org/download.html) 选择 Windows 安装包，先核对生产 PHP 和数据库兼容性。历史 8.5.13 是迁移快照。若所需版本不在下载页，不混换整套 DLL。遇到运行库提示按程序架构和构建要求从微软安装对应 VC++ Redistributable。
2. 先检查 80、443、3306 占用。保留旧目录、服务配置和 SQL，选择一个全新空目录（示例 `E:\xampp`）。安装 Apache、PHP、MySQL 组件（核对实际 MariaDB 版本）和 phpMyAdmin。FTP、邮件、Tomcat 及注册系统服务按需跳过。
3. 打开 xampp-control.exe，启动 Apache 和 MySQL。只允许本机访问，核对控制面板状态与日志。访问 http://localhost/dashboard/ 和 <http://localhost/phpmyadmin/>，登录后在 SQL 页执行下方只读查询，记录实际服务器版本。按第 13 章创建独立测试库。
   
```sql
SELECT VERSION(), CURRENT_USER();
```

4. 跳过迁移段，继续下方 PATH、PHP 扩展和测试流程。若缺少 Dashboard，先确认发行包及文档根目录，用实际 PHP 测试页验收。

## 路线 A / B · 原机保留或整套迁移

本次从其他电脑复制 E:\xampp，先备份 htdocs 和数据库（优先逻辑导出，物理复制须停库且版本兼容）。盘符不同时先调整路径并核对 setup_xampp.bat 是否适用。先完成下方语法检查，再用控制面板启动 Apache 和 MySQL。保留站点无需 Dashboard，完成隔离后再访问。

```powershell
& "E:\xampp\apache\bin\httpd.exe" -t
& "E:\xampp\php\php.exe" -v
& "E:\xampp\php\php.exe" --ini
& "E:\xampp\php\php.exe" -m
```

## PATH 配置

Win+R 输入 sysdm.cpl → 高级 → 环境变量 → 用户 Path，新增 E:\xampp\php 和 E:\xampp\mysql\bin。重启终端与 VS Code。

```powershell
php -v
where.exe php
php --ini
mysql --version
mysqldump --version
```

## 浏览器与服务核验

干净安装用 [Dashboard](http://localhost/dashboard/) 和 [phpMyAdmin](http://localhost/phpmyadmin/)。若根目录已是 WordPress，检查站点映射并按第 10 章使用独立测试页。多站点按第 14 章逐个验证。旧盘上的程序存在不等于服务已注册。服务启动后再核对 PID 和实际端口。

```powershell
& 'E:\xampp\apache\bin\httpd.exe' -d 'E:\xampp\apache' -f 'conf/httpd.conf' -S
& 'E:\xampp\php\php.exe' -i | Select-String '^(Architecture|Thread Safety|Compiler|PHP Extension Build|Loaded Configuration File)'
```

迁移启动失败时查看 apache\logs\error.log、MariaDB 错误日志和 my.ini 路径。如原数据库版本不明，保留完整原件，使用兼容环境导出 SQL 后在新空库恢复，禁止直接覆盖 data。

**完成标准**　Apache 与数据库服务稳定，CLI 路径指向目标目录，实际数据库版本与授权账号可核对。

[上一章 · VS Code 安装、配置与扩展](vscode.md)　·　[选择路线](quick-start.md)　·　[下一章 · PHP 配置、扩展与性能优化](php-config.md)
