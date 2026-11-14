import 'dart:async';
import 'package:flutter/material.dart';
import 'api.dart';
import 'nav.dart';
import 'utility_notice.dart';

/// "Undo send" for e-mails sent from the app.
///
/// The on/off switch and the number of seconds are set by the Super Admin (Admin -> Settings -> Email) and
/// are applied by the server: when undo is on, the send request is answered with `delivery_status: pending`
/// plus `undo_seconds`; when it is off the e-mail simply goes out and nothing here runs.
///
/// While the countdown runs the e-mail is held on the server. When it ends the app asks the server to
/// deliver it right away; if the app is closed in the meantime the server's scheduler delivers it.
class UndoSend {
  UndoSend._();

  static _PendingSend? _current;

  /// Pass the server's answer to a send request. Returns true when it started an undo countdown, so the
  /// caller must NOT show its own "Sent" message. [onChanged] runs after the e-mail was sent or undone.
  static bool handle(Api api, dynamic response, {VoidCallback? onChanged}) {
    if (response is! Map || '${response['delivery_status']}' != 'pending') return false;
    final id = int.tryParse('${response['message_id']}');
    final seconds = int.tryParse('${response['undo_seconds']}') ?? 0;
    if (id == null || seconds <= 0) return false;

    // A newer e-mail replaces the bar: the previous one is delivered right away.
    _current?.finishNow();

    final pending = _PendingSend(api, id, seconds, onChanged);
    _current = pending;
    pending.show();
    return true;
  }
}

class _PendingSend {
  _PendingSend(this.api, this.id, this.seconds, this.onChanged);

  final Api api;
  final int id;
  final int seconds;
  final VoidCallback? onChanged;

  OverlayEntry? _entry;
  bool _done = false;

  void show() {
    final overlay = rootNavKey.currentState?.overlay;
    if (overlay == null) {
      // No screen to show the bar on: do not hold the e-mail back.
      _confirm(silent: true);
      return;
    }
    _entry = OverlayEntry(builder: (_) => _UndoBar(seconds: seconds, onUndo: _undo, onElapsed: _confirm));
    overlay.insert(_entry!);
  }

  void finishNow() {
    if (!_done) _confirm(silent: true);
  }

  void _close() {
    _entry?.remove();
    _entry?.dispose();
    _entry = null;
    if (identical(UndoSend._current, this)) UndoSend._current = null;
  }

  Future<void> _undo() async {
    if (_done) return;
    _done = true;
    _close();
    try {
      await api.post('inbox/messages/$id/undo');
      _notice('Sending cancelled');
    } on ApiException catch (e) {
      _notice(e.message, error: true);
    } catch (_) {
      _notice('Could not cancel. Check your connection.', error: true);
    }
    onChanged?.call();
  }

  Future<void> _confirm({bool silent = false}) async {
    if (_done) return;
    _done = true;
    _close();
    try {
      await api.post('inbox/messages/$id/confirm');
      if (!silent) _notice('Email sent');
    } on ApiException catch (e) {
      _notice(e.message, error: true);
    } catch (_) {
      // Offline right now: the server delivers it on its own shortly (scheduler).
      if (!silent) _notice('Email will be sent shortly');
    }
    onChanged?.call();
  }

  void _notice(String message, {bool error = false}) {
    final context = rootNavKey.currentContext;
    if (context != null) UtilityNotice.show(context, message, error: error);
  }
}

class _UndoBar extends StatefulWidget {
  const _UndoBar({required this.seconds, required this.onUndo, required this.onElapsed});

  final int seconds;
  final VoidCallback onUndo;
  final VoidCallback onElapsed;

  @override
  State<_UndoBar> createState() => _UndoBarState();
}

class _UndoBarState extends State<_UndoBar> {
  late int _left = widget.seconds;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) return;
      setState(() => _left--);
      if (_left <= 0) {
        t.cancel();
        widget.onElapsed();
      }
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final media = MediaQuery.of(context);
    final scheme = Theme.of(context).colorScheme;
    final progress = (_left.clamp(0, widget.seconds)) / widget.seconds;
    return Positioned(
      left: 12,
      right: 12,
      // Floats above the bottom navigation bar and the keyboard.
      bottom: media.viewInsets.bottom + media.padding.bottom + 84,
      child: Material(
        color: scheme.inverseSurface,
        elevation: 8,
        borderRadius: BorderRadius.circular(14),
        clipBehavior: Clip.antiAlias,
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 6, 6, 6),
            child: Row(children: [
              Expanded(
                child: Semantics(
                  liveRegion: true,
                  child: Text('Sending in ${_left < 0 ? 0 : _left}s…', style: TextStyle(color: scheme.onInverseSurface, fontSize: 14, fontWeight: FontWeight.w500)),
                ),
              ),
              TextButton(
                onPressed: widget.onUndo,
                style: TextButton.styleFrom(foregroundColor: scheme.inversePrimary),
                child: const Text('UNDO', style: TextStyle(fontWeight: FontWeight.w700, letterSpacing: .5)),
              ),
            ]),
          ),
          LinearProgressIndicator(value: progress, minHeight: 3, backgroundColor: Colors.transparent, color: scheme.inversePrimary),
        ]),
      ),
    );
  }
}
