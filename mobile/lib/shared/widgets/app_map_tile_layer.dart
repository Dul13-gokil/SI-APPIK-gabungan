import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';

/// Layer Tile Peta Terpadu SI-APPIK dengan optimasi batas zoom,
/// User-Agent resmi daerah, dan fallback placeholder saat jaringan minim di Kolaka Utara.
class AppMapTileLayer extends StatelessWidget {
  final String? urlTemplate;
  final List<String>? subdomains;
  final double minZoom;
  final double maxZoom;

  const AppMapTileLayer({
    super.key,
    this.urlTemplate,
    this.subdomains,
    this.minZoom = 8.0,
    this.maxZoom = 19.0,
  });

  /// Server tile OSM resmi dengan User-Agent Kabupaten
  static const String defaultUrlTemplate =
      'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

  @override
  Widget build(BuildContext context) {
    return TileLayer(
      urlTemplate: urlTemplate ?? defaultUrlTemplate,
      subdomains: subdomains ?? const ['a', 'b', 'c'],
      userAgentPackageName: 'com.kabupaten.aduan',
      minZoom: minZoom,
      maxZoom: maxZoom,
      tileBuilder: (context, tileWidget, tile) {
        return Container(
          color: const Color(0xFFF1F5F9), // Slate 100 background saat loading / offline
          child: tileWidget,
        );
      },
      errorTileCallback: (tile, error, stackTrace) {
        // Diamkan error saat di area blank spot tanpa jaringan seluler
      },
    );
  }
}
