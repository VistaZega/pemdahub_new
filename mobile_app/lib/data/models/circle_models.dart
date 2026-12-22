class CircleCommunityItem {
  final int id;
  final String name;
  final String slug;
  final String description;
  final String type;
  final String typeLabel;
  final String icon;
  final int membersCount;
  final int postsCount;
  final bool isOfficial;
  final bool isMember;

  const CircleCommunityItem({
    required this.id,
    required this.name,
    required this.slug,
    required this.description,
    required this.type,
    required this.typeLabel,
    required this.icon,
    required this.membersCount,
    required this.postsCount,
    required this.isOfficial,
    required this.isMember,
  });

  factory CircleCommunityItem.fromJson(Map<String, dynamic> json) {
    return CircleCommunityItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '-').toString(),
      slug: (json['slug'] ?? '').toString(),
      description: (json['description'] ?? '').toString(),
      type: (json['type'] ?? 'squad').toString(),
      typeLabel: (json['type_label'] ?? 'Grup').toString(),
      icon: (json['icon'] ?? '🌟').toString(),
      membersCount: (json['members_count'] as num?)?.toInt() ?? 0,
      postsCount: (json['posts_count'] as num?)?.toInt() ?? 0,
      isOfficial: json['is_official'] == true,
      isMember: json['is_member'] == true,
    );
  }
}

class CircleMediaItem {
  final int id;
  final String mediaType;
  final String url;
  final String thumbnailUrl;

  const CircleMediaItem({
    required this.id,
    required this.mediaType,
    required this.url,
    required this.thumbnailUrl,
  });

  factory CircleMediaItem.fromJson(Map<String, dynamic> json) {
    return CircleMediaItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      mediaType: (json['media_type'] ?? 'image').toString(),
      url: (json['url'] ?? '').toString(),
      thumbnailUrl: (json['thumbnail_url'] ?? '').toString(),
    );
  }
}

class CirclePollOptionItem {
  final int id;
  final String optionText;
  final int votesCount;
  final int percentage;

  const CirclePollOptionItem({
    required this.id,
    required this.optionText,
    required this.votesCount,
    required this.percentage,
  });

  factory CirclePollOptionItem.fromJson(Map<String, dynamic> json) {
    return CirclePollOptionItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      optionText: (json['option_text'] ?? '').toString(),
      votesCount: (json['votes_count'] as num?)?.toInt() ?? 0,
      percentage: (json['percentage'] as num?)?.toInt() ?? 0,
    );
  }
}

class CirclePollItem {
  final int id;
  final String question;
  final int totalVotes;
  final int? myOptionId;
  final List<CirclePollOptionItem> options;

  const CirclePollItem({
    required this.id,
    required this.question,
    required this.totalVotes,
    this.myOptionId,
    required this.options,
  });

  factory CirclePollItem.fromJson(Map<String, dynamic> json) {
    final rawOpts = (json['options'] as List?) ?? const [];
    return CirclePollItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      question: (json['question'] ?? '').toString(),
      totalVotes: (json['total_votes'] as num?)?.toInt() ?? 0,
      myOptionId: (json['my_option_id'] as num?)?.toInt(),
      options: rawOpts
          .map((e) => CirclePollOptionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CircleBattleInfo {
  final String titleA;
  final String titleB;
  final int votesA;
  final int votesB;
  final int total;
  final int pctA;
  final int pctB;
  final String? myVote;

  const CircleBattleInfo({
    required this.titleA,
    required this.titleB,
    required this.votesA,
    required this.votesB,
    required this.total,
    required this.pctA,
    required this.pctB,
    this.myVote,
  });

  factory CircleBattleInfo.fromJson(Map<String, dynamic> json) {
    final stats = (json['stats'] as Map<String, dynamic>?) ?? json;
    return CircleBattleInfo(
      titleA: (json['title_a'] ?? 'Tim A').toString(),
      titleB: (json['title_b'] ?? 'Tim B').toString(),
      votesA: (stats['votes_a'] as num?)?.toInt() ?? 0,
      votesB: (stats['votes_b'] as num?)?.toInt() ?? 0,
      total: (stats['total'] as num?)?.toInt() ?? 0,
      pctA: (stats['pct_a'] as num?)?.toInt() ?? 50,
      pctB: (stats['pct_b'] as num?)?.toInt() ?? 50,
      myVote: stats['my_vote']?.toString(),
    );
  }

  CircleBattleInfo withStats(Map<String, dynamic> stats) {
    return CircleBattleInfo(
      titleA: titleA,
      titleB: titleB,
      votesA: (stats['votes_a'] as num?)?.toInt() ?? votesA,
      votesB: (stats['votes_b'] as num?)?.toInt() ?? votesB,
      total: (stats['total'] as num?)?.toInt() ?? total,
      pctA: (stats['pct_a'] as num?)?.toInt() ?? pctA,
      pctB: (stats['pct_b'] as num?)?.toInt() ?? pctB,
      myVote: stats['my_vote']?.toString(),
    );
  }
}

class CircleRiddleInfo {
  final String hint;
  final bool isSolved;
  final String? solvedByName;

  const CircleRiddleInfo({
    required this.hint,
    required this.isSolved,
    this.solvedByName,
  });

  factory CircleRiddleInfo.fromJson(Map<String, dynamic> json) {
    return CircleRiddleInfo(
      hint: (json['hint'] ?? '').toString(),
      isSolved: json['is_solved'] == true,
      solvedByName: json['solved_by_name']?.toString(),
    );
  }

  CircleRiddleInfo copyWith({bool? isSolved, String? solvedByName}) {
    return CircleRiddleInfo(
      hint: hint,
      isSolved: isSolved ?? this.isSolved,
      solvedByName: solvedByName ?? this.solvedByName,
    );
  }
}

class CircleCommentItem {
  final int id;
  final String authorName;
  final String? authorAvatar;
  final String commentText;
  final String createdAtHuman;

  const CircleCommentItem({
    required this.id,
    required this.authorName,
    this.authorAvatar,
    required this.commentText,
    required this.createdAtHuman,
  });

  factory CircleCommentItem.fromJson(Map<String, dynamic> json) {
    return CircleCommentItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      authorName: (json['author_name'] ?? 'Warga Pembda').toString(),
      authorAvatar: json['author_avatar']?.toString(),
      commentText: (json['comment_text'] ?? '').toString(),
      createdAtHuman: (json['created_at_human'] ?? '').toString(),
    );
  }
}

class CirclePostItem {
  final int id;
  final int userId;
  final bool isOwner;
  final String authorName;
  final String? authorAvatar;
  final String authorBadge;
  final int? communityId;
  final String? communityName;
  final String? communityIcon;
  final String postType;
  final String tabCategory;
  final String interactiveType;
  final String? title;
  final String content;
  final String? moodEmoji;
  final String? moodText;
  final String? locationTag;
  final bool isLive;
  final String? liveStreamUrl;
  final bool isPinned;
  final int likesCount;
  final int commentsCount;
  final String createdAtHuman;
  final String? myReaction;
  final Map<String, int> reactionCounts;
  final List<CircleMediaItem> media;
  final CirclePollItem? poll;
  final CircleBattleInfo? battle;
  final CircleRiddleInfo? riddle;

  const CirclePostItem({
    required this.id,
    required this.userId,
    required this.isOwner,
    required this.authorName,
    this.authorAvatar,
    required this.authorBadge,
    this.communityId,
    this.communityName,
    this.communityIcon,
    required this.postType,
    required this.tabCategory,
    required this.interactiveType,
    this.title,
    required this.content,
    this.moodEmoji,
    this.moodText,
    this.locationTag,
    required this.isLive,
    this.liveStreamUrl,
    required this.isPinned,
    required this.likesCount,
    required this.commentsCount,
    required this.createdAtHuman,
    this.myReaction,
    required this.reactionCounts,
    required this.media,
    this.poll,
    this.battle,
    this.riddle,
  });

  factory CirclePostItem.fromJson(Map<String, dynamic> json) {
    final rawMedia = (json['media'] as List?) ?? const [];
    final rawCounts = (json['reaction_counts'] as Map?) ?? {};
    final counts = <String, int>{};
    rawCounts.forEach((k, v) {
      counts[k.toString()] = (v as num?)?.toInt() ?? 0;
    });

    return CirclePostItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      userId: (json['user_id'] as num?)?.toInt() ?? 0,
      isOwner: json['is_owner'] == true,
      authorName: (json['author_name'] ?? 'Warga Pembda').toString(),
      authorAvatar: json['author_avatar']?.toString(),
      authorBadge: (json['author_badge'] ?? '').toString(),
      communityId: (json['community_id'] as num?)?.toInt(),
      communityName: json['community_name']?.toString(),
      communityIcon: json['community_icon']?.toString(),
      postType: (json['post_type'] ?? 'status').toString(),
      tabCategory: (json['tab_category'] ?? 'wall').toString(),
      interactiveType: (json['interactive_type'] ?? 'none').toString(),
      title: json['title']?.toString(),
      content: (json['content'] ?? '').toString(),
      moodEmoji: json['mood_emoji']?.toString(),
      moodText: json['mood_text']?.toString(),
      locationTag: json['location_tag']?.toString(),
      isLive: json['is_live'] == true,
      liveStreamUrl: json['live_stream_url']?.toString(),
      isPinned: json['is_pinned'] == true,
      likesCount: (json['likes_count'] as num?)?.toInt() ?? 0,
      commentsCount: (json['comments_count'] as num?)?.toInt() ?? 0,
      createdAtHuman: (json['created_at_human'] ?? '').toString(),
      myReaction: json['my_reaction']?.toString(),
      reactionCounts: counts,
      media: rawMedia
          .map((e) => CircleMediaItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      poll: json['poll'] != null
          ? CirclePollItem.fromJson(json['poll'] as Map<String, dynamic>)
          : null,
      battle: json['battle'] != null
          ? CircleBattleInfo.fromJson(json['battle'] as Map<String, dynamic>)
          : null,
      riddle: json['riddle'] != null
          ? CircleRiddleInfo.fromJson(json['riddle'] as Map<String, dynamic>)
          : null,
    );
  }

  CirclePostItem copyWith({
    int? likesCount,
    int? commentsCount,
    String? myReaction,
    bool clearMyReaction = false,
    Map<String, int>? reactionCounts,
    CirclePollItem? poll,
    CircleBattleInfo? battle,
    CircleRiddleInfo? riddle,
  }) {
    return CirclePostItem(
      id: id,
      userId: userId,
      isOwner: isOwner,
      authorName: authorName,
      authorAvatar: authorAvatar,
      authorBadge: authorBadge,
      communityId: communityId,
      communityName: communityName,
      communityIcon: communityIcon,
      postType: postType,
      tabCategory: tabCategory,
      interactiveType: interactiveType,
      title: title,
      content: content,
      moodEmoji: moodEmoji,
      moodText: moodText,
      locationTag: locationTag,
      isLive: isLive,
      liveStreamUrl: liveStreamUrl,
      isPinned: isPinned,
      likesCount: likesCount ?? this.likesCount,
      commentsCount: commentsCount ?? this.commentsCount,
      createdAtHuman: createdAtHuman,
      myReaction: clearMyReaction ? null : (myReaction ?? this.myReaction),
      reactionCounts: reactionCounts ?? this.reactionCounts,
      media: media,
      poll: poll ?? this.poll,
      battle: battle ?? this.battle,
      riddle: riddle ?? this.riddle,
    );
  }
}

class CircleFeedPage {
  final List<CirclePostItem> posts;
  final List<CircleStoryGroup> stories;
  final int unreadDmCount;
  final int currentPage;
  final bool hasMore;
  final List<CircleCommunityItem> myCommunities;

  const CircleFeedPage({
    required this.posts,
    this.stories = const [],
    this.unreadDmCount = 0,
    required this.currentPage,
    required this.hasMore,
    required this.myCommunities,
  });

  factory CircleFeedPage.fromJson(Map<String, dynamic> json) {
    final rawPosts = (json['posts'] as List?) ?? const [];
    final rawStories = (json['stories'] as List?) ?? const [];
    final rawComms = (json['my_communities'] as List?) ?? const [];
    return CircleFeedPage(
      posts: rawPosts
          .map((e) => CirclePostItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      stories: rawStories
          .map((e) => CircleStoryGroup.fromJson(e as Map<String, dynamic>))
          .toList(),
      unreadDmCount: (json['unread_dm_count'] as num?)?.toInt() ?? 0,
      currentPage: (json['current_page'] as num?)?.toInt() ?? 1,
      hasMore: json['has_more'] == true,
      myCommunities: rawComms
          .map((e) => CircleCommunityItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CircleStorySlide {
  final int id;
  final String content;
  final String? mediaUrl;
  final String? moodEmoji;
  final String? moodText;
  final String createdAtHuman;

  const CircleStorySlide({
    required this.id,
    required this.content,
    required this.mediaUrl,
    required this.moodEmoji,
    required this.moodText,
    required this.createdAtHuman,
  });

  factory CircleStorySlide.fromJson(Map<String, dynamic> json) {
    return CircleStorySlide(
      id: (json['id'] as num?)?.toInt() ?? 0,
      content: (json['content'] ?? '').toString(),
      mediaUrl: json['media_url']?.toString(),
      moodEmoji: json['mood_emoji']?.toString(),
      moodText: json['mood_text']?.toString(),
      createdAtHuman: (json['created_at_human'] ?? 'baru saja').toString(),
    );
  }
}

class CircleStoryGroup {
  final int userId;
  final String authorName;
  final String? authorAvatar;
  final String authorBadge;
  final List<CircleStorySlide> items;

  const CircleStoryGroup({
    required this.userId,
    required this.authorName,
    required this.authorAvatar,
    required this.authorBadge,
    required this.items,
  });

  factory CircleStoryGroup.fromJson(Map<String, dynamic> json) {
    final rawItems = (json['items'] as List?) ?? const [];
    return CircleStoryGroup(
      userId: (json['user_id'] as num?)?.toInt() ?? 0,
      authorName: (json['author_name'] ?? 'Warga Pembda').toString(),
      authorAvatar: json['author_avatar']?.toString(),
      authorBadge: (json['author_badge'] ?? '').toString(),
      items: rawItems
          .map((e) => CircleStorySlide.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CircleChatContact {
  final int userId;
  final String name;
  final String nickname;
  final String? avatar;
  final String roleBadge;
  final String schoolName;

  const CircleChatContact({
    required this.userId,
    required this.name,
    required this.nickname,
    required this.avatar,
    required this.roleBadge,
    required this.schoolName,
  });

  factory CircleChatContact.fromJson(Map<String, dynamic> json) {
    return CircleChatContact(
      userId: (json['user_id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? 'Warga Pembda').toString(),
      nickname: (json['nickname'] ?? 'Warga').toString(),
      avatar: json['avatar']?.toString(),
      roleBadge: (json['role_badge'] ?? '').toString(),
      schoolName: (json['school_name'] ?? '').toString(),
    );
  }
}

class CircleChatThread {
  final CircleChatContact contact;
  final String lastMessage;
  final String lastTime;
  final bool isMe;
  final int unreadCount;

  const CircleChatThread({
    required this.contact,
    required this.lastMessage,
    required this.lastTime,
    required this.isMe,
    required this.unreadCount,
  });

  factory CircleChatThread.fromJson(Map<String, dynamic> json) {
    return CircleChatThread(
      contact: CircleChatContact.fromJson(
        (json['contact'] as Map<String, dynamic>?) ?? {},
      ),
      lastMessage: (json['last_message'] ?? '').toString(),
      lastTime: (json['last_time'] ?? '').toString(),
      isMe: json['is_me'] == true,
      unreadCount: (json['unread_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class CircleChatMessage {
  final int id;
  final int senderId;
  final String message;
  final String time;
  final bool isMe;
  final bool isRead;

  const CircleChatMessage({
    required this.id,
    required this.senderId,
    required this.message,
    required this.time,
    required this.isMe,
    required this.isRead,
  });

  factory CircleChatMessage.fromJson(Map<String, dynamic> json) {
    return CircleChatMessage(
      id: (json['id'] as num?)?.toInt() ?? 0,
      senderId: (json['sender_id'] as num?)?.toInt() ?? 0,
      message: (json['message'] ?? '').toString(),
      time: (json['time'] ?? '').toString(),
      isMe: json['is_me'] == true,
      isRead: json['is_read'] == true,
    );
  }
}

class CircleAiQuiz {
  final String question;
  final List<String> options;
  final int correctIndex;
  final String explanation;

  const CircleAiQuiz({
    required this.question,
    required this.options,
    required this.correctIndex,
    required this.explanation,
  });

  factory CircleAiQuiz.fromJson(Map<String, dynamic> json) {
    final rawOpts = (json['options'] as List?) ?? const [];
    return CircleAiQuiz(
      question: (json['question'] ?? '').toString(),
      options: rawOpts.map((e) => e.toString()).toList(),
      correctIndex: (json['correct_index'] as num?)?.toInt() ?? 0,
      explanation: (json['explanation'] ?? '').toString(),
    );
  }
}

class CircleAiInsightData {
  final String insight;
  final CircleAiQuiz? quiz;
  final bool alreadyClaimed;

  const CircleAiInsightData({
    required this.insight,
    this.quiz,
    this.alreadyClaimed = false,
  });

  factory CircleAiInsightData.fromJson(Map<String, dynamic> json) {
    final rawQuiz = json['quiz'];
    return CircleAiInsightData(
      insight: (json['insight'] ?? '').toString(),
      quiz: rawQuiz is Map<String, dynamic>
          ? CircleAiQuiz.fromJson(rawQuiz)
          : null,
      alreadyClaimed: json['already_claimed'] == true,
    );
  }
}

class CircleWallProfile {
  final int userId;
  final bool isOwner;
  final bool viewerCanEndorse;
  final String username;
  final String nickname;
  final String fullName;
  final String? avatar;
  final String schoolName;
  final String classroomName;
  final String roleBadge;
  final String bio;
  final String themeColor;
  final String moodEmoji;
  final String moodText;
  final String stickyNoteText;
  final List<String> passions;
  final int viewsCount;
  final int totalPoints;
  final String levelName;
  final int rank;
  final int circlePoints;
  final int academicPoints;
  final int achievementPoints;

  const CircleWallProfile({
    required this.userId,
    required this.isOwner,
    this.viewerCanEndorse = false,
    required this.username,
    required this.nickname,
    required this.fullName,
    required this.avatar,
    required this.schoolName,
    required this.classroomName,
    required this.roleBadge,
    required this.bio,
    required this.themeColor,
    required this.moodEmoji,
    required this.moodText,
    required this.stickyNoteText,
    required this.passions,
    required this.viewsCount,
    required this.totalPoints,
    required this.levelName,
    required this.rank,
    required this.circlePoints,
    required this.academicPoints,
    required this.achievementPoints,
  });

  factory CircleWallProfile.fromJson(Map<String, dynamic> json) {
    final bd = (json['points_breakdown'] as Map<String, dynamic>?) ?? {};
    final rawPassions = (json['passions'] as List?) ?? const [];
    return CircleWallProfile(
      userId: (json['user_id'] as num?)?.toInt() ?? 0,
      isOwner: json['is_owner'] == true,
      viewerCanEndorse: json['viewer_can_endorse'] == true,
      username: (json['username'] ?? '').toString(),
      nickname: (json['nickname'] ?? 'Siswa').toString(),
      fullName: (json['full_name'] ?? 'Siswa Pembda').toString(),
      avatar: json['avatar']?.toString(),
      schoolName: (json['school_name'] ?? 'Perguruan Pembda').toString(),
      classroomName: (json['classroom_name'] ?? '').toString(),
      roleBadge: (json['role_badge'] ?? '').toString(),
      bio: (json['bio'] ?? '').toString(),
      themeColor: (json['theme_color'] ?? 'purple').toString(),
      moodEmoji: (json['mood_emoji'] ?? '').toString(),
      moodText: (json['mood_text'] ?? '').toString(),
      stickyNoteText: (json['sticky_note_text'] ?? '').toString(),
      passions: rawPassions.map((e) => e.toString()).toList(),
      viewsCount: (json['views_count'] as num?)?.toInt() ?? 0,
      totalPoints: (json['total_points'] as num?)?.toInt() ?? 0,
      levelName: (json['level_name'] ?? 'Newbie').toString(),
      rank: (json['rank'] as num?)?.toInt() ?? 1,
      circlePoints: (bd['circle'] as num?)?.toInt() ?? 0,
      academicPoints: (bd['academic'] as num?)?.toInt() ?? 0,
      achievementPoints: (bd['achievement'] as num?)?.toInt() ?? 0,
    );
  }
}

class CircleAchievementItem {
  final String kind;
  final String title;
  final String subtitle;
  final String date;

  const CircleAchievementItem({
    required this.kind,
    required this.title,
    required this.subtitle,
    required this.date,
  });

  factory CircleAchievementItem.fromJson(Map<String, dynamic> json) {
    return CircleAchievementItem(
      kind: (json['kind'] ?? 'Prestasi').toString(),
      title: (json['title'] ?? '').toString(),
      subtitle: (json['subtitle'] ?? '').toString(),
      date: (json['date'] ?? '').toString(),
    );
  }
}

class CircleEndorsementItem {
  final int id;
  final String skillName;
  final String note;
  final String teacherName;
  final String createdAtHuman;

  const CircleEndorsementItem({
    required this.id,
    required this.skillName,
    required this.note,
    required this.teacherName,
    required this.createdAtHuman,
  });

  factory CircleEndorsementItem.fromJson(Map<String, dynamic> json) {
    return CircleEndorsementItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      skillName: (json['skill_name'] ?? '').toString(),
      note: (json['note'] ?? '').toString(),
      teacherName: (json['teacher_name'] ?? 'Guru').toString(),
      createdAtHuman: (json['created_at_human'] ?? '').toString(),
    );
  }
}

class CircleGuestbookItem {
  final int id;
  final int senderUserId;
  final String senderName;
  final String? senderAvatar;
  final String senderBadge;
  final String stickerEmoji;
  final String stickerLabel;
  final String message;
  final bool isPinned;
  final String createdAtHuman;
  final bool canDelete;

  const CircleGuestbookItem({
    required this.id,
    required this.senderUserId,
    required this.senderName,
    required this.senderAvatar,
    required this.senderBadge,
    required this.stickerEmoji,
    required this.stickerLabel,
    required this.message,
    required this.isPinned,
    required this.createdAtHuman,
    required this.canDelete,
  });

  factory CircleGuestbookItem.fromJson(Map<String, dynamic> json) {
    return CircleGuestbookItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      senderUserId: (json['sender_user_id'] as num?)?.toInt() ?? 0,
      senderName: (json['sender_name'] ?? 'Warga Pembda').toString(),
      senderAvatar: json['sender_avatar']?.toString(),
      senderBadge: (json['sender_badge'] ?? '').toString(),
      stickerEmoji: (json['sticker_emoji'] ?? '✨').toString(),
      stickerLabel: (json['sticker_label'] ?? '').toString(),
      message: (json['message'] ?? '').toString(),
      isPinned: json['is_pinned'] == true,
      createdAtHuman: (json['created_at_human'] ?? '').toString(),
      canDelete: json['can_delete'] == true,
    );
  }
}

class CircleVisitorItem {
  final int userId;
  final String name;
  final String? avatar;
  final String badge;
  final int visitCount;
  final String lastVisitedHuman;

  const CircleVisitorItem({
    required this.userId,
    required this.name,
    required this.avatar,
    required this.badge,
    required this.visitCount,
    required this.lastVisitedHuman,
  });

  factory CircleVisitorItem.fromJson(Map<String, dynamic> json) {
    return CircleVisitorItem(
      userId: (json['user_id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? 'Warga Pembda').toString(),
      avatar: json['avatar']?.toString(),
      badge: (json['badge'] ?? '').toString(),
      visitCount: (json['visit_count'] as num?)?.toInt() ?? 1,
      lastVisitedHuman: (json['last_visited_human'] ?? '').toString(),
    );
  }
}

class CircleWallData {
  final CircleWallProfile profile;
  final List<CircleCommunityItem> communities;
  final List<CirclePostItem> wallPosts;
  final List<CirclePostItem> portfolioPosts;
  final List<CircleMediaItem> galleryMedia;
  final List<CircleAchievementItem> achievements;
  final List<CircleEndorsementItem> endorsements;
  final List<CircleGuestbookItem> guestbook;
  final List<CircleVisitorItem> recentVisitors;

  const CircleWallData({
    required this.profile,
    required this.communities,
    required this.wallPosts,
    required this.portfolioPosts,
    required this.galleryMedia,
    required this.achievements,
    required this.endorsements,
    required this.guestbook,
    required this.recentVisitors,
  });

  factory CircleWallData.fromJson(Map<String, dynamic> json) {
    return CircleWallData(
      profile: CircleWallProfile.fromJson(
        (json['profile'] as Map<String, dynamic>?) ?? {},
      ),
      communities: ((json['communities'] as List?) ?? const [])
          .map((e) => CircleCommunityItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      wallPosts: ((json['wall_posts'] as List?) ?? const [])
          .map((e) => CirclePostItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      portfolioPosts: ((json['portfolio_posts'] as List?) ?? const [])
          .map((e) => CirclePostItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      galleryMedia: ((json['gallery_media'] as List?) ?? const [])
          .map((e) => CircleMediaItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      achievements: ((json['achievements'] as List?) ?? const [])
          .map((e) => CircleAchievementItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      endorsements: ((json['endorsements'] as List?) ?? const [])
          .map((e) => CircleEndorsementItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      guestbook: ((json['guestbook'] as List?) ?? const [])
          .map((e) => CircleGuestbookItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      recentVisitors: ((json['recent_visitors'] as List?) ?? const [])
          .map((e) => CircleVisitorItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CircleLeaderboardSchool {
  final int id;
  final String name;

  const CircleLeaderboardSchool({required this.id, required this.name});

  factory CircleLeaderboardSchool.fromJson(Map<String, dynamic> json) {
    return CircleLeaderboardSchool(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
    );
  }
}

class CircleLeaderboardEntry {
  final int rank;
  final int userId;
  final String name;
  final String nickname;
  final String? avatar;
  final String schoolName;
  final String classroomName;
  final int totalPoints;
  final String levelName;
  final int viewsCount;

  const CircleLeaderboardEntry({
    required this.rank,
    required this.userId,
    required this.name,
    required this.nickname,
    required this.avatar,
    required this.schoolName,
    required this.classroomName,
    required this.totalPoints,
    required this.levelName,
    required this.viewsCount,
  });

  factory CircleLeaderboardEntry.fromJson(Map<String, dynamic> json) {
    return CircleLeaderboardEntry(
      rank: (json['rank'] as num?)?.toInt() ?? 1,
      userId: (json['user_id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? 'Siswa Pembda').toString(),
      nickname: (json['nickname'] ?? 'Siswa').toString(),
      avatar: json['avatar']?.toString(),
      schoolName: (json['school_name'] ?? '').toString(),
      classroomName: (json['classroom_name'] ?? '').toString(),
      totalPoints: (json['total_points'] as num?)?.toInt() ?? 0,
      levelName: (json['level_name'] ?? 'Newbie').toString(),
      viewsCount: (json['views_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class CircleLeaderboardData {
  final List<CircleLeaderboardSchool> schools;
  final List<CircleLeaderboardEntry> entries;

  const CircleLeaderboardData({required this.schools, required this.entries});

  factory CircleLeaderboardData.fromJson(Map<String, dynamic> json) {
    return CircleLeaderboardData(
      schools: ((json['schools'] as List?) ?? const [])
          .map((e) => CircleLeaderboardSchool.fromJson(e as Map<String, dynamic>))
          .toList(),
      entries: ((json['entries'] as List?) ?? const [])
          .map((e) => CircleLeaderboardEntry.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
