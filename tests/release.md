# 发布与回归

仅在新的临时目录操作。将解压根目录含隐藏文件复制到空目录 source，旁边不能已有 clone。安装并配置 Git 身份，使用普通 PowerShell 在 source 内运行。先确认目录中没有私人材料。以下只在本机提交，不推送。

```powershell
& {
 $ErrorActionPreference='Stop'
 if(Test-Path .git){throw 'Use empty disposable repository'}
 git init
 if($LASTEXITCODE){throw 'Init failed'}
 git add .
 if($LASTEXITCODE){throw 'Stage failed'}
 $names=@(git ls-files)
 if($names.Count -ne 68 -or $names -notcontains 'docs/environment-baseline.md' -or $names -notcontains 'docs/environment-check.md'){throw 'Check tracked files'}
 git commit -m 'Validate 1.5.4 candidate locally'
 if($LASTEXITCODE){throw 'Commit failed'}
 git clone . ../clone
 if($LASTEXITCODE){throw 'Clone failed'}
 Push-Location ../clone
 try {
  .\scripts\verify-package.ps1 -Strict
  if($LASTEXITCODE){throw 'Package mismatch'}
  node tests/guide.test.cjs
  if($LASTEXITCODE){throw 'Guide mismatch'}
  node tests/report-parser.test.cjs
  if($LASTEXITCODE){throw 'Parser failure'}
 } finally {Pop-Location}
}
```

T01 检查原 ZIP、导航、搜索、路线、验收进度、报告与代码语法。T02 执行上述本地 Git 复验，比较原包与克隆的 SHA256SUMS.txt。T03 在临时副本验证缺 SQL、哈希错误、恢复配置、回滚、错误数据库名和清理。不能在唯一数据库、生产站点或原机正式配置上做异常测试。T04–T06 见第 15 章。

界面复验时依次用滚轮、键盘、目录和滚动条跳转。核对顶部、尾章、筛选结果和多站点。小屏打开并关闭目录，测试 Esc。对比换行前后的复制内容。重开页面检查继续阅读与忽略操作，禁用存储时确认仍能使用。核对 scripts 和 configs 与 1.5.3 一致。

通过后在正式仓库审核差异和变更记录。本地核对通过后使用 v1.5.4，Release 附原 ZIP 和外部哈希，保留旧标签，勿覆盖旧版。
