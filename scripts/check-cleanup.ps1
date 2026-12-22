#requires -Version 5.1
param([string]$XamppRoot='E:\xampp',[string]$WebRoot,[string]$WorkRoot='D:\dev-test',[string]$ExpectedHash='D0D521C900785DF3E0E0CF2F9947E3B510D75997C188730DD2254A157FB217DD')
$ErrorActionPreference='Stop'
if(!$WebRoot){$WebRoot=Join-Path $XamppRoot htdocs}
$php=Join-Path $XamppRoot php
$warn=0
foreach($d in @($WebRoot,$php)){if(!(Test-Path -LiteralPath $d -PathType Container)){throw "Missing $d"}}
foreach($i in Get-ChildItem -LiteralPath $WebRoot -Force){
 if($i.Name -match '^(lc-.*\.php|php-test|php-smoke|php-env-audit\.php|xdebug-env-check\.php|php-web-log-test-.*\.php|php-local-check.*\.php|finish-check\.php)$'){
  Write-Host "[WARN] Inspect $($i.FullName)";$warn++
 }
}
if(Test-Path -LiteralPath $WorkRoot -PathType Container){
 foreach($i in Get-ChildItem -LiteralPath $WorkRoot -Force){
  if($i.Name -match 'archive'){Write-Host "[INFO] Check archive content: $($i.FullName)"}
  if($i.Name -match '^(composer-(restore-)?test|php-local-check\.php|php\.ini)$'){Write-Host "[WARN] Review old test item: $($i.FullName)";$warn++}
 }
}else{Write-Host '[SKIP] Work folder unavailable'}
$h=(Get-FileHash -LiteralPath (Join-Path $php php.ini) -Algorithm SHA256).Hash
Write-Host "PHP SHA256 $h"
if($h -ne $ExpectedHash){Write-Host '[WARN] INI differs from reference';$warn++}
$b=@(Get-ChildItem -LiteralPath $php -File -Filter 'php.ini*.bak')
if(!$b.Count){Write-Host '[SKIP] No local .bak. Confirm external backups.'}
foreach($i in $b){Write-Host "[BACKUP] $($i.Name) $((Get-FileHash -LiteralPath $i.FullName).Hash)"}
Write-Host "Read-only inventory. Review=$warn. Archives and backup sources need manual comparison."
if($warn){exit 1}
exit 0
