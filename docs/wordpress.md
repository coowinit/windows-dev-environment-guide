# 13 WordPress 与数据库恢复

**开始前**　仅恢复你有权操作的本地副本。先完成以下隔离，再打开旧网站或执行任何加载 WordPress 的命令。

## 先备好对照表 · 完成隔离、导入后再执行查询

使用[站点对照表](../configs/site-recovery.csv)每站保留一对记录。选择正确本地库，按实际表前缀修改 wp_。与备份时使用相同的统计口径。文章和页面按全部状态统计，最新文章按已发布记录统计。

```sql
SELECT DATABASE(), COUNT(*) AS table_count FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE';
SELECT post_type, COUNT(*) FROM wp_posts WHERE post_type IN ('post','page','attachment') GROUP BY post_type;
SELECT MAX(post_date) FROM wp_posts WHERE post_type='post' AND post_status='publish';
SELECT COUNT(*) FROM wp_users;
SELECT option_name, option_value FROM wp_options WHERE option_name IN ('stylesheet','template','active_plugins');
```

另核对上传文件数和总体积、主题及插件。媒体记录数与磁盘文件数分别进行前后比较。存在差异先检查库名、前缀、备份时间和外部存储。无独立证据填「待验证」。

## 先隔离，再打开网站 · 待验证

仅在独立本地副本操作。先将网站文件、uploads、数据库及原配置做同批次备份。使用脱敏数据。首次启动、访问页面或执行加载 WordPress 的 WP-CLI 命令之前，先断开外网或限制测试环境出站访问，确认没有生产数据库连接、缓存、共享存储或计划任务。不要将 SQL、密钥、归档和备份放进站点根目录。

- 在本地副本移除正式 GTM、GA4、广告标签和硬编码统计脚本，检查主题、插件、缓存和服务端转发。必要时使用单独测试属性。先清理本地缓存。
- 禁用真实 SMTP、客户通知、CRM、Webhook、支付和第三方 API，换成本地收件箱或沙盒。移除正式密钥，暂停本地自动任务。仅阻止浏览器请求无法隔离服务器发信。
- 使用独立浏览器配置。首次访问保持隔离，F12 → Network，保留日志并刷新，筛查 gtm.js、gtag、collect、正式域名和自定义代理。检查本地提交和邮箱点击，确认 generate_lead、emailclick 未发往正式属性，核对后端日志及本地收件箱。发现正式请求先停止，清除配置再测。仅允许本机访问，关闭公网映射；搜索引擎可见性设置只能辅助。

## A · 原 htdocs 和数据库均保留

1. 先备份两者。检查 E:\xampp\htdocs 下 wp-load.php、wp-config.php、wp-content\uploads。找到 DB_NAME、DB_HOST、DB_USER 和 $table_prefix，人工确认全是本地配置，不复制密码到报告。
2. 通过本机 phpMyAdmin 打开同名库。用实际表前缀替换下方 wp_，核对本地站点。核对数据库和备份日期后再启动站点。已正常的站点不重复导入。
3. 确认没有跳转到正式域名，登录后台，按本章末尾验收。若计划保留多个站点，先进入第 14 章设置独立站点。

```sql
SELECT DATABASE(), VERSION();
SELECT option_name, option_value FROM wp_options WHERE option_name IN ('home','siteurl');
SELECT post_type, post_status, COUNT(*) FROM wp_posts GROUP BY post_type,post_status;
SELECT COUNT(*) AS users_count FROM wp_users;
```

## B · 网站文件和 SQL 恢复 localhost

- 把原 htdocs 完整保存在网站根目录以外。先用新的空 htdocs，复制同批次站点文件和隐藏的 .htaccess，注意避免多套一层目录。保留原文件副本。
- 在 phpMyAdmin 建一个全新的空库 wp_local，选择兼容排序规则。创建仅有该库所需权限的本地用户。核对导入文件中的 USE、DROP、CREATE DATABASE 和 DEFINER。导入失败时重新建空库，不在半导入库上反复重试。
- 更新站点副本的 wp-config.php 中数据库连接、表前缀、本地域名和缓存配置。若原地址不同，在加载 wp-settings.php 前临时设置 WP_HOME 与 WP_SITEURL 为 `http://localhost`，已定义时修改原行。按第 14 章用实际网址替换，处理完再移除临时地址定义。多站网络、子目录安装需要单独方案。

## 新库恢复操作卡 · 仅适用 B 或 C 的站点副本

1. 在本机 phpMyAdmin 主页先看服务器地址、端口和版本。点「数据库 → 新建数据库」，示例 wp_local，按源库选择兼容排序规则。核对左栏新库无表，已存在同名库时另起名称。
2. 由有权限的本地管理员进入「用户账户 → 添加用户账户」。使用独立用户名，主机选本地 localhost，生成独立密码并私下保管。全局权限留空。保存后点该用户「编辑权限 → 数据库」，只对新库分配所需权限。典型读写用 SELECT、INSERT、UPDATE、DELETE，建表及升级另需 CREATE、ALTER、INDEX、DROP 等，按导入及项目需要限定。无权限时请本地管理员建库。不要把管理员连接写入站点。
3. 检查导出中的切库与删除指令，确认本地副本。用受限账户选中目标库 → 导入 → 选择同批 SQL 或兼容的压缩文件 → 核对字符集和 SQL 格式 → 执行。过大时按下节 CMD 导入解压后的 SQL。错误时保存首条错误，停止后换空库重试。
4. 在目标库 SQL 页执行本章开头的查询。按实际前缀核对文章、用户、网址、表数和媒体日期。编辑站点副本 wp-config.php 的 DB_NAME、DB_USER、DB_PASSWORD、DB_HOST 和表前缀。仅单站原网址恢复可跳过地址迁移。多域名进入第 14 章。
5. 首次请求前断开外部连接，关闭真实邮件和接口，并在加载 wp-settings.php 前核对 DISABLE_WP_CRON 已为 true。按需使用 WP_HTTP_BLOCK_EXTERNAL，浏览器和其他网络客户端仍须单独隔离。检测工具不会代写或预定义常量。任何冲突先修正副本中原有定义，不重复追加。

## 导出与试导入 · 在 CMD 执行

优先通过 phpMyAdmin 导出 SQL，或使用与服务器兼容的 mysqldump；重要数据库备份应验证可导入。每次指定不存在的新输出文件，重定向会覆盖同名文件。以下为 CMD 示例，替换用户名、库名与备份路径，不在命令中填写密码：

```cmd
mysqldump -u YOUR_USER -p --single-transaction YOUR_DATABASE > "D:\private-backups\site.sql"
```

先创建独立测试库，检查 SQL 中的 USE、DROP 和建库指令，再使用对应权限账户导入（不要覆盖原生产库）：

```cmd
mysql -u YOUR_USER -p YOUR_TEST_DATABASE < "D:\private-backups\site.sql"
```

确保备份目录存在、导出命令成功，检查 SQL 文件与导入结果。`--single-transaction` 主要保证事务型表的一致性；非事务表或并发 DDL 需单独考虑停写等措施。Windows PowerShell 5.1 的重定向编码可能改变 SQL 文件，以上命令使用 CMD。

WordPress 网站文件与数据库成套恢复，核对 wp-config.php、数据库账号权限、站点 URL、固定链接、媒体、插件及主题；迁移 URL 时避免直接替换序列化数据。不要盲目覆盖 mysql/data，也不要将数据库或完整 phpinfo 上传 GitHub。生产 PHP 版本与本地 8.5 不同的项目需独立兼容测试。

## 现有 WordPress 站点 · 原机实测

已有可用站点时无须重新导库。先隔离正式接口，再按第 15 章执行 --full --wp，并访问首页、内页和后台。应用加载后 PHP 进入 UTC，网站时区由后台“设置 → 常规”单独决定。原机站点 +00:00，与 PHP 启动时的上海时区相差 8 小时。保留业务时区，避免影响排期。

实测 WordPress 7.2 请求内存 512M，WP_MEMORY_LIMIT 40M，WP_MAX_MEMORY_LIMIT 512M。以当前请求值判断。WP_DEBUG 和 WP_DEBUG_LOG 关闭，display_errors 开启，错误报告从 30719 调整为 4983。仅记录本机开发状态，不作为公网配置。

## 隔离后的地址核对

在 phpMyAdmin 选中目标空库导入的站点，手工核对 wp_options 的 home、siteurl 和后台“设置 → 常规”的时区。若数据库地址已正确但仍外跳，先查临时常量、重定向插件和缓存。登录失败先确认站点根路径及 Cookie 域，使用独立浏览器会话。检查上传目录、备份日期和站点写权限。操作限本地副本。

## 人工验收 · 保留证据

| 操作 | 合格依据 | 失败优先排查 |
|---|---|---|
| 检查数据库、表前缀、记录数 | 与来源同一批次，文章和用户数量合理 | 连接、前缀、导入错误 |
| 首页、文章、后台登录 | 无外跳，链接、账户正确 | home、siteurl、Cookie、缓存和 HTTPS |
| 媒体库及新上传 | 历史图片能开，测试图片可上传再删除 | uploads、权限、临时目录与大小限制 |
| 固定链接、主题、插件 | 页面布局及导航正常，无新增关键报错 | 重写规则、PHP 兼容、日志 |
| 仅在隔离环境测试表单 | 本地收件箱收到，正式分析和业务系统无请求 | 前端标签与服务端通知分开查 |

检查第 15 章输出的站点地址、数据库名匹配状态、时区和内存。自动检测不能代替这些人工操作。

**完成标准**　已确认目标站点和数据库、访问及媒体功能，正式业务接口保持隔离。

[上一章 · Xdebug 安装与断点调试](xdebug.md)　·　[选择路线](quick-start.md)　·　[下一章 · 多网站、虚拟主机与 WP-CLI](sites.md)
