# 06 Node.js 与 npm

**开始前**　核对项目 engines、packageManager、锁文件和原机运行版本。

优先 LTS，使用项目级 npm 依赖。

## 安装

从 https://nodejs.org/en/download/ 下载 Windows x64 LTS MSI，保留 npm 和 PATH 组件；原生编译工具按需安装。

```cmd
node -v
npm -v
npx -v
where node
```

## 项目测试（CMD）

在新的空目录执行；成功输出时间并生成 package.json、package-lock.json 和 node_modules。

```cmd
mkdir D:\dev-test\node-test
cd /d D:\dev-test\node-test
npm init -y
npm install dayjs
node -e "console.log(require('dayjs')().format('YYYY-MM-DD HH:mm:ss'))"
```

## 恢复依赖

待验证 · 关闭测试目录终端，在真实项目根目录检查 README、package.json 的 engines、packageManager、scripts 和 .nvmrc。先确认代码及安装脚本可信，核对 node -v。不要提交 node_modules。

| 文件 | 恢复方式 |
|---|---|
| package-lock.json 或 npm-shrinkwrap.json | 与 package.json 一致且安装参数匹配时按下方命令执行 |
| pnpm-lock.yaml 或 yarn.lock | 使用仓库指定的工具及版本，不混用 npm |
| 没有锁文件或同时有多个 | 先查项目文档和 Git 历史，确认是 npm 项目后才考虑 npm install |

以下仅适用 npm 锁文件项目，会清理已有 node_modules。

```cmd
npm ci && npm run
```

确认 scripts 中存在对应项后，按需运行 `npm run dev`，浏览器打开终端给出的地址，Ctrl+C 停止。需要构建时执行 `npm run build` 并核对项目约定的输出目录。PowerShell 策略受限可换用 npm.cmd。


## 安装选项与项目文件

MSI 安装时保留 Node.js runtime、npm package manager 和 Add to PATH；原生编译工具按项目需要安装。本次使用 Node.js 24.22.3 LTS。新开终端后检查 `where.exe node`、`where.exe npm`，确认路径来自预期安装位置。

| 文件 | 用途 |
|---|---|
| package.json | 项目元数据、依赖范围、scripts |
| package-lock.json | 记录解析后的依赖版本，通常随项目提交 |
| node_modules | 实际安装依赖，不提交，重装后重建 |

`npm install` 用于添加依赖或按需安装，可能更新锁文件；`npm ci` 要求存在与 package.json 一致的锁文件，会清理现有 node_modules 后按锁文件安装。仅在确认项目需要时执行。无锁文件时按照项目说明安装。

PowerShell 若报 npm.ps1 执行限制，请参阅 [PowerShell](powershell.md)，不必重装 Node.js。

## 安装或启动失败时

```powershell
where.exe node
npm.cmd config get registry
npm.cmd ping
npm.cmd run
```

- 超时先确认代理、registry、证书和网络。不要关闭证书检查，不把含凭据的代理地址发到群里。
- 版本不符时用项目约定的版本切换工具，重开终端再查 node -v。锁文件不同步先恢复同一提交的 package.json 与锁文件，不直接删除锁文件。
- 从私人备份恢复 .env。只有 .env.example 时先复制为新文件，填本地地址，不覆盖已有文件。开发端口冲突见第 16 章。

## 真实项目复测

CMD 中 && 保证前一条成功才列出脚本。若安装中断，先看首个错误、Node 版本、同仓库 .npmrc 和锁文件来源。不要直接删除锁文件。以含 build 与 preview 的项目为例，在项目根目录执行下方命令，构建失败不会启动预览。确认输出目录、浏览器资源和控制台后 Ctrl+C 停止。没有这些入口时使用项目 README 指定命令。

```cmd
npm run build && npm run preview
```

**完成标准**　dayjs 输出时间。真实项目可按锁文件安装并完成一次启动或构建。

[上一章 · Python 与虚拟环境](python.md)　·　[选择路线](quick-start.md)　·　[下一章 · Git 与 GitHub](git-github.md)
