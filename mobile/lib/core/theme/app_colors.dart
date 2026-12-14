import 'package:flutter/material.dart';

/// Palette mirrors `design/assets/tokens.css` so the app and the admin panel
/// share one visual language.
class AppColors {
  const AppColors._();

  static const brand950 = Color(0xFF211A2C);
  static const brand900 = Color(0xFF2E2438);
  static const brand800 = Color(0xFF3C2F4D);
  static const brand700 = Color(0xFF513E6B);
  static const brand600 = Color(0xFF6A4E8D);
  static const brand500 = Color(0xFF8A6BAE);
  static const brand400 = Color(0xFFA98FC8);
  static const brand300 = Color(0xFFC4B0DC);
  static const brand200 = Color(0xFFDED2EE);
  static const brand100 = Color(0xFFEFE9F8);
  static const brand50 = Color(0xFFF8F5FC);

  static const ink900 = Color(0xFF221F29);
  static const ink800 = Color(0xFF2E2B35);
  static const ink700 = Color(0xFF3F3C47);
  static const ink600 = Color(0xFF56525F);
  static const ink500 = Color(0xFF6E6A78);
  static const ink400 = Color(0xFF8C8896);
  static const ink300 = Color(0xFFADA9B6);
  static const ink200 = Color(0xFFD3D0DA);
  static const ink150 = Color(0xFFE3E0E8);
  static const ink100 = Color(0xFFEFEDF3);
  static const ink50 = Color(0xFFF7F6F9);

  static const success600 = Color(0xFF12855B);
  static const success500 = Color(0xFF17A06D);
  static const success100 = Color(0xFFDDF5EB);
  static const warning600 = Color(0xFFB4700A);
  static const warning500 = Color(0xFFD98A0B);
  static const warning100 = Color(0xFFFDF0D5);
  static const danger600 = Color(0xFFC13742);
  static const danger500 = Color(0xFFD64550);
  static const danger100 = Color(0xFFFCE3E5);
  static const info600 = Color(0xFF2C6FA8);
  static const info500 = Color(0xFF3B87C7);
  static const info100 = Color(0xFFE1EFFA);

  static const bg = Color(0xFFF6F5F9);
  static const white = Colors.white;

  static const headerGradient = LinearGradient(
    begin: Alignment.topLeft,
    end: Alignment.bottomRight,
    colors: [brand800, brand900, brand950],
  );

  static const authGradient = LinearGradient(
    begin: Alignment.topCenter,
    end: Alignment.bottomCenter,
    colors: [Color(0xFF3C2F4D), Color(0xFF2E2438), Color(0xFF211A2C)],
  );
}
