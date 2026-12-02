import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../adaptive/adaptive.dart';
import '../../data/employee_api.dart';
import '../../data/tich_screen_cache.dart';
import '../../theme/tich_theme.dart';
import '../widgets/tich_live_refresh.dart';
import '../widgets/tich_portal_chrome.dart';
import '../widgets/tich_widgets.dart';
import 'employee_prefetch.dart';
import 'portal_helpers.dart';

class PayslipsPage extends StatefulWidget {
  const PayslipsPage({super.key, required this.api});

  final EmployeeApi api;

  @override
  State<PayslipsPage> createState() => _PayslipsPageState();
}

class _PayslipsPageState extends State<PayslipsPage> {
  static const _cacheKey = 'portal.payslips_bundle';

  late Future<Map<String, dynamic>> _future;
  Object? _dataCache;
  final ValueNotifier<bool> _showCompensation = ValueNotifier(false);

  Future<Map<String, dynamic>> _fetchAll() async {
    final payslips = await widget.api.payslips();
    final compensation = TichScreenCache.read<Map<String, dynamic>>(
      'portal.dashboard',
    )?['compensation'];
    final dashboard = TichScreenCache.read<Map<String, dynamic>>('portal.dashboard');
    final payrollBreakdown = dashboard?['monthly_payroll_breakdown'];
    if (compensation is Map) {
      return {
        'payslips': payslips['payslips'],
        'compensation': compensation,
        if (payrollBreakdown is Map) 'monthly_payroll_breakdown': payrollBreakdown,
      };
    }
    return {
      'payslips': payslips['payslips'],
      'compensation': const <String, dynamic>{},
      if (payrollBreakdown is Map) 'monthly_payroll_breakdown': payrollBreakdown,
    };
  }

  void _loadCompensationIfNeeded() {
    final cached = TichScreenCache.read<Map<String, dynamic>>('portal.dashboard');
    final comp = cached?['compensation'];
    if (comp is Map && comp.isNotEmpty) return;
    unawaited(
      widget.api.dashboard().then((dashboard) {
        if (!mounted) return;
        TichScreenCache.write('portal.dashboard', dashboard);
        setState(() {
          if (_dataCache is Map<String, dynamic>) {
            final cache = _dataCache as Map<String, dynamic>;
            cache['compensation'] = dashboard['compensation'] ?? {};
            final breakdown = dashboard['monthly_payroll_breakdown'];
            if (breakdown is Map) {
              cache['monthly_payroll_breakdown'] = breakdown;
            }
          }
        });
      }).catchError((_) {}),
    );
  }

  @override
  void initState() {
    super.initState();
    portalPrimeScreen(
      persistKey: _cacheKey,
      setCache: (c) => _dataCache = c,
      setFuture: (f) => _future = f,
      fetch: _fetchAll,
    );
    WidgetsBinding.instance.addPostFrameCallback((_) => _loadCompensationIfNeeded());
  }

  @override
  void dispose() {
    _showCompensation.dispose();
    super.dispose();
  }

  Future<void> _reload() => portalCachedReload(
        mounted: () => mounted,
        setState: setState,
        fetch: _fetchAll,
        onData: (data) => _dataCache = data,
        persistKey: _cacheKey,
      );

  void _liveRefresh() {
    tichSilentReload(
      mounted: () => mounted,
      setState: setState,
      fetch: _fetchAll,
      onData: (data) => _dataCache = data,
      persistKey: _cacheKey,
    );
  }

  Future<void> _open(Map<String, dynamic> item) async {
    final id = (item['id'] as num).toInt();
    EmployeePrefetch.payslipDetail(widget.api, id);
    final cached = portalReadCache(EmployeePrefetch.payslipKey(id));
    final detail = cached ??
        await widget.api.payslip(id);
    if (!mounted) return;
    await Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => PayslipDetailPage(detail: detail),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return TichLiveRefreshBinder(
      onLiveRefresh: _liveRefresh,
      child: AdaptiveScaffold(
        title: 'Payslips',
        hideAppBar: true,
        body: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snap) {
            final merged = tichMergeSnapshot(
              snap,
              _dataCache as dynamic,
              persistKey: _cacheKey,
            );
            if (tichShowLoadingSpinner(snap, merged)) {
              return tichInstantWaitBody(onRefresh: () async => _reload());
            }
            if (merged == null && snap.hasError) {
              return TichErrorRefresh(
                message: snap.error.toString(),
                onRetry: _reload,
              );
            }
            final data = merged! as Map<String, dynamic>;
            return _PayslipsBody(
              data: data,
              showCompensation: _showCompensation,
              onOpenPayslip: _open,
              onPrefetchPayslip: (id) => EmployeePrefetch.payslipDetail(widget.api, id),
              onReload: _reload,
              formatMoney: _money,
            );
          },
        ),
      ),
    );
  }

  String _money(dynamic value) {
    final n =
        (value is num) ? value.toDouble() : double.tryParse('$value') ?? 0;
    return n.toStringAsFixed(2);
  }
}

class _PayslipsBody extends StatelessWidget {
  const _PayslipsBody({
    required this.data,
    required this.showCompensation,
    required this.onOpenPayslip,
    required this.onPrefetchPayslip,
    required this.onReload,
    required this.formatMoney,
  });

  final Map<String, dynamic> data;
  final ValueNotifier<bool> showCompensation;
  final Future<void> Function(Map<String, dynamic>) onOpenPayslip;
  final void Function(int id) onPrefetchPayslip;
  final Future<void> Function() onReload;
  final String Function(dynamic) formatMoney;

  double _deductionsTotal(Map<String, dynamic>? breakdown) {
    if (breakdown == null) return 0;
    double part(String key) =>
        ((breakdown[key] as num?) ?? 0).toDouble();
    return part('paye') + part('nssf') + part('sha') + part('ahl');
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final pageBg = isDark ? TichColors.darkBackground : TichColors.neutral;
    final cardBg = scheme.surface;
    final heading = scheme.onSurface;
    final muted = scheme.onSurfaceVariant;
    final accentHeading = isDark ? TichColors.blueLight : TichColors.blueDark;
    final linkColor = accentHeading;
    final heroBg = isDark ? TichColors.blueDark : TichColors.blue;
    final iconWell = isDark ? const Color(0xFF24384A) : TichColors.blueLight;
    final borderColor = isDark ? TichColors.darkBorder : TichColors.neutralBorder;
    final earningsAccent = isDark ? TichColors.greenLight : TichColors.greenDark;
    final deductionsAccent = isDark ? TichColors.warningText : const Color(0xFFB45309);

    final items = (data['payslips'] as List? ?? const [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    final compensation = Map<String, dynamic>.from(data['compensation'] as Map? ?? {});
    final payrollBreakdown = data['monthly_payroll_breakdown'] is Map
        ? Map<String, dynamic>.from(data['monthly_payroll_breakdown'] as Map)
        : null;

    final deductionsTotal = _deductionsTotal(payrollBreakdown);
    final netPay = payrollBreakdown?['net_salary'] ?? compensation['total_monthly'];
    final totalPackage = compensation['total_monthly'];

    return ColoredBox(
      color: pageBg,
      child: RefreshIndicator(
        onRefresh: onReload,
        child: ValueListenableBuilder<bool>(
          valueListenable: showCompensation,
          builder: (context, revealed, _) {
            void toggleReveal() => showCompensation.value = !showCompensation.value;

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'TICH IN AFRICA',
                            style: tichUiSans(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 1.1,
                              color: muted,
                            ),
                          ),
                          Text(
                            'Payslips',
                            style: TichTheme.display(fontSize: 28, color: accentHeading),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Your earnings and payroll records',
                            style: tichUi(fontSize: 14, color: muted),
                          ),
                        ],
                      ),
                    ),
                    Material(
                      color: iconWell,
                      shape: const CircleBorder(),
                      child: const SizedBox(
                        width: 44,
                        height: 44,
                        child: Icon(Icons.account_balance_wallet_outlined, color: TichColors.blueDark),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                _NetPayHeroCard(
                  background: heroBg,
                  netPay: netPay,
                  totalPackage: totalPackage,
                  deductionsTotal: deductionsTotal > 0 ? deductionsTotal : null,
                  revealed: revealed,
                  onToggleReveal: toggleReveal,
                ),
                const SizedBox(height: 24),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Salary breakdown',
                        style: TichTheme.display(fontSize: 18, color: accentHeading),
                      ),
                    ),
                    Icon(Icons.lock_outline, size: 16, color: muted),
                    const SizedBox(width: 4),
                    Text('Private', style: tichUi(fontSize: 12, color: muted)),
                    IconButton(
                      onPressed: toggleReveal,
                      icon: Icon(
                        revealed ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                        color: linkColor,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                _BreakdownCard(
                  cardBg: cardBg,
                  borderColor: borderColor,
                  muted: muted,
                  heading: heading,
                  accent: earningsAccent,
                  icon: Icons.trending_up,
                  iconWell: isDark ? const Color(0xFF1E3A24) : TichColors.greenLight,
                  title: 'Earnings',
                  lines: [
                    _BreakdownLine('Consolidated gross pay', compensation['gross_monthly_salary']),
                    _BreakdownLine('Allowances', compensation['allowances_total']),
                  ],
                  footerLabel: 'Total package',
                  footerAmount: compensation['total_monthly'],
                  revealed: revealed,
                ),
                const SizedBox(height: 10),
                if (payrollBreakdown != null)
                  _BreakdownCard(
                    cardBg: cardBg,
                    borderColor: borderColor,
                    muted: muted,
                    heading: heading,
                    accent: deductionsAccent,
                    icon: Icons.request_quote_outlined,
                    iconWell: isDark ? const Color(0xFF3D3420) : TichColors.warningSoft,
                    title: 'Statutory deductions',
                    subtitle: 'Estimated monthly deductions',
                    lines: [
                      _BreakdownLine('PAYE', payrollBreakdown['paye']),
                      _BreakdownLine('NSSF', payrollBreakdown['nssf']),
                      _BreakdownLine('SHA / SHIF', payrollBreakdown['sha']),
                      _BreakdownLine('Affordable Housing Levy', payrollBreakdown['ahl']),
                    ],
                    footerLabel: 'Total deductions',
                    footerAmount: deductionsTotal,
                    revealed: revealed,
                  ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Icon(Icons.info_outline, size: 16, color: muted),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        'Actual earnings may differ from these estimates.',
                        style: tichUi(fontSize: 12, color: muted, height: 1.3),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 24),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Released payslips',
                        style: TichTheme.display(fontSize: 18, color: accentHeading),
                      ),
                    ),
                    IconButton(
                      onPressed: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Showing all released payslips.')),
                        );
                      },
                      icon: Icon(Icons.filter_list, color: linkColor),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                if (items.isEmpty)
                  _PayslipsEmptyCard(
                    cardBg: cardBg,
                    borderColor: borderColor,
                    muted: muted,
                    heading: heading,
                    iconWell: iconWell,
                    accent: accentHeading,
                  )
                else
                  ...items.map(
                    (p) => Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: _ReleasedPayslipTile(
                        cardBg: cardBg,
                        borderColor: borderColor,
                        muted: muted,
                        heading: heading,
                        accent: accentHeading,
                        period: p['period_label']?.toString() ?? 'Payslip',
                        number: p['payslip_number']?.toString() ?? '',
                        netPay: revealed
                            ? 'KES ${formatMoney(p['net_pay'])}'
                            : 'KES •••••',
                        onTap: () => onOpenPayslip(p),
                        onTapDown: () {
                          final id = (p['id'] as num?)?.toInt();
                          if (id != null) onPrefetchPayslip(id);
                        },
                      ),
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

class _BreakdownLine {
  const _BreakdownLine(this.label, this.amount);
  final String label;
  final dynamic amount;
}

class _NetPayHeroCard extends StatelessWidget {
  const _NetPayHeroCard({
    required this.background,
    required this.netPay,
    required this.totalPackage,
    required this.deductionsTotal,
    required this.revealed,
    required this.onToggleReveal,
  });

  final Color background;
  final dynamic netPay;
  final dynamic totalPackage;
  final double? deductionsTotal;
  final bool revealed;
  final VoidCallback onToggleReveal;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: background,
      borderRadius: BorderRadius.circular(16),
      clipBehavior: Clip.antiAlias,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(18, 18, 18, 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    'Estimated monthly net pay',
                    style: tichUiSans(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: TichColors.white.withValues(alpha: 0.92),
                    ),
                  ),
                ),
                IconButton(
                  onPressed: onToggleReveal,
                  icon: Icon(
                    revealed ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                    color: TichColors.white,
                  ),
                ),
              ],
            ),
            Text(
              _kes(netPay, obscure: !revealed),
              style: TichTheme.display(fontSize: 34, color: TichColors.white, height: 1.1),
            ),
            const SizedBox(height: 4),
            Text(
              'Estimated take-home salary',
              style: tichUi(fontSize: 13, color: TichColors.white.withValues(alpha: 0.85)),
            ),
            const SizedBox(height: 16),
            Divider(color: TichColors.white.withValues(alpha: 0.25), height: 1),
            const SizedBox(height: 14),
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Total package',
                        style: tichUi(fontSize: 12, color: TichColors.white.withValues(alpha: 0.8)),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        _kes(totalPackage, obscure: !revealed),
                        style: TichTheme.display(fontSize: 18, color: TichColors.white),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Est. deductions',
                        style: tichUi(fontSize: 12, color: TichColors.white.withValues(alpha: 0.8)),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        deductionsTotal != null
                            ? _kes(deductionsTotal, obscure: !revealed)
                            : '—',
                        style: TichTheme.display(fontSize: 18, color: TichColors.white),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _BreakdownCard extends StatelessWidget {
  const _BreakdownCard({
    required this.cardBg,
    required this.borderColor,
    required this.muted,
    required this.heading,
    required this.accent,
    required this.icon,
    required this.iconWell,
    required this.title,
    required this.lines,
    required this.footerLabel,
    required this.footerAmount,
    required this.revealed,
    this.subtitle,
  });

  final Color cardBg;
  final Color borderColor;
  final Color muted;
  final Color heading;
  final Color accent;
  final IconData icon;
  final Color iconWell;
  final String title;
  final String? subtitle;
  final List<_BreakdownLine> lines;
  final String footerLabel;
  final dynamic footerAmount;
  final bool revealed;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: cardBg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: borderColor),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 36,
                  height: 36,
                  decoration: BoxDecoration(
                    color: iconWell,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(icon, size: 20, color: accent),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(title, style: tichUi(fontWeight: FontWeight.w700, color: heading)),
                      if (subtitle != null)
                        Text(subtitle!, style: tichUi(fontSize: 12, color: muted)),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            ...lines.map(
              (line) => Padding(
                padding: const EdgeInsets.symmetric(vertical: 6),
                child: Row(
                  children: [
                    Expanded(child: Text(line.label, style: tichUi(fontSize: 13, color: muted))),
                    Text(
                      _kes(line.amount, obscure: !revealed),
                      style: tichUi(fontWeight: FontWeight.w600, color: heading),
                    ),
                  ],
                ),
              ),
            ),
            const Divider(height: 20),
            Row(
              children: [
                Expanded(
                  child: Text(
                    footerLabel,
                    style: tichUi(fontWeight: FontWeight.w700, color: accent),
                  ),
                ),
                Text(
                  _kes(footerAmount, obscure: !revealed),
                  style: TichTheme.display(fontSize: 18, color: accent),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _PayslipsEmptyCard extends StatelessWidget {
  const _PayslipsEmptyCard({
    required this.cardBg,
    required this.borderColor,
    required this.muted,
    required this.heading,
    required this.iconWell,
    required this.accent,
  });

  final Color cardBg;
  final Color borderColor;
  final Color muted;
  final Color heading;
  final Color iconWell;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: cardBg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: borderColor),
      ),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 28, 20, 24),
        child: Column(
          children: [
            Container(
              width: 56,
              height: 56,
              decoration: BoxDecoration(color: iconWell, shape: BoxShape.circle),
              child: Icon(Icons.description_outlined, color: accent, size: 28),
            ),
            const SizedBox(height: 14),
            Text(
              'No payslips available yet',
              style: TichTheme.display(fontSize: 17, color: heading),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),
            Text(
              'Your official payslips will appear here once released by payroll.',
              textAlign: TextAlign.center,
              style: tichUi(fontSize: 14, color: muted, height: 1.35),
            ),
          ],
        ),
      ),
    );
  }
}

class _ReleasedPayslipTile extends StatelessWidget {
  const _ReleasedPayslipTile({
    required this.cardBg,
    required this.borderColor,
    required this.muted,
    required this.heading,
    required this.accent,
    required this.period,
    required this.number,
    required this.netPay,
    required this.onTap,
    required this.onTapDown,
  });

  final Color cardBg;
  final Color borderColor;
  final Color muted;
  final Color heading;
  final Color accent;
  final String period;
  final String number;
  final String netPay;
  final VoidCallback onTap;
  final VoidCallback onTapDown;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: cardBg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: borderColor),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        onTapDown: (_) => onTapDown(),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: TichColors.greenLight,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.receipt_long, color: TichColors.greenDark),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(period, style: tichUi(fontWeight: FontWeight.w700, color: heading)),
                    if (number.isNotEmpty)
                      Text(number, style: tichUi(fontSize: 12, color: muted)),
                  ],
                ),
              ),
              Text(netPay, style: tichUi(fontWeight: FontWeight.w700, color: accent)),
            ],
          ),
        ),
      ),
    );
  }
}

String _kes(dynamic value, {required bool obscure}) {
  final n = (value is num) ? value.toDouble() : double.tryParse('$value') ?? 0;
  final formatted = 'KES ${n.toStringAsFixed(2)}';
  if (!obscure) return formatted;
  return 'KES •••••';
}

class PayslipDetailPage extends StatelessWidget {
  const PayslipDetailPage({super.key, required this.detail});

  final Map<String, dynamic> detail;

  @override
  Widget build(BuildContext context) {
    final breakdown =
        Map<String, dynamic>.from(detail['breakdown'] as Map? ?? {});
    final webUrl = detail['web_url']?.toString();

    return AdaptiveScaffold(
      title: detail['period_label']?.toString() ?? 'Payslip',
      body: TichPortalSecondaryChrome(
        subtitle: 'Earnings breakdown for this pay period',
        child: ListView(
        padding: TichPortalPageColors.listPadding,
        children: [
          TichCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  detail['payslip_number']?.toString() ?? '',
                  style: tichUi(color: TichColors.neutralMuted),
                ),
                const SizedBox(height: 8),
                ...breakdown.entries.take(20).map(
                      (e) => Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(e.key.replaceAll('_', ' ')),
                            ),
                            Text('${e.value}'),
                          ],
                        ),
                      ),
                    ),
              ],
            ),
          ),
          if (webUrl != null && webUrl.isNotEmpty) ...[
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: () => launchUrl(
                Uri.parse(webUrl),
                mode: LaunchMode.externalApplication,
              ),
              icon: const Icon(Icons.open_in_browser),
              label: const Text('Open full payslip in browser'),
            ),
          ],
        ],
      ),
      ),
    );
  }
}
