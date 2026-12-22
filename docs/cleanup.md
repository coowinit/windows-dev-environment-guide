# 17 临时文件清理与维护

**开始前**　先停止调试监听，关闭占用测试文件的编辑器窗口。切换到项目之外。禁止根据名称批量删除网站文件。

## 清理后复查 · 只读

```powershell
.\scripts\check-cleanup.ps1 -XamppRoot 'E:\xampp' -WebRoot 'E:\xampp\htdocs' -WorkRoot 'D:\dev-test'
```

检查站点根临时入口、工作目录旧测试文件、归档名称、正式哈希和备份哈希。自定义配置可用 -ExpectedHash 指定独立保存的目标哈希。每个站点分别运行。归档内容仍按下文逐文件核实。工具不会删除文件。

## 盘点与分类

```powershell
Set-Location -LiteralPath 'D:\dev-test' -ErrorAction Stop
Get-ChildItem -LiteralPath 'E:\xampp\htdocs' -Force | Where-Object Name -Match '^(lc-|php-test|php-smoke|php-env-audit|xdebug-env-check|phpinfo)'
Get-ChildItem -LiteralPath 'E:\xampp\php' -Filter 'php.ini*'
Get-ChildItem -LiteralPath 'D:\dev-test' -Force
```

- 保留正式 php.ini、最终副本、现用检测工具、应用、日志、共享 tmp、虚拟环境和回滚备份。备份应有第二介质副本。
- 测试目录先复制到网站外的独立归档，逐文件核对后再移除原件。目录含链接、其他人文件或业务项目时先停止。
- 对自己创建的 PHPInfo、旧检测页和 lc- 临时脚本，核对内容、时间和路径，先预览后逐个移除。WordPress 核心和真实项目不在清理范围内。

## 示例 · 单个项目归档与比对

示例不删除源目录。替换为实际测试项目目录，确保归档目标在项目外且不存在。Composer 两个示例也可分别复用。

```powershell
& {
    $ErrorActionPreference='Stop'
    $src='E:\xampp\htdocs\php-test'
    $dst=Join-Path 'D:\dev-test' ('php-test-archive-'+(Get-Date -Format yyyyMMdd-HHmmss))
    if (Test-Path -LiteralPath $dst) {throw 'Archive exists'}
    if ((Get-Item -LiteralPath $src).Attributes -band [IO.FileAttributes]::ReparsePoint) {throw 'Linked project'}
    $items=@(Get-ChildItem -LiteralPath $src -Force -Recurse)
    if ($items | Where-Object {$_.Attributes -band [IO.FileAttributes]::ReparsePoint}) {throw 'Review links'}
    Copy-Item -LiteralPath $src -Destination $dst -Recurse -Force
    $files=@($items | Where-Object {!$_.PSIsContainer})
    if ($files.Count -ne @(Get-ChildItem -LiteralPath $dst -Force -Recurse -File).Count) {throw 'Count mismatch'}
    foreach ($file in $files) {
        $copy=Join-Path $dst $file.FullName.Substring($src.Length+1)
        if ((Get-FileHash -LiteralPath $file.FullName).Hash -ne (Get-FileHash -LiteralPath $copy).Hash) { throw 'Hash mismatch' }
    }
    Write-Host "Verified $($files.Count) files in $dst"
}
```

## 人工收尾

打开归档抽查隐藏的 .vscode、依赖锁及示例源码。确认无新修改后，用资源管理器仅移除已验证的原测试目录。对单个临时页面，下面仅模拟操作，审批过准确路径才去掉 -WhatIf。

```powershell
Remove-Item -LiteralPath 'E:\xampp\htdocs\php-smoke\test.php' -WhatIf
```

使用 Test-Path 验证临时入口消失，检查网站仍正常。按第 18 章复核配套文件哈希，并比对实际使用的配置和对应备份。个人配置有意变更时保存新的私人基线。

## 本版测试材料登记表

| 来源 | 可能创建的位置 | 处理 |
|---|---|---|
| 05、06 | D:\dev-test\python-test、node-test | 核对自建项目再归档；勿误删真实项目与 .venv.previous-* |
| 07 | 个人新克隆目录、verify-recovery 分支 | 核对未提交内容和远端，分支另行管理 |
| 10、12 | htdocs\php-smoke、php-test | 归档、比对后清除自建测试入口 |
| 11 | 用户主目录的 composer-demo、composer-restore-demo | 保留两个依赖文件及测试证据，分别归档 |
| 13、14 | 测试媒体、临时 index.html、试导入库、临时 URL 常量 | 逐站确认，数据库另行备份和审批 |
| 15 | 各站根目录的 lc-*.php、临时目录的 lc-*.tmp | 检查时间和内容，确认工具已经退出；勿清空共享会话 |
| 15 | TEMP 下的 dev-environment-reports、php-check-*.json 和下载目录中的进度 | 私人归档，排除仓库 |
| 10 | php.ini.before-*、rollback-*、失败遗留 tmp | 保留可回滚副本，查明失败后再处理临时文件 |

**完成标准**　临时入口移除，归档可读，站点仍正常，备份和恢复记录齐全。

[上一章 · 故障排查与解决方法](troubleshooting.md)　·　[选择路线](quick-start.md)　·　[下一章 · 命令速查、资源与版本记录](reference.md)
