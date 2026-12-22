#requires -Version 5.1
[CmdletBinding()]
param(
 [string]$XamppRoot='E:\xampp',[string]$WebRoot,[string]$SiteHost='localhost',
 [ValidateRange(1,65535)][int]$HttpPort=80,[ValidateRange(1,65535)][int]$HttpsPort=443,
 [ValidateRange(1,65535)][int]$DbPort=3306,[ValidateRange(1,65535)][int]$DebugPort=9003,
 [string]$ReportDirectory="$env:TEMP\windows-recovery-153",[string]$WorkRoot='D:\dev-test',
 [switch]$Interactive,[switch]$Isolated,[string]$ExpectedDb,[string]$ExpectedPrefix,[string]$SiteTimezone='+00:00',[switch]$NoHttps
)
$ErrorActionPreference='Stop'
$guide=Split-Path -Parent $PSScriptRoot
if(!$WebRoot){$WebRoot=Join-Path $XamppRoot 'htdocs'}
if($env:OS -ne 'Windows_NT'){throw 'Use Windows PowerShell on the target machine.'}
& "$PSScriptRoot/verify-package.ps1" -Strict
if($LASTEXITCODE){throw 'Package mismatch. Use a clean extraction.'}
if($ReportDirectory -notmatch '^[a-zA-Z]:[\\/]'){throw 'Choose an absolute local reports directory'}
$dest=Join-Path ([IO.Path]::GetFullPath($ReportDirectory)) ((Get-Date -Format 'yyyyMMdd-HHmmss')+'-'+[guid]::NewGuid().ToString('N').Substring(0,6))
foreach($base in @($guide,$WebRoot,(Join-Path $XamppRoot htdocs))){
 if($dest.StartsWith([IO.Path]::GetFullPath($base).TrimEnd('\','/')+'\',[StringComparison]::OrdinalIgnoreCase)){throw 'Keep reports outside sites and package'}
}
if($Interactive){
 $Isolated=((Read-Host 'Local WordPress isolated? Type YES or Enter to skip') -ceq 'YES')
 if($Isolated){
  $ExpectedDb=Read-Host 'Expected DB from backup (blank if unknown)'
  $ExpectedPrefix=Read-Host 'Expected prefix from backup (blank if unknown)'
 }
}
New-Item -ItemType Directory -Path $dest -Force|Out-Null
Write-Host "Private reports: $dest"
$rows=New-Object 'System.Collections.Generic.List[object]'
function Add-Check($name,$status,$detail){$rows.Add([pscustomobject]@{Name=$name;Status=$status;Detail=[string]$detail;Advice=''})}
function Import-Checks($file,$rc){
 $files=@(Get-ChildItem -LiteralPath $dest -File -Filter $file -Recurse)
 if($files.Count -ne 1){throw "Missing or ambiguous $file (exit $rc)"}
 $data=Get-Content -Raw -LiteralPath $files[0].FullName -Encoding UTF8|ConvertFrom-Json
 if(!$data.Results.Count){throw "Empty $file"}
 $expected=0
 foreach($k in 'PASS','WARN','FAIL','SKIP'){
  $num=@($data.Results|Where-Object Status -eq $k).Count
  if($data.Summary.$k -ne $num){throw "Wrong $k count in $file"}
  if($k -eq 'WARN' -and $num){$expected=1}
  if($k -eq 'FAIL' -and $num){$expected=2}
 }
 if($rc -ne $expected){throw "Exit mismatch in $file"}
 foreach($r in $data.Results){
  if($r.Status -notin 'PASS','WARN','FAIL','SKIP'){throw "Bad status in $file"}
  Add-Check $r.Name $r.Status $r.Detail
  $rows[$rows.Count-1].Advice=[string]$r.Advice
 }
}
Add-Check 'Package' PASS 'Strict SHA256 verification'
try{
 & "$PSScriptRoot/check-environment.ps1" -Profile Full -XamppRoot $XamppRoot -Exact -CheckLocalServices -CheckHttps:(!$NoHttps) -HttpPort $HttpPort -HttpsPort $HttpsPort -DbPort $DbPort -ReportDirectory $dest
 Import-Checks 'environment-*.json' $LASTEXITCODE
 $md=@(Get-ChildItem -LiteralPath $dest -Filter 'environment-*.md')
 if($md.Count -ne 1 -or !$md[0].Length){throw 'Missing Windows Markdown report'}
}catch{Add-Check 'Windows suite' FAIL $_.Exception.Message}
try{
 $php=Join-Path $XamppRoot 'php\php.exe'
 $params=@("$PSScriptRoot/finish-check.php","--xampp-root=$XamppRoot","--web-root=$WebRoot","--host=$SiteHost","--port=$HttpPort","--db-port=$DbPort","--debug-port=$DebugPort","--report-dir=$dest")
 if($Isolated){
  $params+='--isolated'
  if($ExpectedDb){$params+="--expect-db=$ExpectedDb"}
  if($ExpectedPrefix){$params+="--expect-prefix=$ExpectedPrefix"}
  if($SiteTimezone){$params+="--site-tz=$SiteTimezone"}
 }
 & $php @params
 Import-Checks 'finish.json' $LASTEXITCODE
}catch{Add-Check 'PHP suite' FAIL $_.Exception.Message}
try{
 & "$PSScriptRoot/check-cleanup.ps1" -XamppRoot $XamppRoot -WebRoot $WebRoot -WorkRoot $WorkRoot 6>&1 |Tee-Object -FilePath (Join-Path $dest 'cleanup.txt')|Out-Host
 $state=if($LASTEXITCODE -eq 0){'PASS'}else{'WARN'}
 Add-Check 'Cleanup' $state 'See cleanup.txt for read-only inventory. Check archive and backups manually.'
}catch{Add-Check 'Cleanup' FAIL $_.Exception.Message}
$summary=[ordered]@{}
foreach($s in 'PASS','WARN','FAIL','SKIP'){$summary[$s]=@($rows|Where-Object Status -eq $s).Count}
$result=[ordered]@{Version='1.5.3 Windows + PHP';GeneratedAt=(Get-Date).ToString('o');Summary=$summary;Results=$rows.ToArray()}
$out=Join-Path $dest 'combined.json'
$result|ConvertTo-Json -Depth 7|Set-Content -LiteralPath $out -Encoding UTF8
Write-Host "REPORT: $out"
Write-Host "PASS=$($summary.PASS) WARN=$($summary.WARN) FAIL=$($summary.FAIL) SKIP=$($summary.SKIP)"
Write-Host 'Review skips and manual tasks. T04 skips are retained even when T05 runs.'
if($summary.FAIL){exit 2}
if($summary.WARN){exit 1}
exit 0
