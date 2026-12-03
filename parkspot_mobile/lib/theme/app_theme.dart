import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';

class AppColors {
  static const Color brand = Color(0xFF1B365D); // Deep Parking Navy
  static const Color brandDark = Color(0xFF14294A);
  static const Color brand2 = Color(0xFF2E5A88); // Steel Blue
  static const Color brandSoft = Color(0xFFEEF2F6);

  static const Color canvas = Color(0xFFF7F7F5); // Warm operational canvas
  static const Color surface = Color(0xFFFFFFFF);
  static const Color fill = Color(0xFFF4F4F5);
  static const Color line = Color(0xFFE4E4E7);
  static const Color lineStrong = Color(0xFFD4D4D8);
  static const Color inputBorder = Color(0xFF8A8A93);

  static const Color ink = Color(0xFF18181B);
  static const Color ink2 = Color(0xFF52525B);
  static const Color inkMuted = Color(0xFF71717A);

  // Official 3-color parking status palette (Proposal UKK & UI_UX_GUIDE)
  static const Color green = Color(0xFF16A34A);
  static const Color greenText = Color(0xFF15803D);
  static const Color greenBg = Color(0xFFF0FDF4);
  static const Color greenBorder = Color(0xFF4ADE80);

  static const Color orange = Color(0xFFEA580C);
  static const Color orangeText = Color(0xFFC2410C);
  static const Color orangeBg = Color(0xFFFFF7ED);
  static const Color orangeBorder = Color(0xFFFB923C);

  static const Color red = Color(0xFFDC2626);
  static const Color redText = Color(0xFF991B1B);
  static const Color redBg = Color(0xFFFEF2F2);
  static const Color redBorder = Color(0xFFF87171);
}

class AppTheme {
  static String? _cachedSansFamily;
  static String? _cachedMonoFamily;

  static String? get _sansFamily => _cachedSansFamily ??= GoogleFonts.plusJakartaSans().fontFamily;
  static String? get _monoFamily => _cachedMonoFamily ??= GoogleFonts.jetBrainsMono().fontFamily;

  static ThemeData get lightTheme {
    final base = ThemeData(
      useMaterial3: true,
      scaffoldBackgroundColor: AppColors.canvas,
      fontFamily: _sansFamily,
      colorScheme: const ColorScheme.light(
        primary: AppColors.brand,
        secondary: AppColors.brand2,
        surface: AppColors.surface,
        error: AppColors.red,
        onPrimary: Colors.white,
        onSecondary: Colors.white,
        onSurface: AppColors.ink,
      ),
    );

    return base.copyWith(
      appBarTheme: AppBarTheme(
        backgroundColor: AppColors.surface,
        foregroundColor: AppColors.ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        titleTextStyle: GoogleFonts.plusJakartaSans(
          fontSize: 18,
          fontWeight: FontWeight.w700,
          color: AppColors.ink,
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.brand,
          foregroundColor: Colors.white,
          elevation: 0,
          minimumSize: const Size.fromHeight(48),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          textStyle: GoogleFonts.plusJakartaSans(
            fontSize: 14,
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.brand,
          side: const BorderSide(color: AppColors.lineStrong),
          minimumSize: const Size.fromHeight(46),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          textStyle: GoogleFonts.plusJakartaSans(
            fontSize: 14,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppColors.surface,
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: AppColors.lineStrong),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: AppColors.lineStrong),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: AppColors.brand, width: 1.5),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: AppColors.red),
        ),
        labelStyle: const TextStyle(color: AppColors.ink2, fontSize: 13),
        hintStyle: const TextStyle(color: AppColors.inkMuted, fontSize: 13),
      ),
    );
  }

  static Route<T> fadeSlideRoute<T>(Widget page) {
    return PageRouteBuilder<T>(
      transitionDuration: const Duration(milliseconds: 130),
      reverseTransitionDuration: const Duration(milliseconds: 110),
      pageBuilder: (_, _, _) => page,
      transitionsBuilder: (_, animation, _, child) {
        final curved = CurvedAnimation(parent: animation, curve: Curves.easeOutCubic);
        return FadeTransition(
          opacity: curved,
          child: SlideTransition(
            position: Tween<Offset>(
              begin: const Offset(0, 0.025),
              end: Offset.zero,
            ).animate(curved),
            child: child,
          ),
        );
      },
    );
  }

  static TextStyle mono({
    double fontSize = 14,
    FontWeight fontWeight = FontWeight.w700,
    Color color = AppColors.ink,
    double? letterSpacing,
  }) {
    return TextStyle(
      fontFamily: _monoFamily,
      fontSize: fontSize,
      fontWeight: fontWeight,
      color: color,
      letterSpacing: letterSpacing,
    );
  }
}

class Formatters {
  static final NumberFormat _rp = NumberFormat('#,##0', 'id_ID');

  static String rupiah(num amount) => 'Rp ${_rp.format(amount)}';

  static String timeWib(String isoString) {
    if (isoString.isEmpty) return '-';
    final dt = DateTime.tryParse(isoString);
    if (dt == null) return isoString;
    final local = dt.toLocal();
    return '${DateFormat('HH:mm').format(local)} WIB';
  }

  static String dateTimeWib(String isoString) {
    if (isoString.isEmpty) return '-';
    final dt = DateTime.tryParse(isoString);
    if (dt == null) return isoString;
    final local = dt.toLocal();
    return '${DateFormat('dd MMM yyyy · HH:mm').format(local)} WIB';
  }

  static String initials(String fullName) {
    final parts = fullName.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'PS';
    if (parts.length == 1) return parts.first.substring(0, parts.first.length >= 2 ? 2 : 1).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
}

class ParkSpotLogo extends StatelessWidget {
  final double markHeight;
  final double fontSize;

  const ParkSpotLogo({
    super.key,
    this.markHeight = 28,
    this.fontSize = 19,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Image.asset(
          'assets/images/parkspot_pin_mark.png',
          height: markHeight,
          fit: BoxFit.contain,
          errorBuilder: (_, _, _) => Icon(
            Icons.location_on_rounded,
            size: markHeight,
            color: AppColors.brand,
          ),
        ),
        const SizedBox(width: 8),
        RichText(
          text: TextSpan(
            style: GoogleFonts.plusJakartaSans(
              fontSize: fontSize,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.3,
            ),
            children: const [
              TextSpan(text: 'Park', style: TextStyle(color: AppColors.brand)),
              TextSpan(text: 'Spot', style: TextStyle(color: AppColors.brand2)),
            ],
          ),
        ),
      ],
    );
  }
}
