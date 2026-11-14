/// Delivery IDs plus the email event identity shared by push and REST polling.
/// Email notifications use single stable alert identities like chat messages.
class NotificationIdentity {
  /// Email notification identity matches chat (single stable ID per message).
  static String emailVersion(Map data) => '';

  static Set<String> keys(Map data, {String? messageId}) {
    final keys = <String>{};
    for (final value in [data['notification_id'], data['id'], messageId, data['message_id']]) {
      final key = '${value ?? ''}'.trim();
      if (key.isNotEmpty) keys.add(key);
    }
    final msgId = '${data['message_id'] ?? messageId ?? ''}'.trim();
    if (msgId.isNotEmpty) {
      keys.add('email_msg:$msgId');
    }
    final type = '${data['type'] ?? ''}';
    final event = type == 'new_email' ? 'email_received' : type;
    final user = int.tryParse('${data['recipient_user_id']}');
    final message = int.tryParse('${data['message_id']}');
    if (event == 'email_received'
        && user != null && user > 0 && message != null && message > 0) {
      keys.add('email:$user:$message:$event');
    }
    return keys;
  }
}
