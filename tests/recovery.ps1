#requires -Version 5.1
# Disposable fixtures. No network or real sites required.
$ErrorActionPreference='Stop'
$base=Split-Path $PSScriptRoot -Parent
$d=Join-Path ([IO.Path]::GetTempPath()) ('restore-test-'+[guid]::NewGuid().ToString('N'))
$oldPath=$env:PATH
New-Item -Path $d -ItemType Directory|Out-Null
try{
 foreach($name in 'projects','xampp','settings','database','projects/demo/wp-content/themes','projects/demo/wp-content/plugins','projects/demo/wp-content/uploads','xampp/php','xampp/htdocs','scripts','configs/vscode'){
  New-Item -Path "$d/$name" -ItemType Directory -Force|Out-Null
  Set-Content -LiteralPath "$d/$name/test" -Value 'fixture'
 }
 Set-Content "$d/projects/demo/wp-config.php" 'fixture'
 Set-Content "$d/database/site.sql" 'fixture'
 Set-Content "$d/xampp/php/php.ini" 'fixture'
 $plan=@{Root=$d;WordPressSites=@('projects/demo');SqlFiles=@('site.sql')}
 & "$base/scripts/check-backup.ps1" @plan
 if($LASTEXITCODE -ne 0){throw 'complete backup'}
 Rename-Item "$d/projects/demo/wp-content/uploads" 'missing'
 & "$base/scripts/check-backup.ps1" @plan
 if($LASTEXITCODE -ne 2){throw 'missing uploads'}
 & "$base/scripts/check-backup.ps1" @plan -ExternalMediaSites @('projects/demo')
 if($LASTEXITCODE -ne 0){throw 'external media'}
 $hash=(Get-FileHash "$d/xampp/php/php.ini").Hash
 & "$base/scripts/check-cleanup.ps1" -XamppRoot "$d/xampp" -ExpectedHash $hash -WorkRoot $d
 if($LASTEXITCODE){throw 'clean tree'}
 Set-Content "$d/xampp/htdocs/lc-demo.php" 'fixture'
 & "$base/scripts/check-cleanup.ps1" -XamppRoot "$d/xampp" -ExpectedHash $hash -WorkRoot $d
 if($LASTEXITCODE -ne 1 -or !(Test-Path "$d/xampp/htdocs/lc-demo.php")){throw 'read-only cleanup'}
 Copy-Item "$base/scripts/check-environment.ps1" "$d/scripts/"
 Copy-Item "$base/configs/vscode/extensions.txt" "$d/configs/vscode/"
 $env:PATH=$d+[IO.Path]::PathSeparator+$env:PATH
 if($env:OS -eq 'Windows_NT'){
  Set-Content "$d/code.cmd" @('@echo off','if "%1"=="--version" (echo 1.0.0 & exit /b 0)','exit /b 9') -Encoding ASCII
 }else{
  Set-Content "$d/code.cmd" @('#!/bin/sh','if [ "$1" = "--version" ];then echo 1.0.0;exit 0;fi','exit 9') -Encoding ASCII
  chmod +x "$d/code.cmd"
 }
 function Inspect-Profile($module,$sub){
  & "$d/scripts/check-environment.ps1" -Modules $module -CheckHttps -Exact -ReportDirectory "$d/$sub" |Out-Host
  $rc=$LASTEXITCODE
  $result=Get-Content -Raw -Encoding UTF8 -LiteralPath (Get-ChildItem "$d/$sub/*.json").FullName|ConvertFrom-Json
  if($result.Results.Name -contains 'Apache HTTPS'){throw 'out-of-scope HTTPS'}
  if($module -eq 'Editor'){
   $st=($result.Results|Where-Object Name -eq 'VS Code extensions').Status
   if(($sub -eq 'bad' -and ($st -ne 'WARN' -or $rc -ne 1)) -or ($sub -eq 'missing' -and ($st -ne 'FAIL' -or $rc -ne 2))){throw "inventory $sub $st $rc"}
  }
 }
 Inspect-Profile Editor bad
 Rename-Item "$d/configs/vscode/extensions.txt" 'hidden'
 Inspect-Profile Editor missing
 Inspect-Profile Git git
 Write-Host 'PASS 1.5.3 backup, cleanup, editor, scope'
}finally{
 $env:PATH=$oldPath
 Remove-Item -LiteralPath $d -Force -Recurse
}
