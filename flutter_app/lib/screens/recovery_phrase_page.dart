import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../core/config.dart';
import '../core/util.dart';

/// Shows the 12-word recovery phrase once, right after the first sign-in with a mailbox on another
/// domain (same wording and layout as the page shown after registration).
/// [onContinue] runs when the person confirms they saved the words.
class RecoveryPhrasePage extends StatefulWidget {
  final List<String> words;
  final Future<void> Function() onContinue;
  const RecoveryPhrasePage({super.key, required this.words, required this.onContinue});
  @override
  State<RecoveryPhrasePage> createState() => _RecoveryPhrasePageState();
}

class _RecoveryPhrasePageState extends State<RecoveryPhrasePage> {
  bool _saved = false, _busy = false;

  Future<void> _continue() async {
    setState(() => _busy = true);
    await widget.onContinue();
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final words = widget.words;
    return PopScope(
      // The words are shown only once: no accidental back-swipe before they are saved.
      canPop: false,
      child: Scaffold(
        appBar: AppBar(title: const Text('Save your recovery phrase'), automaticallyImplyLeading: false),
        body: SafeArea(
          child: ListView(padding: const EdgeInsets.all(20), children: [
            const Text(
                'Write these words down and keep them safe. They are the only way to recover your account if you forget your password. They are shown only once.',
                style: TextStyle(height: 1.4)),
            const SizedBox(height: 16),
            Wrap(spacing: 8, runSpacing: 8, children: [
              for (var i = 0; i < words.length; i++)
                Chip(label: Text('${i + 1}. ${words[i]}', style: const TextStyle(fontWeight: FontWeight.w600))),
            ]),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              icon: const Icon(Icons.copy_rounded),
              label: const Text('Copy'),
              onPressed: () {
                Clipboard.setData(ClipboardData(text: words.join(' ')));
                toast(context, 'Copied');
              },
            ),
            CheckboxListTile(
                contentPadding: EdgeInsets.zero,
                controlAffinity: ListTileControlAffinity.leading,
                value: _saved,
                onChanged: (v) => setState(() => _saved = v ?? false),
                title: const Text('I have saved my recovery phrase')),
            FilledButton(
                onPressed: _saved && !_busy ? _continue : null,
                child: Text('Continue to ${AppConfig.appName}')),
          ]),
        ),
      ),
    );
  }
}
