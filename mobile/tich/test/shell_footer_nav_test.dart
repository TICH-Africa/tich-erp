import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tich/adaptive/adaptive.dart';
import 'package:tich/navigation/tich_root_nav.dart';

const _tabs = [
  AdaptiveTabItem(
    label: 'Home',
    materialIcon: Icons.home_outlined,
    cupertinoIcon: Icons.home,
  ),
  AdaptiveTabItem(
    label: 'Stock',
    materialIcon: Icons.inventory_2_outlined,
    cupertinoIcon: Icons.inventory_2,
  ),
];

Future<void> pumpShell(WidgetTester tester) async {
  await tester.binding.setSurfaceSize(const Size(390, 844));
  addTearDown(() => tester.binding.setSurfaceSize(null));

  await tester.pumpWidget(
    MaterialApp(
      navigatorKey: TichRootNav.navigatorKey,
      home: AdaptiveTabScaffold(
        pages: List.generate(
          _tabs.length,
          (i) => AdaptiveScaffold(title: 'Page $i', body: const SizedBox()),
        ),
        items: _tabs,
        portalName: 'Procurement portal',
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('a page opened from a tile keeps the footer tabs', (
    tester,
  ) async {
    await pumpShell(tester);

    TichRootNav.push(
      const AdaptiveScaffold(title: 'Stock alerts', body: SizedBox()),
    );
    await tester.pumpAndSettle();

    expect(find.text('Stock alerts'), findsOneWidget);
    expect(find.byType(NavigationBar), findsOneWidget);
    expect(find.text('Stock'), findsOneWidget);
  });

  testWidgets('a tab tap closes the opened page', (tester) async {
    await pumpShell(tester);

    TichRootNav.push(
      const AdaptiveScaffold(title: 'Stock alerts', body: SizedBox()),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Stock'));
    await tester.pumpAndSettle();

    expect(find.text('Stock alerts'), findsNothing);
    expect(find.text('Page 1'), findsOneWidget);
  });

  testWidgets('the system back button closes the opened page, not the app', (
    tester,
  ) async {
    final exits = <MethodCall>[];
    tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(
      SystemChannels.platform,
      (call) async {
        if (call.method == 'SystemNavigator.pop') exits.add(call);
        return null;
      },
    );
    await pumpShell(tester);

    TichRootNav.push(
      const AdaptiveScaffold(title: 'Assets', body: SizedBox()),
    );
    await tester.pumpAndSettle();

    expect(await tester.binding.handlePopRoute(), isTrue);
    await tester.pumpAndSettle();

    expect(find.text('Assets'), findsNothing);
    expect(find.text('Page 0'), findsOneWidget);
    expect(exits, isEmpty);
  });

  testWidgets('back on a tab still leaves the app', (tester) async {
    final exits = <MethodCall>[];
    tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(
      SystemChannels.platform,
      (call) async {
        if (call.method == 'SystemNavigator.pop') exits.add(call);
        return null;
      },
    );
    await pumpShell(tester);

    expect(await tester.binding.handlePopRoute(), isTrue);
    await tester.pumpAndSettle();

    expect(exits, hasLength(1));
  });

  testWidgets('a side bar link opens its page and closes the side bar', (
    tester,
  ) async {
    await tester.binding.setSurfaceSize(const Size(390, 844));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    await tester.pumpWidget(
      MaterialApp(
        navigatorKey: TichRootNav.navigatorKey,
        home: AdaptiveTabScaffold(
          pages: List.generate(
            _tabs.length,
            (i) => AdaptiveScaffold(title: 'Page $i', body: const SizedBox()),
          ),
          items: _tabs,
          portalName: 'Procurement portal',
          moreIndex: 1,
          moreDrawer: (context) =>
              const Drawer(child: Center(child: Text('Settings'))),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text(_tabs[1].label));
    await tester.pumpAndSettle();
    expect(find.text('Settings'), findsOneWidget);

    TichRootNav.push(
      const AdaptiveScaffold(title: 'Stock alerts', body: SizedBox()),
    );
    await tester.pumpAndSettle();

    expect(find.text('Stock alerts'), findsOneWidget);
    expect(find.text('Settings'), findsNothing);
    expect(find.byType(NavigationBar), findsOneWidget);
  });

  testWidgets('the page pops back to the tab it came from', (tester) async {
    await pumpShell(tester);

    TichRootNav.push(
      Builder(
        key: UniqueKey(),
        builder: (context) => AdaptiveScaffold(
          title: 'Assets',
          body: TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Close'),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Assets'), findsOneWidget);

    await tester.tap(find.text('Close'));
    await tester.pumpAndSettle();

    expect(find.text('Assets'), findsNothing);
    expect(find.text('Page 0'), findsOneWidget);
  });
}
