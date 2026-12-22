# 工具使用说明 · 1.5.3

新增 -Strict（包校验）、-DatabaseDir / -SqlFiles / -ExpectedHashes（备份）、-ListPath / -Pin（扩展）、-Rollback（配置）、-Profile / -Modules / -Exact（Windows）、--baseline / --expect-prefix / --json（PHP）。用法按章节操作。PHP 加载站点之前由使用者隔离外部连接并配置计划任务。

从解压目录打开普通 PowerShell，脚本先审阅再使用。带空格的路径使用引号。PowerShell 脚本无未处理异常时，检查结果通常用 0 表示通过，1 表示提醒，2 表示失败。异常终止时以错误信息为准。

| 文件 | 默认行为 | 需要主动选择的行为 |
|---|---|---|
| run-windows.ps1 | Windows Full、PHP、调试、只读清理，输出 combined.json | 参见第 15 章；-Isolated 后才请求 WordPress |
| check-cleanup.ps1 | 盘点临时入口及备份哈希 | 不删除，需核实归档 |
| finish-check.php | 联合验收 1.2，默认跳过 WordPress，写本地报告 | 第 15 章说明 --isolated、端口和真实界面边界 |
| verify-package.ps1 | 逐项复核 SHA256SUMS.txt 中的文件，清单不包含自身 | 修改过内容或换行会改变校验值 |
| check-backup.ps1 | 只读检查 -Root，列出依赖文件和统计，不写报告 | -Required 与 -HashFiles 接受相对路径数组，-RequireSql 检查非空文件 |
| install-extensions.ps1 | 列出参考扩展状态 | -Install 安装缺少的扩展，-Install -WhatIf 预览 |
| php-config.ps1 | 启动所选 PHP 比较可信候选和原配置，不替换 | -Apply 确认后备份和替换，-AllowModuleChange 允许已复核的扩展变化。不会自动重启 |
| check-environment.ps1 | 全机 Windows 检测，版本 1.5.3 | 按需探测端口及生成本地 JSON、Markdown，旧版 history 不参与 |
| php-local-check.php | PHP 1.2.1，base 模式。写入本地日志、临时文件和会话，访问本机 HTTP | --profile=dev、--wp、--full，运行 --help 查看目标参数。加载 WordPress 会执行插件 |

[备份盘点](../docs/backup-checklist.md) · [配置更换](../docs/php-config.md) · [综合验收](../docs/environment-check.md) · [收尾](../docs/cleanup.md)
