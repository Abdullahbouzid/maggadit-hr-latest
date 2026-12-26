import 'package:flutter/material.dart' hide Text;

import '../../core/i18n/app_l10n.dart';
import '../../core/i18n/tr_text.dart';
import '../../core/theme/app_colors.dart';

const _barHeight = 66.0;
const _fabSize = 58.0;
const _fabOverlap = 26.0;

/// Floating bottom bar: home · my records · fingerprint action · leaves · profile.
class AppBottomNav extends StatelessWidget {
  const AppBottomNav({super.key, required this.index, required this.onSelect});

  final int index;
  final ValueChanged<int> onSelect;

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.paddingOf(context).bottom;

    return SizedBox(
      height: (_fabSize - _fabOverlap) + _barHeight + bottomInset,
      child: Stack(
        children: [
          Positioned(
            left: 0,
            right: 0,
            bottom: 0,
            child: Container(
              height: _barHeight + bottomInset,
              padding: EdgeInsets.fromLTRB(8, 6, 8, 6 + bottomInset),
              decoration: BoxDecoration(
                color: AppColors.white.withValues(alpha: 0.96),
                border: const Border(
                  top: BorderSide(color: AppColors.ink150),
                ),
                boxShadow: [
                  BoxShadow(
                    color: AppColors.brand900.withValues(alpha: 0.06),
                    blurRadius: 18,
                    offset: const Offset(0, -6),
                  ),
                ],
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  _NavTab(
                    icon: Icons.home_outlined,
                    activeIcon: Icons.home_rounded,
                    label: 'الرئيسية',
                    active: index == 0,
                    onTap: () => onSelect(0),
                  ),
                  _NavTab(
                    icon: Icons.history_rounded,
                    activeIcon: Icons.history_rounded,
                    label: 'سجلي',
                    active: index == 1,
                    onTap: () => onSelect(1),
                  ),
                  const Expanded(child: SizedBox(height: _fabSize)),
                  _NavTab(
                    icon: Icons.event_note_outlined,
                    activeIcon: Icons.event_note_rounded,
                    label: 'الإجازات',
                    active: index == 3,
                    onTap: () => onSelect(3),
                  ),
                  _NavTab(
                    icon: Icons.person_outline_rounded,
                    activeIcon: Icons.person_rounded,
                    label: 'ملفي',
                    active: index == 4,
                    onTap: () => onSelect(4),
                  ),
                ],
              ),
            ),
          ),
          Positioned(
            top: 0,
            left: 0,
            right: 0,
            child: Center(
              child: _PunchButton(
                active: index == 2,
                onTap: () => onSelect(2),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _NavTab extends StatelessWidget {
  const _NavTab({
    required this.icon,
    required this.activeIcon,
    required this.label,
    required this.active,
    required this.onTap,
  });

  final IconData icon;
  final IconData activeIcon;
  final String label;
  final bool active;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Semantics(
        selected: active,
        button: true,
        label: context.tr(label),
        onTap: onTap,
        excludeSemantics: true,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(16),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 4),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                AnimatedScale(
                  duration: const Duration(milliseconds: 190),
                  curve: Curves.easeOutCubic,
                  scale: active ? 1.08 : 1,
                  child: Icon(
                    active ? activeIcon : icon,
                    size: 21,
                    color: active ? AppColors.brand600 : AppColors.ink400,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 9.5,
                    fontWeight: active ? FontWeight.w700 : FontWeight.w600,
                    color: active ? AppColors.brand600 : AppColors.ink400,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _PunchButton extends StatelessWidget {
  const _PunchButton({required this.active, required this.onTap});

  final bool active;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: context.tr('تسجيل الحضور'),
      onTap: onTap,
      excludeSemantics: true,
      child: GestureDetector(
        onTap: onTap,
        child: Container(
          width: _fabSize,
          height: _fabSize,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: active
                  ? const [AppColors.brand500, AppColors.brand700]
                  : const [AppColors.brand400, AppColors.brand600],
            ),
            border: Border.all(color: Colors.white, width: 5),
            boxShadow: [
              BoxShadow(
                color: AppColors.brand600.withValues(alpha: 0.45),
                blurRadius: 24,
                offset: const Offset(0, 12),
                spreadRadius: -8,
              ),
            ],
          ),
          child: const Icon(
            Icons.fingerprint_rounded,
            size: 26,
            color: Colors.white,
          ),
        ),
      ),
    );
  }
}
