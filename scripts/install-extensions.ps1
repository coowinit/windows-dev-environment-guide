#requires -Version 5.1
[CmdletBinding(SupportsShouldProcess=$true)]
param([switch]$Install,[string]$ListPath=(Join-Path $PSScriptRoot '../configs/vscode/extensions.txt'),[switch]$Pin)
$ErrorActionPreference='Stop'
$code=(Get-Command code.cmd -CommandType Application -ErrorAction Stop|Select-Object -First 1).Source
$ids=@(Get-Content -LiteralPath $ListPath | ForEach-Object {$_.Trim()} | Where-Object {$_})
if(!$ids.Count){throw 'Empty list'}
foreach($s in $ids){
 if($s -notmatch '^[a-z0-9-]+\.[a-z0-9-]+(@[0-9]+\.[0-9]+\.[0-9]+[-+.a-z0-9]*)?$' -or ($Pin -and !$s.Contains('@'))){throw "Invalid ID/version $s"}
}
if(!$Pin){$ids=@($ids | ForEach-Object {($_ -split '@')[0]})}
$opts=@('--list-extensions')
if($Pin){$opts+='--show-versions'}
$installed=@(& $code @opts)
if($LASTEXITCODE -ne 0){throw 'Cannot list VS Code extensions'}
$failed=@()
foreach($id in $ids){
 $id=$id.Trim()
 if(!$id){continue}

 if($installed -contains $id){Write-Host "[OK] $id"; continue}
 if(!$Install){Write-Host "[MISSING] $id";continue}
 if($PSCmdlet.ShouldProcess($id,'Install extension')){
  & $code --install-extension $id
  if($LASTEXITCODE -ne 0){$failed+=$id}
 }
}
if($Install -and !$WhatIfPreference){
 $actual=@(& $code @opts)
 if($LASTEXITCODE -ne 0){throw 'Cannot verify extensions'}
 $failed+=@($ids | Where-Object {$_ -and $actual -notcontains $_})
 if($failed.Count){Write-Host "Review: $(($failed | Sort-Object -Unique) -join ', ')";exit 2}
 Write-Host 'Reference IDs installed. Verify activation and workspace trust separately.'
}
