import 'package:flutter/material.dart' as material;
import 'package:flutter/widgets.dart';
import 'package:provider/provider.dart';

import 'app_l10n.dart';

/// Locale from the app-level [LocaleController]; widgets pumped without a
/// provider keep the Arabic default.
AppL10n l10nOf(BuildContext context) {
  try {
    return Provider.of<LocaleController>(context, listen: false).l10n;
  } on ProviderNotFoundException {
    return const AppL10n('ar');
  }
}

/// Drop-in replacement for [material.Text] that translates the Arabic source
/// string through [AppL10n] before rendering.
///
/// Import with `import 'package:flutter/material.dart' hide Text;` so screens
/// keep using plain `Text('...')` and inherit the translation automatically.
class Text extends StatelessWidget {
  const Text(
    this.data, {
    super.key,
    this.style,
    this.strutStyle,
    this.textAlign,
    this.textDirection,
    this.locale,
    this.softWrap,
    this.overflow,
    this.textScaler,
    this.maxLines,
    this.semanticsLabel,
    this.textWidthBasis,
    this.textHeightBehavior,
    this.selectionColor,
  });

  final String? data;
  final material.TextStyle? style;
  final material.StrutStyle? strutStyle;
  final material.TextAlign? textAlign;
  final material.TextDirection? textDirection;
  final material.Locale? locale;
  final bool? softWrap;
  final material.TextOverflow? overflow;
  final material.TextScaler? textScaler;
  final int? maxLines;
  final String? semanticsLabel;
  final material.TextWidthBasis? textWidthBasis;
  final material.TextHeightBehavior? textHeightBehavior;
  final material.Color? selectionColor;

  @override
  Widget build(BuildContext context) {
    final localized = data == null ? null : l10nOf(context).translate(data!);

    return material.Text(
      localized ?? '',
      style: style,
      strutStyle: strutStyle,
      textAlign: textAlign,
      textDirection: textDirection,
      locale: locale,
      softWrap: softWrap,
      overflow: overflow,
      textScaler: textScaler,
      maxLines: maxLines,
      semanticsLabel: semanticsLabel,
      textWidthBasis: textWidthBasis,
      textHeightBehavior: textHeightBehavior,
      selectionColor: selectionColor,
    );
  }
}
