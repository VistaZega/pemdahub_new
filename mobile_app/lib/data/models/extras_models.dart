class FoundationLetterItem {
  final int id;
  final String letterNumber;
  final String title;
  final String category;
  final String effectiveDateLabel;
  final String? deadlineDateLabel;
  final String signatoryName;
  final String signatoryPosition;
  final bool isRead;
  final String? verificationUrl;
  final String? qrCodeUrl;

  const FoundationLetterItem({
    required this.id,
    required this.letterNumber,
    required this.title,
    required this.category,
    required this.effectiveDateLabel,
    this.deadlineDateLabel,
    required this.signatoryName,
    required this.signatoryPosition,
    required this.isRead,
    this.verificationUrl,
    this.qrCodeUrl,
  });

  FoundationLetterItem copyWith({bool? isRead}) {
    return FoundationLetterItem(
      id: id,
      letterNumber: letterNumber,
      title: title,
      category: category,
      effectiveDateLabel: effectiveDateLabel,
      deadlineDateLabel: deadlineDateLabel,
      signatoryName: signatoryName,
      signatoryPosition: signatoryPosition,
      isRead: isRead ?? this.isRead,
      verificationUrl: verificationUrl,
      qrCodeUrl: qrCodeUrl,
    );
  }

  factory FoundationLetterItem.fromJson(Map<String, dynamic> json) {
    return FoundationLetterItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      letterNumber: (json['letter_number'] as String?) ?? '-',
      title: (json['title'] as String?) ?? 'Surat Edaran',
      category: (json['category'] as String?) ?? 'Umum',
      effectiveDateLabel: (json['effective_date_label'] as String?) ?? '-',
      deadlineDateLabel: json['deadline_date_label'] as String?,
      signatoryName: (json['signatory_name'] as String?) ?? '-',
      signatoryPosition: (json['signatory_position'] as String?) ?? '',
      isRead: json['is_read'] == true,
      verificationUrl: json['verification_url'] as String?,
      qrCodeUrl: json['qr_code_url'] as String?,
    );
  }
}

class FoundationLetterDetail {
  final int id;
  final String letterNumber;
  final String title;
  final String category;
  final String content;
  final String effectiveDateLabel;
  final String? deadlineDateLabel;
  final String signatoryName;
  final String signatoryPosition;
  final String? verificationUrl;
  final String? qrCodeUrl;

  const FoundationLetterDetail({
    required this.id,
    required this.letterNumber,
    required this.title,
    required this.category,
    required this.content,
    required this.effectiveDateLabel,
    this.deadlineDateLabel,
    required this.signatoryName,
    required this.signatoryPosition,
    this.verificationUrl,
    this.qrCodeUrl,
  });

  factory FoundationLetterDetail.fromJson(Map<String, dynamic> json) {
    return FoundationLetterDetail(
      id: (json['id'] as num?)?.toInt() ?? 0,
      letterNumber: (json['letter_number'] as String?) ?? '-',
      title: (json['title'] as String?) ?? 'Surat Edaran',
      category: (json['category'] as String?) ?? 'Umum',
      content: (json['content'] as String?) ?? '',
      effectiveDateLabel: (json['effective_date_label'] as String?) ?? '-',
      deadlineDateLabel: json['deadline_date_label'] as String?,
      signatoryName: (json['signatory_name'] as String?) ?? '-',
      signatoryPosition: (json['signatory_position'] as String?) ?? '',
      verificationUrl: json['verification_url'] as String?,
      qrCodeUrl: json['qr_code_url'] as String?,
    );
  }
}

class LeaderboardEntry {
  final int rank;
  final int userId;
  final String name;
  final String subtitle;
  final String? avatarUrl;
  final int totalPoints;
  final String levelName;
  final int badgesCount;
  final bool isMe;

  const LeaderboardEntry({
    required this.rank,
    required this.userId,
    required this.name,
    required this.subtitle,
    this.avatarUrl,
    required this.totalPoints,
    required this.levelName,
    required this.badgesCount,
    this.isMe = false,
  });

  factory LeaderboardEntry.fromJson(Map<String, dynamic> json) {
    return LeaderboardEntry(
      rank: (json['rank'] as num?)?.toInt() ?? 0,
      userId: (json['user_id'] as num?)?.toInt() ?? 0,
      name: (json['name'] as String?) ?? '-',
      subtitle: (json['subtitle'] as String?) ?? '',
      avatarUrl: json['avatar_url'] as String?,
      totalPoints: (json['total_points'] as num?)?.toInt() ?? 0,
      levelName: (json['level_name'] as String?) ?? 'Newbie',
      badgesCount: (json['badges_count'] as num?)?.toInt() ?? 0,
      isMe: json['is_me'] == true,
    );
  }
}

class HallOfFameData {
  final bool enabled;
  final String? message;
  final int? myRanking;
  final int myPoints;
  final String myLevelName;
  final List<LeaderboardEntry> topStudents;
  final List<LeaderboardEntry> topTeachers;

  const HallOfFameData({
    required this.enabled,
    this.message,
    this.myRanking,
    this.myPoints = 0,
    this.myLevelName = 'Newbie',
    required this.topStudents,
    required this.topTeachers,
  });

  factory HallOfFameData.fromJson(Map<String, dynamic> json) {
    return HallOfFameData(
      enabled: json['enabled'] != false,
      message: json['message'] as String?,
      myRanking: (json['my_ranking'] as num?)?.toInt(),
      myPoints: (json['my_points'] as num?)?.toInt() ?? 0,
      myLevelName: (json['my_level_name'] as String?) ?? 'Newbie',
      topStudents: ((json['top_students'] as List<dynamic>?) ?? [])
          .map((e) => LeaderboardEntry.fromJson(e as Map<String, dynamic>))
          .toList(),
      topTeachers: ((json['top_teachers'] as List<dynamic>?) ?? [])
          .map((e) => LeaderboardEntry.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class SurveyBriefItem {
  final int id;
  final String title;
  final String? description;
  final int questionsCount;
  final String? endDateLabel;
  final String? submittedAt;

  const SurveyBriefItem({
    required this.id,
    required this.title,
    this.description,
    this.questionsCount = 0,
    this.endDateLabel,
    this.submittedAt,
  });

  factory SurveyBriefItem.fromJson(Map<String, dynamic> json) {
    return SurveyBriefItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '-',
      description: json['description'] as String?,
      questionsCount: (json['questions_count'] as num?)?.toInt() ?? 0,
      endDateLabel: json['end_date_label'] as String?,
      submittedAt: json['submitted_at'] as String?,
    );
  }
}

class SurveysOverviewData {
  final List<SurveyBriefItem> available;
  final List<SurveyBriefItem> completed;

  const SurveysOverviewData({
    required this.available,
    required this.completed,
  });

  factory SurveysOverviewData.fromJson(Map<String, dynamic> json) {
    return SurveysOverviewData(
      available: ((json['available'] as List<dynamic>?) ?? [])
          .map((e) => SurveyBriefItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      completed: ((json['completed'] as List<dynamic>?) ?? [])
          .map((e) => SurveyBriefItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class SurveyQuestionItem {
  final int id;
  final String questionText;
  final String type;
  final String scaleType;
  final int order;

  const SurveyQuestionItem({
    required this.id,
    required this.questionText,
    required this.type,
    required this.scaleType,
    required this.order,
  });

  factory SurveyQuestionItem.fromJson(Map<String, dynamic> json) {
    return SurveyQuestionItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      questionText: (json['question_text'] as String?) ?? '',
      type: (json['type'] as String?) ?? 'scale',
      scaleType: (json['scale_type'] as String?) ?? 'likert_5',
      order: (json['order'] as num?)?.toInt() ?? 0,
    );
  }
}

class SurveyTakeData {
  final int id;
  final String title;
  final String? description;
  final String? endDateLabel;
  final List<SurveyQuestionItem> questions;

  const SurveyTakeData({
    required this.id,
    required this.title,
    this.description,
    this.endDateLabel,
    required this.questions,
  });

  factory SurveyTakeData.fromJson(Map<String, dynamic> json) {
    return SurveyTakeData(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '-',
      description: json['description'] as String?,
      endDateLabel: json['end_date_label'] as String?,
      questions: ((json['questions'] as List<dynamic>?) ?? [])
          .map((e) => SurveyQuestionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class OsisCandidateItem {
  final int id;
  final int candidateNumber;
  final String leaderName;
  final String? leaderClass;
  final String? viceName;
  final String? secretaryName;
  final String? treasurerName;
  final String? quoteSlogan;
  final String? vision;
  final List<String> mission;
  final List<String> workPrograms;
  final String photoUrl;
  final int? voteCount;
  final double? votePercentage;
  final bool isWinner;

  const OsisCandidateItem({
    required this.id,
    required this.candidateNumber,
    required this.leaderName,
    this.leaderClass,
    this.viceName,
    this.secretaryName,
    this.treasurerName,
    this.quoteSlogan,
    this.vision,
    required this.mission,
    required this.workPrograms,
    required this.photoUrl,
    this.voteCount,
    this.votePercentage,
    this.isWinner = false,
  });

  factory OsisCandidateItem.fromJson(Map<String, dynamic> json) {
    return OsisCandidateItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      candidateNumber: (json['candidate_number'] as num?)?.toInt() ?? 1,
      leaderName: (json['leader_name'] as String?) ?? '-',
      leaderClass: json['leader_class'] as String?,
      viceName: json['vice_name'] as String?,
      secretaryName: json['secretary_name'] as String?,
      treasurerName: json['treasurer_name'] as String?,
      quoteSlogan: json['quote_slogan'] as String?,
      vision: json['vision'] as String?,
      mission: ((json['mission'] as List<dynamic>?) ?? [])
          .map((e) => e.toString())
          .toList(),
      workPrograms: ((json['work_programs'] as List<dynamic>?) ?? [])
          .map((e) => e.toString())
          .toList(),
      photoUrl: (json['photo_url'] as String?) ?? '',
      voteCount: (json['vote_count'] as num?)?.toInt(),
      votePercentage: (json['vote_percentage'] as num?)?.toDouble(),
      isWinner: json['is_winner'] == true,
    );
  }
}

class OsisElectionDetail {
  final int id;
  final String title;
  final String period;
  final String? themeTagline;
  final String? description;
  final String schoolName;
  final String status;
  final bool isVotingOpen;
  final bool isClosed;
  final bool showResults;
  final String? startTimeLabel;
  final String? endTimeLabel;
  final int totalVoters;
  final int totalVotes;
  final double turnoutPercentage;

  const OsisElectionDetail({
    required this.id,
    required this.title,
    required this.period,
    this.themeTagline,
    this.description,
    required this.schoolName,
    required this.status,
    required this.isVotingOpen,
    required this.isClosed,
    required this.showResults,
    this.startTimeLabel,
    this.endTimeLabel,
    this.totalVoters = 0,
    this.totalVotes = 0,
    this.turnoutPercentage = 0,
  });

  factory OsisElectionDetail.fromJson(Map<String, dynamic> json) {
    return OsisElectionDetail(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? 'Pemilihan OSIS',
      period: (json['period'] as String?) ?? '',
      themeTagline: json['theme_tagline'] as String?,
      description: json['description'] as String?,
      schoolName: (json['school_name'] as String?) ?? 'Perguruan Pembda',
      status: (json['status'] as String?) ?? '',
      isVotingOpen: json['is_voting_open'] == true,
      isClosed: json['is_closed'] == true,
      showResults: json['show_results'] == true,
      startTimeLabel: json['start_time_label'] as String?,
      endTimeLabel: json['end_time_label'] as String?,
      totalVoters: (json['total_voters'] as num?)?.toInt() ?? 0,
      totalVotes: (json['total_votes'] as num?)?.toInt() ?? 0,
      turnoutPercentage: (json['turnout_percentage'] as num?)?.toDouble() ?? 0,
    );
  }
}

class OsisVoterStatus {
  final bool hasVoted;
  final String? voteToken;
  final String? votedAtLabel;

  const OsisVoterStatus({
    this.hasVoted = false,
    this.voteToken,
    this.votedAtLabel,
  });

  factory OsisVoterStatus.fromJson(Map<String, dynamic> json) {
    return OsisVoterStatus(
      hasVoted: json['has_voted'] == true,
      voteToken: json['vote_token'] as String?,
      votedAtLabel: json['voted_at_label'] as String?,
    );
  }
}

class OsisOverviewData {
  final OsisElectionDetail? election;
  final OsisVoterStatus voter;
  final List<OsisCandidateItem> candidates;

  const OsisOverviewData({
    this.election,
    required this.voter,
    required this.candidates,
  });

  factory OsisOverviewData.fromJson(Map<String, dynamic> json) {
    return OsisOverviewData(
      election: json['election'] != null
          ? OsisElectionDetail.fromJson(
              json['election'] as Map<String, dynamic>,
            )
          : null,
      voter: OsisVoterStatus.fromJson(
        (json['voter'] as Map<String, dynamic>?) ?? {},
      ),
      candidates: ((json['candidates'] as List<dynamic>?) ?? [])
          .map((e) => OsisCandidateItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class OsisVoteReceipt {
  final String message;
  final String? voteToken;
  final int candidateNumber;
  final String candidateName;
  final String votedAt;

  const OsisVoteReceipt({
    required this.message,
    this.voteToken,
    required this.candidateNumber,
    required this.candidateName,
    required this.votedAt,
  });
}

class StudentAccountInfo {
  final int id;
  final String name;
  final String username;
  final String email;
  final String role;
  final String nis;
  final String nisn;
  final String schoolName;
  final String classroomName;
  final String majorName;
  final String? avatarUrl;
  final bool mustChangePassword;

  const StudentAccountInfo({
    required this.id,
    required this.name,
    required this.username,
    required this.email,
    required this.role,
    required this.nis,
    required this.nisn,
    required this.schoolName,
    required this.classroomName,
    required this.majorName,
    this.avatarUrl,
    this.mustChangePassword = false,
  });

  factory StudentAccountInfo.fromJson(Map<String, dynamic> json) {
    return StudentAccountInfo(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] as String?) ?? '-',
      username: (json['username'] as String?) ?? '',
      email: (json['email'] as String?) ?? '',
      role: (json['role'] as String?) ?? 'siswa',
      nis: (json['nis'] as String?) ?? '',
      nisn: (json['nisn'] as String?) ?? '',
      schoolName: (json['school_name'] as String?) ?? '',
      classroomName: (json['classroom_name'] as String?) ?? '',
      majorName: (json['major_name'] as String?) ?? '',
      avatarUrl: json['avatar_url'] as String?,
      mustChangePassword: json['must_change_password'] == true,
    );
  }
}
