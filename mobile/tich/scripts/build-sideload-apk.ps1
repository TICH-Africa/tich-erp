# Release-optimized APK signed with the DEBUG key — internal tests ONLY (not ICT /mobile-app).
# ICT releases must use build-ict-release-apk.ps1 (upload key) so users can update without uninstalling.
$ErrorActionPreference = "Stop"
Set-Location (Join-Path $PSScriptRoot "..")

Write-Host "Building sideload release APK (debug signing, one APK per CPU)..."
flutter pub get
flutter build apk --release --split-per-abi --android-project-arg=debugReleaseSigning=true @args
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$outDir = Join-Path (Get-Location) "build\app\outputs\flutter-apk"
Write-Host ""
Write-Host "Install or share (use arm64 on most phones):"
Get-ChildItem $outDir -Filter "*release*.apk" | ForEach-Object { Write-Host $_.FullName }
