# PanelShop — build standard install zip (root folder inside zip is always: panelshop)
# Usage:
#   .\scripts\build-panelshop-zip.ps1

$ErrorActionPreference = 'Stop'

$pluginDir   = Split-Path -Parent $PSScriptRoot
$parentDir   = Split-Path -Parent $pluginDir
$zipPath     = Join-Path $parentDir 'panelshop.zip'
$stageRoot   = Join-Path $env:TEMP ("panelshop-zip-stage-" + [guid]::NewGuid().ToString('N'))
$stagePlugin = Join-Path $stageRoot 'panelshop'

Write-Host "Source: $pluginDir"
Write-Host "Stage:  $stagePlugin"

New-Item -ItemType Directory -Path $stagePlugin -Force | Out-Null

$excludeDirs = @('.git', '.cursor', 'node_modules', 'agent-transcripts', 'terminals')
Get-ChildItem -Path $pluginDir -Force | ForEach-Object {
    if ($excludeDirs -contains $_.Name) {
        return
    }
    if ($_.Extension -eq '.zip') {
        return
    }
    Copy-Item -Path $_.FullName -Destination (Join-Path $stagePlugin $_.Name) -Recurse -Force
}

if (-not (Test-Path (Join-Path $stagePlugin 'panelshop.php'))) {
    throw "panelshop.php not found in staged folder. Aborting."
}

if (Test-Path $zipPath) {
    Remove-Item $zipPath -Force
}

# Zip the stage root contents so entries are panelshop/...
Compress-Archive -Path (Join-Path $stageRoot '*') -DestinationPath $zipPath -CompressionLevel Optimal

Remove-Item $stageRoot -Recurse -Force

Add-Type -AssemblyName System.IO.Compression.FileSystem
$zip = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
try {
    $names = @($zip.Entries | ForEach-Object { ($_.FullName -replace '\\', '/') })
    $sample = ($names | Select-Object -First 8) -join ', '
    Write-Host "Sample entries: $sample"

    $hasRoot = $names | Where-Object { $_ -eq 'panelshop/panelshop.php' -or $_ -like 'panelshop/panelshop.php' } | Select-Object -First 1
    $badRoot = $names | Where-Object { $_ -match '^panelshop-\d+/' -or $_ -eq 'panelshop.php' } | Select-Object -First 1

    if (-not $hasRoot) {
        throw "Zip is invalid: missing panelshop/panelshop.php"
    }
    if ($badRoot) {
        throw "Zip is invalid: unexpected entry $badRoot"
    }
} finally {
    $zip.Dispose()
}

$sizeMb = [math]::Round((Get-Item $zipPath).Length / 1MB, 2)
Write-Host ""
Write-Host "Created: $zipPath"
Write-Host "Size: $sizeMb MB"
Write-Host "Structure OK: panelshop/panelshop.php"
Write-Host ""
Write-Host "Update without duplicate folder:"
Write-Host "  1) Deactivate PanelShop"
Write-Host "  2) Delete wp-content/plugins/panelshop (and any panelshop-1)"
Write-Host "  3) Plugins > Add New > Upload this panelshop.zip"
Write-Host "  OR replace files inside existing panelshop/ folder (no WP upload)"
