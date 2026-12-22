#requires -Version 5.1
[CmdletBinding()]
param(
 [Parameter(Mandatory=$true)][string]$Root,
 [string[]]$Required=@('projects','xampp','database','settings'),
 [string[]]$HashFiles=@(),
 [string]$DatabaseDir='database',
 [string[]]$SqlFiles=@(),
 [hashtable]$ExpectedHashes=@{},
 [string[]]$WordPressSites=@(),
 [string[]]$ExternalMediaSites=@(),
 [switch]$RequireSql
)
$ErrorActionPreference='Stop'
$dir=Get-Item -LiteralPath $Root -Force
if(!$dir.PSIsContainer -or ($dir.Attributes -band [IO.FileAttributes]::ReparsePoint)){throw 'Select a real backup directory.'}
$base=$dir.FullName.TrimEnd([IO.Path]::DirectorySeparatorChar)+[IO.Path]::DirectorySeparatorChar
function Get-BackupItem([string]$relative) {
 if([IO.Path]::IsPathRooted($relative) -or ($relative -split '[\\/]' -contains '..') -or $relative.Contains(':')){throw 'Use paths relative to the backup root.'}
 $p=$base
 foreach($part in ($relative -split '[\\/]')){
    if(!$part -or $part -eq '.'){continue}
    $p=Join-Path $p $part
    if(!(Test-Path -LiteralPath $p)){return}
    $item=Get-Item -LiteralPath $p -Force
    if($item.Attributes -band [IO.FileAttributes]::ReparsePoint){throw "Linked entry: $relative"}
 }
 if(!$item){throw 'Empty entry.'}
 return $item
}
$warnings=0
$bad=0
if($WordPressSites.Count){
 $RequireSql=$true
 if(@($WordPressSites|Sort-Object -Unique).Count -ne $WordPressSites.Count){throw 'Duplicate WordPress site'}
 if(@($SqlFiles|Sort-Object -Unique).Count -ne $SqlFiles.Count){throw 'Use a distinct dump per site or inspect shared databases manually'}
 if($SqlFiles.Count -ne $WordPressSites.Count){Write-Host '[FAIL] Provide one SQL file per site, in site order';$bad++}
 foreach($site in $WordPressSites){
  $idx=[array]::IndexOf($WordPressSites,$site)
  Write-Host "Site $site -> $($SqlFiles[$idx])"
  foreach($leaf in @('wp-config.php','wp-content/themes','wp-content/plugins','wp-content/uploads')){
   if($leaf -like '*/uploads' -and $ExternalMediaSites -contains $site){Write-Host '[SKIP] Verify external media separately';continue}
   $part=Get-BackupItem "$site/$leaf"
   if(!$part -or ($leaf -eq 'wp-config.php' -and ($part.PSIsContainer -or !$part.Length)) -or ($leaf -ne 'wp-config.php' -and !$part.PSIsContainer)){Write-Host "[FAIL] Missing or invalid $site/$leaf";$bad++;continue}
   if($part.PSIsContainer){
    $stack=New-Object System.Collections.Stack
    $stack.Push($part.FullName);$cnt=0;$size=0L
    while($stack.Count){foreach($entry in Get-ChildItem -LiteralPath $stack.Pop() -Force){
     if($entry.Attributes -band [IO.FileAttributes]::ReparsePoint){continue}
     if($entry.PSIsContainer){$stack.Push($entry.FullName)}else{$cnt++;$size+=$entry.Length}
    }}
    Write-Host "$leaf files=$cnt bytes=$size"
    if(!$cnt){Write-Host "[WARN] Empty $leaf";$warnings++}
   }else{Write-Host "[PASS] $site/$leaf"}
  }
 }
}
foreach($r in $Required){
 $found=Get-BackupItem $r
 if(!$found){Write-Host "[FAIL] Missing $r";$bad++}
 elseif($found.PSIsContainer -and !(Get-ChildItem -LiteralPath $found.FullName -Force | Select-Object -First 1)){Write-Host "[WARN] Empty directory $r";$warnings++}
 elseif(!$found.PSIsContainer -and $found.Length -eq 0){Write-Host "[WARN] Empty file $r";$warnings++}
 else{Write-Host "[PASS] Present $r"}
}
$db=Get-BackupItem $DatabaseDir
$dbPath=if($db -and $db.PSIsContainer){$db.FullName+[IO.Path]::DirectorySeparatorChar}else{''}
$todo=New-Object System.Collections.Stack
$todo.Push($dir.FullName)
$n=0;$bytes=0L;$sql=0;$manifests=0
while($todo.Count){
 foreach($f in (Get-ChildItem -LiteralPath $todo.Pop() -Force)){
  if($f.Attributes -band [IO.FileAttributes]::ReparsePoint){$warnings++;Write-Host '[WARN] Link skipped';continue}
  if($f.PSIsContainer){$todo.Push($f.FullName);continue}
  $n++;$bytes+=$f.Length
  $relative=$f.FullName.Substring($base.Length)
  if($dbPath -and $f.FullName.StartsWith($dbPath,[StringComparison]::OrdinalIgnoreCase) -and $f.Name -match '\.sql(\.gz)?$' -and $f.Length -gt 0){$sql++;Write-Host "[SQL] $relative ($($f.Length) bytes)"}
  if($f.Name -match '^(requirements.*\.txt|pyproject\.toml|poetry\.lock|uv\.lock|package(-lock)?\.json|pnpm-lock\.yaml|yarn\.lock|composer\.(json|lock))$'){$manifests++;Write-Host "[Manifest] $relative"}
 }
}
foreach($r in $HashFiles){
 $f=Get-BackupItem $r
 if(!$f -or $f.PSIsContainer){Write-Host "[FAIL] No regular file $r";$bad++;continue}
 Write-Host "SHA256 $((Get-FileHash -LiteralPath $f.FullName -Algorithm SHA256).Hash) $r"
}
foreach($file in $SqlFiles){
 if($file -match '[\\/:]' -or $file -notmatch '\.sql(\.gz)?$'){throw 'Use SQL filenames only'}
 $item=Get-BackupItem "$DatabaseDir/$file"
 if(!$dbPath -or !$item -or $item.PSIsContainer -or !$item.Length){Write-Host "[FAIL] Missing or empty dump $file";$bad++}
 else{Write-Host "[PASS] Nonempty dump $file"}
}
foreach($file in $ExpectedHashes.Keys){
 $item=Get-BackupItem $file
 if(!$item -or $item.PSIsContainer -or $ExpectedHashes[$file] -notmatch '^[a-f0-9]{64}$' -or (Get-FileHash -LiteralPath $item.FullName -Algorithm SHA256).Hash -ne $ExpectedHashes[$file]){Write-Host "[FAIL] Hash $file";$bad++}
 else{Write-Host "[PASS] Hash $file"}
}
if($RequireSql -and !$SqlFiles.Count){Write-Host '[WARN] Specify -SqlFiles to confirm site names';$warnings++}
Write-Host '[SKIP] Import not tested. Restore to an isolated empty database before relying on this backup.'
if($RequireSql -and !$sql){Write-Host '[FAIL] No nonempty SQL or SQL.GZ';$bad++}
Write-Host "Files=$n Bytes=$bytes Manifests=$manifests SQL=$sql WARN=$warnings FAIL=$bad"
Write-Host 'Manual review: compare hashes with source, test SQL import and confirm credentials can be restored.'
if($bad){exit 2};if($warnings){exit 1};exit 0
