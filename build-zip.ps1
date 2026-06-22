$ErrorActionPreference = 'Stop'

$sourceDir = $PSScriptRoot
$zipPath   = Join-Path (Split-Path $sourceDir -Parent) 'product-reservation-calendar.zip'
$rootName  = Split-Path $sourceDir -Leaf

$excludePattern = '(\\|/)(\.git|wp-ai-web-translator)(\\|/)|\.zip$'

if (Test-Path $zipPath) {
	Remove-Item $zipPath -Force
}

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$zip = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)

Get-ChildItem -Path $sourceDir -Recurse -File | Where-Object {
	$_.Name -ne 'build-zip.ps1' -and $_.FullName -notmatch $excludePattern
} | ForEach-Object {
	$relative  = $_.FullName.Substring($sourceDir.Length + 1).Replace('\', '/')
	$entryName = "$rootName/$relative"
	[void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
		$zip,
		$_.FullName,
		$entryName,
		[System.IO.Compression.CompressionLevel]::Optimal
	)
}

$zip.Dispose()

Write-Host "Created: $zipPath"
tar -tf $zipPath | Select-Object -First 12
