import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:citizen_complaint_app/shared/theme/app_colors.dart';

/// Widget pembaca teks format Markdown ringan:
/// mendukung ***tebal-miring***, **tebal**, *miring/penekanan*, `kode`, dan heading ###.
class FormattedMarkdownText extends StatelessWidget {
  final String text;
  final TextStyle? style;
  final TextStyle? boldStyle;
  final TextAlign textAlign;
  final int? maxLines;
  final TextOverflow? overflow;

  const FormattedMarkdownText(
    this.text, {
    super.key,
    this.style,
    this.boldStyle,
    this.textAlign = TextAlign.start,
    this.maxLines,
    this.overflow,
  });

  // Tangkap token inline: ***bold+italic***, **bold**, *italic/emphasis*, atau `code`
  static final RegExp _inlinePattern = RegExp(
    r'\*\*\*(.+?)\*\*\*|\*\*(.+?)\*\*|(?<!\*)\*(?!\s|\*)(.+?)(?<!\s|\*)\*(?!\*)|`([^`]+)`',
    dotAll: true,
  );

  // Rapikan heading markdown (### Judul) & bullet asterisk (* item) di awal baris
  String _normalizeMarkdown(String raw) {
    final lines = raw.split('\n');
    final normalized = lines.map((line) {
      final headingMatch = RegExp(r'^\s*#{1,4}\s+(.+)$').firstMatch(line);
      if (headingMatch != null) {
        final content = headingMatch.group(1)!.trim();
        return content.startsWith('**') && content.endsWith('**')
            ? content
            : '**$content**';
      }
      final bulletMatch = RegExp(r'^(\s*)\*\s+(.+)$').firstMatch(line);
      if (bulletMatch != null) {
        return '${bulletMatch.group(1)}• ${bulletMatch.group(2)}';
      }
      return line;
    });
    return normalized.join('\n');
  }

  @override
  Widget build(BuildContext context) {
    final defaultStyle = style ??
        GoogleFonts.plusJakartaSans(
          fontSize: 13,
          color: AppColors.textBody,
          height: 1.5,
        );

    final resolvedBoldStyle = boldStyle ??
        defaultStyle.copyWith(
          fontWeight: FontWeight.w700,
          color: defaultStyle.color ?? AppColors.textPrimary,
        );

    final resolvedItalicStyle = defaultStyle.copyWith(
      fontStyle: FontStyle.italic,
      fontWeight: FontWeight.w600,
      color: resolvedBoldStyle.color ?? AppColors.textPrimary,
    );

    final resolvedBoldItalicStyle = resolvedBoldStyle.copyWith(
      fontStyle: FontStyle.italic,
    );

    final isOnDark = defaultStyle.color == Colors.white;
    final resolvedCodeStyle = defaultStyle.copyWith(
      fontWeight: FontWeight.w700,
      color: isOnDark ? Colors.white : AppColors.primary,
      backgroundColor: isOnDark
          ? Colors.white.withValues(alpha: 0.16)
          : AppColors.primaryContainer,
    );

    final cleaned = _normalizeMarkdown(text);
    final spans = <InlineSpan>[];
    int lastIndex = 0;

    for (final match in _inlinePattern.allMatches(cleaned)) {
      if (match.start > lastIndex) {
        spans.add(TextSpan(
          text: cleaned.substring(lastIndex, match.start),
          style: defaultStyle,
        ));
      }

      if (match.group(1) != null) {
        spans.add(TextSpan(
          text: match.group(1),
          style: resolvedBoldItalicStyle,
        ));
      } else if (match.group(2) != null) {
        spans.add(TextSpan(
          text: match.group(2),
          style: resolvedBoldStyle,
        ));
      } else if (match.group(3) != null) {
        spans.add(TextSpan(
          text: match.group(3),
          style: resolvedItalicStyle,
        ));
      } else if (match.group(4) != null) {
        spans.add(TextSpan(
          text: ' ${match.group(4)} ',
          style: resolvedCodeStyle,
        ));
      }

      lastIndex = match.end;
    }

    if (lastIndex < cleaned.length) {
      spans.add(TextSpan(
        text: cleaned.substring(lastIndex),
        style: defaultStyle,
      ));
    }

    if (spans.isEmpty) {
      return Text(
        cleaned,
        style: defaultStyle,
        textAlign: textAlign,
        maxLines: maxLines,
        overflow: overflow,
      );
    }

    return Text.rich(
      TextSpan(children: spans),
      textAlign: textAlign,
      maxLines: maxLines,
      overflow: overflow,
    );
  }
}
