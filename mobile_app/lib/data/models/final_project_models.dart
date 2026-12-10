class FinalProjectStageItem {
  final String key;
  final String label;
  final String name;
  final String description;
  final bool isCurrent;
  final bool isDone;

  const FinalProjectStageItem({
    required this.key,
    required this.label,
    required this.name,
    required this.description,
    required this.isCurrent,
    required this.isDone,
  });

  factory FinalProjectStageItem.fromJson(Map<String, dynamic> json) {
    return FinalProjectStageItem(
      key: (json['key'] as String?) ?? '',
      label: (json['label'] as String?) ?? '',
      name: (json['name'] as String?) ?? '',
      description: (json['description'] as String?) ?? '',
      isCurrent: json['is_current'] == true,
      isDone: json['is_done'] == true,
    );
  }
}

class FinalProjectMemberItem {
  final int id;
  final String fullName;
  final String classroomName;
  final String role;

  const FinalProjectMemberItem({
    required this.id,
    required this.fullName,
    required this.classroomName,
    required this.role,
  });

  factory FinalProjectMemberItem.fromJson(Map<String, dynamic> json) {
    return FinalProjectMemberItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] as String?) ?? '-',
      classroomName: (json['classroom_name'] as String?) ?? '',
      role: (json['role'] as String?) ?? 'member',
    );
  }
}

class FinalProjectAiAnalysisItem {
  final double overallSimilarity;
  final String decisionTier;
  final String decisionLabel;
  final String? aiRecommendation;
  final String? analyzedAt;

  const FinalProjectAiAnalysisItem({
    required this.overallSimilarity,
    required this.decisionTier,
    required this.decisionLabel,
    this.aiRecommendation,
    this.analyzedAt,
  });

  factory FinalProjectAiAnalysisItem.fromJson(Map<String, dynamic> json) {
    return FinalProjectAiAnalysisItem(
      overallSimilarity: (json['overall_similarity'] as num?)?.toDouble() ?? 0,
      decisionTier: (json['decision_tier'] as String?) ?? '',
      decisionLabel: (json['decision_label'] as String?) ?? '',
      aiRecommendation: json['ai_recommendation'] as String?,
      analyzedAt: json['analyzed_at'] as String?,
    );
  }
}

class FinalProjectDetail {
  final int id;
  final String? registrationNumber;
  final String type;
  final String? groupName;
  final String? majorCode;
  final int? gradeLevel;
  final String title;
  final String? abstract;
  final String? backgroundProblem;
  final String? productIdea;
  final String? functionsBenefits;
  final String? workingMechanism;
  final String? technologyMaterials;
  final String? innovationAdvantages;
  final String status;
  final String statusLabel;
  final String currentStage;
  final String currentStageName;
  final String? rejectionReason;
  final String? advisorName;
  final String? examinerName;
  final String? examiner2Name;
  final String? examDateLabel;
  final String? examLocation;
  final double? grade;
  final String? gradeNotes;
  final List<FinalProjectStageItem> stages;
  final List<FinalProjectMemberItem> members;
  final FinalProjectAiAnalysisItem? latestAiAnalysis;

  const FinalProjectDetail({
    required this.id,
    this.registrationNumber,
    required this.type,
    this.groupName,
    this.majorCode,
    this.gradeLevel,
    required this.title,
    this.abstract,
    this.backgroundProblem,
    this.productIdea,
    this.functionsBenefits,
    this.workingMechanism,
    this.technologyMaterials,
    this.innovationAdvantages,
    required this.status,
    required this.statusLabel,
    required this.currentStage,
    required this.currentStageName,
    this.rejectionReason,
    this.advisorName,
    this.examinerName,
    this.examiner2Name,
    this.examDateLabel,
    this.examLocation,
    this.grade,
    this.gradeNotes,
    required this.stages,
    required this.members,
    this.latestAiAnalysis,
  });

  factory FinalProjectDetail.fromJson(Map<String, dynamic> json) {
    final rawStages = (json['stages'] as List<dynamic>?) ?? [];
    final rawMembers = (json['members'] as List<dynamic>?) ?? [];
    return FinalProjectDetail(
      id: (json['id'] as num?)?.toInt() ?? 0,
      registrationNumber: json['registration_number'] as String?,
      type: (json['type'] as String?) ?? 'project_akhir',
      groupName: json['group_name'] as String?,
      majorCode: json['major_code'] as String?,
      gradeLevel: (json['grade_level'] as num?)?.toInt(),
      title: (json['title'] as String?) ?? '-',
      abstract: json['abstract'] as String?,
      backgroundProblem: json['background_problem'] as String?,
      productIdea: json['product_idea'] as String?,
      functionsBenefits: json['functions_benefits'] as String?,
      workingMechanism: json['working_mechanism'] as String?,
      technologyMaterials: json['technology_materials'] as String?,
      innovationAdvantages: json['innovation_advantages'] as String?,
      status: (json['status'] as String?) ?? 'pending',
      statusLabel: (json['status_label'] as String?) ?? '-',
      currentStage: (json['current_stage'] as String?) ?? 'proposal',
      currentStageName: (json['current_stage_name'] as String?) ?? '-',
      rejectionReason: json['rejection_reason'] as String?,
      advisorName: json['advisor_name'] as String?,
      examinerName: json['examiner_name'] as String?,
      examiner2Name: json['examiner2_name'] as String?,
      examDateLabel: json['exam_date_label'] as String?,
      examLocation: json['exam_location'] as String?,
      grade: (json['grade'] as num?)?.toDouble(),
      gradeNotes: json['grade_notes'] as String?,
      stages: rawStages
          .map((e) => FinalProjectStageItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      members: rawMembers
          .map((e) => FinalProjectMemberItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      latestAiAnalysis: json['latest_ai_analysis'] != null
          ? FinalProjectAiAnalysisItem.fromJson(
              json['latest_ai_analysis'] as Map<String, dynamic>,
            )
          : null,
    );
  }
}

class FinalProjectLogItem {
  final int id;
  final String logDate;
  final String logDateLabel;
  final String stage;
  final String stageLabel;
  final String activity;
  final String? documentationUrl;
  final String status;
  final String? advisorFeedback;

  const FinalProjectLogItem({
    required this.id,
    required this.logDate,
    required this.logDateLabel,
    required this.stage,
    required this.stageLabel,
    required this.activity,
    this.documentationUrl,
    required this.status,
    this.advisorFeedback,
  });

  factory FinalProjectLogItem.fromJson(Map<String, dynamic> json) {
    return FinalProjectLogItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      logDate: (json['log_date'] as String?) ?? '',
      logDateLabel: (json['log_date_label'] as String?) ?? '-',
      stage: (json['stage'] as String?) ?? '',
      stageLabel: (json['stage_label'] as String?) ?? '',
      activity: (json['activity'] as String?) ?? '',
      documentationUrl: json['documentation_url'] as String?,
      status: (json['status'] as String?) ?? 'submitted',
      advisorFeedback: json['advisor_feedback'] as String?,
    );
  }
}

class FinalProjectFormatItem {
  final int id;
  final String title;
  final String? description;
  final String? fileUrl;

  const FinalProjectFormatItem({
    required this.id,
    required this.title,
    this.description,
    this.fileUrl,
  });

  factory FinalProjectFormatItem.fromJson(Map<String, dynamic> json) {
    return FinalProjectFormatItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '-',
      description: json['description'] as String?,
      fileUrl: json['file_url'] as String?,
    );
  }
}

class ClassmateOption {
  final int id;
  final String fullName;
  final String classroomName;
  final String majorName;

  const ClassmateOption({
    required this.id,
    required this.fullName,
    required this.classroomName,
    required this.majorName,
  });

  factory ClassmateOption.fromJson(Map<String, dynamic> json) {
    return ClassmateOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] as String?) ?? '-',
      classroomName: (json['classroom_name'] as String?) ?? '',
      majorName: (json['major_name'] as String?) ?? '',
    );
  }
}

class FinalProjectArchiveItem {
  final int id;
  final String? registrationNumber;
  final String title;
  final String? majorCode;
  final String? academicYear;
  final String? abstract;
  final String? productIdea;
  final String statusLabel;

  const FinalProjectArchiveItem({
    required this.id,
    this.registrationNumber,
    required this.title,
    this.majorCode,
    this.academicYear,
    this.abstract,
    this.productIdea,
    required this.statusLabel,
  });

  factory FinalProjectArchiveItem.fromJson(Map<String, dynamic> json) {
    return FinalProjectArchiveItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      registrationNumber: json['registration_number'] as String?,
      title: (json['title'] as String?) ?? '-',
      majorCode: json['major_code'] as String?,
      academicYear: json['academic_year'] as String?,
      abstract: json['abstract'] as String?,
      productIdea: json['product_idea'] as String?,
      statusLabel: (json['status_label'] as String?) ?? '',
    );
  }
}

class FinalProjectOverviewData {
  final bool eligible;
  final String? ineligibleReason;
  final String schoolType;
  final String projectLabel;
  final String? detectedMajor;
  final bool canSubmitLog;
  final bool hasPendingLog;
  final bool canRevise;
  final FinalProjectDetail? project;
  final List<FinalProjectLogItem> logs;
  final List<FinalProjectFormatItem> formats;
  final List<ClassmateOption> availableClassmates;

  const FinalProjectOverviewData({
    required this.eligible,
    this.ineligibleReason,
    required this.schoolType,
    required this.projectLabel,
    this.detectedMajor,
    this.canSubmitLog = false,
    this.hasPendingLog = false,
    this.canRevise = false,
    this.project,
    required this.logs,
    required this.formats,
    required this.availableClassmates,
  });

  factory FinalProjectOverviewData.fromJson(Map<String, dynamic> json) {
    final rawLogs = (json['logs'] as List<dynamic>?) ?? [];
    final rawFormats = (json['formats'] as List<dynamic>?) ?? [];
    final rawClassmates =
        (json['available_classmates'] as List<dynamic>?) ?? [];

    return FinalProjectOverviewData(
      eligible: json['eligible'] == true,
      ineligibleReason: json['ineligible_reason'] as String?,
      schoolType: (json['school_type'] as String?) ?? '',
      projectLabel: (json['project_label'] as String?) ?? 'Tugas Akhir',
      detectedMajor: json['detected_major'] as String?,
      canSubmitLog: json['can_submit_log'] == true,
      hasPendingLog: json['has_pending_log'] == true,
      canRevise: json['can_revise'] == true,
      project: json['project'] != null
          ? FinalProjectDetail.fromJson(json['project'] as Map<String, dynamic>)
          : null,
      logs: rawLogs
          .map((e) => FinalProjectLogItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      formats: rawFormats
          .map((e) => FinalProjectFormatItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      availableClassmates: rawClassmates
          .map((e) => ClassmateOption.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
