# 16 故障排查与解决方法

**开始前**　保留原始错误和最近一次成功记录。一次只变更一项，重跑受影响的检查。

## 联合检查速查

| 输出 | 处理 |
|---|---|
| Inventory unavailable / empty inventory | 在同一用户的新窗口执行 code.cmd --list-extensions --show-versions。先查 CLI 路径与退出码 |
| Missing reference manifest | 重新解压完整包，核对 configs/vscode/extensions.txt |
| Independent ... mismatch | 先核对独立档案、选定站点和配置，不尝试改库名来消除报错 |
| WordPress skipped / unchecked | 核对隔离、站点路径、数据库地址、预期值及动态配置 |
| Local debugger port unavailable | 停止自己的 VS Code 调试监听，保留 Apache；不要强制结束未知进程 |
| Missing or ambiguous | 查看前面首次异常，核对报告目录、PHP 启动输出与写入权限 |
| 进度不同 | 先导出当前记录，确认来源和机器后再导入。导入会替换现有进度 |

## 现场排查 · 2026-12-22

| 症状 | 核对与处理 |
|---|---|
| 日志只在终端显示 | 检查 E:\xampp\php\logs 是否存在，按第 10 章补建。通过 CLI 和 Web 实际标记确认写入 |
| 两端均报 PDO 驱动缺失 | 检查工具版本。V1.0 误将下划线替换成空格。用 V1.2.1 和 php -m 核对 pdo_mysql、pdo_sqlite |
| 修改后仍是 Berlin | 查找全部启用的 date.timezone，保留一个，重启 Apache。应用加载后的 UTC 单独判断 |
| 替换文件提示路径格式不合法 | 临时文件与正式配置放同一目录，使用明确、唯一的回滚文件路径 |
| 断点后浏览器转圈 | 看 VS Code 是否暂停在断点。F10 查看下一行，F5 继续执行 |

记录真实问题，优先最小改动。

## 命令无法识别

检查 PATH 和实际安装位置，重新启动终端。两条 Git 命令粘贴成一行会报 no action specified，逐条执行。

```powershell
where.exe git
where.exe code
```

## VS Code 权限冲突

Another instance of Code is already running as administrator：保存文件，关闭所有 VS Code 窗口，必要时结束残留进程，以普通用户重新打开。

## 扩展下载失败

socket hang up / ECONNRESET：取消批量任务，检查网络与代理，通过图形界面逐个安装；不要关闭 TLS 校验。

```powershell
code --list-extensions
```

## 认证取消

User canceled device code authentication：先检查账号列表，再按需重新登录。

```powershell
git credential-manager github list
```

## 临时配置反复出现

设置同步或 Postman 可能重新写入旧配置和临时指令路径。备份后清理，不删除云端数据；检查扩展是否重新生成。

## 路径不存在

测试目录已删除不代表运行环境故障。重新创建空测试目录即可。

## Codex 暂缓

本次安装未成功，未纳入基础验收；不影响其他工具，后续单独研究。

## Apache 检测误报与退出码

`httpd.exe -t` 可将 Syntax OK 写到 stderr；应结合原生程序退出码判定。preview.3 修复后实机返回 Exit 0: Syntax OK。详见 [环境检测](environment-check.md)。


## 实际故障速查

| 现象 | 排查与处理 | 验收 |
|---|---|---|
| Python 出现多个路径 | 检查 WindowsApps 别名、sys.executable | 实际解释器符合预期 |
| npm.ps1 PSSecurityException | 检查执行策略；按需 CurrentUser RemoteSigned 或 npm.cmd | npm / npx 返回版本 |
| 下载 PS1 未签名 | 审阅可信脚本，检查 Zone.Identifier，仅解除该文件锁定 | 脚本正常执行 |
| VS Code 恢复旧扩展 | 暂停同步、人工精简，不清除云端数据 | 核对原机 13 项和新增 3 项 |
| Postman 临时路径警告 | 备份设置后删除确认失效的指令路径 | 配置无对应警告 |
| PHP 扩展缺失 | 确认加载 php.ini，启用匹配扩展，重启 Apache | CLI 和 Web 分别核验 |
| XAMPP 复制后路径错误 | 核对 ServerRoot、配置和端口，先备份 | httpd -t、实际站点、phpMyAdmin |
| Apache Syntax OK 却被判 WARN | stderr 不等于失败，检查实际退出码 | preview.3 实机 Exit 0 |
| 多个正常工具突然 FAIL | 检查检测脚本退出码作用域回归，不盲目重装工具 | preview.3 50 PASS / 0 FAIL |

以上包含本次实际问题与针对迁移风险的建议排查；不表示所有潜在异常都已实机复现。

## 端口与进程 · 待验证

80 / 443 常用于 Apache，3306 用于数据库，5500 用于 Live Server，3000 / 5173 / 8000 常见于开发服务器，9003 用于 Xdebug 3 的编辑器监听。按实际配置为准。

```powershell
Get-NetTCPConnection -State Listen | Where-Object { $_.LocalPort -in 80,443,3306,5500,3000,5173,8000,9003 } | Select-Object LocalAddress,LocalPort,OwningProcess
```

把下方 1234 换成查询到的 PID。先确认程序路径和服务名称，不直接结束进程。

```powershell
Get-Process -Id 1234 | Select-Object Id,ProcessName,Path
```

## 按症状定位 · 待验证

| 现象 | 处理与复核 |
|---|---|
| Apache 启动后立即停止 | 查 apache/logs/error.log、httpd -t、端口及 DLL。经确认后从所属控制面板停止冲突服务或调整 Listen、虚拟主机和访问地址，再检查当前站点。 |
| MariaDB 启动异常 | 看控制面板日志、my.ini 的 datadir 和 port、服务占用和权限。先保护停库副本，避免删除日志或覆盖 data。恢复后实际登录并查询测试库。 |
| 网站跳转正式域名 | 保持隔离。查 hosts、httpd -S、home/siteurl、HTTPS 强制规则及缓存。 |
| Composer 报 ext 缺失 | 核对 php --ini 和 php -m，确认 CLI 解释器，补齐匹配的扩展后运行平台检查。 |
| npm ci 报错 | 检查终端所在目录、锁文件、Node 版本和项目 .npmrc，不直接删除锁文件。 |
| ModuleNotFoundError | 核对 sys.executable、pip 路径及 VS Code 解释器，恢复到同一个项目环境。 |
| GitHub 404 或拒绝推送 | 核对私库 URL、账户授权、分支保护和团队权限。先 fetch 查看远程变化。 |
| 静态预览空白 | 打开项目根目录，F12 看 Console 和 Network 中的 404，检查资源相对路径；PHP 改走 Apache。 |

## 新版常见中断点

| 输出 | 处理 |
|---|---|
| Host 或 DocumentRoot 不匹配、HTTP 404 | 停止 WordPress 测试，核对第 14 章 httpd -S、端口和实际根目录 |
| Session second request 失败 | 查 tmp 权限、Cookie 适用域、Secure 与 HTTP，勿清空其他会话 |
| 缺少 Xdebug | 非调试项目使用 base，完整复原查第 12 章 |
| 全机 PASS 但页面不对 | 端口通过只表示能连接，核对 PID、站点标记、数据库和页面内容 |
| 复制失败 | 框内代码会选中，按 Ctrl+C。多行命令在正确终端整段粘贴 |

## 按原文查找 V1.5.3 错误

| 终端关键词 | 先做什么 | 复测成功依据 |
|---|---|---|
| VS Code CLI failed / CLI exit / code.cmd not found | 在原 PowerShell 中执行 Get-Command code.cmd 及 code.cmd --list-extensions --show-versions，与 T04 比较。查子进程 PATH、运行身份和退出码，避免重复安装 | 能读取版本清单，扩展启用另验 |
| Local debugger port unavailable | 停止自己的 VS Code 调试监听，勿结束未知进程 | 协议测试显示 7 → 9、240 |
| running scripts is disabled | 第 04 章查看有效策略，确认组织限制 | 严格校验能启动 |
| Unexpected manifest count / Extra file | 单独解压，报告保留在包外 | 63 项零异常 |
| Missing or empty dump / Hash | 核对数据库目录、文件名和原始哈希 | 文件和隔离试导入分别通过 |
| Review candidate and SHA256 | 停止替换，核对源文件、路径与修改记录 | 预演能列出原配置和候选哈希 |
| Modules changed | 比对 PHP、扩展目录和 DLL 构建 | 只剩已批准的差异 |
| TCP reachable, process identity unavailable | 按端口查进程，核实实际程序 | PID 对应目标目录 |
| SELECT DATABASE() / Configured DB_NAME | 停止站点操作，核对实际连接、库名与表前缀 | 两项均通过 |
| WordPress overall | 查看前面独立项，区分 SKIP、WARN、FAIL | 指定目标后逐一通过 |
| Report write failed | 选站点外有写权限的目录和新文件名 | 报告可导入 |

**完成标准**　复测原失败项，保存原因和解决动作。

[上一章 · 开发环境综合验收](environment-check.md)　·　[选择路线](quick-start.md)　·　[下一章 · 临时文件清理与维护](cleanup.md)
