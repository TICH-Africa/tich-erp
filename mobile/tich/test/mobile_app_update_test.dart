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

  test('parses 426 blocked body into requirement', () {
    final requirement = mobileAppReleaseRequirementFromBlockedBody({
      'code': 'mobile_app_update_required',
      'mobile_app_update_required': true,
      'required_build_number': 4,
      'required_version_label': '1.0.3',
      'download_page_url': 'https://tich.africa/mobile-app',
      'download_direct_url': 'https://tich.africa/mobile-app/download/android',
    });
    expect(requirement, isNotNull);
    expect(requirement!.buildNumber, 4);
    expect(requirement.versionLabel, '1.0.3');
  });
}