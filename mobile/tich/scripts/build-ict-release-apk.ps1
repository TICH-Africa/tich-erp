# Production-signed universal APK for ICT /mobile-app (upload key in key.properties).
# Always publish THIS build to ICT — never debug-signed APKs — so users can update in place.
$ErrorActionPreference = "Stop"
Set-Location (Join-Path $PSScriptRoot "..")

$keyProps = Join-Path (Get-Location) "android\key.properties"
if (-not (Test-Path $keyProps)) {
    Write-Error "Missing android/key.properties. ICT releases must use the upload keystore so updates replace the app without uninstalling."
}

Write-Host "Building universal production release APK (com.tich.africa.tich, upload signing)..."
flutter pub get
flutter build apk --release @args
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$apk = Join-Path (Get-Location) "build\app\outputs\flutter-apk\app-release.apk"
Write-Host ""
Write-Host "Upload to ICT -> Mobile app releases:"
Write-Host $apk
Write-Host ""
Write-Host "Important: Every ICT publish must use this same upload keystore. Mixing debug-signed and release-signed APKs causes 'conflicting with an existing package'."