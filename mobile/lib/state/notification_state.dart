import 'package:flutter/foundation.dart';

import '../core/api/api_exception.dart';
import '../models/hr_models.dart';
import '../repositories/hr_repository.dart';

class NotificationState extends ChangeNotifier {
  NotificationState(this._repo);

  final HrRepository _repo;

  List<AppNotification> _items = const [];
  List<AppAnnouncement> _announcements = const [];
  int _unread = 0;
  bool _loading = false;

  List<AppNotification> get items => _items;
  List<AppAnnouncement> get announcements => _announcements;
  int get unread => _unread;
  bool get loading => _loading;

  Future<void> load() async {
    _loading = true;
    notifyListeners();
    try {
      final result = await _repo.notifications();
      _items = result.items;
      _unread = result.unread;
      _announcements = await _repo.announcements();
    } on ApiException {
      // Silent: the bell badge simply keeps its last value.
    }
    _loading = false;
    notifyListeners();
  }

  Future<void> markAllRead() async {
    try {
      await _repo.markAllNotificationsRead();
      _items = [
        for (final item in _items)
          AppNotification(
            id: item.id,
            title: item.title,
            body: item.body,
            type: item.type,
            readAt: item.readAt ?? DateTime.now(),
            createdAt: item.createdAt,
          ),
      ];
      _unread = 0;
      notifyListeners();
    } on ApiException {
      // Ignore; the list still renders.
    }
  }
}
