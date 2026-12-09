class GpsAttendanceResult {
  final bool success;
  final String message;

  const GpsAttendanceResult({
    required this.success,
    required this.message,
  });
}

class PklPlacementInfo {
  final int id;
  final String status;
  final String companyName;
  final String? companyAddress;
  final String? mentorName;
  final String? mentorPhone;
  final String teacherName;
  final String? shift;
  final String? startDate;
  final String? endDate;
  final String periodLabel;

  const PklPlacementInfo({
    required this.id,
    required this.status,
    required this.companyName,
    this.companyAddress,
    this.mentorName,
    this.mentorPhone,
    required this.teacherName,
    this.shift,
    this.startDate,
    this.endDate,
    required this.periodLabel,
  });

  factory PklPlacementInfo.fromJson(Map<String, dynamic> json) {
    return PklPlacementInfo(
      id: (json['id'] as num?)?.toInt() ?? 0,
      status: (json['status'] as String?) ?? 'active',
      companyName: (json['company_name'] as String?) ?? '-',
      companyAddress: json['company_address'] as String?,
      mentorName: json['mentor_name'] as String?,
      mentorPhone: json['mentor_phone'] as String?,
      teacherName: (json['teacher_name'] as String?) ?? '-',
      shift: json['shift'] as String?,
      startDate: json['start_date'] as String?,
      endDate: json['end_date'] as String?,
      periodLabel: (json['period_label'] as String?) ?? '-',
    );
  }
}

class PklGradeInfo {
  final double? scoreDiscipline;
  final double? scoreTeamwork;
  final double? scoreTechnical;
  final double? scoreSafety;
  final double? scoreAverage;
  final String? notes;
  final String? submittedAt;

  const PklGradeInfo({
    this.scoreDiscipline,
    this.scoreTeamwork,
    this.scoreTechnical,
    this.scoreSafety,
    this.scoreAverage,
    this.notes,
    this.submittedAt,
  });

  factory PklGradeInfo.fromJson(Map<String, dynamic> json) {
    return PklGradeInfo(
      scoreDiscipline: (json['score_discipline'] as num?)?.toDouble(),
      scoreTeamwork: (json['score_teamwork'] as num?)?.toDouble(),
      scoreTechnical: (json['score_technical'] as num?)?.toDouble(),
      scoreSafety: (json['score_safety'] as num?)?.toDouble(),
      scoreAverage: (json['score_average'] as num?)?.toDouble(),
      notes: json['notes'] as String?,
      submittedAt: json['submitted_at'] as String?,
    );
  }
}

class PklLogStats {
  final int total;
  final int approved;
  final int submitted;
  final int rejected;

  const PklLogStats({
    this.total = 0,
    this.approved = 0,
    this.submitted = 0,
    this.rejected = 0,
  });

  factory PklLogStats.fromJson(Map<String, dynamic> json) {
    return PklLogStats(
      total: (json['total'] as num?)?.toInt() ?? 0,
      approved: (json['approved'] as num?)?.toInt() ?? 0,
      submitted: (json['submitted'] as num?)?.toInt() ?? 0,
      rejected: (json['rejected'] as num?)?.toInt() ?? 0,
    );
  }
}

class PklLogItem {
  final int id;
  final String logDate;
  final String logDateLabel;
  final String activity;
  final String? photoUrl;
  final double? latitude;
  final double? longitude;
  final String status;
  final String? mentorNotes;
  final String? approvedAt;

  const PklLogItem({
    required this.id,
    required this.logDate,
    required this.logDateLabel,
    required this.activity,
    this.photoUrl,
    this.latitude,
    this.longitude,
    required this.status,
    this.mentorNotes,
    this.approvedAt,
  });

  factory PklLogItem.fromJson(Map<String, dynamic> json) {
    return PklLogItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      logDate: (json['log_date'] as String?) ?? '',
      logDateLabel: (json['log_date_label'] as String?) ?? '-',
      activity: (json['activity'] as String?) ?? '',
      photoUrl: json['photo_url'] as String?,
      latitude: (json['latitude'] as num?)?.toDouble(),
      longitude: (json['longitude'] as num?)?.toDouble(),
      status: (json['status'] as String?) ?? 'submitted',
      mentorNotes: json['mentor_notes'] as String?,
      approvedAt: json['approved_at'] as String?,
    );
  }
}

class PklOverviewData {
  final bool isSmk;
  final bool canSubmitLog;
  final bool todayLogSubmitted;
  final PklPlacementInfo? placement;
  final PklGradeInfo? grade;
  final PklLogStats stats;
  final List<PklLogItem> logs;

  const PklOverviewData({
    required this.isSmk,
    required this.canSubmitLog,
    required this.todayLogSubmitted,
    this.placement,
    this.grade,
    required this.stats,
    required this.logs,
  });

  factory PklOverviewData.fromJson(Map<String, dynamic> json) {
    final rawLogs = (json['logs'] as List<dynamic>?) ?? [];
    return PklOverviewData(
      isSmk: json['is_smk'] == true,
      canSubmitLog: json['can_submit_log'] == true,
      todayLogSubmitted: json['today_log_submitted'] == true,
      placement: json['placement'] != null
          ? PklPlacementInfo.fromJson(json['placement'] as Map<String, dynamic>)
          : null,
      grade: json['grade'] != null
          ? PklGradeInfo.fromJson(json['grade'] as Map<String, dynamic>)
          : null,
      stats: PklLogStats.fromJson(
        (json['stats'] as Map<String, dynamic>?) ?? {},
      ),
      logs: rawLogs
          .map((e) => PklLogItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
