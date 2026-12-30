import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

/// Logo Nusaraksa POS dari aset SVG.
class BrandLogo extends StatelessWidget {
  const BrandLogo.wordmark({super.key, this.height = 40}) : _mark = false;
  const BrandLogo.mark({super.key, this.height = 56}) : _mark = true;

  final double height;
  final bool _mark;

  @override
  Widget build(BuildContext context) {
    return SvgPicture.asset(
      _mark ? 'assets/brand/logo_mark.svg' : 'assets/brand/logo.svg',
      height: height,
      semanticsLabel: 'Nusaraksa POS',
    );
  }
}
