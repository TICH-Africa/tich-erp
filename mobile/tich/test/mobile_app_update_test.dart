import 'package:flutter_test/flutter_test.dart';
import 'package:tich/data/mobile_app_update.dart';

void main() {
  test('requires update when installed build is lower', () {
    const requirement = MobileAppReleaseRequirement(
      versionLabel: '1.0.3',
      buildNumber: 4,
      downloadPageUrl: 'https://tich.africa/mobile-app',
      downloadDirectUrl: 'https://tich.africa/mobile-app/download/android',
    );
    expect(
      mobileAppUpdateRequired(requirement: requirement, installedBuild: 3),
      isTrue,
    );
    expect(
      mobileAppUpdateRequired(requirement: requirement, installedBuild: 4),
      isFalse,
    );
  });
}