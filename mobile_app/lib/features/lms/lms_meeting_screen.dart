import 'dart:async';

import 'package:agora_rtc_engine/agora_rtc_engine.dart';
import 'package:flutter/material.dart';
import 'package:permission_handler/permission_handler.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/lms_service.dart';

class LmsMeetingScreen extends StatefulWidget {
  final int courseId;
  final String courseTitle;
  final bool isHost;

  const LmsMeetingScreen({
    super.key,
    required this.courseId,
    required this.courseTitle,
    this.isHost = false,
  });

  @override
  State<LmsMeetingScreen> createState() => _LmsMeetingScreenState();
}

class _LmsMeetingScreenState extends State<LmsMeetingScreen> {
  RtcEngine? _engine;
  LmsMeetingJoinData? _joinData;
  LmsMeetingSyncState? _syncState;
  final Set<int> _remoteUids = {};
  int? _focusedRemoteUid;
  bool _loading = true;
  String? _error;
  bool _isAudioMuted = false;
  bool _isCameraOff = false;
  bool _raiseHand = false;
  String _selectedMood = 'semangat';
  Timer? _syncTimer;
  bool _leaving = false;

  final _chatCtrl = TextEditingController();

  static const List<Map<String, String>> _moodOptions = [
    {'key': 'semangat', 'icon': '🔥', 'label': 'Semangat'},
    {'key': 'fokus', 'icon': '🧐', 'label': 'Fokus'},
    {'key': 'gembira', 'icon': '😄', 'label': 'Gembira'},
    {'key': 'bingung', 'icon': '😵‍💫', 'label': 'Bingung'},
    {'key': 'ngantuk', 'icon': '😴', 'label': 'Ngantuk'},
  ];

  @override
  void initState() {
    super.initState();
    _initMeeting();
  }

  @override
  void dispose() {
    _syncTimer?.cancel();
    _chatCtrl.dispose();
    _cleanupAgora();
    super.dispose();
  }

  Future<void> _cleanupAgora() async {
    try {
      await _engine?.leaveChannel();
      await _engine?.release();
    } catch (_) {}
  }

  Future<void> _initMeeting() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      await [Permission.microphone, Permission.camera].request();

      final joinData =
          await LmsService.joinMeeting(widget.courseId, isHost: widget.isHost);
      if (joinData.agoraAppId.isEmpty) {
        throw Exception('Agora App ID belum dikonfigurasi di server.');
      }

      final engine = createAgoraRtcEngine();
      await engine.initialize(
        RtcEngineContext(
          appId: joinData.agoraAppId,
          channelProfile: ChannelProfileType.channelProfileLiveBroadcasting,
        ),
      );

      engine.registerEventHandler(
        RtcEngineEventHandler(
          onUserJoined: (connection, remoteUid, elapsed) {
            if (!mounted) return;
            setState(() {
              _remoteUids.add(remoteUid);
              _focusedRemoteUid ??=
                  (remoteUid == joinData.teacherUserId) ? remoteUid : _remoteUids.first;
              if (remoteUid == joinData.teacherUserId) {
                _focusedRemoteUid = remoteUid;
              }
            });
          },
          onUserOffline: (connection, remoteUid, reason) {
            if (!mounted) return;
            setState(() {
              _remoteUids.remove(remoteUid);
              if (_focusedRemoteUid == remoteUid) {
                _focusedRemoteUid = _remoteUids.isNotEmpty ? _remoteUids.first : null;
              }
            });
          },
          onError: (err, msg) {
            debugPrint('Agora error: $err - $msg');
          },
        ),
      );

      if (widget.isHost) {
        await engine.setClientRole(role: ClientRoleType.clientRoleBroadcaster);
        await engine.enableVideo();
        await engine.enableAudio();
        await engine.startPreview();
      } else {
        await engine.setClientRole(role: ClientRoleType.clientRoleAudience);
        await engine.enableVideo();
      }

      await engine.joinChannel(
        token: joinData.agoraToken,
        channelId: joinData.agoraChannel,
        uid: joinData.agoraUid,
        options: ChannelMediaOptions(
          publishCameraTrack: widget.isHost,
          publishMicrophoneTrack: widget.isHost,
          clientRoleType: widget.isHost
              ? ClientRoleType.clientRoleBroadcaster
              : ClientRoleType.clientRoleAudience,
        ),
      );

      if (!mounted) return;
      setState(() {
        _engine = engine;
        _joinData = joinData;
        _syncState = joinData.state;
        _loading = false;
      });

      _syncTimer = Timer.periodic(
        const Duration(seconds: 4),
        (_) => _syncStateNow(),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString().replaceFirst('Exception: ', '');
        _loading = false;
      });
    }
  }

  Future<void> _syncStateNow({
    bool? raiseHand,
    String? mood,
    String? action,
    String? text,
  }) async {
    try {
      final next = await LmsService.syncMeeting(
        widget.courseId,
        isHost: widget.isHost,
        raiseHand: raiseHand,
        mood: mood,
        action: action,
        text: text,
      );
      if (!mounted) return;
      setState(() => _syncState = next);
    } catch (_) {}
  }

  Future<void> _toggleAudioMute() async {
    final next = !_isAudioMuted;
    if (widget.isHost) {
      await _engine?.muteLocalAudioStream(next);
    } else {
      await _engine?.muteAllRemoteAudioStreams(next);
    }
    if (!mounted) return;
    setState(() => _isAudioMuted = next);
  }

  Future<void> _toggleCamera() async {
    if (!widget.isHost) return;
    final next = !_isCameraOff;
    await _engine?.muteLocalVideoStream(next);
    if (!mounted) return;
    setState(() => _isCameraOff = next);
  }

  Future<void> _toggleRaiseHand() async {
    final next = !_raiseHand;
    setState(() => _raiseHand = next);
    await _syncStateNow(raiseHand: next);
  }

  Future<void> _selectMood(String moodKey) async {
    setState(() => _selectedMood = moodKey);
    await _syncStateNow(mood: moodKey);
  }

  Future<void> _leaveMeeting() async {
    if (_leaving) return;

    if (widget.isHost) {
      final choice = await showDialog<String>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('Keluar dari PembdaTEMU Host'),
          content: const Text(
            'Apakah Anda ingin mengakhiri sesi LIVE untuk seluruh siswa atau hanya keluar sementara?',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop('cancel'),
              child: const Text('Batal'),
            ),
            TextButton(
              onPressed: () => Navigator.of(ctx).pop('leave'),
              child: const Text('Keluar Sementara'),
            ),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: AppTheme.danger),
              onPressed: () => Navigator.of(ctx).pop('stop'),
              child: const Text('Akhiri Sesi LIVE'),
            ),
          ],
        ),
      );

      if (choice == null || choice == 'cancel') return;
      setState(() => _leaving = true);
      _syncTimer?.cancel();
      await _cleanupAgora();

      if (choice == 'stop') {
        try {
          final res = await LmsService.stopMeeting(widget.courseId);
          final pts = (res['points_awarded'] as num?)?.toInt() ?? 0;
          final dur = (res['duration_minutes'] as num?)?.toInt() ?? 0;
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text(
                  pts > 0
                      ? 'Sesi LIVE diakhiri ($dur mnt). +$pts Poin Reputasi!'
                      : 'Sesi PembdaTEMU LIVE telah diakhiri.',
                ),
              ),
            );
          }
        } catch (_) {}
      }
      if (!mounted) return;
      Navigator.of(context).pop(true);
      return;
    }

    setState(() => _leaving = true);
    _syncTimer?.cancel();
    await _cleanupAgora();

    int points = 0;
    String duration = '';
    try {
      final res = await LmsService.leaveMeeting(widget.courseId);
      points = (res['points_awarded'] as num?)?.toInt() ?? 0;
      duration = (res['duration_label'] ?? '').toString();
    } catch (_) {}

    if (!mounted) return;
    if (points > 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Kehadiran PembdaTEMU dicatat ($duration). +$points Poin Reputasi!',
          ),
        ),
      );
    }
    Navigator.of(context).pop();
  }

  void _openChatSheet() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(18)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            final chats = _syncState?.chats ?? [];
            return Padding(
              padding: EdgeInsets.only(
                bottom: MediaQuery.of(ctx).viewInsets.bottom,
              ),
              child: SizedBox(
                height: MediaQuery.of(ctx).size.height * 0.58,
                child: Column(
                  children: [
                    const SizedBox(height: 10),
                    Container(
                      width: 40,
                      height: 4,
                      decoration: BoxDecoration(
                        color: AppTheme.cardBorder,
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                    const Padding(
                      padding: EdgeInsets.all(14),
                      child: Text(
                        'Chat Kelas PembdaTEMU',
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    const Divider(height: 1),
                    Expanded(
                      child: chats.isEmpty
                          ? const Center(
                              child: Text(
                                'Belum ada pesan di kelas ini.',
                                style: TextStyle(color: AppTheme.textSecondary),
                              ),
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.all(12),
                              itemCount: chats.length,
                              itemBuilder: (_, i) {
                                final c = chats[i];
                                final isTeacher = c.senderRole == 'guru';
                                return Container(
                                  margin: const EdgeInsets.only(bottom: 8),
                                  padding: const EdgeInsets.all(10),
                                  decoration: BoxDecoration(
                                    color: isTeacher
                                        ? AppTheme.primary.withValues(alpha: 0.08)
                                        : AppTheme.surface,
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        mainAxisAlignment:
                                            MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text(
                                            isTeacher
                                                ? '${c.senderName} (Guru)'
                                                : c.senderName,
                                            style: TextStyle(
                                              fontSize: 12,
                                              fontWeight: FontWeight.w700,
                                              color: isTeacher
                                                  ? AppTheme.primary
                                                  : AppTheme.textPrimary,
                                            ),
                                          ),
                                          Text(
                                            c.time,
                                            style: const TextStyle(
                                              fontSize: 10.5,
                                              color: AppTheme.textSecondary,
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 3),
                                      Text(
                                        c.text,
                                        style: const TextStyle(fontSize: 13),
                                      ),
                                    ],
                                  ),
                                );
                              },
                            ),
                    ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(12, 6, 12, 12),
                      child: Row(
                        children: [
                          Expanded(
                            child: TextField(
                              controller: _chatCtrl,
                              decoration: InputDecoration(
                                hintText: 'Kirim pesan ke kelas...',
                                isDense: true,
                                border: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(24),
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                          IconButton.filled(
                            onPressed: () async {
                              final txt = _chatCtrl.text.trim();
                              if (txt.isEmpty) return;
                              _chatCtrl.clear();
                              await _syncStateNow(
                                action: 'send_chat',
                                text: txt,
                              );
                              setSheetState(() {});
                            },
                            icon: const Icon(Icons.send_rounded),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  void _openAttendeesSheet() {
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(18)),
      ),
      builder: (ctx) {
        final attendees = _syncState?.attendees ?? [];
        return SizedBox(
          height: MediaQuery.of(ctx).size.height * 0.55,
          child: Column(
            children: [
              const SizedBox(height: 10),
              Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: AppTheme.cardBorder,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(14),
                child: Text(
                  'Peserta Hadir (${attendees.length})',
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              const Divider(height: 1),
              Expanded(
                child: attendees.isEmpty
                    ? const Center(
                        child: Text(
                          'Belum ada peserta aktif di sesi ini.',
                          style: TextStyle(color: AppTheme.textSecondary),
                        ),
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.all(12),
                        itemCount: attendees.length,
                        separatorBuilder: (_, __) => const Divider(height: 1),
                        itemBuilder: (_, i) {
                          final a = attendees[i];
                          return ListTile(
                            leading: CircleAvatar(
                              backgroundColor: a.role == 'guru'
                                  ? AppTheme.primary.withValues(alpha: 0.14)
                                  : AppTheme.accent.withValues(alpha: 0.14),
                              child: Text(a.moodIcon),
                            ),
                            title: Text(
                              a.name,
                              style: const TextStyle(fontWeight: FontWeight.w700),
                            ),
                            subtitle: Text(
                              a.role == 'guru'
                                  ? 'Guru / Host'
                                  : 'Suasana: ${a.moodLabel}',
                              style: const TextStyle(fontSize: 12),
                            ),
                            trailing: a.raiseHand
                                ? const Chip(
                                    label: Text('✋ Angkat Tangan'),
                                    backgroundColor: Color(0xFFFEF3C7),
                                  )
                                : null,
                          );
                        },
                      ),
              ),
            ],
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final attendeesCount = _syncState?.attendees.length ?? 0;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _leaveMeeting();
      },
      child: Scaffold(
        backgroundColor: const Color(0xFF0F172A),
        appBar: AppBar(
          backgroundColor: const Color(0xFF0F172A),
          foregroundColor: Colors.white,
          title: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                widget.courseTitle,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
              ),
              Text(
                'PembdaTEMU Live • $attendeesCount peserta',
                style: const TextStyle(fontSize: 11.5, color: Colors.white70),
              ),
            ],
          ),
          leading: IconButton(
            icon: const Icon(Icons.arrow_back),
            onPressed: _leaveMeeting,
          ),
        ),
        body: _loading
            ? const Center(
                child: CircularProgressIndicator(color: Colors.white),
              )
            : _error != null
                ? Center(
                    child: Padding(
                      padding: const EdgeInsets.all(24),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(
                            Icons.videocam_off_rounded,
                            color: Colors.white70,
                            size: 52,
                          ),
                          const SizedBox(height: 12),
                          Text(
                            _error!,
                            textAlign: TextAlign.center,
                            style: const TextStyle(color: Colors.white70),
                          ),
                          const SizedBox(height: 16),
                          ElevatedButton(
                            onPressed: _initMeeting,
                            child: const Text('Coba Lagi'),
                          ),
                        ],
                      ),
                    ),
                  )
                : Column(
                    children: [
                      Expanded(
                        child: Stack(
                          children: [
                            Positioned.fill(
                              child: widget.isHost
                                  ? (_engine != null && !_isCameraOff)
                                      ? AgoraVideoView(
                                          controller: VideoViewController(
                                            rtcEngine: _engine!,
                                            canvas: const VideoCanvas(uid: 0),
                                          ),
                                        )
                                      : const Center(
                                          child: Column(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              CircleAvatar(
                                                radius: 36,
                                                backgroundColor: Color(0xFF1E293B),
                                                child: Icon(
                                                  Icons.videocam_off_rounded,
                                                  size: 36,
                                                  color: Colors.white70,
                                                ),
                                              ),
                                              SizedBox(height: 12),
                                              Text(
                                                'Kamera Anda sedang nonaktif',
                                                style: TextStyle(
                                                  color: Colors.white70,
                                                  fontSize: 14,
                                                ),
                                              ),
                                            ],
                                          ),
                                        )
                                  : (_engine != null &&
                                          _focusedRemoteUid != null &&
                                          _joinData != null)
                                      ? AgoraVideoView(
                                          controller: VideoViewController.remote(
                                            rtcEngine: _engine!,
                                            canvas: VideoCanvas(uid: _focusedRemoteUid),
                                            connection: RtcConnection(
                                              channelId: _joinData!.agoraChannel,
                                            ),
                                          ),
                                        )
                                      : Center(
                                          child: Column(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              const CircleAvatar(
                                                radius: 36,
                                                backgroundColor: Color(0xFF1E293B),
                                                child: Icon(
                                                  Icons.person_rounded,
                                                  size: 40,
                                                  color: Colors.white70,
                                                ),
                                              ),
                                              const SizedBox(height: 12),
                                              Text(
                                                'Menunggu kamera ${_joinData?.teacherName ?? "Guru"}...',
                                                style: const TextStyle(
                                                  color: Colors.white70,
                                                  fontSize: 14,
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                            ),
                            Positioned(
                              top: 12,
                              left: 12,
                              child: Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                  vertical: 5,
                                ),
                                decoration: BoxDecoration(
                                  color: Colors.black54,
                                  borderRadius: BorderRadius.circular(20),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(
                                      Icons.fiber_manual_record,
                                      color: Colors.redAccent,
                                      size: 12,
                                    ),
                                    const SizedBox(width: 6),
                                    Text(
                                      _joinData?.teacherName ?? 'Guru',
                                      style: const TextStyle(
                                        color: Colors.white,
                                        fontSize: 12,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                      // Mood Bar (khusus siswa)
                      if (!widget.isHost)
                        Container(
                          color: const Color(0xFF1E293B),
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 8,
                          ),
                          child: SingleChildScrollView(
                            scrollDirection: Axis.horizontal,
                            child: Row(
                              children: _moodOptions.map((m) {
                                final selected = _selectedMood == m['key'];
                                return Padding(
                                  padding: const EdgeInsets.only(right: 6),
                                  child: ChoiceChip(
                                    label: Text('${m['icon']} ${m['label']}'),
                                    selected: selected,
                                    onSelected: (_) => _selectMood(m['key']!),
                                    selectedColor: AppTheme.primary,
                                    backgroundColor: const Color(0xFF334155),
                                    labelStyle: TextStyle(
                                      color: selected ? Colors.white : Colors.white70,
                                      fontSize: 11.5,
                                    ),
                                  ),
                                );
                              }).toList(),
                            ),
                          ),
                        ),
                      // Bottom Controls
                      SafeArea(
                        top: false,
                        child: Container(
                          color: const Color(0xFF0F172A),
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 12,
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                            children: widget.isHost
                                ? [
                                    _controlBtn(
                                      icon: _isAudioMuted
                                          ? Icons.mic_off_rounded
                                          : Icons.mic_rounded,
                                      label: _isAudioMuted ? 'Mic Mati' : 'Mic On',
                                      active: _isAudioMuted,
                                      activeColor: AppTheme.warning,
                                      onTap: _toggleAudioMute,
                                    ),
                                    _controlBtn(
                                      icon: _isCameraOff
                                          ? Icons.videocam_off_rounded
                                          : Icons.videocam_rounded,
                                      label: _isCameraOff ? 'Cam Mati' : 'Kamera',
                                      active: _isCameraOff,
                                      activeColor: AppTheme.warning,
                                      onTap: _toggleCamera,
                                    ),
                                    _controlBtn(
                                      icon: Icons.groups_rounded,
                                      label: 'Peserta ($attendeesCount)',
                                      onTap: _openAttendeesSheet,
                                    ),
                                    _controlBtn(
                                      icon: Icons.chat_bubble_rounded,
                                      label: 'Chat',
                                      onTap: _openChatSheet,
                                    ),
                                    _controlBtn(
                                      icon: Icons.call_end_rounded,
                                      label: 'Akhiri',
                                      active: true,
                                      activeColor: AppTheme.danger,
                                      onTap: _leaveMeeting,
                                    ),
                                  ]
                                : [
                                    _controlBtn(
                                      icon: _isAudioMuted
                                          ? Icons.volume_off_rounded
                                          : Icons.volume_up_rounded,
                                      label: _isAudioMuted ? 'Bisukan' : 'Suara',
                                      active: _isAudioMuted,
                                      onTap: _toggleAudioMute,
                                    ),
                                    _controlBtn(
                                      icon: Icons.back_hand_rounded,
                                      label: _raiseHand ? 'Turun' : 'Angkat Tangan',
                                      active: _raiseHand,
                                      activeColor: AppTheme.warning,
                                      onTap: _toggleRaiseHand,
                                    ),
                                    _controlBtn(
                                      icon: Icons.chat_bubble_rounded,
                                      label: 'Chat',
                                      onTap: _openChatSheet,
                                    ),
                                    _controlBtn(
                                      icon: Icons.call_end_rounded,
                                      label: 'Keluar',
                                      active: true,
                                      activeColor: AppTheme.danger,
                                      onTap: _leaveMeeting,
                                    ),
                                  ],
                          ),
                        ),
                      ),
                    ],
                  ),
      ),
    );
  }

  Widget _controlBtn({
    required IconData icon,
    required String label,
    bool active = false,
    Color activeColor = AppTheme.primary,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: active ? activeColor : const Color(0xFF1E293B),
              shape: BoxShape.circle,
            ),
            child: Icon(icon, color: Colors.white, size: 22),
          ),
          const SizedBox(height: 4),
          Text(
            label,
            style: const TextStyle(color: Colors.white70, fontSize: 11),
          ),
        ],
      ),
    );
  }
}
