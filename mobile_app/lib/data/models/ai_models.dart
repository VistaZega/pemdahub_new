class AiConversation {
  final int id;
  final String mode;
  final String title;
  final String updatedAt;

  const AiConversation({
    required this.id,
    required this.mode,
    required this.title,
    required this.updatedAt,
  });

  factory AiConversation.fromJson(Map<String, dynamic> json) {
    return AiConversation(
      id: (json['id'] as num?)?.toInt() ?? 0,
      mode: (json['mode'] as String?) ?? 'tutor',
      title: (json['title'] as String?) ?? 'Percakapan AI',
      updatedAt: (json['updated_at'] as String?) ?? '',
    );
  }
}

class AiMessageItem {
  final int id;
  final String sender;
  final String message;
  final String? imageUrl;
  final String createdAt;

  const AiMessageItem({
    required this.id,
    required this.sender,
    required this.message,
    this.imageUrl,
    required this.createdAt,
  });

  bool get isStudent => sender == 'student';

  factory AiMessageItem.fromJson(Map<String, dynamic> json) {
    return AiMessageItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      sender: (json['sender'] as String?) ?? 'ai',
      message: (json['message'] as String?) ?? '',
      imageUrl: json['image_url'] as String?,
      createdAt: (json['created_at'] as String?) ?? '',
    );
  }
}

class AiUsageInfo {
  final int used;
  final int limit;
  final int remaining;

  const AiUsageInfo({
    required this.used,
    required this.limit,
    required this.remaining,
  });

  factory AiUsageInfo.fromJson(Map<String, dynamic> json) {
    final used = (json['used'] as num?)?.toInt() ?? 0;
    final limit = (json['limit'] as num?)?.toInt() ?? 20;
    final remaining =
        (json['remaining'] as num?)?.toInt() ?? (limit - used).clamp(0, limit);
    return AiUsageInfo(used: used, limit: limit, remaining: remaining);
  }
}

class AiOverviewData {
  final List<AiConversation> conversations;
  final AiConversation? activeConversation;
  final List<AiMessageItem> messages;
  final AiUsageInfo usage;

  const AiOverviewData({
    required this.conversations,
    this.activeConversation,
    required this.messages,
    required this.usage,
  });

  factory AiOverviewData.fromJson(Map<String, dynamic> json) {
    final rawConvs = (json['conversations'] as List<dynamic>?) ?? [];
    final rawMsgs = (json['messages'] as List<dynamic>?) ?? [];
    return AiOverviewData(
      conversations: rawConvs
          .map((e) => AiConversation.fromJson(e as Map<String, dynamic>))
          .toList(),
      activeConversation: json['active_conversation'] != null
          ? AiConversation.fromJson(
              json['active_conversation'] as Map<String, dynamic>,
            )
          : null,
      messages: rawMsgs
          .map((e) => AiMessageItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      usage: AiUsageInfo.fromJson(
        (json['usage'] as Map<String, dynamic>?) ?? {},
      ),
    );
  }
}
