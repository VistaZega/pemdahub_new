class CounselingStats {
  final int totalAchievements;
  final int verifiedCount;
  final int pendingCount;
  final int rejectedCount;
  final int reputationPoints;
  final String levelName;
  final int counselingCount;
  final int awardsCount;

  const CounselingStats({
    this.totalAchievements = 0,
    this.verifiedCount = 0,
    this.pendingCount = 0,
    this.rejectedCount = 0,
    this.reputationPoints = 0,
    this.levelName = 'Newbie',
    this.counselingCount = 0,
    this.awardsCount = 0,
  });

  factory CounselingStats.fromJson(Map<String, dynamic> json) {
    return CounselingStats(
      totalAchievements: (json['total_achievements'] as num?)?.toInt() ?? 0,
      verifiedCount: (json['verified_count'] as num?)?.toInt() ?? 0,
      pendingCount: (json['pending_count'] as num?)?.toInt() ?? 0,
      rejectedCount: (json['rejected_count'] as num?)?.toInt() ?? 0,
      reputationPoints: (json['reputation_points'] as num?)?.toInt() ?? 0,
      levelName: (json['level_name'] as String?) ?? 'Newbie',
      counselingCount: (json['counseling_count'] as num?)?.toInt() ?? 0,
      awardsCount: (json['awards_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class StudentAchievementItem {
  final int id;
  final String title;
  final String type;
  final String typeLabel;
  final String level;
  final String levelLabel;
  final String? rank;
  final String rankLabel;
  final String achievementDate;
  final String dateLabel;
  final String? description;
  final String? certificateUrl;
  final String status;
  final String statusLabel;
  final int points;
  final String? verificationNotes;
  final String? verifiedByName;
  final String? academicYear;

  const StudentAchievementItem({
    required this.id,
    required this.title,
    required this.type,
    required this.typeLabel,
    required this.level,
    required this.levelLabel,
    this.rank,
    required this.rankLabel,
    required this.achievementDate,
    required this.dateLabel,
    this.description,
    this.certificateUrl,
    required this.status,
    required this.statusLabel,
    required this.points,
    this.verificationNotes,
    this.verifiedByName,
    this.academicYear,
  });

  factory StudentAchievementItem.fromJson(Map<String, dynamic> json) {
    return StudentAchievementItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '-',
      type: (json['type'] as String?) ?? 'other',
      typeLabel: (json['type_label'] as String?) ?? '-',
      level: (json['level'] as String?) ?? 'school',
      levelLabel: (json['level_label'] as String?) ?? '-',
      rank: json['rank'] as String?,
      rankLabel: (json['rank_label'] as String?) ?? '-',
      achievementDate: (json['achievement_date'] as String?) ?? '',
      dateLabel: (json['date_label'] as String?) ?? '-',
      description: json['description'] as String?,
      certificateUrl: json['certificate_url'] as String?,
      status: (json['status'] as String?) ?? 'pending',
      statusLabel: (json['status_label'] as String?) ?? 'Menunggu',
      points: (json['points'] as num?)?.toInt() ?? 0,
      verificationNotes: json['verification_notes'] as String?,
      verifiedByName: json['verified_by_name'] as String?,
      academicYear: json['academic_year'] as String?,
    );
  }
}

class CounselingRecordItem {
  final int id;
  final String recordType;
  final String category;
  final String severity;
  final String title;
  final String? description;
  final String? actionTaken;
  final String? sanction;
  final String? result;
  final String? followUp;
  final String incidentDate;
  final String incidentDateLabel;
  final String status;
  final String counselorName;
  final String? competitionName;
  final String? organizer;
  final String? ranking;
  final String? achievementLevel;

  const CounselingRecordItem({
    required this.id,
    required this.recordType,
    required this.category,
    required this.severity,
    required this.title,
    this.description,
    this.actionTaken,
    this.sanction,
    this.result,
    this.followUp,
    required this.incidentDate,
    required this.incidentDateLabel,
    required this.status,
    required this.counselorName,
    this.competitionName,
    this.organizer,
    this.ranking,
    this.achievementLevel,
  });

  factory CounselingRecordItem.fromJson(Map<String, dynamic> json) {
    return CounselingRecordItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      recordType: (json['record_type'] as String?) ?? 'pembinaan',
      category: (json['category'] as String?) ?? 'lainnya',
      severity: (json['severity'] as String?) ?? 'ringan',
      title: (json['title'] as String?) ?? 'Catatan BK',
      description: json['description'] as String?,
      actionTaken: json['action_taken'] as String?,
      sanction: json['sanction'] as String?,
      result: json['result'] as String?,
      followUp: json['follow_up'] as String?,
      incidentDate: (json['incident_date'] as String?) ?? '',
      incidentDateLabel: (json['incident_date_label'] as String?) ?? '-',
      status: (json['status'] as String?) ?? 'open',
      counselorName: (json['counselor_name'] as String?) ?? 'Guru BK',
      competitionName: json['competition_name'] as String?,
      organizer: json['organizer'] as String?,
      ranking: json['ranking'] as String?,
      achievementLevel: json['achievement_level'] as String?,
    );
  }
}

class CounselingOverviewData {
  final CounselingStats stats;
  final List<StudentAchievementItem> achievements;
  final List<CounselingRecordItem> counselingRecords;

  const CounselingOverviewData({
    required this.stats,
    required this.achievements,
    required this.counselingRecords,
  });

  factory CounselingOverviewData.fromJson(Map<String, dynamic> json) {
    final rawAch = (json['achievements'] as List<dynamic>?) ?? [];
    final rawRec = (json['counseling_records'] as List<dynamic>?) ?? [];
    return CounselingOverviewData(
      stats: CounselingStats.fromJson(
        (json['stats'] as Map<String, dynamic>?) ?? {},
      ),
      achievements: rawAch
          .map((e) => StudentAchievementItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      counselingRecords: rawRec
          .map((e) => CounselingRecordItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
