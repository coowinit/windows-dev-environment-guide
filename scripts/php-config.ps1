#requires -Version 5.1
[CmdletBinding(SupportsShouldProcess=$true,ConfirmImpact='High')]
param(
 [Parameter(Mandatory=$true)][string]$Candidate,
 [Parameter(Mandatory=$true)][string]$ExpectedHash,
 [string]$XamppRoot='E:\xampp',
 [switch]$Apply,
 [switch]$Rollback,
 [switch]$AllowModuleChange
)
$ErrorActionPreference='Stop'
$dir=Join-Path $XamppRoot 'php'
$exe=Join-Path $dir 'php.exe'
$target=Join-Path $dir 'php.ini'
function Digest($p){(Get-FileHash -LiteralPath $p -Algorithm SHA256).Hash}
function Probe($p,[string[]]$opts){
 $raw=@(& $exe -c $p -d display_startup_errors=1 @opts 2>&1)
 if($LASTEXITCODE -ne 0 -or ($raw -match 'Startup:|Warning:|Fatal error|Parse error|syntax error|Failed loading|Cannot load')){ throw "PHP startup failed: $($raw -join ' ')" }
 return $raw
}
foreach($p in @($exe,$target,$Candidate)){
 $f=Get-Item -LiteralPath $p -Force
 if($f.PSIsContainer -or ($f.Attributes -band [IO.FileAttributes]::ReparsePoint)){throw 'Expected regular files'}
}
$Candidate=(Get-Item -LiteralPath $Candidate).FullName
$target=(Get-Item -LiteralPath $target).FullName
if($Candidate -eq $target -or $ExpectedHash -notmatch '^[a-f0-9]{64}$' -or (Digest $Candidate) -ne $ExpectedHash){throw 'Review candidate and SHA256'}
$old=Digest $target
if($old -eq $ExpectedHash){Write-Host 'Already identical. No change.';return}
if($Rollback){
 if($Candidate -notmatch '\.bak$'){throw 'Choose a verified .bak backup'}
 Write-Host 'Rollback: candidate must be the previously verified backup. Stop Apache before applying.'
}
foreach($p in @($target,$Candidate)){
 if($Rollback -and $p -eq $target){continue}
 $actual=Probe $p @('-r','echo php_ini_loaded_file();')
 if([IO.Path]::GetFullPath([string]$actual) -ne $p){throw "Wrong ini: $actual"}
 Probe $p @('--ini')
 Probe $p @('-v')
}
if(!$Rollback){
$mods=Compare-Object @(Probe $target @('-m')) @(Probe $Candidate @('-m'))
if($mods){$mods|Format-Table; if(!$AllowModuleChange){throw 'Modules changed. Review before using -AllowModuleChange.'}}
$probeCode='foreach(ini_get_all(null,false) as $k=>$v){echo $k,chr(61),hash(''sha256'',serialize($v)),PHP_EOL;}'
$diff=Compare-Object @(Probe $target @('-r',$probeCode)) @(Probe $Candidate @('-r',$probeCode))
$diff | ForEach-Object {($_.InputObject -split '=')[0]} | Sort-Object -Unique | ForEach-Object {Write-Host "Changed key: $_"}
}
Write-Host "Original SHA256 $old"
Write-Host "Candidate SHA256 $ExpectedHash"
if(!$Apply){Write-Host 'Preview only. No replacement.';return}
if(!$PSCmdlet.ShouldProcess($target,"Back up and replace with $Candidate")){return}
$id=[guid]::NewGuid().ToString('N')
$bak="$target.before-$id.bak"
$roll="$target.rollback-$id.bak"
$tmp="$target.$id.tmp"
[IO.File]::Copy($target,$bak,$false)
Write-Host "Backup: $bak"
if((Digest $bak) -ne $old){throw 'Backup mismatch'}
[IO.File]::Copy($Candidate,$tmp,$false)
if((Digest $tmp) -ne $ExpectedHash -or (Digest $target) -ne $old){throw "File changed. Review $tmp"}
[IO.File]::Replace($tmp,$target,$roll)
if((Digest $target) -ne $ExpectedHash -or (Digest $roll) -ne $old){throw "Verify target manually. Backup: $bak"}
Write-Host "Verified. Rollback: $roll"
Write-Host 'Restart Apache manually and run the site checks.'
