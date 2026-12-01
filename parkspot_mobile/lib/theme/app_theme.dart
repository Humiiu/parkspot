import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';

class AppColors {
  static const Color brand = Color(0xFF1B365D); // Deep Parking Navy
  static const Color brandDark = Color(0xFF14294A);
  static const Color brand2 = Color(0xFF2E5A88); // Steel Blue
  static const Color brandSoft = Color(0xFFEEF2F6);

  static const Color canvas = Color(0xFFFFFFFF); // Pure clean white surface (v2)
  static const Color surface = Color(0xFFFFFFFF);
  static const Color surfaceSubtle = Color(0xFFFAFAF9);
  static const Color fill = Color(0xFFF4F4F5);
  static const Color line = Color(0xFFE4E4E7);
  static const Color lineStrong = Color(0xFFD4D4D8);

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
  static ThemeData get lightTheme {
    final base = ThemeData(
      useMaterial3: true,
      scaffoldBackgroundColor: AppColors.canvas,
      fontFamily: GoogleFonts.plusJakartaSans().fontFamily,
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
      dividerColor: AppColors.line,
      appBarTheme: AppBarTheme(
        backgroundColor: AppColors.surface,
        foregroundColor: AppColors.ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        titleTextStyle: GoogleFonts.plusJakartaSans(
          fontSize: 17,
          fontWeight: FontWeight.w700,
          color: AppColors.ink,
          letterSpacing: -0.2,
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.brand,
          foregroundColor: Colors.white,
          disabledBackgroundColor: AppColors.lineStrong,
          disabledForegroundColor: AppColors.inkMuted,
          elevation: 0,
          shadowColor: Colors.transparent,
          minimumSize: const Size.fromHeight(48),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          textStyle: GoogleFonts.plusJakartaSans(
            fontSize: 14,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.brand,
          side: const BorderSide(color: AppColors.lineStrong),
          minimumSize: const Size.fromHeight(44),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          textStyle: GoogleFonts.plusJakartaSans(
            fontSize: 13,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppColors.surface,
        isDense: true,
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
        hintStyle: const TextStyle(color: AppColors.inkMuted, fontSize: 14),
      ),
    );
  }

  static TextStyle mono({
    double fontSize = 14,
    FontWeight fontWeight = FontWeight.w700,
    Color color = AppColors.ink,
    double? letterSpacing,
  }) {
    return GoogleFonts.jetBrainsMono(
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
    return '${DateFormat('dd MMM · HH:mm').format(local)} WIB';
  }

  static String initials(String fullName) {
    final parts = fullName.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'PS';
    if (parts.length == 1) return parts.first.substring(0, parts.first.length >= 2 ? 2 : 1).toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
}

/// Clean static-label input field matching ParkSpot v2 web & design system (no Material floating label jank).
class LabeledField extends StatelessWidget {
  final String label;
  final TextEditingController controller;
  final String? hint;
  final bool obscureText;
  final TextInputType? keyboardType;
  final TextCapitalization textCapitalization;
  final TextStyle? style;
  final Widget? suffixIcon;
  final int? maxLength;
  final ValueChanged<String>? onSubmitted;

  const LabeledField({
    super.key,
    required this.label,
    required this.controller,
    this.hint,
    this.obscureText = false,
    this.keyboardType,
    this.textCapitalization = TextCapitalization.none,
    this.style,
    this.suffixIcon,
    this.maxLength,
    this.onSubmitted,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: AppColors.ink,
          ),
        ),
        const SizedBox(height: 6),
        TextField(
          controller: controller,
          obscureText: obscureText,
          keyboardType: keyboardType,
          textCapitalization: textCapitalization,
          style: style ?? const TextStyle(fontSize: 14, color: AppColors.ink),
          maxLength: maxLength,
          onSubmitted: onSubmitted,
          decoration: InputDecoration(
            hintText: hint,
            suffixIcon: suffixIcon,
            counterText: '',
          ),
        ),
      ],
    );
  }
}

class InlineAlert extends StatelessWidget {
  final String message;
  final bool isError;
  final Widget? trailing;

  const InlineAlert({
    super.key,
    required this.message,
    this.isError = true,
    this.trailing,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: isError ? AppColors.redBg : AppColors.orangeBg,
        borderRadius: BorderRadius.circular(8),
        border: Border(
          left: BorderSide(
            color: isError ? AppColors.red : AppColors.orange,
            width: 3.5,
          ),
        ),
      ),
      child: Row(
        children: [
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: isError ? AppColors.redText : AppColors.orangeText,
                height: 1.35,
              ),
            ),
          ),
          ?trailing,
        ],
      ),
    );
  }
}

class ParkSpotLogo extends StatelessWidget {
  final double markHeight;
  final double fontSize;

  const ParkSpotLogo({
    super.key,
    this.markHeight = 26,
    this.fontSize = 18,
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
              letterSpacing: -0.4,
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
