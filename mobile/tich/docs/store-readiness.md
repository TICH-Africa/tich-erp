# Store upload readiness (TICH mobile)

Engineering status as of the latest review. Console forms, screenshots, and signing secrets remain **your** tasks.

## Ready in codebase

| Area | Status |
|------|--------|
| Production API default | `https://tich.africa` (`ApiConfig`) |
| Release cleartext (Android) | HTTPS-only `network_security_config` |
| Release signing gate (Android) | AAB/APK release fails without `android/key.properties` |
| ProGuard / R8 | Enabled with `proguard-rules.pro` |
| Permissions + disclosures | Camera, location (foreground), notifications, biometrics |
| Privacy policy in-app | Help → Privacy (`https://tich.africa/privacy`) |
| iOS usage strings | Camera, photos, location, Face ID |
| iOS privacy manifest | `ios/Runner/PrivacyInfo.xcprivacy` |
| iOS export encryption flag | `ITSAppUsesNonExemptEncryption` = false |
| App icons | `flutter_launcher_icons` (iOS alpha stripped for App Store) |
| Version / build | `pubspec.yaml` `version:` (e.g. `1.0.2+3`) |

## Before you upload

### Google Play

1. Create upload keystore + `android/key.properties` (see `android/key.properties.example`).
2. `.\scripts\build-play-aab.ps1`
3. Complete [google-play-console.md](google-play-console.md) (Data safety, app access, tester accounts).
4. Smoke **release** build: login, OTP, clock-in, camera, notifications.

### Apple App Store

1. Apple Developer Program + bundle `com.tich.africa.tich`.
2. On a Mac: `flutter build ipa --release` (production API is already default).
3. Complete [app-store-connect.md](app-store-connect.md) (App Privacy, review login + OTP).
4. Confirm **1024×1024** marketing icon has no transparency (regenerate icons after logo changes).

## Not in git (expected)

- `android/key.properties`, `upload-keystore.jks`
- `android/local.properties`
- iOS signing certificates / provisioning profiles (Xcode team)

## Verify locally

```powershell
cd mobile/tich
flutter analyze
flutter test
flutter build appbundle --release   # needs key.properties
```

iOS build must run on macOS with Xcode.