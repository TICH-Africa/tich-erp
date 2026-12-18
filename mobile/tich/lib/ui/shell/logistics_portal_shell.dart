import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../adaptive/adaptive.dart';
import '../../data/logistics_api.dart';
import '../logistics/logistics_home_page.dart';
import '../logistics/logistics_more_page.dart';
import '../logistics/logistics_trips_page.dart';
import '../widgets/tich_global_more_footer.dart';
import '../widgets/tich_more_drawer.dart';
import 'tich_logout.dart';

class LogisticsPortalShell extends StatefulWidget {
  const LogisticsPortalShell({super.key});

  @override
  State<LogisticsPortalShell> createState() => _LogisticsPortalShellState();
}

class _LogisticsPortalShellState extends State<LogisticsPortalShell> {
  final GlobalKey<AdaptiveTabScaffoldState> _scaffoldKey =
      GlobalKey<AdaptiveTabScaffoldState>();

  @override
  Widget build(BuildContext context) {
    final api = context.read<LogisticsApi>();
    final pages = [
      LogisticsHomePage(api: api),
      LogisticsTripsPage(api: api),
      LogisticsMorePage(api: api),
    ];

    return AdaptiveTabScaffold(
      key: _scaffoldKey,
      pages: pages,
      portalName: 'Logistics',
      onSignOut: tichLogout(context),
      moreIndex: 2,
      moreDrawer: (context) => TichMoreDrawer(
        portalName: 'Logistics',
        menuContext: TichPortalMenuContext.logistics,
        items: LogisticsMorePage.mainItems(context),
      ),
      items: const [
        AdaptiveTabItem(
          label: 'Home',
          materialIcon: Icons.home_outlined,
          materialActiveIcon: Icons.home,
          cupertinoIcon: CupertinoIcons.house,
          cupertinoActiveIcon: CupertinoIcons.house_fill,
        ),
        AdaptiveTabItem(
          label: 'Trips',
          materialIcon: Icons.directions_car_outlined,
          materialActiveIcon: Icons.directions_car,
          cupertinoIcon: CupertinoIcons.car,
          cupertinoActiveIcon: CupertinoIcons.car_fill,
        ),
        AdaptiveTabItem(
          label: 'More',
          materialIcon: Icons.more_horiz,
          materialActiveIcon: Icons.more_horiz,
          cupertinoIcon: CupertinoIcons.ellipsis,
          cupertinoActiveIcon: CupertinoIcons.ellipsis,
        ),
      ],
    );
  }
}