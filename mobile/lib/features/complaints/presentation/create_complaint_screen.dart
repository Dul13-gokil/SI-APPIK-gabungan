import 'dart:convert';
import 'dart:typed_data';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:latlong2/latlong.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import '../../../core/auth/auth_service.dart';
import '../../../core/location/location_service.dart';
import '../../../core/location/road_routing_service.dart';
import '../../../core/media/media_service.dart';
import '../../../core/network/api_client.dart';
import '../../../shared/data/kolaka_utara_boundary.dart';
import '../../../shared/theme/app_colors.dart';
import '../../../shared/widgets/app_map_tile_layer.dart';
import '../../../shared/widgets/siappik_motion_widgets.dart';
import '../../../shared/widgets/v2_components.dart';
import '../../../shared/widgets/v2_toast.dart';
import 'complaint_detail_screen.dart';

class _PickedPhoto {
  final Uint8List bytes;
  final String name;

  const _PickedPhoto({required this.bytes, required this.name});
}

class CreateComplaintScreen extends StatefulWidget {
  final bool initialUseAi;

  const CreateComplaintScreen({super.key, this.initialUseAi = true});

  @override
  State<CreateComplaintScreen> createState() => _CreateComplaintScreenState();
}

class _CreateComplaintScreenState extends State<CreateComplaintScreen> {
  final _formKey = GlobalKey<FormState>();
  final _titleController = TextEditingController();
  final _descriptionController = TextEditingController();
  final _addressController = TextEditingController();
  final _roadLengthController = TextEditingController();
  final _customRoadConditionController = TextEditingController();
  final MapController _mapController = MapController();

  final LocationService _locationService = LocationService();
  final MediaService _mediaService = MediaService();
  final ApiClient _apiClient = ApiClient();
  final AuthService _authService = AuthService();
  final RoadRoutingService _routingService = RoadRoutingService();

  final List<_PickedPhoto> _selectedPhotos = [];
  double _latitude = -3.50601;
  double _longitude = 120.88780;
  double? _endLatitude;
  double? _endLongitude;
  bool _isPickingEndPoint = false;
  String _damageType = 'minor'; // 'minor' = Titik, 'major' = Ruas (>= 500m)
  String _selectedRoadCondition = 'Jalan Tanah';
  bool _isLoadingLocation = false;
  int _selectedCategoryId = 1;
  bool _isSubmitting = false;
  late bool _useAi;

  List<LatLng> _routePoints = [];
  bool _isRouting = false;
  List<Map<String, dynamic>> _nearbyDuplicates = [];

  Map<String, dynamic>? _aiDiagnostic;
  bool _isAnalyzingAI = false;

  bool _isGeocodingAddress = false;
  int? _regionId;
  Map<String, String>? _administrativeArea;

  static const _conditionOptions = [
    'Jalan Tanah',
    'Batu Lepas / Makadam',
    'Aspal Hancur Bergelombang',
    'Genangan Lumpur Parah',
    'Longsor / Amblas Badan Jalan',
    'Lainnya',
  ];

  final List<Map<String, dynamic>> _categories = const [
    {
      'id': 1,
      'name': 'Jalan & Jembatan',
      'hint': 'Aspal, beton, jembatan',
      'icon': LucideIcons.route,
    },
    {
      'id': 3,
      'name': 'Fasilitas Umum Lainnya',
      'hint': 'Lampu jalan, drainase, dll',
      'icon': LucideIcons.building2,
    },
  ];

  @override
  void initState() {
    super.initState();
    _useAi = widget.initialUseAi;
    _titleController.addListener(_onFormTextChanged);
    _descriptionController.addListener(_onFormTextChanged);
    _addressController.addListener(_onFormTextChanged);
    _fetchLocation();
  }

  void _onFormTextChanged() {
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    _titleController.removeListener(_onFormTextChanged);
    _descriptionController.removeListener(_onFormTextChanged);
    _addressController.removeListener(_onFormTextChanged);
    _titleController.dispose();
    _descriptionController.dispose();
    _addressController.dispose();
    _roadLengthController.dispose();
    _customRoadConditionController.dispose();
    super.dispose();
  }

  int get _maxPhotos => _damageType == 'major' ? 10 : 4;
  int get _minPhotos => 1;

  bool get _step1Done => _selectedPhotos.isNotEmpty;
  bool get _step2Done => _damageType == 'minor' || _roadLengthController.text.trim().isNotEmpty;
  bool get _step3Done =>
      _titleController.text.trim().isNotEmpty && _descriptionController.text.trim().isNotEmpty;
  bool get _step4Done => _addressController.text.trim().isNotEmpty;

  Future<void> _updateRoadRoute() async {
    if (_damageType != 'major' || _endLatitude == null || _endLongitude == null) {
      return;
    }
    setState(() => _isRouting = true);
    try {
      final start = LatLng(_latitude, _longitude);
      final end = LatLng(_endLatitude!, _endLongitude!);
      final result = await _routingService.getRoadRoute(start, end);
      if (mounted) {
        setState(() {
          _routePoints = result.points;
          _roadLengthController.text = result.formattedDistance;
          _isRouting = false;
        });

        if (result.distanceMeters < 500) {
          showV2Toast(
            context,
            message: 'Panjang jalan di bawah 500 meter (${result.formattedDistance}). Sebaiknya pilih tipe "Titik".',
            type: V2ToastType.warning,
            duration: const Duration(seconds: 5),
          );
        }
      }
    } catch (e) {
      debugPrint('Routing calculation error: $e');
      if (mounted) setState(() => _isRouting = false);
    }
  }

  bool _isRoadLengthUnder500() {
    final text = _roadLengthController.text.trim().toLowerCase();
    if (text.isEmpty) return false;
    if (text.contains('km') || text.contains('kilo')) {
      final clean = text.replaceAll(RegExp(r'[^0-9\.]'), '');
      final val = double.tryParse(clean);
      if (val != null && val < 0.5) return true;
      return false;
    }
    final clean = text.replaceAll(RegExp(r'[^0-9\.]'), '');
    final val = double.tryParse(clean);
    if (val != null && val > 0 && val < 500) return true;
    return false;
  }

  void _switchDamageType(String damageType) {
    if (_damageType == damageType) return;
    setState(() {
      _damageType = damageType;
      if (damageType == 'major') {
        _selectedCategoryId = 1;
      } else {
        _roadLengthController.clear();
        _customRoadConditionController.clear();
        _routePoints = [];
        _endLatitude = null;
        _endLongitude = null;
        _isPickingEndPoint = false;
      }
    });
  }

  bool _isWithinKolakaUtara(double lat, double lon) {
    return isPointInKolakaUtaraPolygon(lat, lon);
  }

  void _showOutOfBoundaryDialog(double lat, double lon) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => Dialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        insetPadding: const EdgeInsets.symmetric(horizontal: 24),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 26, 24, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 58,
                height: 58,
                decoration: const BoxDecoration(
                  color: AppColors.errorTint,
                  shape: BoxShape.circle,
                ),
                child: const Icon(LucideIcons.mapPinOff, color: AppColors.statusRejected, size: 26),
              ),
              const SizedBox(height: 16),
              Text(
                'Di Luar Wilayah Layanan',
                textAlign: TextAlign.center,
                style: GoogleFonts.outfit(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: AppColors.navy,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                'Lokasi Anda saat ini berada di luar 15 kecamatan layanan Kabupaten. Silakan pilih titik kerusakan langsung di dalam garis peta.',
                textAlign: TextAlign.center,
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 13,
                  height: 1.5,
                  color: AppColors.textSecondary,
                ),
              ),
              const SizedBox(height: 22),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    shape: const StadiumBorder(),
                  ),
                  onPressed: () {
                    Navigator.of(ctx).pop();
                    setState(() {
                      _latitude = -3.50601;
                      _longitude = 120.88780;
                    });
                    try {
                      _mapController.move(const LatLng(-3.50601, 120.88780), 15);
                    } catch (_) {}
                    _reverseGeocode(-3.50601, 120.88780);
                  },
                  child: Text(
                    'Arahkan ke Pusat Wilayah',
                    style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13.5),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showGpsGuidanceDialog() {
    showDialog(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: AppColors.surface,
        surfaceTintColor: Colors.transparent,
        insetPadding: const EdgeInsets.symmetric(horizontal: 24),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 26, 24, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 58,
                height: 58,
                decoration: const BoxDecoration(
                  color: AppColors.primaryContainer,
                  shape: BoxShape.circle,
                ),
                child: const Icon(LucideIcons.locateFixed, color: AppColors.primary, size: 26),
              ),
              const SizedBox(height: 16),
              Text(
                'Lokasi Belum Terdeteksi',
                textAlign: TextAlign.center,
                style: GoogleFonts.outfit(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: AppColors.navy,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                'Aktifkan GPS dan izinkan akses lokasi, atau Anda bisa langsung mengetuk lokasi kerusakan pada peta.',
                textAlign: TextAlign.center,
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 13,
                  color: AppColors.textSecondary,
                  height: 1.5,
                ),
              ),
              const SizedBox(height: 22),
              Row(
                children: [
                  Expanded(
                    child: SizedBox(
                      height: 46,
                      child: TextButton(
                        onPressed: () {
                          Navigator.of(ctx).pop();
                          setState(() {
                            _latitude = -3.50601;
                            _longitude = 120.88780;
                          });
                          try {
                            _mapController.move(const LatLng(-3.50601, 120.88780), 15);
                          } catch (_) {}
                          _reverseGeocode(-3.50601, 120.88780);
                        },
                        style: TextButton.styleFrom(
                          backgroundColor: AppColors.controlFill,
                          foregroundColor: AppColors.textPrimary,
                          shape: const StadiumBorder(),
                        ),
                        child: Text(
                          'Pilih di Peta',
                          style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: SizedBox(
                      height: 46,
                      child: ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: const StadiumBorder(),
                        ),
                        onPressed: () {
                          Navigator.of(ctx).pop();
                          Geolocator.openLocationSettings();
                        },
                        child: Text(
                          'Buka GPS',
                          style: GoogleFonts.plusJakartaSans(fontWeight: FontWeight.w700, fontSize: 13),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _reverseGeocode(double lat, double lon) async {
    if (!mounted) return;
    setState(() => _isGeocodingAddress = true);
    try {
      final res = await _apiClient.dio.get('/reverse-geocode', queryParameters: {'lat': lat, 'lon': lon});

      if (res.statusCode == 200 && res.data != null && mounted) {
        final data = res.data['data'] as Map<String, dynamic>?;
        if (data != null) {
          final formatted = data['formatted_address'] as String? ?? '';
          final road = data['road'] as String? ?? '';
          final village = data['village'] as String? ?? '';
          final district = data['district'] as String? ?? '';
          final regency = data['regency'] as String? ?? '';
          final regionId = data['region_id'] as int?;

          setState(() {
            _regionId = regionId;
            _administrativeArea = {
              'road': road,
              'village': village,
              'district': district,
              'regency': regency,
            };
            if (formatted.isNotEmpty && !formatted.startsWith('Area Infrastruktur')) {
              _addressController.text = formatted;
            }
          });
          return;
        }
      }
    } catch (e) {
      debugPrint('Reverse geocode error: $e');
    } finally {
      if (mounted) setState(() => _isGeocodingAddress = false);
    }

    if (_addressController.text.isEmpty || _addressController.text.startsWith('Titik Koordinat')) {
      if (mounted) {
        setState(() {
          _addressController.text = 'Jalan Kabupaten (${lat.toStringAsFixed(4)}, ${lon.toStringAsFixed(4)})';
        });
      }
    }
  }

  Future<void> _fetchLocation() async {
    setState(() => _isLoadingLocation = true);
    try {
      final pos = await _locationService.getCurrentLocation();
      if (mounted) {
        if (pos != null) {
          if (!_isWithinKolakaUtara(pos.latitude, pos.longitude)) {
            _showOutOfBoundaryDialog(pos.latitude, pos.longitude);
            return;
          }
          setState(() {
            _latitude = pos.latitude;
            _longitude = pos.longitude;
          });
          try {
            _mapController.move(LatLng(_latitude, _longitude), 16);
          } catch (_) {}
          await _reverseGeocode(_latitude, _longitude);
          _checkNearbyDuplicates();
          if (mounted) {
            showV2Toast(
              context,
              message: 'Lokasi diperbarui sesuai posisi Anda',
              type: V2ToastType.success,
              duration: const Duration(seconds: 2),
            );
          }
        } else {
          _showGpsGuidanceDialog();
        }
      }
    } catch (e) {
      debugPrint('Error fetch location: $e');
      if (mounted) _showGpsGuidanceDialog();
    } finally {
      if (mounted) setState(() => _isLoadingLocation = false);
    }
  }

  Future<void> _checkNearbyDuplicates() async {
    try {
      final res = await _apiClient.dio.get(
        '/complaints/nearby-duplicates',
        queryParameters: {
          'lat': _latitude,
          'lng': _longitude,
          'category_id': _selectedCategoryId,
          'radius': 100,
        },
      );
      if (res.statusCode == 200 && res.data['data'] is List && mounted) {
        setState(() {
          _nearbyDuplicates = List<Map<String, dynamic>>.from(
            (res.data['data'] as List).map((e) => Map<String, dynamic>.from(e as Map)),
          );
        });
      }
    } catch (_) {}
  }

  Future<void> _takePhoto() async {
    if (_selectedPhotos.length >= _maxPhotos) {
      showV2Toast(
        context,
        message: 'Maksimal $_maxPhotos foto untuk tipe laporan ini.',
        type: V2ToastType.warning,
      );
      return;
    }
    final photo = await _mediaService.takePhoto();
    if (photo != null) {
      final bytes = await photo.readAsBytes();
      final name = photo.name.isNotEmpty ? photo.name : 'damage_${_selectedPhotos.length}.jpg';
      if (!mounted) return;
      setState(() {
        _selectedPhotos.add(_PickedPhoto(bytes: bytes, name: name));
      });
      if (_useAi) {
        _processPhotosAI(_selectedPhotos);
      }
    }
  }

  void _removePhoto(int index) {
    setState(() {
      _selectedPhotos.removeAt(index);
    });

    if (_useAi) {
      if (_selectedPhotos.isEmpty) {
        setState(() {
          _aiDiagnostic = null;
          _titleController.clear();
          _descriptionController.clear();
        });
      } else {
        _processPhotosAI(_selectedPhotos);
      }
    }
  }

  Future<void> _processPhotosAI(List<_PickedPhoto> photos) async {
    if (photos.isEmpty) {
      setState(() {
        _aiDiagnostic = null;
        _titleController.clear();
        _descriptionController.clear();
      });
      return;
    }

    setState(() {
      _isAnalyzingAI = true;
      _aiDiagnostic = null;
    });

    try {
      final formData = FormData();
      for (var i = 0; i < photos.length; i++) {
        formData.files.add(MapEntry(
          'photos[]',
          MultipartFile.fromBytes(photos[i].bytes, filename: 'damage_$i.jpg'),
        ));
      }

      final response = await _apiClient.dio.post('/ai/classify-image', data: formData);
      if (response.statusCode == 200 && response.data is Map && response.data['data'] is Map && mounted) {
        final data = Map<String, dynamic>.from(response.data['data'] as Map);
        final isValid = data['is_valid_infrastructure'] == true;
        final isDamaged = data['is_damaged'] == true;
        final categoryId = (data['category_id'] as num?)?.toInt() ?? 1;
        final categoryLabel = data['category_label']?.toString() ?? 'Jalan & Jembatan';
        final aiDamageType = data['damage_type']?.toString().toLowerCase() ?? 'minor';
        final isCorridorView = data['is_corridor_view'] == true;
        final llmDesc = data['llm_description']?.toString() ?? '';
        final suggestedTitle = data['suggested_title']?.toString() ?? '';
        final suggestedCondition = data['suggested_road_condition']?.toString() ?? '';

        setState(() {
          _aiDiagnostic = data;

          if (isValid && isDamaged) {
            if (aiDamageType == 'major' && isCorridorView && categoryId == 1) {
              _damageType = 'major';
            } else {
              _damageType = 'minor';
            }
          }

          if (_damageType == 'major') {
            _selectedCategoryId = 1;
            if (suggestedCondition.isNotEmpty && _conditionOptions.contains(suggestedCondition)) {
              _selectedRoadCondition = suggestedCondition;
            }
          } else {
            _selectedCategoryId = (categoryId == 3 || categoryId == 2) ? 3 : 1;
          }

          if (!isValid) {
            showV2Toast(
              context,
              message: data['damage_detail'] as String? ??
                  'Foto belum menampilkan jalan atau fasilitas umum. Silakan potret ulang langsung ke objek kerusakan.',
              type: V2ToastType.error,
              duration: const Duration(seconds: 4),
            );
          } else if (!isDamaged) {
            _titleController.text = suggestedTitle.isNotEmpty ? suggestedTitle : 'Kondisi Jalan Tampak Normal';
            _descriptionController.text = llmDesc;
          } else {
            _titleController.text = suggestedTitle.isNotEmpty ? suggestedTitle : 'Laporan $categoryLabel';
            _descriptionController.text = llmDesc;
            if (_damageType == 'major') {
              showV2Toast(
                context,
                message: 'Foto terdeteksi sebagai kerusakan Ruas. Tandai Titik Awal & Akhir (≥ 500m) di peta.',
                type: V2ToastType.info,
                duration: const Duration(seconds: 4),
              );
            }
          }
        });
      }
    } catch (e) {
      debugPrint('AI process error: $e');
      if (mounted) {
        setState(() {
          _aiDiagnostic = {
            'is_valid_infrastructure': false,
            'is_damaged': false,
            'category_label': 'Foto Belum Terverifikasi',
            'confidence': 0.0,
            'severity_level': 0,
            'severity_text': 'ANALISIS TIDAK TERSEDIA',
            'damage_type': 'Pemeriksaan Gagal',
            'damage_detail': 'Pemeriksaan foto otomatis belum tersambung. Pastikan koneksi internet lancar lalu coba ambil ulang foto.',
            'llm_description': '',
          };
          if (_damageType == 'major') {
            _selectedCategoryId = 1;
          }
        });
      }
    } finally {
      if (mounted) setState(() => _isAnalyzingAI = false);
    }
  }

  Future<void> _submitComplaint() async {
    if (!_formKey.currentState!.validate()) return;

    if (!_isWithinKolakaUtara(_latitude, _longitude)) {
      _showOutOfBoundaryDialog(_latitude, _longitude);
      return;
    }

    if (_useAi && _aiDiagnostic?['is_valid_infrastructure'] == false) {
      showV2Toast(
        context,
        message: 'Mohon ambil foto langsung pada jalan atau fasilitas yang rusak terlebih dahulu.',
        type: V2ToastType.error,
      );
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      final currentUser = await _authService.getCurrentUser();

      final formData = FormData();
      formData.fields.add(MapEntry('title', _titleController.text.trim()));
      formData.fields.add(MapEntry('description', _descriptionController.text.trim()));
      final effectiveCategoryId = _damageType == 'major' ? 1 : _selectedCategoryId;
      formData.fields.add(MapEntry('category_id', effectiveCategoryId.toString()));
      formData.fields.add(MapEntry(
        'address',
        _addressController.text.trim().isNotEmpty
            ? _addressController.text.trim()
            : 'Koordinat ($_latitude, $_longitude)',
      ));
      formData.fields.add(MapEntry('latitude', _latitude.toString()));
      formData.fields.add(MapEntry('longitude', _longitude.toString()));
      formData.fields.add(const MapEntry('is_anonymous', '0'));
      if (_regionId != null) {
        formData.fields.add(MapEntry('region_id', _regionId.toString()));
      }
      if (currentUser != null) {
        formData.fields.add(MapEntry('user_id', currentUser.id.toString()));
      }

      if (_damageType == 'major') {
        if (_selectedPhotos.length < _minPhotos) {
          if (mounted) {
            showV2Toast(
              context,
              message: 'Lampirkan minimal $_minPhotos foto bukti kerusakan ruas jalan.',
              type: V2ToastType.error,
            );
            setState(() => _isSubmitting = false);
          }
          return;
        }

        if (_roadLengthController.text.trim().isEmpty) {
          if (mounted) {
            showV2Toast(
              context,
              message: 'Tandai Titik Awal dan Titik Akhir pada peta untuk menghitung panjang ruas.',
              type: V2ToastType.error,
            );
            setState(() => _isSubmitting = false);
          }
          return;
        }

        if (_isRoadLengthUnder500()) {
          if (mounted) {
            showV2Toast(
              context,
              message: 'Panjang jalan di bawah 500 meter. Silakan pilih tipe Titik.',
              type: V2ToastType.warning,
            );
            setState(() => _isSubmitting = false);
          }
          return;
        }

        formData.fields.add(const MapEntry('damage_type', 'major'));
        formData.fields.add(MapEntry('road_length', _roadLengthController.text.trim()));
        final condition = _selectedRoadCondition == 'Lainnya' && _customRoadConditionController.text.trim().isNotEmpty
            ? _customRoadConditionController.text.trim()
            : _selectedRoadCondition;
        formData.fields.add(MapEntry('road_condition', condition));
        final endLat = _endLatitude ?? _latitude;
        final endLng = _endLongitude ?? _longitude;
        formData.fields.add(MapEntry('end_latitude', endLat.toString()));
        formData.fields.add(MapEntry('end_longitude', endLng.toString()));

        final List<List<double>> routeJson = _routePoints.isNotEmpty
            ? _routePoints.map((p) => [p.latitude, p.longitude]).toList()
            : [
                [_latitude, _longitude],
                [endLat, endLng],
              ];
        formData.fields.add(MapEntry('route_coordinates', jsonEncode(routeJson)));
      } else {
        if (_selectedPhotos.isEmpty) {
          if (mounted) {
            showV2Toast(
              context,
              message: 'Ambil minimal 1 foto bukti kerusakan terlebih dahulu.',
              type: V2ToastType.error,
            );
            setState(() => _isSubmitting = false);
          }
          return;
        }
        formData.fields.add(const MapEntry('damage_type', 'minor'));
      }

      for (var i = 0; i < _selectedPhotos.length; i++) {
        formData.files.add(MapEntry(
          'photos[]',
          MultipartFile.fromBytes(_selectedPhotos[i].bytes, filename: 'evidence_$i.jpg'),
        ));
      }

      final response = await _apiClient.dio.post('/complaints', data: formData);

      if (!mounted) return;

      if (response.statusCode == 201 || response.statusCode == 200) {
        showV2Toast(
          context,
          message: 'Terima kasih! Laporan Anda berhasil dikirim.',
          type: V2ToastType.success,
          duration: const Duration(seconds: 3),
        );
        Navigator.pop(context, true);
      }
    } on DioException catch (e) {
      final msg = e.response?.data?['message'] ?? 'Gagal mengirim laporan. Periksa koneksi internet Anda.';
      if (mounted) {
        showV2Toast(context, message: msg, type: V2ToastType.error);
      }
    } catch (e) {
      if (mounted) {
        showV2Toast(context, message: 'Terjadi kesalahan saat mengirim laporan.', type: V2ToastType.error);
      }
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  InputDecoration _humanFieldDecoration({
    required String hint,
    IconData? prefixIcon,
  }) {
    return InputDecoration(
      hintText: hint,
      hintStyle: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textSecondary),
      prefixIcon: prefixIcon != null ? Icon(prefixIcon, size: 17, color: AppColors.primary) : null,
      filled: true,
      fillColor: AppColors.controlFill,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: BorderSide.none,
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: BorderSide.none,
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: AppColors.primary, width: 1.5),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: AppColors.statusRejected, width: 1.2),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: AppColors.statusRejected, width: 1.5),
      ),
    );
  }

  Widget _buildStepHeader({
    required int step,
    required String title,
    required bool isDone,
    Widget? trailing,
  }) {
    return Row(
      children: [
        Container(
          width: 28,
          height: 28,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: isDone ? AppColors.statusCompleted : AppColors.primary,
            shape: BoxShape.circle,
          ),
          child: isDone
              ? const Icon(LucideIcons.check, size: 15, color: Colors.white)
              : Text(
                  '$step',
                  style: GoogleFonts.outfit(
                    color: Colors.white,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            title,
            style: GoogleFonts.outfit(
              fontSize: 15.5,
              fontWeight: FontWeight.w700,
              color: AppColors.navy,
            ),
          ),
        ),
        if (trailing != null) trailing,
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            V2FloatingHeader(
              title: 'Buat Laporan Baru',
              onBack: () => Navigator.of(context).pop(),
            ),

            // Strip Progres 4 Langkah Ramah (Langsung Kelihatan Progresnya)
            Container(
              color: AppColors.surface,
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 12),
              child: Row(
                children: [
                  _buildProgressPill('1. Foto', _step1Done),
                  const SizedBox(width: 6),
                  _buildProgressPill('2. Jenis', _step2Done),
                  const SizedBox(width: 6),
                  _buildProgressPill('3. Cerita', _step3Done),
                  const SizedBox(width: 6),
                  _buildProgressPill('4. Lokasi', _step4Done),
                ],
              ),
            ),

            Expanded(
              child: Form(
                key: _formKey,
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(16, 16, 16, 36),
                  children: [
                    // LANGKAH 1: Foto Kerusakan (Paling Utama & Ramah)
                    SiAppikEntrance(
                      onceKey: 'create_step_1',
                      delayMs: 15,
                      child: _buildStep1PhotoCard(),
                    ),
                    const SizedBox(height: 14),

                    // Hasil Pemeriksaan AI (jika ada)
                    if (_isAnalyzingAI)
                      Container(
                        margin: const EdgeInsets.only(bottom: 14),
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: AppColors.primaryContainer,
                          borderRadius: BorderRadius.circular(18),
                        ),
                        child: Row(
                          children: [
                            const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2.2, color: AppColors.primary),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Text(
                                'Sedang memeriksa foto dan menyiapkan draf judul laporan...',
                                style: GoogleFonts.plusJakartaSans(
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.navy,
                                  height: 1.4,
                                ),
                              ),
                            ),
                          ],
                        ),
                      )
                    else if (_aiDiagnostic != null) ...[
                      _buildAiDiagnosticCard(),
                      const SizedBox(height: 14),
                    ],

                    if (_nearbyDuplicates.isNotEmpty) ...[
                      _buildNearbyDuplicateBanner(),
                      const SizedBox(height: 14),
                    ],

                    // LANGKAH 2: Jenis & Kategori Kerusakan
                    SiAppikEntrance(
                      onceKey: 'create_step_2',
                      delayMs: 45,
                      child: _buildStep2TypeAndCategoryCard(),
                    ),
                    const SizedBox(height: 14),

                    // LANGKAH 3: Ceritakan Kerusakan
                    SiAppikEntrance(
                      onceKey: 'create_step_3',
                      delayMs: 70,
                      child: _buildStep3StoryCard(),
                    ),
                    const SizedBox(height: 14),

                    // LANGKAH 4: Tandai Lokasi di Peta
                    SiAppikEntrance(
                      onceKey: 'create_step_4',
                      delayMs: 95,
                      child: _buildStep4LocationCard(),
                    ),
                    const SizedBox(height: 22),

                    // Tombol Kirim Laporan
                    SizedBox(
                      height: 54,
                      child: ElevatedButton.icon(
                        onPressed: _isSubmitting ? null : _submitComplaint,
                        icon: _isSubmitting
                            ? const SizedBox(
                                width: 19,
                                height: 19,
                                child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                              )
                            : const Icon(LucideIcons.send, size: 17),
                        label: Text(
                          _isSubmitting ? 'Mengirim Laporan...' : 'Kirim Laporan Sekarang',
                          style: GoogleFonts.plusJakartaSans(fontSize: 14.5, fontWeight: FontWeight.w700),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          shape: const StadiumBorder(),
                        ),
                      ),
                    ),
                    const SizedBox(height: 10),
                    Text(
                      'Laporan Anda akan diteruskan ke Dinas PUPR dan bisa dipantau langsung dari menu Aduan Saya.',
                      textAlign: TextAlign.center,
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 11.5,
                        color: AppColors.textSecondary,
                        height: 1.45,
                      ),
                    ),
                    const SizedBox(height: 20),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildProgressPill(String label, bool done) {
    return Expanded(
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
        decoration: BoxDecoration(
          color: done ? AppColors.successTint : AppColors.controlFill,
          borderRadius: BorderRadius.circular(999),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            if (done) ...[
              const Icon(LucideIcons.check, size: 11.5, color: AppColors.statusCompleted),
              const SizedBox(width: 3),
            ],
            Flexible(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.plusJakartaSans(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: done ? AppColors.statusCompleted : AppColors.textBody,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ─── LANGKAH 1: Foto Kerusakan ─────────────────────────────────────────────

  Widget _buildStep1PhotoCard() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(20),
        boxShadow: AppColors.cardShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildStepHeader(
            step: 1,
            title: 'Ambil Foto Kerusakan',
            isDone: _step1Done,
            trailing: _selectedPhotos.isNotEmpty
                ? Container(
                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
                    decoration: BoxDecoration(
                      color: AppColors.primaryContainer,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      '${_selectedPhotos.length}/$_maxPhotos Foto',
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: AppColors.primary,
                      ),
                    ),
                  )
                : null,
          ),
          const SizedBox(height: 12),

          if (_selectedPhotos.isEmpty)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 20),
              decoration: BoxDecoration(
                color: AppColors.background,
                borderRadius: BorderRadius.circular(16),
              ),
              child: Column(
                children: [
                  Container(
                    width: 56,
                    height: 56,
                    decoration: const BoxDecoration(
                      color: AppColors.primaryContainer,
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(LucideIcons.camera, size: 25, color: AppColors.primary),
                  ),
                  const SizedBox(height: 11),
                  Text(
                    'Potret langsung di lokasi',
                    style: GoogleFonts.outfit(
                      fontWeight: FontWeight.w700,
                      fontSize: 15,
                      color: AppColors.navy,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Arahkan kamera ke jalan, jembatan, atau fasilitas yang rusak dengan pencahayaan terang.',
                    textAlign: TextAlign.center,
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                      height: 1.45,
                    ),
                  ),
                  const SizedBox(height: 15),
                  SizedBox(
                    width: double.infinity,
                    height: 46,
                    child: ElevatedButton.icon(
                      onPressed: _takePhoto,
                      icon: const Icon(LucideIcons.camera, size: 17),
                      label: Text(
                        'Buka Kamera & Ambil Foto',
                        style: GoogleFonts.plusJakartaSans(fontSize: 13.5, fontWeight: FontWeight.w700),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.primary,
                        foregroundColor: Colors.white,
                        elevation: 0,
                        shape: const StadiumBorder(),
                      ),
                    ),
                  ),
                ],
              ),
            )
          else
            SizedBox(
              height: 134,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: _selectedPhotos.length + (_selectedPhotos.length < _maxPhotos ? 1 : 0),
                separatorBuilder: (_, __) => const SizedBox(width: 10),
                itemBuilder: (context, index) {
                  if (index == _selectedPhotos.length) {
                    return InkWell(
                      onTap: _takePhoto,
                      borderRadius: BorderRadius.circular(16),
                      child: Container(
                        width: 116,
                        decoration: BoxDecoration(
                          color: AppColors.controlFill,
                          borderRadius: BorderRadius.circular(16),
                        ),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Container(
                              width: 38,
                              height: 38,
                              decoration: const BoxDecoration(
                                color: AppColors.surface,
                                shape: BoxShape.circle,
                              ),
                              child: const Icon(LucideIcons.plus, color: AppColors.primary, size: 19),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              'Tambah Foto',
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 12,
                                color: AppColors.primary,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  }

                  final photo = _selectedPhotos[index];
                  final isPrimary = index == 0;

                  return Stack(
                    children: [
                      Container(
                        width: 128,
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(16),
                          image: DecorationImage(
                            image: MemoryImage(photo.bytes),
                            fit: BoxFit.cover,
                          ),
                        ),
                      ),
                      Positioned(
                        top: 7,
                        left: 7,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: isPrimary ? AppColors.primary : AppColors.navy.withValues(alpha: 0.85),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            isPrimary ? 'Utama' : 'Foto ${index + 1}',
                            style: GoogleFonts.plusJakartaSans(
                              color: Colors.white,
                              fontSize: 9.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ),
                      Positioned(
                        top: 7,
                        right: 7,
                        child: GestureDetector(
                          onTap: () => _removePhoto(index),
                          child: Container(
                            width: 26,
                            height: 26,
                            decoration: BoxDecoration(
                              color: AppColors.navy.withValues(alpha: 0.82),
                              shape: BoxShape.circle,
                            ),
                            child: const Icon(LucideIcons.x, color: Colors.white, size: 13),
                          ),
                        ),
                      ),
                    ],
                  );
                },
              ),
            ),
        ],
      ),
    );
  }

  // ─── LANGKAH 2: Jenis & Kategori ───────────────────────────────────────────

  Widget _buildStep2TypeAndCategoryCard() {
    final roadConditionOptions = _conditionOptions
        .map((c) => SiAppikDropdownOption<String>(value: c, label: c))
        .toList();

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(20),
        boxShadow: AppColors.cardShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildStepHeader(
            step: 2,
            title: 'Jenis & Kategori',
            isDone: _step2Done,
          ),
          const SizedBox(height: 14),

          Text(
            'Bentuk Kerusakan',
            style: GoogleFonts.plusJakartaSans(
              fontSize: 12.5,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 8),

          Row(
            children: [
              Expanded(
                child: _buildSelectableCard(
                  icon: LucideIcons.mapPin,
                  title: 'Titik',
                  subtitle: '1 lokasi (< 500m)',
                  selected: _damageType == 'minor',
                  onTap: () => _switchDamageType('minor'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildSelectableCard(
                  icon: LucideIcons.route,
                  title: 'Ruas Jalan',
                  subtitle: 'Memanjang ≥ 500m',
                  selected: _damageType == 'major',
                  onTap: () => _switchDamageType('major'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),

          Text(
            'Kategori Infrastruktur',
            style: GoogleFonts.plusJakartaSans(
              fontSize: 12.5,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 8),

          if (_damageType == 'major')
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              decoration: BoxDecoration(
                color: AppColors.controlFill,
                borderRadius: BorderRadius.circular(14),
              ),
              child: Row(
                children: [
                  const Icon(LucideIcons.route, size: 17, color: AppColors.primary),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'Jalan & Jembatan (khusus kerusakan ruas jalan)',
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                        color: AppColors.textPrimary,
                      ),
                    ),
                  ),
                ],
              ),
            )
          else
            Row(
              children: _categories.asMap().entries.map((entry) {
                final idx = entry.key;
                final cat = entry.value;
                final id = cat['id'] as int;
                final selected = _selectedCategoryId == id;
                return Expanded(
                  child: Padding(
                    padding: EdgeInsets.only(right: idx == 0 ? 10 : 0),
                    child: _buildSelectableCard(
                      icon: cat['icon'] as IconData,
                      title: cat['name'] as String,
                      subtitle: cat['hint'] as String,
                      selected: selected,
                      onTap: () => setState(() => _selectedCategoryId = id),
                    ),
                  ),
                );
              }).toList(),
            ),

          // Detail tambahan otomatis jika Ruas Jalan dipilih
          AnimatedSize(
            duration: const Duration(milliseconds: 220),
            curve: Curves.easeOutCubic,
            child: _damageType == 'major'
                ? Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const SizedBox(height: 16),
                      Container(height: 1, color: const Color(0xFFDEE7F3)),
                      const SizedBox(height: 14),
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              'Perkiraan Panjang Ruas',
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                                color: AppColors.textPrimary,
                              ),
                            ),
                          ),
                          if (_isRouting)
                            Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const SizedBox(
                                  width: 12,
                                  height: 12,
                                  child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.primary),
                                ),
                                const SizedBox(width: 6),
                                Text(
                                  'Menghitung...',
                                  style: GoogleFonts.plusJakartaSans(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.primary,
                                  ),
                                ),
                              ],
                            ),
                        ],
                      ),
                      const SizedBox(height: 6),
                      TextFormField(
                        controller: _roadLengthController,
                        readOnly: true,
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.textPrimary,
                        ),
                        decoration: _humanFieldDecoration(
                          hint: 'Otomatis terisi setelah pilih Titik Awal & Akhir di peta',
                          prefixIcon: LucideIcons.ruler,
                        ),
                      ),
                      if (_isRoadLengthUnder500()) ...[
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          decoration: BoxDecoration(
                            color: AppColors.warningTint,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Row(
                            children: [
                              const Icon(LucideIcons.alertTriangle, size: 15, color: AppColors.statusInProgress),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  'Jarak kurang dari 500 meter. Gunakan tipe "Titik" agar lebih tepat.',
                                  style: GoogleFonts.plusJakartaSans(
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w600,
                                    color: AppColors.textBody,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                      const SizedBox(height: 12),
                      Text(
                        'Kondisi Permukaan Jalan',
                        style: GoogleFonts.plusJakartaSans(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 6),
                      SiAppikDropdown<String>(
                        value: _selectedRoadCondition,
                        buttonLabel: _selectedRoadCondition,
                        isActive: false,
                        surfaceColor: AppColors.controlFill,
                        options: roadConditionOptions,
                        onSelected: (val) => setState(() => _selectedRoadCondition = val),
                      ),
                      if (_selectedRoadCondition == 'Lainnya') ...[
                        const SizedBox(height: 10),
                        TextFormField(
                          controller: _customRoadConditionController,
                          style: GoogleFonts.plusJakartaSans(fontSize: 13, color: AppColors.textPrimary),
                          decoration: _humanFieldDecoration(hint: 'Tuliskan kondisi permukaan jalan...'),
                        ),
                      ],
                    ],
                  )
                : const SizedBox.shrink(),
          ),
        ],
      ),
    );
  }

  Widget _buildSelectableCard({
    required IconData icon,
    required String title,
    required String subtitle,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 170),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: selected ? AppColors.primary : AppColors.controlFill,
          borderRadius: BorderRadius.circular(16),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 32,
              height: 32,
              decoration: BoxDecoration(
                color: selected ? Colors.white.withValues(alpha: 0.2) : AppColors.surface,
                shape: BoxShape.circle,
              ),
              child: Icon(
                icon,
                size: 16,
                color: selected ? Colors.white : AppColors.primary,
              ),
            ),
            const SizedBox(height: 9),
            Text(
              title,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.outfit(
                fontSize: 13.5,
                fontWeight: FontWeight.w700,
                color: selected ? Colors.white : AppColors.navy,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              subtitle,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.plusJakartaSans(
                fontSize: 11,
                color: selected ? Colors.white.withValues(alpha: 0.85) : AppColors.textSecondary,
                height: 1.3,
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ─── LANGKAH 3: Ceritakan Kerusakan ────────────────────────────────────────

  Widget _buildStep3StoryCard() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(20),
        boxShadow: AppColors.cardShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildStepHeader(
            step: 3,
            title: 'Ceritakan Kerusakan',
            isDone: _step3Done,
          ),
          const SizedBox(height: 14),

          Text(
            'Judul Singkat',
            style: GoogleFonts.plusJakartaSans(
              fontSize: 12.5,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 6),
          TextFormField(
            controller: _titleController,
            style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
            decoration: _humanFieldDecoration(
              hint: 'Contoh: Jalan berlubang di depan pasar',
            ),
            validator: (v) => v == null || v.trim().isEmpty ? 'Tuliskan judul singkat laporan Anda' : null,
          ),
          const SizedBox(height: 14),

          Text(
            'Keterangan Kondisi',
            style: GoogleFonts.plusJakartaSans(
              fontSize: 12.5,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 6),
          TextFormField(
            controller: _descriptionController,
            maxLines: 4,
            style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary, height: 1.45),
            decoration: _humanFieldDecoration(
              hint: 'Ceritakan kondisinya atau dampaknya bagi warga sekitar...',
            ),
            validator: (v) => v == null || v.trim().isEmpty ? 'Ceritakan kondisi kerusakan secara singkat' : null,
          ),
        ],
      ),
    );
  }

  // ─── LANGKAH 4: Tandai Lokasi di Peta ──────────────────────────────────────

  Widget _buildStep4LocationCard() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(20),
        boxShadow: AppColors.cardShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildStepHeader(
            step: 4,
            title: 'Lokasi Kerusakan',
            isDone: _step4Done,
            trailing: InkWell(
              onTap: _isLoadingLocation ? null : _fetchLocation,
              borderRadius: BorderRadius.circular(999),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 6.5),
                decoration: BoxDecoration(
                  color: AppColors.controlFill,
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    _isLoadingLocation
                        ? const SizedBox(
                            width: 12,
                            height: 12,
                            child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.primary),
                          )
                        : const Icon(LucideIcons.locateFixed, size: 13, color: AppColors.primary),
                    const SizedBox(width: 5),
                    Text(
                      'Lokasi Saya',
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                        color: AppColors.primary,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          const SizedBox(height: 6),
          Text(
            _damageType == 'major'
                ? 'Ketuk peta untuk menandai Titik Awal, lalu geser ke Titik Akhir ruas jalan rusak.'
                : 'Ketuk langsung pada peta di titik kerusakan, atau gunakan tombol Lokasi Saya.',
            style: GoogleFonts.plusJakartaSans(
              fontSize: 12,
              color: AppColors.textSecondary,
              height: 1.4,
            ),
          ),

          if (_damageType == 'major') ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: AppColors.controlFill,
                borderRadius: BorderRadius.circular(999),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: InkWell(
                      onTap: () => setState(() => _isPickingEndPoint = false),
                      borderRadius: BorderRadius.circular(999),
                      child: AnimatedContainer(
                        duration: const Duration(milliseconds: 160),
                        padding: const EdgeInsets.symmetric(vertical: 8),
                        decoration: BoxDecoration(
                          color: !_isPickingEndPoint ? AppColors.surface : Colors.transparent,
                          borderRadius: BorderRadius.circular(999),
                          boxShadow: !_isPickingEndPoint ? AppColors.subtleShadow : null,
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(LucideIcons.mapPin, size: 13, color: AppColors.statusCompleted),
                            const SizedBox(width: 5),
                            Text(
                              'Titik Awal',
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: AppColors.textPrimary,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 4),
                  Expanded(
                    child: InkWell(
                      onTap: () => setState(() => _isPickingEndPoint = true),
                      borderRadius: BorderRadius.circular(999),
                      child: AnimatedContainer(
                        duration: const Duration(milliseconds: 160),
                        padding: const EdgeInsets.symmetric(vertical: 8),
                        decoration: BoxDecoration(
                          color: _isPickingEndPoint ? AppColors.surface : Colors.transparent,
                          borderRadius: BorderRadius.circular(999),
                          boxShadow: _isPickingEndPoint ? AppColors.subtleShadow : null,
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(LucideIcons.flag, size: 13, color: AppColors.statusRejected),
                            const SizedBox(width: 5),
                            Text(
                              'Titik Akhir',
                              style: GoogleFonts.plusJakartaSans(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: AppColors.textPrimary,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 10),

          Container(
            height: 236,
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(16),
            ),
            clipBehavior: Clip.antiAlias,
            child: Stack(
              children: [
                FlutterMap(
                  mapController: _mapController,
                  options: MapOptions(
                    initialCenter: LatLng(_latitude, _longitude),
                    initialZoom: 15,
                    onTap: (tapPosition, point) {
                      if (!_isWithinKolakaUtara(point.latitude, point.longitude)) {
                        _showOutOfBoundaryDialog(point.latitude, point.longitude);
                        return;
                      }
                      if (_damageType == 'major' && _isPickingEndPoint) {
                        setState(() {
                          _endLatitude = point.latitude;
                          _endLongitude = point.longitude;
                        });
                        _updateRoadRoute();
                      } else {
                        setState(() {
                          _latitude = point.latitude;
                          _longitude = point.longitude;
                        });
                        _reverseGeocode(_latitude, _longitude);
                        _checkNearbyDuplicates();
                        if (_damageType == 'major' && _endLatitude != null) {
                          _updateRoadRoute();
                        }
                      }
                    },
                  ),
                  children: [
                    const AppMapTileLayer(),
                    PolygonLayer(
                      polygons: [
                        Polygon(
                          points: kolakaUtaraBoundary,
                          borderColor: AppColors.primary,
                          borderStrokeWidth: 2,
                          color: AppColors.primaryLight.withValues(alpha: 0.08),
                        ),
                      ],
                    ),
                    if (_damageType == 'major' && _endLatitude != null)
                      PolylineLayer(
                        polylines: [
                          Polyline(
                            points: _routePoints.isNotEmpty
                                ? _routePoints
                                : [
                                    LatLng(_latitude, _longitude),
                                    LatLng(_endLatitude!, _endLongitude!),
                                  ],
                            borderColor: AppColors.navy,
                            borderStrokeWidth: 1.5,
                            color: AppColors.primary,
                            strokeWidth: 4.5,
                          ),
                        ],
                      ),
                    CircleLayer(
                      circles: [
                        CircleMarker(
                          point: LatLng(_latitude, _longitude),
                          radius: 20,
                          useRadiusInMeter: true,
                          color: AppColors.primary.withValues(alpha: 0.14),
                          borderColor: AppColors.primary,
                          borderStrokeWidth: 2,
                        ),
                      ],
                    ),
                    MarkerLayer(
                      markers: [
                        Marker(
                          point: LatLng(_latitude, _longitude),
                          width: 44,
                          height: 46,
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              if (_damageType == 'major')
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                                  decoration: BoxDecoration(
                                    color: AppColors.statusCompleted,
                                    borderRadius: BorderRadius.circular(999),
                                  ),
                                  child: Text(
                                    'Awal',
                                    style: GoogleFonts.plusJakartaSans(
                                      color: Colors.white,
                                      fontSize: 8.5,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                              Container(
                                width: 28,
                                height: 28,
                                decoration: BoxDecoration(
                                  color: _damageType == 'major' ? AppColors.statusCompleted : AppColors.primary,
                                  shape: BoxShape.circle,
                                  border: Border.all(color: Colors.white, width: 2.5),
                                  boxShadow: AppColors.subtleShadow,
                                ),
                                child: const Icon(LucideIcons.mapPin, color: Colors.white, size: 13),
                              ),
                            ],
                          ),
                        ),
                        if (_damageType == 'major' && _endLatitude != null)
                          Marker(
                            point: LatLng(_endLatitude!, _endLongitude!),
                            width: 44,
                            height: 46,
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                                  decoration: BoxDecoration(
                                    color: AppColors.statusRejected,
                                    borderRadius: BorderRadius.circular(999),
                                  ),
                                  child: Text(
                                    'Akhir',
                                    style: GoogleFonts.plusJakartaSans(
                                      color: Colors.white,
                                      fontSize: 8.5,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                                Container(
                                  width: 28,
                                  height: 28,
                                  decoration: BoxDecoration(
                                    color: AppColors.statusRejected,
                                    shape: BoxShape.circle,
                                    border: Border.all(color: Colors.white, width: 2.5),
                                    boxShadow: AppColors.subtleShadow,
                                  ),
                                  child: const Icon(LucideIcons.flag, color: Colors.white, size: 12),
                                ),
                              ],
                            ),
                          ),
                      ],
                    ),
                  ],
                ),

                // Tombol Zoom +/- agar mudah bagi semua usia
                Positioned(
                  top: 8,
                  right: 8,
                  child: Container(
                    decoration: BoxDecoration(
                      color: AppColors.surface.withValues(alpha: 0.96),
                      borderRadius: BorderRadius.circular(14),
                      boxShadow: AppColors.subtleShadow,
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        InkWell(
                          onTap: () {
                            final cam = _mapController.camera;
                            _mapController.move(cam.center, (cam.zoom + 1).clamp(9.0, 18.0));
                          },
                          borderRadius: const BorderRadius.vertical(top: Radius.circular(14)),
                          child: const SizedBox(
                            width: 34,
                            height: 34,
                            child: Icon(LucideIcons.plus, size: 15, color: AppColors.navy),
                          ),
                        ),
                        Container(width: 22, height: 1, color: AppColors.divider),
                        InkWell(
                          onTap: () {
                            final cam = _mapController.camera;
                            _mapController.move(cam.center, (cam.zoom - 1).clamp(9.0, 18.0));
                          },
                          borderRadius: const BorderRadius.vertical(bottom: Radius.circular(14)),
                          child: const SizedBox(
                            width: 34,
                            height: 34,
                            child: Icon(LucideIcons.minus, size: 15, color: AppColors.navy),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),

                if (_damageType == 'major' && _roadLengthController.text.isNotEmpty)
                  Positioned(
                    top: 8,
                    left: 8,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                      decoration: BoxDecoration(
                        color: AppColors.surface.withValues(alpha: 0.96),
                        borderRadius: BorderRadius.circular(999),
                        boxShadow: AppColors.subtleShadow,
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(LucideIcons.route, size: 12, color: AppColors.primary),
                          const SizedBox(width: 5),
                          Text(
                            _roadLengthController.text,
                            style: GoogleFonts.plusJakartaSans(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: AppColors.textPrimary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ),

          if (_isGeocodingAddress)
            Container(
              margin: const EdgeInsets.only(top: 10),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
              decoration: BoxDecoration(
                color: AppColors.primaryContainer,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: [
                  const SizedBox(
                    width: 14,
                    height: 14,
                    child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.primary),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    'Mencari nama jalan dan kecamatan...',
                    style: GoogleFonts.plusJakartaSans(
                      fontSize: 11.5,
                      color: AppColors.primary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            )
          else if (_administrativeArea != null &&
              (_administrativeArea!['village']?.isNotEmpty == true ||
                  _administrativeArea!['district']?.isNotEmpty == true))
            Container(
              margin: const EdgeInsets.only(top: 10),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
              decoration: BoxDecoration(
                color: AppColors.background,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: [
                  const Icon(LucideIcons.mapPin, size: 14, color: AppColors.primary),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      '${_administrativeArea!['village']?.isNotEmpty == true ? "Desa ${_administrativeArea!['village']}" : ""}${_administrativeArea!['village']?.isNotEmpty == true && _administrativeArea!['district']?.isNotEmpty == true ? " · " : ""}${_administrativeArea!['district']?.isNotEmpty == true ? "Kec. ${_administrativeArea!['district']}" : ""}',
                      style: GoogleFonts.plusJakartaSans(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: AppColors.navy,
                      ),
                    ),
                  ),
                ],
              ),
            ),

          const SizedBox(height: 12),
          Text(
            'Alamat atau Patokan Terdekat',
            style: GoogleFonts.plusJakartaSans(
              fontSize: 12.5,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 6),
          TextFormField(
            controller: _addressController,
            style: GoogleFonts.plusJakartaSans(fontSize: 13.5, color: AppColors.textPrimary),
            decoration: _humanFieldDecoration(
              hint: 'Contoh: Depan Masjid Raya / Jl. Poros Kecamatan',
              prefixIcon: LucideIcons.mapPin,
            ),
            validator: (v) => v == null || v.trim().isEmpty ? 'Tuliskan alamat atau patokan lokasi' : null,
          ),
        ],
      ),
    );
  }

  // ─── Banner Duplikat & Hasil AI Ramah ──────────────────────────────────────

  Widget _buildNearbyDuplicateBanner() {
    final first = _nearbyDuplicates.first;
    final dist = first['distance_meters'] ?? 0;
    final title = first['title'] ?? 'Laporan Infrastruktur';
    final code = first['public_code'] ?? '';
    final id = first['id'];

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.warningTint,
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(LucideIcons.mapPin, size: 16, color: AppColors.statusInProgress),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  'Sudah ada laporan serupa (${dist}m dari sini)',
                  style: GoogleFonts.outfit(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.textPrimary,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            '#$code — $title. Anda bisa mendukung laporan ini agar makin cepat diprioritaskan.',
            style: GoogleFonts.plusJakartaSans(fontSize: 12, color: AppColors.textBody, height: 1.45),
          ),
          const SizedBox(height: 10),
          Align(
            alignment: Alignment.centerRight,
            child: ElevatedButton.icon(
              onPressed: id == null
                  ? null
                  : () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => ComplaintDetailScreen(complaintId: id as int),
                        ),
                      );
                    },
              icon: const Icon(LucideIcons.thumbsUp, size: 13),
              label: Text(
                'Lihat & Dukung',
                style: GoogleFonts.plusJakartaSans(fontSize: 11.5, fontWeight: FontWeight.w700),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.navy,
                foregroundColor: Colors.white,
                elevation: 0,
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                shape: const StadiumBorder(),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAiDiagnosticCard() {
    final d = _aiDiagnostic!;
    final isValid = d['is_valid_infrastructure'] as bool? ?? true;
    final isDamaged = d['is_damaged'] as bool? ?? true;

    if (!isValid) {
      return Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.errorTint,
          borderRadius: BorderRadius.circular(18),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: const BoxDecoration(color: AppColors.surface, shape: BoxShape.circle),
              child: const Icon(LucideIcons.alertCircle, color: AppColors.statusRejected, size: 18),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Foto Perlu Diambil Ulang',
                    style: GoogleFonts.outfit(fontWeight: FontWeight.w700, fontSize: 14.5, color: AppColors.statusRejected),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    d['damage_detail'] as String? ??
                        'Foto belum terlihat seperti jalan, jembatan, atau fasilitas umum. Silakan potret ulang langsung ke lokasi kerusakan.',
                    style: GoogleFonts.plusJakartaSans(fontSize: 12, color: AppColors.textBody, height: 1.45),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
    }

    if (!isDamaged) {
      return Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.successTint,
          borderRadius: BorderRadius.circular(18),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: const BoxDecoration(color: AppColors.surface, shape: BoxShape.circle),
              child: const Icon(LucideIcons.checkCircle2, color: AppColors.statusCompleted, size: 18),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Permukaan Tampak Normal',
                    style: GoogleFonts.outfit(fontWeight: FontWeight.w700, fontSize: 14.5, color: AppColors.statusCompleted),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    d['damage_detail'] as String? ??
                        'Belum terlihat kerusakan yang jelas di foto ini. Jika memang ada kerusakan, coba potret lebih dekat.',
                    style: GoogleFonts.plusJakartaSans(fontSize: 12, color: AppColors.textBody, height: 1.45),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
    }

    final sdiCategory = d['sdi_category']?.toString();
    final formLabel = (d['damage_type']?.toString().toLowerCase() == 'major') ? 'Ruas Jalan' : 'Titik';
    final damageType = (sdiCategory != null && sdiCategory.isNotEmpty)
        ? '$formLabel · $sdiCategory'
        : formLabel;
    final damageDetail = d['damage_detail'] as String? ?? 'Kerusakan terdeteksi dan draf keterangan sudah disiapkan.';

    return Container(
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(18),
        boxShadow: AppColors.cardShadow,
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: const BoxDecoration(
              color: AppColors.primaryContainer,
              shape: BoxShape.circle,
            ),
            child: const Icon(LucideIcons.sparkles, color: AppColors.primary, size: 18),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Foto Terkenali · $damageType',
                  style: GoogleFonts.outfit(
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                    color: AppColors.navy,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  damageDetail,
                  style: GoogleFonts.plusJakartaSans(
                    fontSize: 12,
                    color: AppColors.textBody,
                    height: 1.45,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
