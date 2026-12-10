class SimLabRoomSummary {
  final String key;
  final String code;
  final String name;
  final String subtitle;
  final String colorHex;
  final int count;

  const SimLabRoomSummary({
    required this.key,
    required this.code,
    required this.name,
    required this.subtitle,
    required this.colorHex,
    required this.count,
  });

  factory SimLabRoomSummary.fromJson(Map<String, dynamic> json) {
    return SimLabRoomSummary(
      key: (json['key'] ?? '').toString(),
      code: (json['code'] ?? '').toString(),
      name: (json['name'] ?? '').toString(),
      subtitle: (json['subtitle'] ?? '').toString(),
      colorHex: (json['color'] ?? '#0369a1').toString(),
      count: (json['count'] as num?)?.toInt() ?? 0,
    );
  }
}

class SimLabTheoryChallenge {
  final String law;
  final String theory;
  final String formula;
  final String variables;
  final String challengeQ;
  final List<String> options;
  final int answerIdx;
  final String solution;

  const SimLabTheoryChallenge({
    required this.law,
    required this.theory,
    required this.formula,
    required this.variables,
    required this.challengeQ,
    required this.options,
    required this.answerIdx,
    required this.solution,
  });

  factory SimLabTheoryChallenge.fromJson(Map<String, dynamic> json) {
    final rawOpts = (json['options'] as List<dynamic>?) ?? const [];
    return SimLabTheoryChallenge(
      law: (json['law'] ?? '').toString(),
      theory: (json['theory'] ?? '').toString(),
      formula: (json['formula'] ?? '').toString(),
      variables: (json['variables'] ?? '').toString(),
      challengeQ: (json['challenge_q'] ?? '').toString(),
      options: rawOpts.map((e) => e.toString()).toList(),
      answerIdx: (json['answer_idx'] as num?)?.toInt() ?? 0,
      solution: (json['solution'] ?? '').toString(),
    );
  }
}

class SimLabItem {
  final int id;
  final String slug;
  final String title;
  final String subjectName;
  final String category;
  final String disciplineKey;
  final String disciplineLabel;
  final String engineType;
  final bool isVisualBoard;
  final bool isAiCustom;
  final String accentColorHex;
  final String description;
  final String? engineUrl;
  final String? customHtml;
  final List<String> sopSteps;
  final SimLabTheoryChallenge theoryAndChallenge;
  final bool challengeCompleted;

  const SimLabItem({
    required this.id,
    required this.slug,
    required this.title,
    required this.subjectName,
    required this.category,
    required this.disciplineKey,
    required this.disciplineLabel,
    required this.engineType,
    required this.isVisualBoard,
    required this.isAiCustom,
    required this.accentColorHex,
    required this.description,
    required this.engineUrl,
    required this.customHtml,
    required this.sopSteps,
    required this.theoryAndChallenge,
    required this.challengeCompleted,
  });

  SimLabItem copyWith({
    String? customHtml,
    bool? challengeCompleted,
  }) {
    return SimLabItem(
      id: id,
      slug: slug,
      title: title,
      subjectName: subjectName,
      category: category,
      disciplineKey: disciplineKey,
      disciplineLabel: disciplineLabel,
      engineType: engineType,
      isVisualBoard: isVisualBoard,
      isAiCustom: isAiCustom,
      accentColorHex: accentColorHex,
      description: description,
      engineUrl: engineUrl,
      customHtml: customHtml ?? this.customHtml,
      sopSteps: sopSteps,
      theoryAndChallenge: theoryAndChallenge,
      challengeCompleted: challengeCompleted ?? this.challengeCompleted,
    );
  }

  factory SimLabItem.fromJson(Map<String, dynamic> json) {
    final rawSop = (json['sop_steps'] as List<dynamic>?) ?? const [];
    final rawTc = (json['theory_and_challenge'] as Map<String, dynamic>?) ?? const {};
    return SimLabItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      slug: (json['slug'] ?? '').toString(),
      title: (json['title'] ?? '').toString(),
      subjectName: (json['subject_name'] ?? '').toString(),
      category: (json['category'] ?? '').toString(),
      disciplineKey: (json['discipline_key'] ?? 'fisika').toString(),
      disciplineLabel: (json['discipline_label'] ?? '').toString(),
      engineType: (json['engine_type'] ?? '').toString(),
      isVisualBoard: json['is_visual_board'] == true,
      isAiCustom: json['is_ai_custom'] == true,
      accentColorHex: (json['accent_color'] ?? '#0284c7').toString(),
      description: (json['description'] ?? '').toString(),
      engineUrl: json['engine_url']?.toString(),
      customHtml: json['custom_html']?.toString(),
      sopSteps: rawSop.map((e) => e.toString()).toList(),
      theoryAndChallenge: SimLabTheoryChallenge.fromJson(rawTc),
      challengeCompleted: json['challenge_completed'] == true,
    );
  }
}

class SimLabOverviewData {
  final List<SimLabRoomSummary> rooms;
  final List<SimLabItem> visualBoards;
  final List<SimLabItem> labs;
  final int totalCount;

  const SimLabOverviewData({
    required this.rooms,
    required this.visualBoards,
    required this.labs,
    required this.totalCount,
  });

  factory SimLabOverviewData.fromJson(Map<String, dynamic> json) {
    final rawRooms = (json['rooms'] as List<dynamic>?) ?? const [];
    final rawBoards = (json['visual_boards'] as List<dynamic>?) ?? const [];
    final rawLabs = (json['labs'] as List<dynamic>?) ?? const [];

    return SimLabOverviewData(
      rooms: rawRooms
          .map((e) => SimLabRoomSummary.fromJson(e as Map<String, dynamic>))
          .toList(),
      visualBoards: rawBoards
          .map((e) => SimLabItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      labs: rawLabs
          .map((e) => SimLabItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      totalCount: (json['total_count'] as num?)?.toInt() ?? rawLabs.length,
    );
  }
}

class SimLabChallengeResult {
  final bool correct;
  final bool alreadyCompleted;
  final int pointsAwarded;
  final String solution;

  const SimLabChallengeResult({
    required this.correct,
    required this.alreadyCompleted,
    required this.pointsAwarded,
    required this.solution,
  });

  factory SimLabChallengeResult.fromJson(Map<String, dynamic> json) {
    return SimLabChallengeResult(
      correct: json['correct'] == true,
      alreadyCompleted: json['already_completed'] == true,
      pointsAwarded: (json['points_awarded'] as num?)?.toInt() ?? 0,
      solution: (json['solution'] ?? '').toString(),
    );
  }
}
