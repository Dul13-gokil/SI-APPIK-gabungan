class ComplaintModel {
  final int id;
  final int? userId;
  final String publicCode;
  final String title;
  final String description;
  final String address;
  final double latitude;
  final double longitude;
  final String status;
  final int categoryId;
  final String? categoryName;
  final double? priorityScore;
  final String? priorityLevel;
  final String? aiCategory;
  final double? aiConfidence;
  final int supportsCount;
  final bool hasSupported;
  final List<String> photos;
  final List<String> completionPhotos;
  final String reporterName;
  final String? reporterPhone;
  final bool isAnonymous;
  final Map<String, dynamic>? latestDisposition;
  final int? assignedOfficerId;
  final String? assigneePhone;
  final int? teamId;
  final String? teamName;
  final String? teamCode;
  final String? teamLeaderName;
  final String? teamLeaderPhone;
  final int? teamMembersCount;
  final String? damageType;
  final String? damageTypeLabel;
  final String? roadLength;
  final String? roadCondition;
  final double? endLatitude;
  final double? endLongitude;
  final List<List<double>>? routeCoordinates;
  final int? ratingScore;
  final String? ratingComment;
  final DateTime createdAt;

  ComplaintModel({
    required this.id,
    this.userId,
    required this.publicCode,
    required this.title,
    required this.description,
    required this.address,
    required this.latitude,
    required this.longitude,
    required this.status,
    required this.categoryId,
    this.categoryName,
    this.priorityScore,
    this.priorityLevel,
    this.aiCategory,
    this.aiConfidence,
    this.supportsCount = 0,
    this.hasSupported = false,
    this.photos = const [],
    this.completionPhotos = const [],
    this.reporterName = 'Warga',
    this.reporterPhone,
    this.isAnonymous = false,
    this.latestDisposition,
    this.assignedOfficerId,
    this.assigneePhone,
    this.teamId,
    this.teamName,
    this.teamCode,
    this.teamLeaderName,
    this.teamLeaderPhone,
    this.teamMembersCount,
    this.damageType,
    this.damageTypeLabel,
    this.roadLength,
    this.roadCondition,
    this.endLatitude,
    this.endLongitude,
    this.routeCoordinates,
    this.ratingScore,
    this.ratingComment,
    required this.createdAt,
  });

  bool get isOverdue => latestDisposition?['is_overdue'] == true;
  String? get deadlineHuman => latestDisposition?['deadline_human'];
  String? get deadline => latestDisposition?['deadline'];
  String? get assigneeName => latestDisposition?['assignee_name'];
  String? get effectiveAssigneePhone => assigneePhone ?? latestDisposition?['assignee_phone'] ?? latestDisposition?['assignee']?['phone'];
  String? get revisionNotes => latestDisposition?['revision_notes'] ?? latestDisposition?['notes'] ?? latestDisposition?['instruction'];

  ComplaintModel copyWith({
    int? id,
    int? userId,
    String? publicCode,
    String? title,
    String? description,
    String? address,
    double? latitude,
    double? longitude,
    String? status,
    int? categoryId,
    String? categoryName,
    double? priorityScore,
    String? priorityLevel,
    String? aiCategory,
    double? aiConfidence,
    int? supportsCount,
    bool? hasSupported,
    List<String>? photos,
    List<String>? completionPhotos,
    String? reporterName,
    String? reporterPhone,
    bool? isAnonymous,
    Map<String, dynamic>? latestDisposition,
    int? assignedOfficerId,
    String? assigneePhone,
    int? teamId,
    String? teamName,
    String? teamCode,
    String? teamLeaderName,
    String? teamLeaderPhone,
    int? teamMembersCount,
    String? damageType,
    String? damageTypeLabel,
    String? roadLength,
    String? roadCondition,
    double? endLatitude,
    double? endLongitude,
    List<List<double>>? routeCoordinates,
    int? ratingScore,
    String? ratingComment,
    DateTime? createdAt,
  }) {
    return ComplaintModel(
      id: id ?? this.id,
      userId: userId ?? this.userId,
      publicCode: publicCode ?? this.publicCode,
      title: title ?? this.title,
      description: description ?? this.description,
      address: address ?? this.address,
      latitude: latitude ?? this.latitude,
      longitude: longitude ?? this.longitude,
      status: status ?? this.status,
      categoryId: categoryId ?? this.categoryId,
      categoryName: categoryName ?? this.categoryName,
      priorityScore: priorityScore ?? this.priorityScore,
      priorityLevel: priorityLevel ?? this.priorityLevel,
      aiCategory: aiCategory ?? this.aiCategory,
      aiConfidence: aiConfidence ?? this.aiConfidence,
      supportsCount: supportsCount ?? this.supportsCount,
      hasSupported: hasSupported ?? this.hasSupported,
      photos: photos ?? this.photos,
      completionPhotos: completionPhotos ?? this.completionPhotos,
      reporterName: reporterName ?? this.reporterName,
      reporterPhone: reporterPhone ?? this.reporterPhone,
      isAnonymous: isAnonymous ?? this.isAnonymous,
      latestDisposition: latestDisposition ?? this.latestDisposition,
      assignedOfficerId: assignedOfficerId ?? this.assignedOfficerId,
      assigneePhone: assigneePhone ?? this.assigneePhone,
      teamId: teamId ?? this.teamId,
      teamName: teamName ?? this.teamName,
      teamCode: teamCode ?? this.teamCode,
      teamLeaderName: teamLeaderName ?? this.teamLeaderName,
      teamLeaderPhone: teamLeaderPhone ?? this.teamLeaderPhone,
      teamMembersCount: teamMembersCount ?? this.teamMembersCount,
      damageType: damageType ?? this.damageType,
      damageTypeLabel: damageTypeLabel ?? this.damageTypeLabel,
      roadLength: roadLength ?? this.roadLength,
      roadCondition: roadCondition ?? this.roadCondition,
      endLatitude: endLatitude ?? this.endLatitude,
      endLongitude: endLongitude ?? this.endLongitude,
      routeCoordinates: routeCoordinates ?? this.routeCoordinates,
      ratingScore: ratingScore ?? this.ratingScore,
      ratingComment: ratingComment ?? this.ratingComment,
      createdAt: createdAt ?? this.createdAt,
    );
  }

  static int? _toInt(dynamic v) {
    if (v == null) return null;
    if (v is int) return v;
    if (v is num) return v.toInt();
    return int.tryParse(v.toString());
  }

  static double? _toDouble(dynamic v) {
    if (v == null) return null;
    if (v is double) return v;
    if (v is num) return v.toDouble();
    return double.tryParse(v.toString());
  }

  static Map<String, dynamic>? _toMap(dynamic v) {
    if (v is Map<String, dynamic>) return v;
    if (v is Map) return Map<String, dynamic>.from(v);
    return null;
  }

  static List<String> _toPhotoList(dynamic v) {
    if (v is! List) return const [];
    return v
        .map((p) => p is Map ? (p['url']?.toString() ?? '') : p.toString())
        .where((url) => url.isNotEmpty)
        .toSet()
        .toList();
  }

  factory ComplaintModel.fromJson(Map<String, dynamic> json) {
    List<List<double>>? parsedRoute;
    if (json['route_coordinates'] != null && json['route_coordinates'] is List) {
      try {
        parsedRoute = (json['route_coordinates'] as List)
            .map((e) => (e as List).map((c) => _toDouble(c) ?? 0.0).toList())
            .toList();
      } catch (_) {}
    }

    final reporterMap = _toMap(json['reporter']);
    final userMap = _toMap(json['user']);
    final categoryMap = _toMap(json['category']);
    final teamMap = _toMap(json['team']);
    final dispMap = _toMap(json['latest_disposition']);
    final dispAssigneeMap = _toMap(dispMap?['assignee']);
    final ratingMap = _toMap(json['rating']);

    return ComplaintModel(
      id: _toInt(json['id']) ?? 0,
      userId: _toInt(json['user_id']) ?? _toInt(reporterMap?['id']),
      publicCode: json['public_code']?.toString() ?? '',
      title: json['title']?.toString() ?? '',
      description: json['description']?.toString() ?? '',
      address: json['address']?.toString() ?? '',
      latitude: _toDouble(json['latitude']) ?? 0.0,
      longitude: _toDouble(json['longitude']) ?? 0.0,
      status: json['status']?.toString() ?? 'SUBMITTED',
      categoryId: _toInt(json['category_id']) ?? _toInt(categoryMap?['id']) ?? 0,
      categoryName: json['category_name']?.toString() ?? categoryMap?['name']?.toString(),
      priorityScore: _toDouble(json['priority_score']),
      priorityLevel: json['priority_level']?.toString(),
      aiCategory: json['ai_category']?.toString(),
      aiConfidence: _toDouble(json['ai_confidence']),
      supportsCount: _toInt(json['supports_count']) ?? 0,
      hasSupported: json['has_supported'] == true,
      photos: _toPhotoList(json['photos']),
      completionPhotos: _toPhotoList(json['completion_photos']),
      reporterName: json['reporter_name']?.toString() ??
          reporterMap?['name']?.toString() ??
          (json['is_anonymous'] == true ? 'Warga Anonim' : 'Warga'),
      reporterPhone: json['reporter_phone']?.toString() ??
          reporterMap?['phone']?.toString() ??
          userMap?['phone']?.toString(),
      isAnonymous: json['is_anonymous'] == true,
      latestDisposition: dispMap,
      assignedOfficerId: _toInt(json['assigned_officer_id']) ??
          _toInt(json['assigned_to']) ??
          _toInt(dispMap?['assigned_to']),
      assigneePhone: json['assignee_phone']?.toString() ??
          dispMap?['assignee_phone']?.toString() ??
          dispAssigneeMap?['phone']?.toString(),
      teamId: _toInt(json['team_id']) ??
          _toInt(dispMap?['team_id']) ??
          _toInt(teamMap?['id']),
      teamName: json['team_name']?.toString() ??
          dispMap?['team_name']?.toString() ??
          teamMap?['name']?.toString(),
      teamCode: json['team_code']?.toString() ?? teamMap?['code']?.toString(),
      teamLeaderName: json['team_leader_name']?.toString() ?? teamMap?['leader_name']?.toString(),
      teamLeaderPhone: json['team_leader_phone']?.toString() ??
          teamMap?['leader_phone']?.toString() ??
          dispMap?['team_leader_phone']?.toString(),
      teamMembersCount: _toInt(json['team_members_count']) ?? _toInt(teamMap?['members_count']),
      damageType: (json['damage_type'] ?? 'minor').toString().toLowerCase(),
      damageTypeLabel: json['damage_type_label']?.toString(),
      roadLength: json['road_length']?.toString(),
      roadCondition: json['road_condition']?.toString(),
      endLatitude: _toDouble(json['end_latitude']),
      endLongitude: _toDouble(json['end_longitude']),
      routeCoordinates: parsedRoute,
      ratingScore: _toInt(ratingMap?['rating']),
      ratingComment: ratingMap?['comment']?.toString(),
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? '') ?? DateTime.now(),
    );
  }
}
