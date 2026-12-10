class ExtracurricularActivityBrief {
  final String title;
  final String activityDate;

  const ExtracurricularActivityBrief({
    required this.title,
    required this.activityDate,
  });

  factory ExtracurricularActivityBrief.fromJson(Map<String, dynamic> json) {
    return ExtracurricularActivityBrief(
      title: (json['title'] as String?) ?? '-',
      activityDate: (json['activity_date'] as String?) ?? '-',
    );
  }
}

class MyExtracurricularItem {
  final int id;
  final int extracurricularId;
  final String name;
  final String category;
  final String scope;
  final String role;
  final String? section;
  final String status;
  final String? joinedDate;
  final String advisorName;
  final String? scheduleDayTime;
  final String? location;
  final int? lmsCourseId;
  final double? finalScore;
  final String? predicate;
  final String? gradeDescription;
  final String? certificateCode;
  final bool canClaimCertificate;
  final List<ExtracurricularActivityBrief> recentActivities;

  const MyExtracurricularItem({
    required this.id,
    required this.extracurricularId,
    required this.name,
    required this.category,
    required this.scope,
    required this.role,
    this.section,
    required this.status,
    this.joinedDate,
    required this.advisorName,
    this.scheduleDayTime,
    this.location,
    this.lmsCourseId,
    this.finalScore,
    this.predicate,
    this.gradeDescription,
    this.certificateCode,
    this.canClaimCertificate = false,
    required this.recentActivities,
  });

  factory MyExtracurricularItem.fromJson(Map<String, dynamic> json) {
    final rawAct = (json['recent_activities'] as List<dynamic>?) ?? [];
    return MyExtracurricularItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      extracurricularId: (json['extracurricular_id'] as num?)?.toInt() ?? 0,
      name: (json['name'] as String?) ?? 'Ekstrakurikuler',
      category: (json['category'] as String?) ?? '-',
      scope: (json['scope'] as String?) ?? 'school',
      role: (json['role'] as String?) ?? 'anggota',
      section: json['section'] as String?,
      status: (json['status'] as String?) ?? 'approved',
      joinedDate: json['joined_date'] as String?,
      advisorName: (json['advisor_name'] as String?) ?? '-',
      scheduleDayTime: json['schedule_day_time'] as String?,
      location: json['location'] as String?,
      lmsCourseId: (json['lms_course_id'] as num?)?.toInt(),
      finalScore: (json['final_score'] as num?)?.toDouble(),
      predicate: json['predicate'] as String?,
      gradeDescription: json['grade_description'] as String?,
      certificateCode: json['certificate_code'] as String?,
      canClaimCertificate: json['can_claim_certificate'] == true,
      recentActivities: rawAct
          .map((e) =>
              ExtracurricularActivityBrief.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class AvailableExtracurricularItem {
  final int id;
  final String name;
  final String category;
  final String scope;
  final String schoolName;
  final String? description;
  final String? scheduleDayTime;
  final String? location;
  final String advisorName;
  final List<String> availableSections;
  final int activeMembersCount;
  final int activitiesCount;
  final bool isJoined;

  const AvailableExtracurricularItem({
    required this.id,
    required this.name,
    required this.category,
    required this.scope,
    required this.schoolName,
    this.description,
    this.scheduleDayTime,
    this.location,
    required this.advisorName,
    required this.availableSections,
    this.activeMembersCount = 0,
    this.activitiesCount = 0,
    this.isJoined = false,
  });

  factory AvailableExtracurricularItem.fromJson(Map<String, dynamic> json) {
    final rawSec = (json['available_sections'] as List<dynamic>?) ?? [];
    return AvailableExtracurricularItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] as String?) ?? 'Ekstrakurikuler',
      category: (json['category'] as String?) ?? '-',
      scope: (json['scope'] as String?) ?? 'school',
      schoolName: (json['school_name'] as String?) ?? '-',
      description: json['description'] as String?,
      scheduleDayTime: json['schedule_day_time'] as String?,
      location: json['location'] as String?,
      advisorName: (json['advisor_name'] as String?) ?? '-',
      availableSections: rawSec.map((e) => e.toString()).toList(),
      activeMembersCount: (json['active_members_count'] as num?)?.toInt() ?? 0,
      activitiesCount: (json['activities_count'] as num?)?.toInt() ?? 0,
      isJoined: json['is_joined'] == true,
    );
  }
}

class ExtracurricularOverviewData {
  final List<MyExtracurricularItem> myMemberships;
  final List<AvailableExtracurricularItem> availableEkskuls;

  const ExtracurricularOverviewData({
    required this.myMemberships,
    required this.availableEkskuls,
  });

  factory ExtracurricularOverviewData.fromJson(Map<String, dynamic> json) {
    final rawMy = (json['my_memberships'] as List<dynamic>?) ?? [];
    final rawAvail = (json['available_ekskuls'] as List<dynamic>?) ?? [];
    return ExtracurricularOverviewData(
      myMemberships: rawMy
          .map((e) => MyExtracurricularItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      availableEkskuls: rawAvail
          .map((e) =>
              AvailableExtracurricularItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class LmsCertificateItem {
  final int id;
  final String certificateCode;
  final String title;
  final int courseId;
  final String courseName;
  final String subjectName;
  final String teacherName;
  final double finalProgress;
  final double? finalScore;
  final String? completedAt;
  final String? issuedAt;

  const LmsCertificateItem({
    required this.id,
    required this.certificateCode,
    required this.title,
    required this.courseId,
    required this.courseName,
    required this.subjectName,
    required this.teacherName,
    this.finalProgress = 100,
    this.finalScore,
    this.completedAt,
    this.issuedAt,
  });

  factory LmsCertificateItem.fromJson(Map<String, dynamic> json) {
    return LmsCertificateItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      certificateCode: (json['certificate_code'] as String?) ?? '',
      title: (json['title'] as String?) ?? 'Sertifikat LMS',
      courseId: (json['course_id'] as num?)?.toInt() ?? 0,
      courseName: (json['course_name'] as String?) ?? '-',
      subjectName: (json['subject_name'] as String?) ?? '-',
      teacherName: (json['teacher_name'] as String?) ?? '-',
      finalProgress: (json['final_progress'] as num?)?.toDouble() ?? 100,
      finalScore: (json['final_score'] as num?)?.toDouble(),
      completedAt: json['completed_at'] as String?,
      issuedAt: json['issued_at'] as String?,
    );
  }
}

class ClaimableCourseItem {
  final int courseId;
  final String courseName;
  final String subjectName;
  final double progress;

  const ClaimableCourseItem({
    required this.courseId,
    required this.courseName,
    required this.subjectName,
    required this.progress,
  });

  factory ClaimableCourseItem.fromJson(Map<String, dynamic> json) {
    return ClaimableCourseItem(
      courseId: (json['course_id'] as num?)?.toInt() ?? 0,
      courseName: (json['course_name'] as String?) ?? '-',
      subjectName: (json['subject_name'] as String?) ?? '-',
      progress: (json['progress'] as num?)?.toDouble() ?? 100,
    );
  }
}

class LmsCertificatesData {
  final List<LmsCertificateItem> certificates;
  final List<ClaimableCourseItem> claimableCourses;

  const LmsCertificatesData({
    required this.certificates,
    required this.claimableCourses,
  });

  factory LmsCertificatesData.fromJson(Map<String, dynamic> json) {
    final rawCerts = (json['certificates'] as List<dynamic>?) ?? [];
    final rawClaim = (json['claimable_courses'] as List<dynamic>?) ?? [];
    return LmsCertificatesData(
      certificates: rawCerts
          .map((e) => LmsCertificateItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      claimableCourses: rawClaim
          .map((e) => ClaimableCourseItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class DnaDimensionItem {
  final String key;
  final String label;
  final double score;
  final String source;

  const DnaDimensionItem({
    required this.key,
    required this.label,
    required this.score,
    required this.source,
  });

  factory DnaDimensionItem.fromJson(Map<String, dynamic> json) {
    return DnaDimensionItem(
      key: (json['key'] as String?) ?? '',
      label: (json['label'] as String?) ?? '',
      score: (json['score'] as num?)?.toDouble() ?? 0,
      source: (json['source'] as String?) ?? '',
    );
  }
}

class DnaCollegeRec {
  final String major;
  final String cluster;
  final String readiness;

  const DnaCollegeRec({
    required this.major,
    required this.cluster,
    required this.readiness,
  });

  factory DnaCollegeRec.fromJson(Map<String, dynamic> json) {
    return DnaCollegeRec(
      major: (json['major'] as String?) ?? '',
      cluster: (json['cluster'] as String?) ?? '',
      readiness: (json['readiness'] as String?) ?? '',
    );
  }
}

class DnaAiSection {
  final String title;
  final String content;

  const DnaAiSection({
    required this.title,
    required this.content,
  });

  factory DnaAiSection.fromJson(Map<String, dynamic> json) {
    return DnaAiSection(
      title: (json['title'] as String?) ?? '',
      content: (json['content'] as String?) ?? '',
    );
  }
}

class DnaDiagnosticData {
  final String workStylePreference;
  final String favoriteSubjectCluster;
  final String careerAspiration;
  final int logicSelfScore;
  final int creativeSelfScore;
  final int communicationSelfScore;
  final int technicalSelfScore;
  final int socialSelfScore;
  final int disciplineSelfScore;

  const DnaDiagnosticData({
    required this.workStylePreference,
    required this.favoriteSubjectCluster,
    required this.careerAspiration,
    required this.logicSelfScore,
    required this.creativeSelfScore,
    required this.communicationSelfScore,
    required this.technicalSelfScore,
    required this.socialSelfScore,
    required this.disciplineSelfScore,
  });

  factory DnaDiagnosticData.fromJson(Map<String, dynamic> json) {
    return DnaDiagnosticData(
      workStylePreference: (json['work_style_preference'] as String?) ?? 'Praktik Langsung',
      favoriteSubjectCluster: (json['favorite_subject_cluster'] as String?) ?? 'Sains & Matematika',
      careerAspiration: (json['career_aspiration'] as String?) ?? '',
      logicSelfScore: (json['logic_self_score'] as num?)?.toInt() ?? 75,
      creativeSelfScore: (json['creative_self_score'] as num?)?.toInt() ?? 75,
      communicationSelfScore: (json['communication_self_score'] as num?)?.toInt() ?? 75,
      technicalSelfScore: (json['technical_self_score'] as num?)?.toInt() ?? 75,
      socialSelfScore: (json['social_self_score'] as num?)?.toInt() ?? 75,
      disciplineSelfScore: (json['discipline_self_score'] as num?)?.toInt() ?? 75,
    );
  }
}

class StudentDnaData {
  final String schoolType;
  final String? vocationalMajorLabel;
  final int confidenceScore;
  final String confidenceLabel;
  final String archetypeTitle;
  final String archetypeTagline;
  final String archetypeDescription;
  final List<DnaDimensionItem> dimensions;
  final List<String> careerRecommendations;
  final List<DnaCollegeRec> collegeRecommendations;
  final String learningStrategy;
  final List<DnaAiSection> aiSections;
  final String? aiGeneratedAt;
  final bool aiProviderConfigured;
  final DnaDiagnosticData? diagnostic;

  const StudentDnaData({
    required this.schoolType,
    this.vocationalMajorLabel,
    this.confidenceScore = 0,
    required this.confidenceLabel,
    required this.archetypeTitle,
    required this.archetypeTagline,
    required this.archetypeDescription,
    required this.dimensions,
    required this.careerRecommendations,
    required this.collegeRecommendations,
    required this.learningStrategy,
    required this.aiSections,
    this.aiGeneratedAt,
    this.aiProviderConfigured = false,
    this.diagnostic,
  });

  factory StudentDnaData.fromJson(Map<String, dynamic> json) {
    final arch = (json['archetype'] as Map<String, dynamic>?) ?? {};
    final aiMeta = (json['ai_meta'] as Map<String, dynamic>?) ?? {};
    final rawDim = (json['dimensions'] as List<dynamic>?) ?? [];
    final rawCareers = (json['career_recommendations'] as List<dynamic>?) ?? [];
    final rawColleges = (json['college_recommendations'] as List<dynamic>?) ?? [];
    final rawAi = (json['ai_sections'] as List<dynamic>?) ?? [];

    return StudentDnaData(
      schoolType: (json['school_type'] as String?) ?? 'SMA',
      vocationalMajorLabel: json['vocational_major_label'] as String?,
      confidenceScore: (json['confidence_score'] as num?)?.toInt() ?? 0,
      confidenceLabel: (json['confidence_label'] as String?) ?? '',
      archetypeTitle: (arch['title'] as String?) ?? '-',
      archetypeTagline: (arch['tagline'] as String?) ?? '',
      archetypeDescription: (arch['description'] as String?) ?? '',
      dimensions: rawDim
          .map((e) => DnaDimensionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      careerRecommendations: rawCareers.map((e) => e.toString()).toList(),
      collegeRecommendations: rawColleges
          .map((e) => DnaCollegeRec.fromJson(e as Map<String, dynamic>))
          .toList(),
      learningStrategy: (json['learning_strategy'] as String?) ?? '',
      aiSections: rawAi
          .map((e) => DnaAiSection.fromJson(e as Map<String, dynamic>))
          .toList(),
      aiGeneratedAt: aiMeta['generated_at'] as String?,
      aiProviderConfigured: aiMeta['provider_configured'] == true,
      diagnostic: json['diagnostic'] != null
          ? DnaDiagnosticData.fromJson(
              json['diagnostic'] as Map<String, dynamic>,
            )
          : null,
    );
  }
}

class PassportCertBrief {
  final String title;
  final String courseName;
  final String certificateCode;
  final String? issuedAt;
  final double? finalScore;

  const PassportCertBrief({
    required this.title,
    required this.courseName,
    required this.certificateCode,
    this.issuedAt,
    this.finalScore,
  });

  factory PassportCertBrief.fromJson(Map<String, dynamic> json) {
    return PassportCertBrief(
      title: (json['title'] as String?) ?? '-',
      courseName: (json['course_name'] as String?) ?? '-',
      certificateCode: (json['certificate_code'] as String?) ?? '',
      issuedAt: json['issued_at'] as String?,
      finalScore: (json['final_score'] as num?)?.toDouble(),
    );
  }
}

class PassportProjectBrief {
  final String title;
  final String type;
  final String status;
  final double? grade;

  const PassportProjectBrief({
    required this.title,
    required this.type,
    required this.status,
    this.grade,
  });

  factory PassportProjectBrief.fromJson(Map<String, dynamic> json) {
    return PassportProjectBrief(
      title: (json['title'] as String?) ?? '-',
      type: (json['type'] as String?) ?? '',
      status: (json['status'] as String?) ?? '',
      grade: (json['grade'] as num?)?.toDouble(),
    );
  }
}

class PassportPklBrief {
  final String companyName;
  final String periodLabel;
  final int approvedLogsCount;
  final double? scoreAverage;

  const PassportPklBrief({
    required this.companyName,
    required this.periodLabel,
    this.approvedLogsCount = 0,
    this.scoreAverage,
  });

  factory PassportPklBrief.fromJson(Map<String, dynamic> json) {
    return PassportPklBrief(
      companyName: (json['company_name'] as String?) ?? '-',
      periodLabel: (json['period_label'] as String?) ?? '-',
      approvedLogsCount: (json['approved_logs_count'] as num?)?.toInt() ?? 0,
      scoreAverage: (json['score_average'] as num?)?.toDouble(),
    );
  }
}

class PassportAchievementBrief {
  final String title;
  final String levelLabel;
  final String rankLabel;
  final String dateLabel;

  const PassportAchievementBrief({
    required this.title,
    required this.levelLabel,
    required this.rankLabel,
    required this.dateLabel,
  });

  factory PassportAchievementBrief.fromJson(Map<String, dynamic> json) {
    return PassportAchievementBrief(
      title: (json['title'] as String?) ?? '-',
      levelLabel: (json['level_label'] as String?) ?? '',
      rankLabel: (json['rank_label'] as String?) ?? '',
      dateLabel: (json['date_label'] as String?) ?? '-',
    );
  }
}

class PassportEkskulBrief {
  final String name;
  final String role;
  final String? predicate;

  const PassportEkskulBrief({
    required this.name,
    required this.role,
    this.predicate,
  });

  factory PassportEkskulBrief.fromJson(Map<String, dynamic> json) {
    return PassportEkskulBrief(
      name: (json['name'] as String?) ?? '-',
      role: (json['role'] as String?) ?? 'Anggota',
      predicate: json['predicate'] as String?,
    );
  }
}

class PassportSimBrief {
  final String title;
  final String boardType;

  const PassportSimBrief({
    required this.title,
    required this.boardType,
  });

  factory PassportSimBrief.fromJson(Map<String, dynamic> json) {
    return PassportSimBrief(
      title: (json['title'] as String?) ?? '-',
      boardType: (json['board_type'] as String?) ?? '',
    );
  }
}

class SkillPassportData {
  final String studentName;
  final String nis;
  final String schoolName;
  final String classroomName;
  final String majorName;
  final String? avatarUrl;
  final String certNumber;
  final String headline;
  final String publicUrl;
  final String qrImageUrl;
  final int certificatesCount;
  final int achievementsCount;
  final int projectsCount;
  final int pklCount;
  final List<String> skillTags;
  final List<PassportCertBrief> certificates;
  final List<PassportProjectBrief> finalProjects;
  final List<PassportPklBrief> pklPlacements;
  final List<PassportAchievementBrief> achievements;
  final List<PassportEkskulBrief> extracurriculars;
  final List<PassportSimBrief> simProjects;

  const SkillPassportData({
    required this.studentName,
    required this.nis,
    required this.schoolName,
    required this.classroomName,
    required this.majorName,
    this.avatarUrl,
    required this.certNumber,
    required this.headline,
    required this.publicUrl,
    required this.qrImageUrl,
    this.certificatesCount = 0,
    this.achievementsCount = 0,
    this.projectsCount = 0,
    this.pklCount = 0,
    required this.skillTags,
    required this.certificates,
    required this.finalProjects,
    required this.pklPlacements,
    required this.achievements,
    required this.extracurriculars,
    required this.simProjects,
  });

  factory SkillPassportData.fromJson(Map<String, dynamic> json) {
    final ver = (json['verification'] as Map<String, dynamic>?) ?? {};
    final sum = (json['summary'] as Map<String, dynamic>?) ?? {};
    return SkillPassportData(
      studentName: (json['student_name'] as String?) ?? '-',
      nis: (json['nis'] as String?) ?? '-',
      schoolName: (json['school_name'] as String?) ?? '-',
      classroomName: (json['classroom_name'] as String?) ?? '-',
      majorName: (json['major_name'] as String?) ?? '',
      avatarUrl: json['avatar_url'] as String?,
      certNumber: (json['cert_number'] as String?) ?? '-',
      headline: (json['headline'] as String?) ?? '',
      publicUrl: (ver['public_url'] as String?) ?? '',
      qrImageUrl: (ver['qr_image_url'] as String?) ?? '',
      certificatesCount: (sum['certificates_count'] as num?)?.toInt() ?? 0,
      achievementsCount: (sum['achievements_count'] as num?)?.toInt() ?? 0,
      projectsCount: (sum['projects_count'] as num?)?.toInt() ?? 0,
      pklCount: (sum['pkl_count'] as num?)?.toInt() ?? 0,
      skillTags: ((json['skill_tags'] as List<dynamic>?) ?? [])
          .map((e) => e.toString())
          .toList(),
      certificates: ((json['certificates'] as List<dynamic>?) ?? [])
          .map((e) => PassportCertBrief.fromJson(e as Map<String, dynamic>))
          .toList(),
      finalProjects: ((json['final_projects'] as List<dynamic>?) ?? [])
          .map((e) => PassportProjectBrief.fromJson(e as Map<String, dynamic>))
          .toList(),
      pklPlacements: ((json['pkl_placements'] as List<dynamic>?) ?? [])
          .map((e) => PassportPklBrief.fromJson(e as Map<String, dynamic>))
          .toList(),
      achievements: ((json['achievements'] as List<dynamic>?) ?? [])
          .map(
              (e) => PassportAchievementBrief.fromJson(e as Map<String, dynamic>))
          .toList(),
      extracurriculars: ((json['extracurriculars'] as List<dynamic>?) ?? [])
          .map((e) => PassportEkskulBrief.fromJson(e as Map<String, dynamic>))
          .toList(),
      simProjects: ((json['sim_projects'] as List<dynamic>?) ?? [])
          .map((e) => PassportSimBrief.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
