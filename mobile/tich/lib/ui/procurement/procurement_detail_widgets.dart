import 'dart:io';

import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';

import '../../data/api_client.dart';
import '../../theme/tich_theme.dart';
import '../widgets/tich_cached_network_image.dart';
import '../widgets/tich_widgets.dart';

/// Max photos per procurement asset / inventory record (matches server).
const kProcurementRecordMaxPhotos = 10;

List<String> procurementStringList(dynamic raw) {
  if (raw is! List) return [];
  return raw
      .map((e) => e.toString().trim())
      .where((s) => s.isNotEmpty)
      .toList();
}

/// Standard padding for procurement record screens.
class ProcurementDetailBody extends StatelessWidget {
  const ProcurementDetailBody({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(12, 12, 12, 24),
      children: [
        for (var i = 0; i < children.length; i++) ...[
          if (i > 0) const SizedBox(height: 12),
          children[i],
        ],
      ],
    );
  }
}

Widget procurementStatusChip(String label) {
  if (label.trim().isEmpty) return const SizedBox.shrink();
  return TichStatusChip(label, tone: toneForStatus(label));
}

Widget procurementDetailHero({
  required String title,
  String? eyebrow,
  String? statusLabel,
  String? metricLabel,
  String? metricValue,
}) {
  return TichCard(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (eyebrow != null && eyebrow.isNotEmpty)
          Text(
            eyebrow,
            style: tichUi(fontSize: 12, color: TichColors.neutralMuted),
          ),
        if (eyebrow != null && eyebrow.isNotEmpty) const SizedBox(height: 4),
        Text(title, style: TichTheme.display(fontSize: 20)),
        if (statusLabel != null || metricValue != null) ...[
          const SizedBox(height: 12),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (statusLabel != null && statusLabel.isNotEmpty)
                procurementStatusChip(statusLabel),
              const Spacer(),
              if (metricValue != null && metricValue.isNotEmpty)
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    if (metricLabel != null)
                      Text(
                        metricLabel,
                        style: tichUi(fontSize: 11, color: TichColors.neutralMuted),
                      ),
                    Text(
                      metricValue,
                      style: tichUi(fontSize: 15, fontWeight: FontWeight.w700),
                    ),
                  ],
                ),
            ],
          ),
        ],
      ],
    ),
  );
}

Widget procurementDetailSection(String title, List<Widget> fields) {
  final visible = fields.whereType<Widget>().where((w) => w is! SizedBox).toList();
  if (visible.isEmpty) return const SizedBox.shrink();

  return Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Padding(
        padding: const EdgeInsets.only(left: 4, bottom: 6),
        child: Text(
          title.toUpperCase(),
          style: tichUi(
            fontSize: 11,
            fontWeight: FontWeight.w700,
            letterSpacing: 0.8,
            color: TichColors.neutralMuted,
          ),
        ),
      ),
      TichCard(
        padding: EdgeInsets.zero,
        child: Column(
          children: [
            for (var i = 0; i < visible.length; i++) ...[
              if (i > 0)
                Divider(
                  height: 1,
                  color: TichColors.neutralBorder.withValues(alpha: 0.6),
                ),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
                child: visible[i],
              ),
            ],
          ],
        ),
      ),
    ],
  );
}

Widget procurementDetailField(String label, dynamic value) {
  final text = (value ?? '').toString().trim();
  if (text.isEmpty) return const SizedBox.shrink();
  return Padding(
    padding: const EdgeInsets.symmetric(vertical: 10),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 118,
          child: Text(
            label,
            style: tichUi(fontSize: 13, color: TichColors.neutralMuted),
          ),
        ),
        Expanded(
          child: Text(
            text,
            style: tichUi(fontSize: 14, fontWeight: FontWeight.w600),
          ),
        ),
      ],
    ),
  );
}

Widget procurementDetailNote(String text) {
  if (text.trim().isEmpty) return const SizedBox.shrink();
  return Padding(
    padding: const EdgeInsets.symmetric(vertical: 10),
    child: Text(text, style: tichUi(fontSize: 14, height: 1.45)),
  );
}

Widget procurementLineItemTile({
  required String title,
  String? subtitle,
  String? trailing,
}) {
  return Padding(
    padding: const EdgeInsets.symmetric(vertical: 10),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: tichUi(fontSize: 14, fontWeight: FontWeight.w600)),
              if (subtitle != null && subtitle.isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 2),
                  child: Text(
                    subtitle,
                    style: tichUi(fontSize: 12, color: TichColors.neutralMuted),
                  ),
                ),
            ],
          ),
        ),
        if (trailing != null && trailing.isNotEmpty)
          Text(
            trailing,
            style: tichUi(fontSize: 13, fontWeight: FontWeight.w600),
          ),
      ],
    ),
  );
}

Future<void> procurementOpenPhotoViewer(
  BuildContext context, {
  required List<String> urls,
  int initialIndex = 0,
}) async {
  if (urls.isEmpty) return;
  var index = initialIndex.clamp(0, urls.length - 1);
  await showDialog<void>(
    context: context,
    barrierColor: Colors.black87,
    builder: (ctx) {
      return StatefulBuilder(
        builder: (context, setLocal) {
          return Dialog.fullscreen(
            backgroundColor: Colors.black,
            child: SafeArea(
              child: Stack(
                children: [
                  PageView.builder(
                    itemCount: urls.length,
                    controller: PageController(initialPage: index),
                    onPageChanged: (i) => setLocal(() => index = i),
                    itemBuilder: (_, i) => InteractiveViewer(
                      child: Center(
                        child: TichCachedNetworkImage(
                          url: urls[i],
                          fit: BoxFit.contain,
                          maxDecodePx: 2048,
                          error: const Icon(Icons.broken_image_outlined,
                              color: Colors.white70, size: 48),
                        ),
                      ),
                    ),
                  ),
                  Positioned(
                    top: 8,
                    right: 8,
                    child: IconButton(
                      onPressed: () => Navigator.of(ctx).pop(),
                      icon: const Icon(Icons.close, color: Colors.white),
                    ),
                  ),
                  if (urls.length > 1)
                    Positioned(
                      bottom: 16,
                      left: 0,
                      right: 0,
                      child: Text(
                        '${index + 1} / ${urls.length}',
                        textAlign: TextAlign.center,
                        style: tichUi(color: Colors.white70, fontSize: 13),
                      ),
                    ),
                ],
              ),
            ),
          );
        },
      );
    },
  );
}

Widget procurementDetailImageGallery(
  BuildContext context, {
  required List<String> urls,
}) {
  if (urls.isEmpty) return const SizedBox.shrink();

  return procurementDetailSection(
    'Photos',
    [
      Padding(
        padding: const EdgeInsets.symmetric(vertical: 10),
        child: Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (var i = 0; i < urls.length; i++)
              GestureDetector(
                onTap: () => procurementOpenPhotoViewer(
                  context,
                  urls: urls,
                  initialIndex: i,
                ),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: TichCachedNetworkImage(
                    url: urls[i],
                    width: 96,
                    height: 96,
                    fit: BoxFit.cover,
                  ),
                ),
              ),
          ],
        ),
      ),
    ],
  );
}

typedef ProcurementRecordPhotoSync = Future<Map<String, dynamic>> Function({
  required List<String> removePaths,
  required List<PlatformFile> newImages,
});

/// View and update photos on an asset or inventory detail screen.
class ProcurementRecordPhotosSection extends StatefulWidget {
  const ProcurementRecordPhotosSection({
    super.key,
    required this.imagePaths,
    required this.imageUrls,
    required this.onSync,
    required this.onRecordUpdated,
  });

  final List<String> imagePaths;
  final List<String> imageUrls;
  final ProcurementRecordPhotoSync onSync;
  final ValueChanged<Map<String, dynamic>> onRecordUpdated;

  @override
  State<ProcurementRecordPhotosSection> createState() =>
      _ProcurementRecordPhotosSectionState();
}

class _ProcurementRecordPhotosSectionState
    extends State<ProcurementRecordPhotosSection> {
  final _pendingRemovals = <String>{};
  final _pendingAdds = <PlatformFile>[];
  bool _busy = false;

  @override
  void didUpdateWidget(covariant ProcurementRecordPhotosSection oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.imagePaths != widget.imagePaths ||
        oldWidget.imageUrls != widget.imageUrls) {
      _pendingRemovals.clear();
      _pendingAdds.clear();
    }
  }

  int get _keptCount =>
      widget.imagePaths.where((p) => !_pendingRemovals.contains(p)).length;

  int get _totalAfterSave => _keptCount + _pendingAdds.length;

  bool get _dirty => _pendingRemovals.isNotEmpty || _pendingAdds.isNotEmpty;

  Future<void> _pickImages() async {
    if (_totalAfterSave >= kProcurementRecordMaxPhotos) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Up to $kProcurementRecordMaxPhotos photos per record.',
          ),
        ),
      );
      return;
    }
    final result = await FilePicker.platform.pickFiles(
      type: FileType.image,
      allowMultiple: true,
    );
    if (result == null) return;
    setState(() {
      for (final f in result.files) {
        if (f.path == null) continue;
        if (_totalAfterSave >= kProcurementRecordMaxPhotos) break;
        _pendingAdds.add(f);
      }
    });
  }

  Future<void> _save() async {
    if (!_dirty || _busy) return;
    setState(() => _busy = true);
    try {
      final updated = await widget.onSync(
        removePaths: _pendingRemovals.toList(),
        newImages: List<PlatformFile>.from(_pendingAdds),
      );
      if (!mounted) return;
      widget.onRecordUpdated(updated);
      setState(() {
        _pendingRemovals.clear();
        _pendingAdds.clear();
      });
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Photos updated.')),
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(tichDescribeError(e))),
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tiles = <Widget>[];

    for (var i = 0; i < widget.imagePaths.length; i++) {
      final path = widget.imagePaths[i];
      if (_pendingRemovals.contains(path)) continue;
      final url = i < widget.imageUrls.length ? widget.imageUrls[i] : '';
      if (url.isEmpty) continue;
      tiles.add(_PhotoTile(
        label: 'Saved',
        image: TichCachedNetworkImage(
          url: url,
          width: 96,
          height: 96,
          fit: BoxFit.cover,
        ),
        onTap: () => procurementOpenPhotoViewer(
          context,
          urls: widget.imageUrls,
          initialIndex: i,
        ),
        onRemove: () => setState(() => _pendingRemovals.add(path)),
      ));
    }

    for (final file in _pendingAdds) {
      final path = file.path;
      if (path == null) continue;
      tiles.add(_PhotoTile(
        label: 'New',
        image: Image.file(
          File(path),
          width: 96,
          height: 96,
          fit: BoxFit.cover,
        ),
        onRemove: () => setState(() => _pendingAdds.remove(file)),
      ));
    }

    return procurementDetailSection(
      'Photos',
      [
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (tiles.isEmpty)
                Text(
                  'No photos yet. Add images to identify this item in the field.',
                  style: tichUi(
                    fontSize: 13,
                    color: TichColors.neutralMuted,
                    height: 1.35,
                  ),
                ),
              if (tiles.isNotEmpty)
                Wrap(spacing: 8, runSpacing: 8, children: tiles),
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: _busy || _totalAfterSave >= kProcurementRecordMaxPhotos
                    ? null
                    : _pickImages,
                icon: const Icon(Icons.add_photo_alternate_outlined, size: 20),
                label: const Text('Add photos'),
              ),
              if (_dirty) ...[
                const SizedBox(height: 8),
                FilledButton(
                  onPressed: _busy ? null : _save,
                  child: _busy
                      ? const SizedBox(
                          width: 22,
                          height: 22,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Save photo changes'),
                ),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

class _PhotoTile extends StatelessWidget {
  const _PhotoTile({
    required this.label,
    required this.image,
    this.onTap,
    required this.onRemove,
  });

  final String label;
  final Widget image;
  final VoidCallback? onTap;
  final VoidCallback onRemove;

  @override
  Widget build(BuildContext context) {
    return Stack(
      clipBehavior: Clip.none,
      children: [
        GestureDetector(
          onTap: onTap,
          child: ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: image,
          ),
        ),
        Positioned(
          top: -6,
          right: -6,
          child: Material(
            color: Colors.black54,
            shape: const CircleBorder(),
            child: InkWell(
              customBorder: const CircleBorder(),
              onTap: onRemove,
              child: const Padding(
                padding: EdgeInsets.all(4),
                child: Icon(Icons.close, size: 16, color: Colors.white),
              ),
            ),
          ),
        ),
        Positioned(
          left: 4,
          bottom: 4,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
            decoration: BoxDecoration(
              color: Colors.black54,
              borderRadius: BorderRadius.circular(4),
            ),
            child: Text(
              label,
              style: tichUi(fontSize: 10, color: Colors.white),
            ),
          ),
        ),
      ],
    );
  }
}

Widget procurementDetailActions(List<Widget> buttons) {
  if (buttons.isEmpty) return const SizedBox.shrink();
  return TichCard(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          'ACTIONS',
          style: tichUi(
            fontSize: 11,
            fontWeight: FontWeight.w700,
            letterSpacing: 0.8,
            color: TichColors.neutralMuted,
          ),
        ),
        const SizedBox(height: 12),
        for (var i = 0; i < buttons.length; i++) ...[
          if (i > 0) const SizedBox(height: 8),
          buttons[i],
        ],
      ],
    ),
  );
}

/// Search field with debounced [onQueryChanged].
class ProcurementSearchBar extends StatefulWidget {
  const ProcurementSearchBar({
    super.key,
    required this.hint,
    required this.onQueryChanged,
  });

  final String hint;
  final ValueChanged<String> onQueryChanged;

  @override
  State<ProcurementSearchBar> createState() => _ProcurementSearchBarState();
}

class _ProcurementSearchBarState extends State<ProcurementSearchBar> {
  final _controller = TextEditingController();
  String _lastEmitted = '';

  @override
  void initState() {
    super.initState();
    _controller.addListener(_onChanged);
  }

  void _onChanged() {
    setState(() {});
    final q = _controller.text.trim();
    if (q == _lastEmitted) return;
    _lastEmitted = q;
    widget.onQueryChanged(q);
  }

  @override
  void dispose() {
    _controller.removeListener(_onChanged);
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(12, 12, 12, 0),
      child: TextField(
        controller: _controller,
        decoration: InputDecoration(
          hintText: widget.hint,
          prefixIcon: const Icon(Icons.search, size: 22),
          suffixIcon: _controller.text.isEmpty
              ? null
              : IconButton(
                  icon: const Icon(Icons.clear),
                  onPressed: () => _controller.clear(),
                ),
        ),
      ),
    );
  }
}
