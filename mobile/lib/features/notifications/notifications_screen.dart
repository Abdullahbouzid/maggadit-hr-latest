import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';
import '../../core/i18n/tr_text.dart';

import '../../core/theme/app_colors.dart';
import '../../core/utils/format.dart';
import '../../core/widgets/m_card.dart';
import '../../core/widgets/m_header.dart';
import '../../models/hr_models.dart';
import '../../state/notification_state.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

enum _Filter { all, unread, read }

class _NotificationsScreenState extends State<NotificationsScreen> {
  _Filter _filter = _Filter.all;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback(
      (_) => context.read<NotificationState>().load(),
    );
  }

  @override
  Widget build(BuildContext context) {
    final state = context.watch<NotificationState>();
    final items = switch (_filter) {
      _Filter.unread => state.items.where((item) => item.isUnread).toList(),
      _Filter.read => state.items.where((item) => !item.isUnread).toList(),
      _Filter.all => state.items,
    };
    final unreadCount = state.items.where((item) => item.isUnread).length;
    final readCount = state.items.length - unreadCount;

    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          MHeader(
            showBack: Navigator.of(context).canPop(),
            title: 'الإشعارات',
            subtitle: state.unread > 0
                ? '${state.unread} إشعار غير مقروء'
                : 'كل الإشعارات مقروءة',
            trailing: MIconButton(
              icon: Icons.done_all_rounded,
              onTap: state.unread == 0 ? null : state.markAllRead,
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: Row(
              children: [
                _FilterChip(
                  label: 'الكل (${state.items.length})',
                  active: _filter == _Filter.all,
                  onTap: () => setState(() => _filter = _Filter.all),
                ),
                const SizedBox(width: 6),
                _FilterChip(
                  label: 'غير المقروءة ($unreadCount)',
                  active: _filter == _Filter.unread,
                  onTap: () => setState(() => _filter = _Filter.unread),
                ),
                const SizedBox(width: 6),
                _FilterChip(
                  label: 'المقروءة ($readCount)',
                  active: _filter == _Filter.read,
                  onTap: () => setState(() => _filter = _Filter.read),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
            child: state.loading
                ? const Padding(
                    padding: EdgeInsets.symmetric(vertical: 60),
                    child: Center(
                      child: CircularProgressIndicator(
                        color: AppColors.brand500,
                      ),
                    ),
                  )
                : items.isEmpty && _filter != _Filter.all
                ? const MEmpty(
                    icon: Icons.filter_alt_off_rounded,
                    text: 'لا توجد إشعارات في هذا التصنيف',
                    hint: 'جرّب تصنيفاً آخر أو اعرض الكل',
                  )
                : items.isEmpty
                ? const MEmpty(
                    icon: Icons.notifications_none_rounded,
                    text: 'لا توجد إشعارات',
                    hint: 'ستصلك إشعارات الحضور والإجازات هنا',
                  )
                : Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      if (state.announcements.isNotEmpty) ...[
                        const Padding(
                          padding: EdgeInsets.only(bottom: 8, right: 2),
                          child: Text(
                            'إعلانات الإجازات',
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ),
                        ...state.announcements.map(
                          (item) => Padding(
                            padding: const EdgeInsets.only(bottom: 8),
                            child: _AnnouncementTile(item: item),
                          ),
                        ),
                        const SizedBox(height: 6),
                        const Padding(
                          padding: EdgeInsets.only(bottom: 8, right: 2),
                          child: Text(
                            'الإشعارات',
                            style: TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ),
                      ],
                      ...items.map(
                        (item) => Padding(
                          padding: const EdgeInsets.only(bottom: 8),
                          child: _NotificationTile(item: item),
                        ),
                      ),
                    ],
                  ),
          ),
        ],
      ),
    );
  }
}

class _FilterChip extends StatelessWidget {
  const _FilterChip({
    required this.label,
    required this.active,
    required this.onTap,
  });

  final String label;
  final bool active;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: GestureDetector(
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 160),
          height: 34,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: active ? AppColors.brand600 : AppColors.white,
            borderRadius: BorderRadius.circular(11),
            border: Border.all(
              color: active ? AppColors.brand600 : AppColors.ink150,
            ),
          ),
          child: Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 10.5,
              fontWeight: FontWeight.w700,
              color: active ? Colors.white : AppColors.ink500,
            ),
          ),
        ),
      ),
    );
  }
}

class _NotificationTile extends StatelessWidget {
  const _NotificationTile({required this.item});

  final AppNotification item;

  @override
  Widget build(BuildContext context) {
    final (icon, color, background) = switch (item.type) {
      'attendance' => (
        Icons.fingerprint_rounded,
        AppColors.success600,
        AppColors.success100,
      ),
      'warning' => (
        Icons.timer_outlined,
        AppColors.warning600,
        AppColors.warning100,
      ),
      'holiday' => (
        Icons.beach_access_outlined,
        AppColors.info600,
        AppColors.info100,
      ),
      'leave' => (
        Icons.event_note_outlined,
        AppColors.brand600,
        AppColors.brand100,
      ),
      _ => (
        Icons.notifications_none_rounded,
        AppColors.ink600,
        AppColors.ink100,
      ),
    };

    return MCard(
      padding: const EdgeInsets.all(12),
      color: item.isUnread ? AppColors.brand50 : AppColors.white,
      borderColor: item.isUnread ? AppColors.brand200 : AppColors.ink150,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: background,
              borderRadius: BorderRadius.circular(11),
            ),
            child: Icon(icon, size: 18, color: color),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        item.title,
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: item.isUnread
                              ? FontWeight.w800
                              : FontWeight.w600,
                        ),
                      ),
                    ),
                    if (item.isUnread)
                      Container(
                        width: 7,
                        height: 7,
                        decoration: const BoxDecoration(
                          color: AppColors.brand500,
                          shape: BoxShape.circle,
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 3),
                Text(
                  item.body,
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppColors.ink500,
                    height: 1.5,
                  ),
                ),
                const SizedBox(height: 5),
                Text(
                  item.createdAt == null ? '' : formatDate(item.createdAt!),
                  style: const TextStyle(
                    fontSize: 9.5,
                    color: AppColors.ink400,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _AnnouncementTile extends StatelessWidget {
  const _AnnouncementTile({required this.item});

  final AppAnnouncement item;

  @override
  Widget build(BuildContext context) {
    final color = item.isHoliday ? AppColors.warning600 : AppColors.brand600;
    final background = item.isHoliday
        ? AppColors.warning100
        : AppColors.brand100;

    return MCard(
      padding: const EdgeInsets.all(12),
      color: AppColors.brand50,
      borderColor: AppColors.brand200,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: background,
              borderRadius: BorderRadius.circular(11),
            ),
            child: Icon(
              item.isHoliday
                  ? Icons.beach_access_rounded
                  : Icons.campaign_rounded,
              size: 18,
              color: color,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  item.title,
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                if (item.body != null && item.body!.isNotEmpty) ...[
                  const SizedBox(height: 3),
                  Text(
                    item.body!,
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.ink500,
                      height: 1.5,
                    ),
                  ),
                ],
                const SizedBox(height: 5),
                Text(
                  '${formatDate(item.startDate)} → ${formatDate(item.endDate)} · ${item.days} يوم'
                  '${item.leaveType == null ? '' : ' · ${item.leaveType}'}',
                  style: const TextStyle(
                    fontSize: 9.5,
                    color: AppColors.ink400,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
