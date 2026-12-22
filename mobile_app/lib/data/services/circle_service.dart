import 'dart:convert';

import '../../core/network/api_client.dart';
import '../models/circle_models.dart';

class CircleService {
  static Future<CircleFeedPage> getFeed({
    int page = 1,
    String tab = 'all',
    int? communityId,
    String? query,
  }) async {
    final params = <String>[
      'page=$page',
      'tab=${Uri.encodeQueryComponent(tab)}',
      if (communityId != null && communityId > 0) 'community_id=$communityId',
      if (query != null && query.trim().isNotEmpty)
        'q=${Uri.encodeQueryComponent(query.trim())}',
    ];
    final response = await ApiClient.get('/circle/feed?${params.join('&')}');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return CircleFeedPage.fromJson(data);
  }

  static Future<List<CircleCommunityItem>> getCommunities() async {
    final response = await ApiClient.get('/circle/communities');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    final raw = (data['communities'] as List?) ?? const [];
    return raw
        .map((e) => CircleCommunityItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<CircleCommunityItem> joinCommunity(int communityId) async {
    final response =
        await ApiClient.post('/circle/communities/$communityId/join');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return CircleCommunityItem.fromJson(
      (data['community'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<CircleCommunityItem> leaveCommunity(int communityId) async {
    final response =
        await ApiClient.post('/circle/communities/$communityId/leave');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return CircleCommunityItem.fromJson(
      (data['community'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<CirclePostItem> createPost({
    required String mode,
    String? title,
    String? content,
    int? communityId,
    String? moodEmoji,
    String? moodText,
    String? imagePath,
    String? pollQuestion,
    List<String>? pollOptions,
    String? battleATitle,
    String? battleBTitle,
    String? riddleAnswer,
    String? riddleHint,
  }) async {
    final fields = <String, String>{
      'mode': mode,
      if (title != null && title.trim().isNotEmpty) 'title': title.trim(),
      if (content != null && content.trim().isNotEmpty) 'content': content.trim(),
      if (communityId != null && communityId > 0)
        'community_id': communityId.toString(),
      if (moodEmoji != null && moodEmoji.isNotEmpty) 'mood_emoji': moodEmoji,
      if (moodText != null && moodText.isNotEmpty) 'mood_text': moodText,
      if (pollQuestion != null && pollQuestion.trim().isNotEmpty)
        'poll_question': pollQuestion.trim(),
      if (pollOptions != null && pollOptions.isNotEmpty)
        'poll_options': jsonEncode(pollOptions),
      if (battleATitle != null && battleATitle.trim().isNotEmpty)
        'battle_a_title': battleATitle.trim(),
      if (battleBTitle != null && battleBTitle.trim().isNotEmpty)
        'battle_b_title': battleBTitle.trim(),
      if (riddleAnswer != null && riddleAnswer.trim().isNotEmpty)
        'riddle_answer': riddleAnswer.trim(),
      if (riddleHint != null && riddleHint.trim().isNotEmpty)
        'riddle_hint': riddleHint.trim(),
    };

    final response = await ApiClient.postMultipart(
      '/circle/posts',
      fields: fields,
      filePath: imagePath,
      fileField: 'media',
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return CirclePostItem.fromJson(
      (data['post'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<void> deletePost(int postId) async {
    await ApiClient.post('/circle/posts/$postId/delete');
  }

  static Future<Map<String, dynamic>> toggleReaction(
    int postId,
    String reactionType,
  ) async {
    final response = await ApiClient.post(
      '/circle/posts/$postId/react',
      body: {'reaction_type': reactionType},
    );
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }

  static Future<List<CircleCommentItem>> getComments(int postId) async {
    final response = await ApiClient.get('/circle/posts/$postId/comments');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    final raw = (data['comments'] as List?) ?? const [];
    return raw
        .map((e) => CircleCommentItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<Map<String, dynamic>> addComment(
    int postId,
    String text,
  ) async {
    final response = await ApiClient.post(
      '/circle/posts/$postId/comments',
      body: {'comment_text': text.trim()},
    );
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }

  static Future<CirclePollItem> votePoll(int pollId, int optionId) async {
    final response = await ApiClient.post(
      '/circle/polls/$pollId/vote',
      body: {'circle_poll_option_id': optionId},
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return CirclePollItem.fromJson(
      (data['poll'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<Map<String, dynamic>> voteBattle(
    int postId,
    String option,
  ) async {
    final response = await ApiClient.post(
      '/circle/posts/$postId/battle-vote',
      body: {'option': option},
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return (data['stats'] as Map<String, dynamic>?) ?? {};
  }

  static Future<Map<String, dynamic>> guessRiddle(
    int postId,
    String guess,
  ) async {
    final response = await ApiClient.post(
      '/circle/posts/$postId/riddle-guess',
      body: {'guess': guess.trim()},
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return {
      'message': (response['message'] ?? '').toString(),
      ...data,
    };
  }

  static Future<CircleWallData> getWall({int? userId}) async {
    final path = userId != null && userId > 0
        ? '/circle/profile/$userId'
        : '/circle/profile';
    final response = await ApiClient.get(path);
    return CircleWallData.fromJson(
      (response['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<void> updateWallProfile({
    String? nickname,
    String? bio,
    String? moodEmoji,
    String? moodText,
    String? stickyNoteText,
    String? themeColor,
  }) async {
    await ApiClient.post(
      '/circle/profile/update',
      body: {
        if (nickname != null) 'nickname': nickname.trim(),
        if (bio != null) 'bio': bio.trim(),
        if (moodEmoji != null) 'mood_emoji': moodEmoji,
        if (moodText != null) 'mood_text': moodText.trim(),
        if (stickyNoteText != null) 'sticky_note_text': stickyNoteText.trim(),
        if (themeColor != null) 'theme_color': themeColor,
      },
    );
  }

  static Future<CircleGuestbookItem> storeGuestbook({
    required int targetUserId,
    required String message,
    String stickerEmoji = '✨',
    String stickerLabel = 'Keren!',
  }) async {
    final response = await ApiClient.post(
      '/circle/guestbook',
      body: {
        'target_user_id': targetUserId,
        'message': message.trim(),
        'sticker_emoji': stickerEmoji,
        'sticker_label': stickerLabel,
      },
    );
    return CircleGuestbookItem.fromJson(
      (response['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<void> deleteGuestbook(int entryId) async {
    await ApiClient.post('/circle/guestbook/$entryId/delete');
  }

  static Future<bool> togglePinPost(int postId) async {
    final response = await ApiClient.post('/circle/posts/$postId/pin');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return data['is_pinned'] == true;
  }

  static Future<CircleLeaderboardData> getLeaderboard({
    int? schoolId,
    String? query,
  }) async {
    final params = <String>[
      if (schoolId != null && schoolId > 0) 'school_id=$schoolId',
      if (query != null && query.trim().isNotEmpty)
        'q=${Uri.encodeQueryComponent(query.trim())}',
    ];
    final qs = params.isEmpty ? '' : '?${params.join('&')}';
    final response = await ApiClient.get('/circle/leaderboard$qs');
    return CircleLeaderboardData.fromJson(
      (response['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<String> getAiInsight(int postId) async {
    final response = await ApiClient.post('/circle/posts/$postId/ai-insight');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return (data['insight'] ?? '').toString();
  }

  static Future<CircleAiInsightData> getAiInsightData(int postId) async {
    final response = await ApiClient.post('/circle/posts/$postId/ai-insight');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return CircleAiInsightData.fromJson(data);
  }

  static Future<Map<String, dynamic>> claimAiQuiz(int postId) async {
    final response = await ApiClient.post('/circle/posts/$postId/ai-quiz-claim');
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }

  static Future<String> getAiSmartReply(int postId) async {
    final response = await ApiClient.post('/circle/posts/$postId/ai-reply');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return (data['reply'] ?? '').toString();
  }

  static Future<String> getAiChatAssist(String topic) async {
    final response = await ApiClient.post(
      '/circle/messages/ai-assist',
      body: {'topic': topic.trim()},
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return (data['answer'] ?? '').toString();
  }

  static Future<CircleEndorsementItem> endorseStudentSkill({
    required int studentUserId,
    required String skillName,
    String? note,
  }) async {
    final response = await ApiClient.post(
      '/circle/endorse',
      body: {
        'student_user_id': studentUserId,
        'skill_name': skillName.trim(),
        if (note != null && note.trim().isNotEmpty) 'endorsement_note': note.trim(),
      },
    );
    return CircleEndorsementItem.fromJson(
      (response['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<Map<String, dynamic>> aiCompose({
    required String mode,
    required String topic,
  }) async {
    final response = await ApiClient.post(
      '/circle/ai-compose',
      body: {
        'mode': mode,
        'topic': topic.trim(),
      },
    );
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }

  static Future<Map<String, dynamic>> getInbox() async {
    final response = await ApiClient.get('/circle/messages/inbox');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    final rawThreads = (data['threads'] as List?) ?? const [];
    return {
      'threads': rawThreads
          .map((e) => CircleChatThread.fromJson(e as Map<String, dynamic>))
          .toList(),
      'total_unread': (data['total_unread'] as num?)?.toInt() ?? 0,
    };
  }

  static Future<Map<String, dynamic>> getConversation(int userId) async {
    final response = await ApiClient.get('/circle/messages/conversation/$userId');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    final rawMsgs = (data['messages'] as List?) ?? const [];
    return {
      'contact': CircleChatContact.fromJson(
        (data['contact'] as Map<String, dynamic>?) ?? {},
      ),
      'messages': rawMsgs
          .map((e) => CircleChatMessage.fromJson(e as Map<String, dynamic>))
          .toList(),
    };
  }

  static Future<CircleChatMessage> sendMessage({
    required int receiverId,
    required String message,
  }) async {
    final response = await ApiClient.post(
      '/circle/messages/send',
      body: {
        'receiver_id': receiverId,
        'message': message.trim(),
      },
    );
    return CircleChatMessage.fromJson(
      (response['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<List<CircleChatContact>> searchUsers(String query) async {
    final response = await ApiClient.get(
      '/circle/messages/search-users?q=${Uri.encodeQueryComponent(query.trim())}',
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    final raw = (data['users'] as List?) ?? const [];
    return raw
        .map((e) => CircleChatContact.fromJson(e as Map<String, dynamic>))
        .toList();
  }
}
