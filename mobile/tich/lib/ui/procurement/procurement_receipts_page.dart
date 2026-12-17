import 'dart:io';

import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../adaptive/adaptive.dart';
import '../../data/api_client.dart';
import '../../data/procurement_api.dart';
import '../../theme/tich_theme.dart';
import '../widgets/tich_document_capture.dart';
import '../widgets/tich_live_refresh.dart';
import '../widgets/tich_widgets.dart';
import 'procurement_helpers.dart';
import 'procurement_prefetch.dart';

final _money = NumberFormat('#,##0.00');

class ProcurementReceiptsPage extends StatefulWidget {
  const ProcurementReceiptsPage({super.key, required this.api});

  final ProcurementApi api;

  @override
  State<ProcurementReceiptsPage> createState() => _ProcurementReceiptsPageState();
}

class _ProcurementReceiptsPageState extends State<ProcurementReceiptsPage> {
  late Future<Map<String, dynamic>> _future;
  Object? _cache;

  @override
  void initState() {
    super.initState();
    procurementPrimeScreen(
      persistKey: 'procurement.receipts',
      setCache: (c) => _cache = c,
      setFuture: (f) => _future = f,
      fetch: () => widget.api.receipts(),
    );
  }

  void _reload() => procurementUpdateFuture(
        setState,
        (f) => _future = f,
        () => widget.api.receipts(),
        mounted: () => mounted,
        onData: (d) => _cache = d,
      );

  Future<void> _openCreate() async {
    final id = await Navigator.of(context).push<int>(
      MaterialPageRoute(
        builder: (_) => ProcurementCreateReceiptPage(api: widget.api),
      ),
    );
    if (!mounted) return;
    _reload();
    if (id != null) {
      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => ProcurementReceiptDetailPage(api: widget.api, id: id),
        ),
      );
      if (mounted) _reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    return AdaptiveScaffold(
      title: 'Receipts',
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openCreate,
        icon: const Icon(Icons.add_a_photo_outlined),
        label: const Text('Add receipt'),
      ),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snap) {
          final merged = tichMergeSnapshot(
            snap,
            _cache as dynamic,
            persistKey: 'procurement.receipts',
          );
          if (tichShowLoadingSpinner(snap, merged)) {
            return procurementLoadingBody();
          }
          if (merged == null && snap.hasError) {
            return Center(child: Text(tichDescribeError(snap.error)));
          }
          final items = (merged! as Map<String, dynamic>)['items'] as List? ?? [];
          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: items.isEmpty
                ? ListView(
                    padding: const EdgeInsets.all(24),
                    children: [
                      Text(
                        'No receipts yet. Tap Add receipt to scan, photograph, or upload a slip.',
                        style: tichUi(color: TichColors.neutralMuted, height: 1.4),
                      ),
                    ],
                  )
                : ListView.separated(
                    padding: const EdgeInsets.fromLTRB(12, 12, 12, 88),
                    itemCount: items.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 8),
                    itemBuilder: (context, i) {
                      final r = Map<String, dynamic>.from(items[i] as Map);
                      final id = (r['id'] as num).toInt();
                      final amount = r['amount'];
                      return TichCard(
                        onTapDown: (_) =>
                            ProcurementPrefetch.receipt(widget.api, id),
                        onTap: () {
                          Navigator.of(context).push(
                            MaterialPageRoute(
                              builder: (_) => ProcurementReceiptDetailPage(
                                api: widget.api,
                                id: id,
                              ),
                            ),
                          );
                        },
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              (r['receipt_number'] ?? '').toString(),
                              style: TichTheme.display(fontSize: 15),
                            ),
                            Text(
                              (r['vendor_name'] ?? 'Vendor not set').toString(),
                              style: tichUi(fontSize: 13, color: TichColors.neutralMuted),
                            ),
                            if (amount != null)
                              Text(
                                '${r['currency'] ?? 'KES'} ${_money.format((amount as num))}',
                                style: tichUi(fontSize: 13, fontWeight: FontWeight.w600),
                              ),
                          ],
                        ),
                      );
                    },
                  ),
          );
        },
      ),
    );
  }
}

class ProcurementReceiptDetailPage extends StatefulWidget {
  const ProcurementReceiptDetailPage({
    super.key,
    required this.api,
    required this.id,
  });

  final ProcurementApi api;
  final int id;

  @override
  State<ProcurementReceiptDetailPage> createState() =>
      _ProcurementReceiptDetailPageState();
}

class _ProcurementReceiptDetailPageState extends State<ProcurementReceiptDetailPage> {
  late Future<Map<String, dynamic>> _future;
  Object? _cache;

  String get _cacheKey => 'procurement.receipt.${widget.id}';

  @override
  void initState() {
    super.initState();
    procurementPrimeScreen(
      persistKey: _cacheKey,
      setCache: (c) => _cache = c,
      setFuture: (f) => _future = f,
      fetch: () => widget.api.receipt(widget.id),
    );
  }

  @override
  Widget build(BuildContext context) {
    return AdaptiveScaffold(
      title: 'Receipt',
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snap) {
          final merged = tichMergeSnapshot(snap, _cache as dynamic, persistKey: _cacheKey);
          if (tichShowLoadingSpinner(snap, merged)) {
            return procurementLoadingBody();
          }
          if (merged == null && snap.hasError) {
            return Center(child: Text(tichDescribeError(snap.error)));
          }
          final r = merged! as Map<String, dynamic>;
          final attachments = (r['attachments'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          final imageUrls = attachments
              .where((a) => a['is_pdf'] != true)
              .map((a) => (a['url'] ?? '').toString())
              .where((u) => u.isNotEmpty)
              .toList();

          return ProcurementDetailBody(
            children: [
              procurementDetailHero(
                title: (r['receipt_number'] ?? '').toString(),
                eyebrow: (r['vendor_name'] ?? r['supplier_name'] ?? '').toString(),
                metricLabel: 'Amount',
                metricValue: r['amount'] != null
                    ? '${r['currency'] ?? 'KES'} ${_money.format((r['amount'] as num))}'
                    : null,
              ),
              if (imageUrls.isNotEmpty)
                procurementDetailImageGallery(context, urls: imageUrls),
              if (attachments.any((a) => a['is_pdf'] == true))
                procurementDetailSection('PDF', [
                  for (final a in attachments.where((x) => x['is_pdf'] == true))
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 8),
                      child: TextButton.icon(
                        onPressed: () {
                          final url = (a['url'] ?? '').toString();
                          if (url.isNotEmpty) launchUrl(Uri.parse(url));
                        },
                        icon: const Icon(Icons.picture_as_pdf_outlined),
                        label: const Text('Open PDF attachment'),
                      ),
                    ),
                ]),
              procurementDetailSection('Details', [
                procurementDetailField('Date', r['receipt_date']),
                procurementDetailField('Payment', r['payment_method']),
                procurementDetailField('Reference', r['reference_number']),
                procurementDetailField('Supplier', r['supplier_name']),
                procurementDetailField('Captured via', r['capture_method']),
                procurementDetailField('Recorded by', r['recorded_by']),
                procurementDetailNote((r['notes'] ?? '').toString()),
              ]),
            ],
          );
        },
      ),
    );
  }
}

class ProcurementCreateReceiptPage extends StatefulWidget {
  const ProcurementCreateReceiptPage({super.key, required this.api});

  final ProcurementApi api;

  @override
  State<ProcurementCreateReceiptPage> createState() =>
      _ProcurementCreateReceiptPageState();
}

class _ProcurementCreateReceiptPageState extends State<ProcurementCreateReceiptPage> {
  static const _maxFiles = 8;

  bool _busy = false;
  late Future<Map<String, dynamic>> _optionsFuture;

  final _vendor = TextEditingController();
  final _reference = TextEditingController();
  final _notes = TextEditingController();
  final _amount = TextEditingController();

  DateTime? _receiptDate;
  int? _supplierId;
  String? _paymentMethod;
  String _captureMethod = 'upload';
  final List<PlatformFile> _files = [];

  List<Map<String, dynamic>> _suppliers = [];
  List<Map<String, dynamic>> _paymentMethods = [];

  @override
  void initState() {
    super.initState();
    _optionsFuture = widget.api.receiptFormOptions().then((data) {
      _suppliers = (data['suppliers'] as List? ?? [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
      _paymentMethods = (data['payment_methods'] as List? ?? [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
      return data;
    });
  }

  @override
  void dispose() {
    _vendor.dispose();
    _reference.dispose();
    _notes.dispose();
    _amount.dispose();
    super.dispose();
  }

  Future<void> _scan() async {
    if (_files.length >= _maxFiles) return;
    final path = await captureScannedDocument(context);
    if (path == null || !mounted) return;
    setState(() {
      _captureMethod = 'scan';
      _files.add(PlatformFile(
        name: 'scan_${_files.length + 1}.jpg',
        path: path,
        size: File(path).lengthSync(),
      ));
    });
  }

  Future<void> _camera() async {
    if (_files.length >= _maxFiles) return;
    final file = await ImagePicker().pickImage(
      source: ImageSource.camera,
      imageQuality: 88,
    );
    if (file == null || !mounted) return;
    final size = await file.length();
    if (!mounted) return;
    setState(() {
      _captureMethod = 'camera';
      _files.add(PlatformFile(
        name: file.name,
        path: file.path,
        size: size,
      ));
    });
  }

  Future<void> _pickFiles() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: const ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'],
      allowMultiple: true,
    );
    if (result == null) return;
    setState(() {
      _captureMethod = 'upload';
      for (final f in result.files) {
        if (f.path == null) continue;
        if (_files.length >= _maxFiles) break;
        _files.add(f);
      }
    });
  }

  Future<void> _submit() async {
    if (_files.isEmpty) {
      procurementShowError(context, 'Attach at least one receipt image or PDF.');
      return;
    }
    setState(() => _busy = true);
    try {
      final fields = <String, String>{
        if (_vendor.text.trim().isNotEmpty) 'vendor_name': _vendor.text.trim(),
        if (_supplierId != null) 'supplier_id': '$_supplierId',
        if (_receiptDate != null)
          'receipt_date': DateFormat('yyyy-MM-dd').format(_receiptDate!),
        if (_amount.text.trim().isNotEmpty) 'amount': _amount.text.trim(),
        'currency': 'KES',
        if (_paymentMethod != null && _paymentMethod!.isNotEmpty)
          'payment_method': _paymentMethod!,
        if (_reference.text.trim().isNotEmpty)
          'reference_number': _reference.text.trim(),
        if (_notes.text.trim().isNotEmpty) 'notes': _notes.text.trim(),
        'capture_method': _captureMethod,
      };
      final uploadFiles = <({String path, String name, String? mimeType})>[];
      for (final f in _files) {
        final path = f.path;
        if (path == null) continue;
        final ext = f.extension?.toLowerCase();
        uploadFiles.add((
          path: path,
          name: f.name,
          mimeType: ext == 'pdf' ? 'application/pdf' : 'image/jpeg',
        ));
      }
      final res = await widget.api.createReceipt(fields: fields, files: uploadFiles);
      if (!mounted) return;
      Navigator.of(context).pop((res['id'] as num?)?.toInt());
    } catch (e) {
      if (mounted) procurementShowError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return AdaptiveScaffold(
      title: 'Add receipt',
      body: FutureBuilder<Map<String, dynamic>>(
        future: _optionsFuture,
        builder: (context, snap) {
          if (snap.connectionState == ConnectionState.waiting) {
            return procurementLoadingBody();
          }
          return ListView(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 24),
            children: [
              TichCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text('Receipt file', style: TichTheme.display(fontSize: 16)),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        OutlinedButton.icon(
                          onPressed: _busy ? null : _scan,
                          icon: const Icon(Icons.document_scanner_outlined),
                          label: const Text('Scan'),
                        ),
                        OutlinedButton.icon(
                          onPressed: _busy ? null : _camera,
                          icon: const Icon(Icons.photo_camera_outlined),
                          label: const Text('Camera'),
                        ),
                        OutlinedButton.icon(
                          onPressed: _busy ? null : _pickFiles,
                          icon: const Icon(Icons.upload_file_outlined),
                          label: const Text('Upload'),
                        ),
                      ],
                    ),
                    if (_files.isNotEmpty) ...[
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: [
                          for (final f in _files)
                            Stack(
                              clipBehavior: Clip.none,
                              children: [
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(8),
                                  child: f.extension?.toLowerCase() == 'pdf'
                                      ? Container(
                                          width: 72,
                                          height: 72,
                                          color: TichColors.neutralBorder,
                                          alignment: Alignment.center,
                                          child: const Text('PDF'),
                                        )
                                      : Image.file(
                                          File(f.path!),
                                          width: 72,
                                          height: 72,
                                          fit: BoxFit.cover,
                                        ),
                                ),
                                Positioned(
                                  top: -6,
                                  right: -6,
                                  child: IconButton(
                                    style: IconButton.styleFrom(
                                      backgroundColor: Colors.black54,
                                      foregroundColor: Colors.white,
                                      minimumSize: const Size(28, 28),
                                      padding: EdgeInsets.zero,
                                    ),
                                    onPressed: () => setState(() => _files.remove(f)),
                                    icon: const Icon(Icons.close, size: 16),
                                  ),
                                ),
                              ],
                            ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
              const SizedBox(height: 12),
              TichCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    TextField(
                      controller: _vendor,
                      decoration: const InputDecoration(labelText: 'Vendor / shop'),
                    ),
                    const SizedBox(height: 8),
                    DropdownButtonFormField<int?>(
                      value: _supplierId,
                      decoration: const InputDecoration(labelText: 'Linked supplier'),
                      items: [
                        const DropdownMenuItem(value: null, child: Text('None')),
                        ..._suppliers.map(
                          (s) => DropdownMenuItem(
                            value: (s['id'] as num).toInt(),
                            child: Text((s['name'] ?? '').toString()),
                          ),
                        ),
                      ],
                      onChanged: (v) => setState(() => _supplierId = v),
                    ),
                    const SizedBox(height: 8),
                    ListTile(
                      contentPadding: EdgeInsets.zero,
                      title: const Text('Receipt date'),
                      subtitle: Text(
                        _receiptDate == null
                            ? 'Optional'
                            : DateFormat.yMMMd().format(_receiptDate!),
                      ),
                      trailing: const Icon(Icons.calendar_today_outlined),
                      onTap: _busy
                          ? null
                          : () async {
                              final picked = await showDatePicker(
                                context: context,
                                initialDate: _receiptDate ?? DateTime.now(),
                                firstDate: DateTime(2015),
                                lastDate: DateTime.now().add(const Duration(days: 1)),
                              );
                              if (picked != null) setState(() => _receiptDate = picked);
                            },
                    ),
                    TextField(
                      controller: _amount,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      decoration: const InputDecoration(labelText: 'Amount (KES)'),
                    ),
                    const SizedBox(height: 8),
                    DropdownButtonFormField<String?>(
                      value: _paymentMethod,
                      decoration: const InputDecoration(labelText: 'Payment method'),
                      items: [
                        const DropdownMenuItem(value: null, child: Text('—')),
                        ..._paymentMethods.map(
                          (m) => DropdownMenuItem(
                            value: (m['value'] ?? '').toString(),
                            child: Text((m['label'] ?? '').toString()),
                          ),
                        ),
                      ],
                      onChanged: (v) => setState(() => _paymentMethod = v),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: _reference,
                      decoration: const InputDecoration(labelText: 'M-Pesa / reference'),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: _notes,
                      minLines: 2,
                      maxLines: 4,
                      decoration: const InputDecoration(labelText: 'Notes'),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: _busy ? null : _submit,
                child: _busy
                    ? const SizedBox(
                        width: 22,
                        height: 22,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Text('Save receipt'),
              ),
            ],
          );
        },
      ),
    );
  }
}