#requires -Version 5.1
param([switch]$Strict)
$seen=@{}
$ErrorActionPreference='Stop'
$base=Split-Path -Parent $PSScriptRoot
$bad=0
$checked=0
foreach($line in Get-Content -LiteralPath (Join-Path $base 'SHA256SUMS.txt')){
 if($line -notmatch '^([0-9a-f]{64})  ([a-zA-Z0-9_.\-/]+)$'){throw 'Invalid manifest line'}
 $expected=$Matches[1]
 $name=$Matches[2]
 if($name.Contains('..') -or $name.StartsWith('/')){throw 'Invalid relative path'}
 if($seen.ContainsKey($name)){throw "Duplicate: $name"}
 $seen[$name]=1
 $p=Join-Path $base $name
 if(!(Test-Path -LiteralPath $p -PathType Leaf) -or (Get-FileHash -LiteralPath $p -Algorithm SHA256).Hash -ne $expected){Write-Host "[FAIL] $name";$bad++}
 $checked++
}
if($Strict){
 if($checked -ne 67){Write-Host '[FAIL] Unexpected manifest count';$bad++}
 foreach($item in Get-ChildItem -LiteralPath $base -Force -Recurse -File){
  $rel=$item.FullName.Substring($base.Length+1).Replace('\','/')
  if($rel -eq 'SHA256SUMS.txt' -or $rel.StartsWith('.git/')){continue}
  if(!$seen.ContainsKey($rel)){Write-Host "[FAIL] Extra file: $rel";$bad++}
 }
}
Write-Host "Package files checked: $checked   Mismatches: $bad"
if(!$checked -or $bad){exit 2}
exit 0
