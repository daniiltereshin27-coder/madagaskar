# Windows: powershell -ExecutionPolicy Bypass -File scripts\download-assets.ps1
Set-Location (Split-Path $PSScriptRoot -Parent)
Get-Content assets.tsv | ForEach-Object {
  $p, $u = $_ -split "`t"
  if (-not $p) { return }
  New-Item -ItemType Directory -Force -Path (Split-Path $p) | Out-Null
  if ((Test-Path $p) -and (Get-Item $p).Length -gt 0) { "есть: $p"; return }
  "качаю: $p"; Invoke-WebRequest -Uri $u -OutFile $p
}
"Готово."
