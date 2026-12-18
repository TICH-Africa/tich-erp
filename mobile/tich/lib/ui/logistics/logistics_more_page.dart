import 'package:flutter/material.dart';

import '../../data/logistics_api.dart';
import '../procurement/procurement_web_handoff.dart';
import '../widgets/tich_global_more_footer.dart';
import '../widgets/tich_more_drawer.dart';
import '../widgets/tich_portal_chrome.dart';

class LogisticsMorePage extends StatelessWidget {
  const LogisticsMorePage({super.key, required this.api});

  final LogisticsApi api;

  static List<TichMoreItem> mainItems(BuildContext context) {
    return [
      TichMoreItem(
        label: 'Logistics dashboard (web)',
        icon: Icons.open_in_browser,
        onTap: () => tichOpenWebHandoff(context, path: '/logistics'),
      ),
      TichMoreItem(
        label: 'Request a vehicle (web)',
        icon: Icons.directions_car_outlined,
        onTap: () => tichOpenWebHandoff(
          context,
          path: '/employee/logistics/trip-requests/create',
        ),
      ),
    ];
  }

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: TichPortalPageColors.listPadding,
      children: [
        const TichPortalInBodyHeader(
          title: 'More',
          subtitle: 'Logistics tools and portal switches',
        ),
        const SizedBox(height: 8),
        ...mainItems(context).map(
          (item) => ListTile(
            leading: Icon(item.icon),
            title: Text(item.label),
            onTap: item.onTap,
          ),
        ),
        const SizedBox(height: 16),
        ...tichMoreMenuFooter(context, TichPortalMenuContext.logistics),
      ],
    );
  }
}