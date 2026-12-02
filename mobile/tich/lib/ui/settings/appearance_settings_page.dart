import 'package:flutter/material.dart';

import '../../adaptive/adaptive.dart';
import '../../settings/app_settings.dart';
import '../widgets/tich_theme_picker_sheet.dart';
import '../widgets/tich_portal_chrome.dart';
import '../widgets/tich_widgets.dart';

class AppearanceSettingsPage extends StatelessWidget {
  const AppearanceSettingsPage({super.key});

  @override
  Widget build(BuildContext context) {
    final settings = AppSettings.instance;

    return AdaptiveScaffold(
      title: 'Appearance',
      body: TichPortalSecondaryChrome(
        subtitle: 'Theme and text size',
        child: ListenableBuilder(
        listenable: settings,
        builder: (context, _) {
          return ListView(
            padding: TichPortalPageColors.listPadding,
            children: [
              const TichSectionHeader('Font size'),
              TichCard(
                child: Column(
                  children: [
                    for (final size in AppFontSize.values)
                      RadioListTile<AppFontSize>(
                        contentPadding: EdgeInsets.zero,
                        title: Text(switch (size) {
                          AppFontSize.small => 'Small',
                          AppFontSize.normal => 'Default',
                          AppFontSize.large => 'Large',
                        }),
                        value: size,
                        groupValue: settings.fontSize,
                        onChanged: (v) {
                          if (v != null) settings.setFontSize(v);
                        },
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              const TichSectionHeader('Theme'),
              TichCard(
                child: Column(
                  children: [
                    for (final mode in ThemeMode.values)
                      RadioListTile<ThemeMode>(
                        contentPadding: EdgeInsets.zero,
                        title: Text(tichThemeModeLabel(mode)),
                        value: mode,
                        groupValue: settings.themeMode,
                        onChanged: (v) {
                          if (v != null) settings.setThemeMode(v);
                        },
                      ),
                  ],
                ),
              ),
            ],
          );
        },
      ),
      ),
    );
  }
}
