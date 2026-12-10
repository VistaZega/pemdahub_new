class LmsCourseItem {
  final int id;
  final String title;
  final String subjectCode;
  final String subjectName;
  final String teacherName;
  final String? teacherAvatarUrl;
  final int progressPercent;
  final int modulesCount;
  final int materialsCount;
  final int assignmentsCount;
  final String? description;
  final bool meetingActive;
  final String? meetingStartedAt;
  final String? meetingScheduledAt;
  final String? meetingScheduleNote;

  const LmsCourseItem({
    required this.id,
    required this.title,
    this.subjectCode = '',
    required this.subjectName,
    required this.teacherName,
    this.teacherAvatarUrl,
    this.progressPercent = 0,
    this.modulesCount = 0,
    this.materialsCount = 0,
    this.assignmentsCount = 0,
    this.description,
    this.meetingActive = false,
    this.meetingStartedAt,
    this.meetingScheduledAt,
    this.meetingScheduleNote,
  });

  bool get hasScheduledMeeting =>
      !meetingActive &&
      meetingScheduledAt != null &&
      meetingScheduledAt!.isNotEmpty;

  factory LmsCourseItem.fromJson(Map<String, dynamic> json) {
    return LmsCourseItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '',
      subjectCode: (json['subject_code'] as String?) ?? '',
      subjectName: (json['subject_name'] as String?) ?? '',
      teacherName: (json['teacher_name'] as String?) ?? '-',
      teacherAvatarUrl: json['teacher_avatar_url'] as String?,
      progressPercent: (json['progress_percent'] as num?)?.toInt() ?? 0,
      modulesCount: (json['modules_count'] as num?)?.toInt() ?? 0,
      materialsCount: (json['materials_count'] as num?)?.toInt() ?? 0,
      assignmentsCount: (json['assignments_count'] as num?)?.toInt() ?? 0,
      description: json['description'] as String?,
      meetingActive: json['meeting_active'] == true,
      meetingStartedAt: json['meeting_started_at'] as String?,
      meetingScheduledAt: json['meeting_scheduled_at'] as String?,
      meetingScheduleNote: json['meeting_schedule_note'] as String?,
    );
  }
}

class LmsMaterialItem {
  final int id;
  final String title;
  final String materialType;
  final String detectedType;
  final String content;
  final String rawHtml;
  final String? fileUrl;
  final String? embedUrl;
  final bool isCompleted;
  final bool isLocked;
  final int minReadSeconds;

  const LmsMaterialItem({
    required this.id,
    required this.title,
    required this.materialType,
    this.detectedType = '',
    required this.content,
    this.rawHtml = '',
    this.fileUrl,
    this.embedUrl,
    required this.isCompleted,
    this.isLocked = false,
    this.minReadSeconds = 0,
  });

  factory LmsMaterialItem.fromJson(Map<String, dynamic> json) {
    return LmsMaterialItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '',
      materialType: (json['material_type'] as String?) ?? 'text',
      detectedType: (json['detected_type'] as String?) ?? '',
      content: (json['content'] as String?) ?? '',
      rawHtml: (json['raw_html'] as String?) ?? '',
      fileUrl: json['file_url'] as String?,
      embedUrl: json['embed_url'] as String?,
      isCompleted: (json['is_completed'] as bool?) ?? false,
      isLocked: (json['is_locked'] as bool?) ?? false,
      minReadSeconds: (json['min_read_seconds'] as num?)?.toInt() ?? 0,
    );
  }
}

class LmsSubmittedFile {
  final String name;
  final String type;
  final String url;

  const LmsSubmittedFile({
    required this.name,
    this.type = 'file',
    required this.url,
  });

  factory LmsSubmittedFile.fromJson(Map<String, dynamic> json) {
    final url = (json['url'] as String?) ?? '';
    final lower = url.toLowerCase();
    final rawType = (json['type'] as String?) ?? '';
    final resolvedType = rawType.isNotEmpty
        ? rawType
        : (lower.contains('.pdf')
            ? 'pdf'
            : (lower.endsWith('.jpg') ||
                    lower.endsWith('.jpeg') ||
                    lower.endsWith('.png') ||
                    lower.endsWith('.webp') ||
                    lower.endsWith('.gif')
                ? 'image'
                : 'file'));

    return LmsSubmittedFile(
      name: (json['name'] as String?) ?? 'Berkas Terkirim',
      type: resolvedType,
      url: url,
    );
  }
}

class LmsSubmissionItem {
  final String status;
  final bool needsRevision;
  final String? submissionText;
  final double? score;
  final String? feedback;
  final String? revisionNotes;
  final String? submittedAt;
  final String? fileName;
  final String? fileUrl;
  final List<LmsSubmittedFile> files;

  const LmsSubmissionItem({
    required this.status,
    this.needsRevision = false,
    this.submissionText,
    this.score,
    this.feedback,
    this.revisionNotes,
    this.submittedAt,
    this.fileName,
    this.fileUrl,
    this.files = const [],
  });

  factory LmsSubmissionItem.fromJson(Map<String, dynamic> json) {
    final rawFiles = (json['files'] as List<dynamic>?) ?? [];
    final parsedFiles = rawFiles
        .map((e) => LmsSubmittedFile.fromJson(e as Map<String, dynamic>))
        .where((f) => f.url.isNotEmpty)
        .toList();
    final fallbackUrl = json['file_url'] as String?;
    final fallbackName = json['file_name'] as String?;
    if (parsedFiles.isEmpty && fallbackUrl != null && fallbackUrl.isNotEmpty) {
      parsedFiles.add(
        LmsSubmittedFile(
          name: (fallbackName != null && fallbackName.isNotEmpty)
              ? fallbackName
              : 'Berkas Terkirim',
          url: fallbackUrl,
        ),
      );
    }

    return LmsSubmissionItem(
      status: (json['status'] as String?) ?? 'submitted',
      needsRevision: (json['needs_revision'] as bool?) ??
          ((json['status'] as String?) == 'revision_requested'),
      submissionText: json['submission_text'] as String?,
      score: (json['score'] as num?)?.toDouble(),
      feedback: json['feedback'] as String?,
      revisionNotes: json['revision_notes'] as String?,
      submittedAt: json['submitted_at'] as String?,
      fileName: fallbackName,
      fileUrl: fallbackUrl,
      files: parsedFiles,
    );
  }
}

class LmsAssignmentItem {
  final int id;
  final int courseId;
  final String courseName;
  final String title;
  final String description;
  final String rawDescription;
  final String? deadline;
  final bool isOverdue;
  final int maxScore;
  final bool allowResubmit;
  final String? attachmentUrl;
  final LmsSubmissionItem? submission;

  const LmsAssignmentItem({
    required this.id,
    required this.courseId,
    required this.courseName,
    required this.title,
    required this.description,
    this.rawDescription = '',
    this.deadline,
    required this.isOverdue,
    required this.maxScore,
    required this.allowResubmit,
    this.attachmentUrl,
    this.submission,
  });

  factory LmsAssignmentItem.fromJson(Map<String, dynamic> json) {
    return LmsAssignmentItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      courseId: (json['course_id'] as num?)?.toInt() ?? 0,
      courseName: (json['course_name'] as String?) ?? '',
      title: (json['title'] as String?) ?? '',
      description: (json['description'] as String?) ?? '',
      rawDescription: (json['raw_description'] as String?) ?? '',
      deadline: json['deadline'] as String?,
      isOverdue: (json['is_overdue'] as bool?) ?? false,
      maxScore: (json['max_score'] as num?)?.toInt() ?? 100,
      allowResubmit: (json['allow_resubmit'] as bool?) ?? false,
      attachmentUrl: json['attachment_url'] as String?,
      submission: json['submission'] != null
          ? LmsSubmissionItem.fromJson(
              json['submission'] as Map<String, dynamic>,
            )
          : null,
    );
  }
}

class LmsCoursesOverview {
  final List<LmsCourseItem> courses;
  final List<LmsAssignmentItem> upcomingAssignments;

  const LmsCoursesOverview({
    required this.courses,
    required this.upcomingAssignments,
  });

  factory LmsCoursesOverview.fromJson(Map<String, dynamic> json) {
    final rawCourses = (json['courses'] as List<dynamic>?) ?? [];
    final rawAssignments = (json['upcoming_assignments'] as List<dynamic>?) ?? [];
    return LmsCoursesOverview(
      courses: rawCourses
          .map((e) => LmsCourseItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      upcomingAssignments: rawAssignments
          .map((e) => LmsAssignmentItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class LmsModuleItem {
  final int id;
  final String title;
  final String description;
  final List<LmsMaterialItem> materials;

  const LmsModuleItem({
    required this.id,
    required this.title,
    required this.description,
    required this.materials,
  });

  factory LmsModuleItem.fromJson(Map<String, dynamic> json) {
    final rawMaterials = (json['materials'] as List<dynamic>?) ?? [];
    return LmsModuleItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '',
      description: (json['description'] as String?) ?? '',
      materials: rawMaterials
          .map((e) => LmsMaterialItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class LmsQuizItem {
  final int id;
  final String title;
  final String description;
  final int timeLimit;
  final int passingScore;
  final int maxAttempts;
  final int questionsCount;
  final int attemptsUsed;
  final int remainingAttempts;
  final bool canAttempt;
  final bool isAvailable;
  final double? bestScore;
  final bool isPassed;
  final String? startTime;
  final String? endTime;
  final String? webUrl;

  const LmsQuizItem({
    required this.id,
    required this.title,
    required this.description,
    required this.timeLimit,
    required this.passingScore,
    required this.maxAttempts,
    required this.questionsCount,
    required this.attemptsUsed,
    this.remainingAttempts = 0,
    this.canAttempt = true,
    this.isAvailable = true,
    this.bestScore,
    required this.isPassed,
    this.startTime,
    this.endTime,
    this.webUrl,
  });

  factory LmsQuizItem.fromJson(Map<String, dynamic> json) {
    return LmsQuizItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '',
      description: (json['description'] as String?) ?? '',
      timeLimit: (json['time_limit'] as num?)?.toInt() ?? 0,
      passingScore: (json['passing_score'] as num?)?.toInt() ?? 70,
      maxAttempts: (json['max_attempts'] as num?)?.toInt() ?? 1,
      questionsCount: (json['questions_count'] as num?)?.toInt() ?? 0,
      attemptsUsed: (json['attempts_used'] as num?)?.toInt() ?? 0,
      remainingAttempts: (json['remaining_attempts'] as num?)?.toInt() ?? 0,
      canAttempt: (json['can_attempt'] as bool?) ?? true,
      isAvailable: (json['is_available'] as bool?) ?? true,
      bestScore: (json['best_score'] as num?)?.toDouble(),
      isPassed: (json['is_passed'] as bool?) ?? false,
      startTime: json['start_time'] as String?,
      endTime: json['end_time'] as String?,
      webUrl: json['web_url'] as String?,
    );
  }
}

class LmsQuizOption {
  final String key;
  final String? prefix;
  final String label;

  const LmsQuizOption({
    required this.key,
    this.prefix,
    required this.label,
  });

  factory LmsQuizOption.fromJson(Map<String, dynamic> json) {
    return LmsQuizOption(
      key: (json['key'] as String?) ?? '',
      prefix: json['prefix'] as String?,
      label: (json['label'] as String?) ?? '',
    );
  }
}

class LmsQuizQuestionItem {
  final int id;
  final String question;
  final String questionType;
  final String? imageUrl;
  final String? videoUrl;
  final List<LmsQuizOption> options;
  final String? savedAnswer;

  const LmsQuizQuestionItem({
    required this.id,
    required this.question,
    required this.questionType,
    this.imageUrl,
    this.videoUrl,
    required this.options,
    this.savedAnswer,
  });

  factory LmsQuizQuestionItem.fromJson(Map<String, dynamic> json) {
    final rawOpts = (json['options'] as List<dynamic>?) ?? [];
    return LmsQuizQuestionItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      question: (json['question'] as String?) ?? '',
      questionType: (json['question_type'] as String?) ?? 'multiple_choice',
      imageUrl: json['image_url'] as String?,
      videoUrl: json['video_url'] as String?,
      options: rawOpts
          .map((e) => LmsQuizOption.fromJson(e as Map<String, dynamic>))
          .toList(),
      savedAnswer: json['saved_answer'] as String?,
    );
  }
}

class LmsQuizSession {
  final int attemptId;
  final String quizTitle;
  final int timeLimit;
  final int? remainingSeconds;
  final int passingScore;
  final List<LmsQuizQuestionItem> questions;

  const LmsQuizSession({
    required this.attemptId,
    required this.quizTitle,
    required this.timeLimit,
    this.remainingSeconds,
    required this.passingScore,
    required this.questions,
  });

  factory LmsQuizSession.fromJson(Map<String, dynamic> json) {
    final rawQs = (json['questions'] as List<dynamic>?) ?? [];
    return LmsQuizSession(
      attemptId: (json['attempt_id'] as num?)?.toInt() ?? 0,
      quizTitle: (json['quiz_title'] as String?) ?? '',
      timeLimit: (json['time_limit'] as num?)?.toInt() ?? 0,
      remainingSeconds: (json['remaining_seconds'] as num?)?.toInt(),
      passingScore: (json['passing_score'] as num?)?.toInt() ?? 70,
      questions: rawQs
          .map((e) => LmsQuizQuestionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class LmsQuizResult {
  final double score;
  final int passingScore;
  final bool isPassed;
  final bool showResult;
  final int remainingAttempts;
  final String message;

  const LmsQuizResult({
    required this.score,
    required this.passingScore,
    required this.isPassed,
    required this.showResult,
    required this.remainingAttempts,
    required this.message,
  });

  factory LmsQuizResult.fromJson(Map<String, dynamic> json, String message) {
    return LmsQuizResult(
      score: (json['score'] as num?)?.toDouble() ?? 0.0,
      passingScore: (json['passing_score'] as num?)?.toInt() ?? 70,
      isPassed: (json['is_passed'] as bool?) ?? false,
      showResult: (json['show_result'] as bool?) ?? true,
      remainingAttempts: (json['remaining_attempts'] as num?)?.toInt() ?? 0,
      message: message,
    );
  }
}

class LmsCourseDetail {
  final LmsCourseItem course;
  final List<LmsModuleItem> modules;
  final List<LmsMaterialItem> materials;
  final List<LmsAssignmentItem> assignments;
  final List<LmsQuizItem> quizzes;

  const LmsCourseDetail({
    required this.course,
    required this.modules,
    required this.materials,
    required this.assignments,
    this.quizzes = const [],
  });

  factory LmsCourseDetail.fromJson(Map<String, dynamic> json) {
    final rawModules = (json['modules'] as List<dynamic>?) ?? [];
    final rawMaterials = (json['materials'] as List<dynamic>?) ?? [];
    final rawAssignments = (json['assignments'] as List<dynamic>?) ?? [];
    final rawQuizzes = (json['quizzes'] as List<dynamic>?) ?? [];
    return LmsCourseDetail(
      course: LmsCourseItem.fromJson(
        (json['course'] as Map<String, dynamic>?) ?? {},
      ),
      modules: rawModules
          .map((e) => LmsModuleItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      materials: rawMaterials
          .map((e) => LmsMaterialItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      assignments: rawAssignments
          .map((e) => LmsAssignmentItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      quizzes: rawQuizzes
          .map((e) => LmsQuizItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class LmsMeetingAttendee {
  final int userId;
  final String name;
  final String role;
  final bool raiseHand;
  final String mood;
  final String moodLabel;
  final String moodIcon;

  const LmsMeetingAttendee({
    required this.userId,
    required this.name,
    required this.role,
    required this.raiseHand,
    required this.mood,
    required this.moodLabel,
    required this.moodIcon,
  });

  factory LmsMeetingAttendee.fromJson(Map<String, dynamic> json) {
    return LmsMeetingAttendee(
      userId: (json['user_id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '-').toString(),
      role: (json['role'] ?? 'siswa').toString(),
      raiseHand: json['raise_hand'] == true,
      mood: (json['mood'] ?? 'semangat').toString(),
      moodLabel: (json['mood_label'] ?? 'Semangat').toString(),
      moodIcon: (json['mood_icon'] ?? '🔥').toString(),
    );
  }
}

class LmsMeetingChat {
  final String id;
  final int senderId;
  final String senderName;
  final String senderRole;
  final String text;
  final String time;
  final bool isPrivate;

  const LmsMeetingChat({
    required this.id,
    required this.senderId,
    required this.senderName,
    required this.senderRole,
    required this.text,
    required this.time,
    required this.isPrivate,
  });

  factory LmsMeetingChat.fromJson(Map<String, dynamic> json) {
    return LmsMeetingChat(
      id: (json['id'] ?? '').toString(),
      senderId: (json['sender_id'] as num?)?.toInt() ?? 0,
      senderName: (json['sender_name'] ?? '-').toString(),
      senderRole: (json['sender_role'] ?? 'siswa').toString(),
      text: (json['text'] ?? '').toString(),
      time: (json['time'] ?? '').toString(),
      isPrivate: json['is_private'] == true,
    );
  }
}

class LmsMeetingSyncState {
  final bool isActive;
  final List<LmsMeetingAttendee> attendees;
  final List<LmsMeetingChat> chats;

  const LmsMeetingSyncState({
    required this.isActive,
    required this.attendees,
    required this.chats,
  });

  factory LmsMeetingSyncState.fromJson(Map<String, dynamic> json) {
    final rawAttendees = (json['attendees'] as List?) ?? const [];
    final rawChats = (json['chats'] as List?) ?? const [];
    return LmsMeetingSyncState(
      isActive: json['is_active'] != false,
      attendees: rawAttendees
          .map((e) => LmsMeetingAttendee.fromJson(e as Map<String, dynamic>))
          .toList(),
      chats: rawChats
          .map((e) => LmsMeetingChat.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class LmsMeetingJoinData {
  final int courseId;
  final String courseTitle;
  final String teacherName;
  final int teacherUserId;
  final String agoraAppId;
  final String agoraChannel;
  final String agoraToken;
  final int agoraUid;
  final String studentName;
  final LmsMeetingSyncState state;

  const LmsMeetingJoinData({
    required this.courseId,
    required this.courseTitle,
    required this.teacherName,
    required this.teacherUserId,
    required this.agoraAppId,
    required this.agoraChannel,
    required this.agoraToken,
    required this.agoraUid,
    required this.studentName,
    required this.state,
  });

  factory LmsMeetingJoinData.fromJson(Map<String, dynamic> json) {
    return LmsMeetingJoinData(
      courseId: (json['course_id'] as num?)?.toInt() ?? 0,
      courseTitle: (json['course_title'] ?? 'PembdaTEMU').toString(),
      teacherName: (json['teacher_name'] ?? 'Guru').toString(),
      teacherUserId: (json['teacher_user_id'] as num?)?.toInt() ?? 0,
      agoraAppId: (json['agora_app_id'] ?? '').toString(),
      agoraChannel: (json['agora_channel'] ?? '').toString(),
      agoraToken: (json['agora_token'] ?? '').toString(),
      agoraUid: (json['agora_uid'] as num?)?.toInt() ?? 0,
      studentName: (json['student_name'] ?? 'Siswa').toString(),
      state: LmsMeetingSyncState.fromJson(
        (json['state'] as Map<String, dynamic>?) ?? {},
      ),
    );
  }
}

class LmsDiscussionItem {
  final int id;
  final String title;
  final String content;
  final String type;
  final String typeLabel;
  final bool isPinned;
  final bool isLocked;
  final bool isResolved;
  final int repliesCount;
  final String authorName;
  final String authorRole;
  final bool isMine;
  final String createdAt;
  final String? lastReplyBy;
  final String? lastReplyAt;

  const LmsDiscussionItem({
    required this.id,
    required this.title,
    required this.content,
    required this.type,
    required this.typeLabel,
    required this.isPinned,
    required this.isLocked,
    required this.isResolved,
    required this.repliesCount,
    required this.authorName,
    required this.authorRole,
    required this.isMine,
    required this.createdAt,
    this.lastReplyBy,
    this.lastReplyAt,
  });

  factory LmsDiscussionItem.fromJson(Map<String, dynamic> json) {
    return LmsDiscussionItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] ?? '').toString(),
      content: (json['content'] ?? '').toString(),
      type: (json['type'] ?? 'discussion').toString(),
      typeLabel: (json['type_label'] ?? 'Diskusi').toString(),
      isPinned: json['is_pinned'] == true,
      isLocked: json['is_locked'] == true,
      isResolved: json['is_resolved'] == true,
      repliesCount: (json['replies_count'] as num?)?.toInt() ?? 0,
      authorName: (json['author_name'] ?? 'Pengguna').toString(),
      authorRole: (json['author_role'] ?? 'siswa').toString(),
      isMine: json['is_mine'] == true,
      createdAt: (json['created_at'] ?? '').toString(),
      lastReplyBy: json['last_reply_by'] as String?,
      lastReplyAt: json['last_reply_at'] as String?,
    );
  }
}

class LmsDiscussionReplyItem {
  final int id;
  final String authorName;
  final String authorRole;
  final String content;
  final bool isBestAnswer;
  final bool isTeacherVerified;
  final bool isMine;
  final String createdAt;
  final List<LmsDiscussionReplyItem> children;

  const LmsDiscussionReplyItem({
    required this.id,
    required this.authorName,
    required this.authorRole,
    required this.content,
    required this.isBestAnswer,
    required this.isTeacherVerified,
    required this.isMine,
    required this.createdAt,
    this.children = const [],
  });

  factory LmsDiscussionReplyItem.fromJson(Map<String, dynamic> json) {
    final rawChildren = (json['children'] as List?) ?? const [];
    return LmsDiscussionReplyItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      authorName: (json['author_name'] ?? 'Pengguna').toString(),
      authorRole: (json['author_role'] ?? 'siswa').toString(),
      content: (json['content'] ?? '').toString(),
      isBestAnswer: json['is_best_answer'] == true,
      isTeacherVerified: json['is_teacher_verified'] == true,
      isMine: json['is_mine'] == true,
      createdAt: (json['created_at'] ?? '').toString(),
      children: rawChildren
          .map((e) => LmsDiscussionReplyItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class LmsDiscussionDetailData {
  final LmsDiscussionItem discussion;
  final List<LmsDiscussionReplyItem> replies;

  const LmsDiscussionDetailData({
    required this.discussion,
    required this.replies,
  });

  factory LmsDiscussionDetailData.fromJson(Map<String, dynamic> json) {
    final rawReplies = (json['replies'] as List?) ?? const [];
    return LmsDiscussionDetailData(
      discussion: LmsDiscussionItem.fromJson(
        (json['discussion'] as Map<String, dynamic>?) ?? const {},
      ),
      replies: rawReplies
          .map((e) => LmsDiscussionReplyItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
