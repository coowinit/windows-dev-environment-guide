# 08 VS Code 安装、配置与扩展

**开始前**　使用普通用户安装。所有扩展按项目需要选择，历史清单只用于复原参考。

## 安装

https://code.visualstudio.com/download 下载 Windows x64 Stable，勾选 Add to PATH 和文件夹右键菜单。普通用户运行。

```cmd
code --version
where code
code --list-extensions
```

## 中文化与设置同步

1. 普通用户安装 VS Code，保留 Add to PATH 和右键打开文件夹选项。
2. Ctrl+Shift+X 打开扩展，搜索 `@id:ms-ceintl.vscode-language-pack-zh-hans`，安装中文语言包。
3. Ctrl+Shift+P 搜索 `Configure Display Language`，选择简体中文并按提示重启。
4. 如果开启设置同步，检查是否恢复旧扩展、主题及配置。清理前可暂停同步，不清除云端数据；验收后再决定是否启用。

本次同步恢复了历史扩展，经过人工评审，将 26 项精简为 13 项。不是所有用户都需要卸载同样的扩展。


## 核对扩展，按需安装

| 名称 | 扩展 ID（前缀为发布者 ID） | 用途 | 状态 |
|---|---|---|---|
| Intelephense | bmewburn.vscode-intelephense-client | PHP 补全 | 原机记录 |
| Prettier | esbenp.prettier-vscode | 手动格式化 | 原机记录 |
| 简体中文 | ms-ceintl.vscode-language-pack-zh-hans | 界面 | 原机记录 |
| Python Debugger | ms-python.debugpy | 断点 | 原机记录 |
| Python | ms-python.python | 解释器 | 原机记录 |
| Pylance | ms-python.vscode-pylance | 类型 | 原机记录 |
| Python Environments | ms-python.vscode-python-envs | 环境选择 | 原机记录 |
| PowerShell | ms-vscode.powershell | 脚本 | 原机记录 |
| Postman | postman.postman-for-vscode | 接口调试 | 原机记录 |
| Live Server | ritwickdey.liveserver | 静态网页 | 原机记录 |
| Markdown Preview Enhanced | shd101wyy.markdown-preview-enhanced | 增强预览 | 原机记录 |
| PHP Debug | xdebug.php-debug | Xdebug 监听 | 原机记录 |
| Markdown All in One | yzhang.markdown-all-in-one | 编辑 | 原机记录 |
| EditorConfig | EditorConfig.EditorConfig | 缩进 | 原机已安装 |
| ESLint | dbaeumer.vscode-eslint | JS 规则 | 原机已安装 |
| Ruff | charliermarsh.ruff | Python 规则 | 原机已安装 |

用扩展面板搜索 @id: 加完整 ID。脚本默认只列出现有与缺少的扩展。从指南根目录执行。

```powershell
.\scripts\install-extensions.ps1
code --list-extensions --show-versions
```

仅在准备安装全部参考扩展时加 -Install。脚本跳过已有 ID，安装后复查并汇总缺失项。安装成功后还需按项目确认启用与信任状态。

```powershell
.\scripts\install-extensions.ps1 -Install
```

## 从个人清单恢复

第 03 章保存的每行应为 publisher.extension@版本。先预览差异。去掉 -Pin 可兼容只含 ID 的清单，保留已安装版本。指定版本可能改变当前版本，先核对，缺失版本不要自动降级。若历史版本下架，记录例外，在副本验证可用版本后再调整私人清单。

```powershell
$list='F:\private-backup\settings\extensions-versioned.txt'
.\scripts\install-extensions.ps1 -ListPath $list -Pin
```

需要按清单恢复时，在已审阅的命令末尾加 -Install。安装后重开 VS Code，再用上述预览核对；失败检查 CLI、网络和指定版本可用性。个人清单与第 15 章默认的 16 项参考扩展分别记录。

## 第一阶段 · 通用配置

关闭编辑器，备份 %APPDATA%\Code\User 中原有的 settings.json、keybindings.json 和 snippets。打开命令面板，选择 Preferences: Open User Settings (JSON)，按需合并 [基础设置](../configs/vscode/settings-base.json)。默认手动格式化。核对项目 .vscode/settings.json 和工作区设置是否覆盖用户设置。终端中检查 $PSVersionTable，默认配置文件不可用时用“终端 → 选择默认配置文件”选择已安装的版本。

在新建 HTML 测试文件中输入一段未排版的标记，手动格式化并检查差异。按第 05 章选择 Python 解释器。VS Code 可用后再设置 Git 编辑器，返回第 07 章进行可选的真实推送测试。PHP 路径留到第 10 章。

## 三个新增扩展 · 安装已验证

原机已安装 EditorConfig 0.18.2、ESLint 3.0.34 和 Ruff 2026.102.0。编辑器中的规则效果另验。先核对设置同步结果，按需逐行安装。保持手动格式化，旧项目先看 Git 差异。

```powershell
code --install-extension EditorConfig.EditorConfig
code --install-extension dbaeumer.vscode-eslint
code --install-extension charliermarsh.ruff
```

| 工具 | 使用及验证 |
|---|---|
| EditorConfig | 新项目可将 [模板](../configs/editorconfig.example) 复制为 .editorconfig。已有规则先合并。打开新建 JS 和 PHP 文件，核对状态栏缩进。 |
| ESLint | 在已有 ESLint 依赖和规则的可信项目中恢复依赖，核对输出面板与项目 lint 脚本。Prettier 继续负责排版。 |
| Ruff | 选择项目 .venv 解释器。在空测试文件写入未使用的 import os，默认规则下应提示 F401。格式化时选择一个提供程序。 |

## Markdown 与 HTML 预览 · 待验证

直接用本仓库验收。VS Code 打开解压后的整个根目录，先打开 README.md。按 **Ctrl+Shift+V** 预览，或 **Ctrl+K 再按 V** 并排查看。快捷键冲突时用命令面板选择 Markdown: Open Preview to the Side。已有 Markdown Preview Enhanced 可用于高级预览，无需重复安装。

打开 index.html，点击 Show Preview 或右键 Open in Integrated Browser（支持此功能的版本）。将预览标签拖到右侧。没有入口时直接用浏览器本地打开。不要把含配置快照的指南根目录作为静态站点发布。确认样式、左侧目录、复制按钮和 report.html 示例均可用。

## 可选扩展

[可选清单](../configs/vscode/extensions-optional.txt)仅记录原机额外三项，不计入默认 16 项。

| 名称 | 实测版本 | 用途 |
|---|---|---|
| Live Preview | 0.4.20 | 静态预览 |
| OpenAI Codex | 26.1215.61830 | AI 辅助开发 |
| WordPress Toolbox | 1.3.16 | WordPress 开发辅助 |

**完成标准**　语言、扩展、用户与项目配置、解释器和预览通过。PHP 单独验收。

[上一章 · Git 与 GitHub](git-github.md)　·　[选择路线](quick-start.md)　·　[下一章 · XAMPP 安装与原环境迁移](xampp-php.md)
