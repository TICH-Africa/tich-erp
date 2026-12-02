import 'package:flutter/material.dart';

import '../../adaptive/adaptive.dart';
import '../widgets/tich_live_refresh.dart';
import '../widgets/tich_portal_chrome.dart';
import 'student_helpers.dart';

/// Loads a student academics subsection on first open (units, content, assessments).
class StudentAcademicsLazySection extends StatefulWidget {
  const StudentAcademicsLazySection({
    super.key,
    required this.title,
    required this.cacheKey,
    required this.fetch,
    required this.builder,
  });

  final String title;
  final String cacheKey;
  final Future<Map<String, dynamic>> Function() fetch;
  final Widget Function(Map<String, dynamic> data) builder;

  @override
  State<StudentAcademicsLazySection> createState() =>
      _StudentAcademicsLazySectionState();
}

class _StudentAcademicsLazySectionState extends State<StudentAcademicsLazySection> {
  late Future<Map<String, dynamic>> _future;
  Object? _cache;
  bool _recoverScheduled = false;

  @override
  void initState() {
    super.initState();
    studentPrimeScreen(
      persistKey: widget.cacheKey,
      setCache: (c) => _cache = c,
      setFuture: (f) => _future = f,
      fetch: widget.fetch,
      mounted: () => mounted,
      scheduleLiveRefresh: _liveRefresh,
      liveRefreshDelayWhenCached: const Duration(seconds: 10),
    );
  }

  void _liveRefresh() {
    tichSilentReload(
      mounted: () => mounted,
      setState: setState,
      fetch: widget.fetch,
      onData: (data) => _cache = data,
      persistKey: widget.cacheKey,
    );
  }

  Future<void> _reload() => studentCachedReload(
        mounted: () => mounted,
        setState: setState,
        fetch: widget.fetch,
        onData: (data) => _cache = data,
        persistKey: widget.cacheKey,
      );

  String get _sectionSubtitle {
    switch (widget.title) {
      case 'My Units':
        return 'Registered units and semester progress';
      case 'Learning Content':
        return 'Learning materials for your units';
      case 'Assessments':
        return 'Assignments, quizzes, and exams';
      default:
        return 'Your academic records and progress';
    }
  }

  @override
  Widget build(BuildContext context) {
    return TichLiveRefreshBinder(
      onLiveRefresh: _liveRefresh,
      child: AdaptiveScaffold(
        title: widget.title,
        body: TichPortalSecondaryChrome(
          subtitle: _sectionSubtitle,
          child: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snap) {
            return studentCachedMapBody(
              snap: snap,
              memoryCache: _cache,
              persistKey: widget.cacheKey,
              onRetry: _reload,
              autoRecoverOnError: true,
              recoverScheduled: _recoverScheduled,
              setRecoverScheduled: (v) => _recoverScheduled = v,
              mounted: () => mounted,
              builder: (data) => RefreshIndicator(
                onRefresh: () async => _reload(),
                child: widget.builder(data),
              ),
            );
          },
        ),
        ),
      ),
    );
  }
}
