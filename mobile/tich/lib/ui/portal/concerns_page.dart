import 'package:flutter/material.dart';
import '../../data/api_client.dart';
import '../../data/employee_api.dart';
import '../../theme/tich_theme.dart';
import '../../adaptive/adaptive.dart';
import '../widgets/tich_widgets.dart';
import '../widgets/tich_portal_chrome.dart';
import '../widgets/tich_form_dialog.dart';
import '../widgets/tich_live_refresh.dart';
import 'portal_helpers.dart';

class ConcernsPage extends StatefulWidget {
  const ConcernsPage({super.key, required this.api});

  final EmployeeApi api;

  @override
  State<ConcernsPage> createState() => _ConcernsPageState();
}

class _ConcernsPageState extends State<ConcernsPage> {
  late Future<Map<String, dynamic>> _future;
  Object? _dataCache;

  @override
  void initState() {
    super.initState();
    portalPrimeScreen(
      persistKey: 'portal.concerns',
      setCache: (c) => _dataCache = c,
      setFuture: (f) => _future = f,
      fetch: () => widget.api.concerns(),
      mounted: () => mounted,
      scheduleLiveRefresh: _liveRefresh,
    );
  }

  Future<void> _reload() => tichRefreshCached<Map<String, dynamic>>(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.concerns(),
      onData: (data) => _dataCache = data,
      persistKey: 'portal.concerns',
    );

  void _liveRefresh() {
    tichSilentReload(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.concerns(),
      onData: (data) => _dataCache = data,
      persistKey: 'portal.concerns',
    );
  }

  Future<void> _raise(Map<String, dynamic> data) async {
    final categories = Map<String, dynamic>.from(data['categories'] as Map? ?? {});
    String? category = categories.keys.firstOrNull;
    final subject = TextEditingController();
    final description = TextEditingController();
    bool? ok;
    try {
      ok = await showDialog<bool>(
        context: context,
        builder: (ctx) => tichWrapDialogRoute(
          TichFormDialog(
            title: const Text('Raise a concern'),
            scrollable: true,
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                TichDropdownFormField<String>(
                  value: category,
                  items: categories.entries
                      .map((e) => DropdownMenuItem(value: e.key, child: Text('${e.value}')))
                      .toList(),
                  onChanged: (v) => category = v,
                  decoration: const InputDecoration(labelText: 'Category'),
                ),
                TextField(controller: subject, decoration: const InputDecoration(labelText: 'Subject')),
                TextField(
                  controller: description,
                  maxLines: 4,
                  decoration: const InputDecoration(labelText: 'Description'),
                ),
              ],
            ),
            actions: [
              TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Cancel')),
              FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Submit')),
            ],
          ),
        ),
      );
    } finally {
      subject.dispose();
      description.dispose();
    }
    if (ok != true || category == null) return;
    try {
      await widget.api.submitConcern({
        'concern_category': category,
        'subject': subject.text.trim(),
        'description': description.text.trim(),
      });
      _reload();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    }
  }

  @override
  Widget build(BuildContext context) {
    return TichLiveRefreshBinder(
      onLiveRefresh: _liveRefresh,
      child: AdaptiveScaffold(
      title: 'Concerns',
      portalSecondaryIntro: false,
      floatingActionButton: FutureBuilder(
        future: _future,
        builder: (context, snap) {
          if (!snap.hasData) return const SizedBox.shrink();
          return FloatingActionButton.extended(
            heroTag: 'portal-concerns',
            onPressed: () => _raise(snap.data!),
            icon: const Icon(Icons.add),
            label: const Text('Raise'),
          );
        },
      ),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snap) {
          final merged = tichMergeSnapshot(snap, _dataCache as dynamic, persistKey: 'portal.concerns');
          if (tichShowLoadingSpinner(snap, merged)) { return tichInstantWaitBody(onRefresh: () async => _reload()); }
          if (merged == null && snap.hasError) {
            return TichErrorRefresh(message: snap.error.toString(), onRetry: _reload);
          }
          final data = merged! as Map<String, dynamic>;
          final items = data['concerns'] as List? ?? const [];
          return TichPortalScrollFrame(
            onRefresh: () async => _reload(),
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 88),
            header: const TichPortalInBodyHeader(
              mode: TichPortalHeaderMode.compact,
              title: '',
              subtitle: 'Raise and track workplace concerns with HR',
            ),
            children: [
                if (items.isEmpty)
                  const TichPortalSurfaceCard(child: TichEmpty('No concerns filed.'))
                else
                  ...items.map((raw) {
                    final c = Map<String, dynamic>.from(raw as Map);
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: TichPortalSurfaceCard(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(c['subject']?.toString() ?? '', style: tichUi(fontWeight: FontWeight.w700)),
                            const SizedBox(height: 4),
                            TichStatusChip(c['status']?.toString() ?? '', tone: toneForStatus(c['status']?.toString())),
                          ],
                        ),
                      ),
                    );
                  }),
            ],
          );
        },
      ),
      ),
    );
  }
}
