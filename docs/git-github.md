# 07 Git 与 GitHub

**开始前**　先确定 GitHub 账号和仓库访问权限。保留本地未推送的分支、提交和文件。

恢复身份、凭据及已有仓库，不重复初始化。

## 安装

https://git-scm.com/download/win 下载 x64 Setup，选择 Git from the command line and also from 3rd-party software，保留 Git Credential Manager。

```cmd
git --version
where git
```

## 全局配置（CMD）

用户名和邮箱替换为自己的 GitHub 提交信息；公开仓库建议使用 GitHub noreply 邮箱。逐行执行。

```cmd
git config --global user.name "YOUR_NAME"
git config --global user.email "YOUR_VERIFIED_EMAIL"
git config --global init.defaultBranch main
git config --global core.longpaths true
git config --global --name-only --list
```

## 身份认证

使用浏览器授权，不需要把 Token 写入配置。

```cmd
git config --get credential.helper
git credential-manager --version
git credential-manager github login
git credential-manager github list
```

## 已有仓库验收

进入已有仓库根目录；先检查再同步。模拟推送不修改远程，不能完全证明实际写入成功。

```cmd
git status
git remote -v
git branch -vv
```

核对远程、分支与工作区后执行，main 按实际分支替换。

```cmd
git fetch origin
git branch --show-current
```


## 提交身份、认证与远程地址

| 项目 | 含义 |
|---|---|
| user.name / user.email | 提交作者信息，并非登录账号凭据 |
| init.defaultBranch | 新建仓库的默认分支，不修改已有分支 |
| core.editor | Git 需要编辑时调用 VS Code 并等待关闭 |
| core.longpaths | Git for Windows 的长路径支持选项，不改变所有应用的限制 |
| Credential Manager | 管理 HTTPS 访问凭据 |
| remote.origin.url | 当前仓库连接的远程地址 |

GitHub 账户 Settings → Emails 可检查已验证邮箱或选择 noreply 邮箱。登录与提交邮箱不要求相同。公开分享命令输出前隐藏邮箱、用户名及 URL 中可能存在的凭据。

## 认证与本地仓库恢复

安装 Git 时保留命令行 PATH、Git Credential Manager 和正常 TLS 校验；用普通用户打开终端。执行 `git credential-manager github login`，按浏览器提示选择正确账户并授权；取消时先检查 `git credential-manager github list`，再按需重试。Windows 控制面板 → 凭据管理器 → Windows 凭据可检查相关记录，不要随意删除其他应用凭据。

保留原项目及隐藏的 `.git`；不要重新 git init。先确认 `git status`、`git remote -v`、`git branch -vv`，如果使用 SSH 则按项目原有方式恢复密钥和认证，不强行换为 HTTPS。确认远程与分支后再 fetch。不要盲目 pull、reset 或强制推送。实际写入需独立验证。

`.gitconfig` 可私人备份，恢复时检查 include 路径及 credential.helper；不要复制凭据缓存或把 Token 写进 URL。

## 私有仓库的三种恢复方式 · 待验证

- 已保留 .git 的项目先确认 remote、当前分支与未提交内容，按上方步骤检查，不重新初始化。
- 空电脑在 GitHub 私有仓库的 Code 菜单复制 HTTPS 地址，用已授权账号克隆到不存在的新目录。下方 OWNER、REPO 需要替换。
- Download ZIP 不含 .git。保留 ZIP 解压副本，另行 clone 到新目录，用 VS Code 比较并逐个合并实际修改，不覆盖新目录的 .git、密钥或本地配置。

```powershell
$parent='E:\projects'
if (!(Test-Path -LiteralPath $parent)) {New-Item -ItemType Directory -Path $parent -ErrorAction Stop}
Set-Location -LiteralPath $parent -ErrorAction Stop
& {
    git clone https://github.com/OWNER/REPO.git
    if ($LASTEXITCODE) {throw 'Clone failed'}
    Set-Location -LiteralPath '.\REPO' -ErrorAction Stop
    git rev-parse --show-toplevel
    if ($LASTEXITCODE) {throw 'Wrong repository'}
    git status -sb
}
```

## 在实际分支模拟推送

确认当前仓库使用 origin，远程与目标分支同名才运行下方示例。遇到 dubious ownership 先核对 Windows 所有者和来源。只对自己已确认可信的单个项目按 Git 提示设置 safe.directory，禁止全局通配。缺少上游、分叉、私有子模块或 LFS 时先核实访问权限和实际分支，保留本地提交。

```powershell
& {
    $branch = git branch --show-current
    if ($LASTEXITCODE -or !$branch) {throw 'Check branch or detached HEAD'}
    git remote get-url origin
    if ($LASTEXITCODE) {throw 'Review remote'}
    git push --dry-run origin "HEAD:refs/heads/$branch"
}
```

## 完成第 08 章后返回 · 可选真实写入

先安装并确认 VS Code 可用，再配置 Git 编辑器。在项目根目录检查以下输出。

```powershell
code --version
git config --global core.editor "code --wait"
git status -sb
git remote -v
git branch -vv
git diff
git log --oneline -5
```

仅在自己有写权限、已有首个提交的独立测试仓库进行下面的操作。确认工作区干净、远程正确且没有同名分支，逐条执行，遇错停止。创建分支后手动修改 README.md 中一行并保存。

```powershell
git switch -c verify-recovery
```

```powershell
git diff -- README.md
git add -- README.md
git diff --cached
```

确认暂存区只有预期内容。以下命令创建提交并写入远程。随后在 GitHub 对照分支及提交号。

```powershell
git commit -m "Verify workstation recovery"
git push -u origin verify-recovery
git rev-parse HEAD
git ls-remote origin refs/heads/verify-recovery
```

另一份干净克隆可 fetch 后切换到该跟踪分支。已有跟踪分支且工作区干净时用 `git pull --ff-only`，分叉或被拒绝时先检查权限、分支保护与远程提交，不强推。

**完成标准**　仓库与远程匹配。模拟推送不写入远程，真实推送仅用于获授权的单独测试库。

[上一章 · Node.js 与 npm](nodejs.md)　·　[选择路线](quick-start.md)　·　[下一章 · VS Code 安装、配置与扩展](vscode.md)
