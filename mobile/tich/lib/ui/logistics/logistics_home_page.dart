import 'package:flutter/material.dart';

import '../../data/logistics_api.dart';
import '../../theme/tich_theme.dart';
import '../widgets/tich_portal_chrome.dart';
import '../widgets/tich_widgets.dart';

class LogisticsHomePage extends StatefulWidget {
  const LogisticsHomePage({super.key, required this.api});

  final LogisticsApi api;

  @override
  State<LogisticsHomePage> createState() => _LogisticsHomePageState();
}

class _LogisticsHomePageState extends State<LogisticsHomePage> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = widget.api.dashboard();
  }

  Future<void> _reload() async {
    setState(() {
      _future = widget.api.dashboard(fresh: true);
    });
    await _future;
  }

  int _metric(Map<String, dynamic>? m, String key) =>
      (m?[key] as num?)?.toInt() ?? 0;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: _reload,
      child: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snap) {
          if (snap.connectionState == ConnectionState.waiting && !snap.hasData) {
            return const Center(child: CircularProgressIndicator());
          }
          final data = snap.data ?? {};
          final metrics = data['metrics'] as Map<String, dynamic>? ?? {};

          return ListView(
            padding: TichPortalPageColors.listPadding,
            children: [
              const TichPortalInBodyHeader(
                title: 'Logistics',
                subtitle: 'Fleet and active trips',
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  _StatChip(
                    label: 'Available vehicles',
                    value: _metric(metrics, 'vehicles_available'),
                  ),
                  _StatChip(
                    label: 'On trip',
                    value: _metric(metrics, 'vehicles_on_trip'),
                  ),
                  _StatChip(
                    label: 'Awaiting driver',
                    value: _metric(metrics, 'pending_driver'),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Text(
                'Active trips',
                style: tichUi(fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 8),
              ...((data['active_trips'] as List?) ?? []).map((raw) {
                final trip = raw as Map<String, dynamic>;
                return Card(
                  child: ListTile(
                    title: Text(trip['request_number']?.toString() ?? 'Trip'),
                    subtitle: Text(
                      '${trip['origin']} → ${trip['destination']}\n'
                      '${trip['status_label'] ?? trip['status']}',
                    ),
                    isThreeLine: true,
                  ),
                );
              }),
              if (((data['active_trips'] as List?) ?? []).isEmpty)
                Text(
                  'No vehicles currently on trip.',
                  style: tichUi(color: TichColors.neutralMuted),
                ),
            ],
          );
        },
      ),
    );
  }
}

class _StatChip extends StatelessWidget {
  const _StatChip({required this.label, required this.value});

  final String label;
  final int value;

  @override
  Widget build(BuildContext context) {
    return Chip(
      label: Text('$label: $value'),
      backgroundColor: TichColors.blue.withValues(alpha: 0.08),
    );
  }
}