import 'package:flutter/material.dart' hide Text;
import 'package:provider/provider.dart';

import '../../state/attendance_state.dart';
import '../../state/leave_state.dart';
import '../../state/notification_state.dart';
import '../../state/permission_state.dart';
import 'app_bottom_nav.dart';
import '../attendance/attendance_screen.dart';
import '../attendance/history_screen.dart';
import '../home/home_screen.dart';
import '../leave/leave_screen.dart';
import '../profile/profile_screen.dart';

class AppShell extends StatefulWidget {
  const AppShell({super.key});

  @override
  State<AppShell> createState() => _AppShellState();
}

class _AppShellState extends State<AppShell> {
  static const _tabs = 5;

  late int _index =
      (int.tryParse(Uri.base.queryParameters['tab'] ?? '') ?? 0).clamp(
        0,
        _tabs - 1,
      );
  bool _bootstrapped = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_bootstrapped) return;
    _bootstrapped = true;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<AttendanceState>().load();
      context.read<LeaveState>().load();
      context.read<PermissionState>().load();
      context.read<NotificationState>().load();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(
        index: _index,
        children: [
          HomeScreen(onNavigateTab: (index) => setState(() => _index = index)),
          const HistoryScreen(showBack: false),
          const AttendanceScreen(),
          const LeaveScreen(),
          const ProfileScreen(),
        ],
      ),
      bottomNavigationBar: AppBottomNav(
        index: _index,
        onSelect: (index) => setState(() => _index = index),
      ),
    );
  }
}
