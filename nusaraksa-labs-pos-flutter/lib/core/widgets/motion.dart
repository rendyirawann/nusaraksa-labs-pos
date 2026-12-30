import 'package:flutter/widgets.dart';

/// Apakah pengguna meminta animasi dikurangi (pengaturan aksesibilitas).
bool reduceMotion(BuildContext context) => MediaQuery.maybeDisableAnimationsOf(context) ?? false;

/// Durasi animasi yang menghormati pengaturan aksesibilitas.
Duration motion(BuildContext context, int ms) =>
    reduceMotion(context) ? Duration.zero : Duration(milliseconds: ms);
