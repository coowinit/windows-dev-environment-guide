# 05 Python 与虚拟环境

**开始前**　旧项目先找依赖声明。没有声明时在原机确认解释器后先导出，避免重装后丢失版本。

## 安装

待验证 · 新装可用 [Python Install Manager](https://docs.python.org/3/using/windows.html)，执行 `py list` 查看版本，需要 3.13 时用 `py install 3.13` 与 `py -3.13 --version` 核对。传统启动器不适用管理器安装命令。按项目要求选择版本。

从 https://www.python.org/downloads/windows/ 获取受支持版本的 Windows x64 安装程序，传统安装器勾选 Add python.exe to PATH。重新打开 CMD。下面示例使用 py 启动器，若无 py，请用已核实的 python 或指定完整解释器路径。

```cmd
python --version
where python
python -m pip --version

```

## 没有 py 时 · 安装 Python 后使用

已安装解释器但没有 py 时，先用 where.exe python 和安装器记录确认真实路径，不选商店别名。以下整段替代后面的 requirements.txt 恢复命令。在项目根执行，先将旧 .venv 退出、关闭并另存。示例路径按实际版本修改。

```powershell
& {
 $ErrorActionPreference='Stop'
 $python="$env:LOCALAPPDATA\Programs\Python\Python313\python.exe"
 if(!(Test-Path -LiteralPath $python -PathType Leaf)){throw 'Check interpreter path'}
 if((Test-Path .venv) -or !(Test-Path requirements.txt -PathType Leaf)){throw 'Review project and old environment'}
 & $python -c "import sys; print(sys.executable,sys.version)"
 if($LASTEXITCODE){throw 'Interpreter unavailable'}
 & $python -m venv .venv
 if($LASTEXITCODE){throw 'Cannot create venv'}
 & .\.venv\Scripts\python.exe -m pip install -r requirements.txt
 if($LASTEXITCODE){throw 'Install failed'}
 & .\.venv\Scripts\python.exe -m pip check
 if($LASTEXITCODE){throw 'Dependency conflict'}
}
```

## 项目测试（CMD）

在一个新的空测试目录中执行；虚拟环境内 pip 与全局 pip 独立。

```cmd
mkdir D:\dev-test\python-test
cd /d D:\dev-test\python-test
py -3.13 -m venv .venv
.venv\Scripts\activate
python -m pip install requests
python -c "import requests; print(requests.__version__)"
deactivate
```

## 多版本与旧项目恢复

先在项目根目录执行。若 py 未安装，将下方 py -3.13 换成已核实的 python 命令。项目指定其他版本时替换 3.13。旧目录存在时 venv 可能复用它。先退出虚拟环境并关闭引用它的终端，确保 old 目录是当前项目的虚拟环境。

```powershell
py -3.13 -c "import sys; print(sys.executable)"
Get-Location
Test-Path .\requirements.txt
```

确认环境及依赖文件正确后，在新开的项目终端运行。只适用于 requirements.txt 项目。pyproject.toml 或其他锁文件按项目指定管理器恢复。

```powershell
& {
    $ErrorActionPreference = 'Stop'
    if (!(Test-Path .\requirements.txt -PathType Leaf)) {throw 'Missing requirements.txt'}
    py -3.13 --version
    if ($LASTEXITCODE) {throw 'Missing interpreter'}
    if (Test-Path .\.venv) {
        Rename-Item -LiteralPath .\.venv -NewName ('.venv.previous-' + (Get-Date -Format yyyyMMdd-HHmmss))
    }
    py -3.13 -m venv .venv
    if ($LASTEXITCODE) {throw 'venv creation failed'}
    .\.venv\Scripts\python.exe -m pip install -r requirements.txt
    if ($LASTEXITCODE) {throw 'Dependency install failed'}
    .\.venv\Scripts\python.exe -m pip check
    if ($LASTEXITCODE) {throw 'Dependency conflict. Review project lock and pip check output.'}
    .\.venv\Scripts\python.exe -c "import sys; print(sys.executable)"
    if ($LASTEXITCODE) {throw 'Interpreter check failed'}
}
```

旧目录留作核对，不提交到仓库。安装失败保留原件，修正依赖后重建。VS Code 安装后在 Python: Select Interpreter 选项目解释器。PowerShell 可用 .\.venv\Scripts\Activate.ps1，受限时直接调用虚拟环境内的 python.exe。

## 安装与路径判断补充

选择项目支持的 Python 版本；本次使用 3.13.17。传统安装器保留 pip、venv 和 PATH 选项；如果使用新版安装管理器，按官方界面完成安装。安装后新开终端。`py` 启动器是否存在取决于安装方式，并非 Python 必须组件。

```powershell
where.exe python
Get-Command python -All
python -c "import sys; print(sys.executable)"
```

若出现 WindowsApps 路径，可能是 Windows 应用执行别名，不一定是第二套 Python。以 sys.executable 为准；若命令跳转商店，再检查应用执行别名及 PATH 顺序。

对于没有依赖清单的旧项目，可在确认激活正确环境后执行 `python -m pip freeze > requirements.txt`（CMD；PowerShell 5.1 建议用 `python -m pip freeze | Set-Content -Encoding UTF8 requirements.txt`）。已有依赖文件时不要盲目覆盖。freeze 是环境快照，不等于精简的直接依赖声明。重装后重新创建虚拟环境并安装项目依赖，不复制旧 .venv。

**完成标准**　解释器路径位于新目录，pip check 无冲突，项目入口或测试可运行。

[上一章 · Windows 基础、PowerShell 与 PATH](powershell.md)　·　[选择路线](quick-start.md)　·　[下一章 · Node.js 与 npm](nodejs.md)
