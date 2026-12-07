import 'package:flutter/widgets.dart';

/// The open portal shell's inner navigator.
///
/// Pages pushed here sit above the tab body but below the footer tabs, so the
/// bottom bar stays on screen no matter how deep the user drills in. The shell
/// publishes its navigator while it is mounted; anything outside a shell falls
/// back to [TichRootNav].
abstract final class TichShellNav {
  static NavigatorState? Function()? _provider;
  static VoidCallback? _dismissDrawer;
  static Object? _owner;

  static void publish(
    Object owner,
    NavigatorState? Function()? provider, {
    VoidCallback? dismissDrawer,
  }) {
    _owner = owner;
    _provider = provider;
    _dismissDrawer = dismissDrawer;
  }

  static void withdraw(Object owner) {
    if (!identical(_owner, owner)) return;
    _owner = null;
    _provider = null;
    _dismissDrawer = null;
  }

  static NavigatorState? get state => _provider?.call();

  /// A page opened from the More side bar has to slide it away first, since the
  /// page now sits beside it instead of over it.
  static void dismissDrawer() => _dismissDrawer?.call();
}
