import 'package:flutter/material.dart';

import '../../data/logistics_api.dart';
import '../../theme/tich_theme.dart';
import '../widgets/tich_portal_chrome.dart';
import '../widgets/tich_widgets.dart';

class LogisticsTripsPage extends StatefulWidget {
  const LogisticsTripsPage({super.key, required this.api});

  final LogisticsApi api;

  @override
  State<LogisticsTripsPage> createState() => _LogisticsTripsPageState();
}

class _LogisticsTripsPageState extends State<LogisticsTripsPage> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = widget.api.tripRequests();
  }

  Future<void> _reload() async {
    setState(() {
      _future = widget.api.tripRequests();
    });
    await _future;
  }

  Future<void> _approve(Map<String, dynamic> trip) async {
    final id = (trip['id'] as num?)?.toInt();
    if (id == null) return;
    await widget.api.driverApproveTrip(id);
    await _reload();
  }

  Future<void> _complete(Map<String, dynamic> trip) async {
    final id = (trip['id'] as num?)?.toInt();
    if (id == null) return;
    await widget.api.completeTrip(id);
    await _reload();
  }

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
          final trips =
              (snap.data?['data'] as List?)?.cast<Map<String, dynamic>>() ??
                  [];

          return ListView(
            padding: TichPortalPageColors.listPadding,
            children: [
              const TichPortalInBodyHeader(
                title: 'My trips',
                subtitle: 'Approve or complete assigned journeys',
              ),
              const SizedBox(height: 8),
              ...trips.map((trip) {
                final status = trip['status']?.toString() ?? '';
                return Card(
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          trip['request_number']?.toString() ?? 'Request',
                          style: tichUi(fontWeight: FontWeight.w600),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          '${trip['origin']} → ${trip['destination']}',
                          style: tichUi(color: TichColors.neutralMuted),
                        ),
                        Text(trip['status_label']?.toString() ?? status),
                        if (status == 'pending_driver') ...[
                          const SizedBox(height: 8),
                          FilledButton(
                            onPressed: () => _approve(trip),
                            child: const Text('Approve & start trip'),
                          ),
                        ],
                        if (status == 'on_trip') ...[
                          const SizedBox(height: 8),
                          FilledButton(
                            onPressed: () => _complete(trip),
                            child: const Text('Mark trip complete'),
                          ),
                        ],
                      ],
                    ),
                  ),
                );
              }),
              if (trips.isEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 24),
                  child: Text(
                    'No trips in your queue.',
                    style: tichUi(color: TichColors.neutralMuted),
                    textAlign: TextAlign.center,
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}