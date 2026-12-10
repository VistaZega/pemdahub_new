import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../core/config/app_config.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/simlab_models.dart';
import '../../data/services/simlab_service.dart';

class SimLabRunnerScreen extends StatefulWidget {
  final SimLabItem lab;

  const SimLabRunnerScreen({
    super.key,
    required this.lab,
  });

  @override
  State<SimLabRunnerScreen> createState() => _SimLabRunnerScreenState();
}

class _SimLabRunnerScreenState extends State<SimLabRunnerScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  bool _isFullscreen = false;
  bool _challengeSolved = false;
  int? _selectedOption;
  bool _submitting = false;
  SimLabChallengeResult? _challengeResult;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this)
      ..addListener(() {
        if (mounted) {
          setState(() {});
        }
      });
    _challengeSolved = widget.lab.challengeCompleted;
  }

  @override
  void dispose() {
    _restorePortraitOrientation();
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _enterFullscreenLandscape() async {
    await SystemChrome.setPreferredOrientations([
      DeviceOrientation.landscapeLeft,
      DeviceOrientation.landscapeRight,
    ]);
    await SystemChrome.setEnabledSystemUIMode(SystemUiMode.immersiveSticky);
    if (mounted) {
      setState(() => _isFullscreen = true);
    }
  }

  Future<void> _restorePortraitOrientation() async {
    await SystemChrome.setPreferredOrientations([
      DeviceOrientation.portraitUp,
    ]);
    await SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);
    if (mounted && _isFullscreen) {
      setState(() => _isFullscreen = false);
    }
  }

  Future<void> _submitChallenge() async {
    if (_selectedOption == null || _submitting) return;
    setState(() => _submitting = true);
    try {
      final res = await SimLabService.completeChallenge(
        widget.lab.id,
        _selectedOption!,
      );
      if (!mounted) return;
      setState(() {
        _challengeResult = res;
        if (res.correct) {
          _challengeSolved = true;
        }
      });
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal memeriksa jawaban: $e')),
      );
    } finally {
      if (mounted) {
        setState(() => _submitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: !_isFullscreen,
      onPopInvokedWithResult: (didPop, _) {
        if (didPop) {
          if (_challengeSolved && !widget.lab.challengeCompleted) {
            // Orientation is restored in dispose
          }
          return;
        }
        if (_isFullscreen) {
          _restorePortraitOrientation();
        }
      },
      child: Scaffold(
        backgroundColor: AppTheme.surface,
        appBar: _isFullscreen
            ? null
            : AppBar(
                leading: IconButton(
                  icon: const Icon(Icons.arrow_back_rounded),
                  onPressed: () => Navigator.of(context).pop(_challengeSolved),
                ),
                title: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      widget.lab.title,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 15),
                    ),
                    Text(
                      widget.lab.subjectName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w500,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                  ],
                ),
                actions: [
                  IconButton(
                    tooltip: 'Layar Penuh (Lanskap)',
                    icon: const Icon(Icons.screen_rotation_rounded),
                    onPressed: _enterFullscreenLandscape,
                  ),
                ],
                bottom: TabBar(
                  controller: _tabController,
                  labelStyle: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                  ),
                  tabs: [
                    Tab(
                      text: widget.lab.isVisualBoard ? 'Visual Board' : 'Simulasi',
                    ),
                    const Tab(text: 'Rumus & SOP'),
                    Tab(
                      text: _challengeSolved ? 'Tantangan ✓' : 'Tantangan',
                    ),
                  ],
                ),
              ),
        body: IndexedStack(
          index: _isFullscreen ? 0 : _tabController.index,
          children: [
            _SimLabWebViewPane(
              lab: widget.lab,
              isFullscreen: _isFullscreen,
              onToggleFullscreen: () {
                if (_isFullscreen) {
                  _restorePortraitOrientation();
                } else {
                  _enterFullscreenLandscape();
                }
              },
            ),
            _buildFormulaAndSopTab(),
            _buildChallengeTab(),
          ],
        ),
      ),
    );
  }

  Widget _buildFormulaAndSopTab() {
    final tc = widget.lab.theoryAndChallenge;
    final steps = widget.lab.sopSteps;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
      children: [
        // Kartu Konsep & Hukum Utama
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppTheme.cardBorder),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: AppTheme.primary.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: const Text(
                      'HUKUM & KONSEP',
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.primary,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                tc.law.isNotEmpty ? tc.law : widget.lab.title,
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.textPrimary,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                tc.theory.isNotEmpty ? tc.theory : widget.lab.description,
                style: const TextStyle(
                  fontSize: 13,
                  color: AppTheme.textSecondary,
                  height: 1.45,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),

        // Kotak Rumus Kunci (Cheat-Sheet Dark Card)
        if (tc.formula.isNotEmpty) ...[
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: const Color(0xFF0F172A),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: const Color(0xFF38BDF8).withValues(alpha: 0.4),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'KARTU RUMUS KUNCI',
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 0.5,
                    color: Color(0xFF38BDF8),
                  ),
                ),
                const SizedBox(height: 8),
                SelectableText(
                  tc.formula,
                  style: const TextStyle(
                    fontFamily: 'monospace',
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: Color(0xFFFACC15),
                    height: 1.4,
                  ),
                ),
                if (tc.variables.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  const Divider(color: Color(0xFF1E293B)),
                  const SizedBox(height: 8),
                  Text(
                    tc.variables,
                    style: const TextStyle(
                      fontSize: 12,
                      color: Color(0xFFCBD5E1),
                      height: 1.4,
                    ),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 12),
        ],

        // Langkah Praktikum (SOP)
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppTheme.cardBorder),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Langkah Praktikum (SOP)',
                style: TextStyle(
                  fontSize: 14.5,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.textPrimary,
                ),
              ),
              const SizedBox(height: 10),
              if (steps.isEmpty)
                const Text(
                  'Eksplorasi panel simulasi dengan mengubah satu variabel pada satu waktu dan catat hasilnya.',
                  style: TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
                )
              else
                ...List.generate(steps.length, (i) {
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          width: 24,
                          height: 24,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: AppTheme.accent.withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(7),
                          ),
                          child: Text(
                            '${i + 1}',
                            style: const TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w800,
                              color: AppTheme.accent,
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            steps[i],
                            style: const TextStyle(
                              fontSize: 13,
                              color: AppTheme.textPrimary,
                              height: 1.4,
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                }),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildChallengeTab() {
    final tc = widget.lab.theoryAndChallenge;
    final options = tc.options;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
      children: [
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppTheme.cardBorder),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: AppTheme.warning.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: const Text(
                      'VERIFIKASI HOTS · +15 POIN',
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.warning,
                      ),
                    ),
                  ),
                  const Spacer(),
                  if (_challengeSolved)
                    const Row(
                      children: [
                        Icon(
                          Icons.verified_rounded,
                          color: AppTheme.accent,
                          size: 16,
                        ),
                        SizedBox(width: 4),
                        Text(
                          'Sudah Tuntas',
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.accent,
                          ),
                        ),
                      ],
                    ),
                ],
              ),
              const SizedBox(height: 12),
              Text(
                tc.challengeQ.isNotEmpty
                    ? tc.challengeQ
                    : 'Uji pemahaman Anda setelah mencoba simulasi di Tab Simulasi.',
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimary,
                  height: 1.45,
                ),
              ),
              const SizedBox(height: 14),
              ...List.generate(options.length, (i) {
                final selected = _selectedOption == i;
                final letter = String.fromCharCode(65 + i);
                return Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: InkWell(
                    borderRadius: BorderRadius.circular(12),
                    onTap: () => setState(() => _selectedOption = i),
                    child: Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: selected
                            ? AppTheme.primary.withValues(alpha: 0.08)
                            : AppTheme.surface,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: selected
                              ? AppTheme.primary
                              : AppTheme.cardBorder,
                          width: selected ? 1.6 : 1,
                        ),
                      ),
                      child: Row(
                        children: [
                          Container(
                            width: 28,
                            height: 28,
                            alignment: Alignment.center,
                            decoration: BoxDecoration(
                              color: selected
                                  ? AppTheme.primary
                                  : Colors.white,
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(
                                color: selected
                                    ? AppTheme.primary
                                    : AppTheme.cardBorder,
                              ),
                            ),
                            child: Text(
                              letter,
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w800,
                                color: selected
                                    ? Colors.white
                                    : AppTheme.textPrimary,
                              ),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              options[i],
                              style: const TextStyle(
                                fontSize: 13,
                                color: AppTheme.textPrimary,
                                height: 1.35,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              }),
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  onPressed: (_selectedOption == null || _submitting)
                      ? null
                      : _submitChallenge,
                  icon: _submitting
                      ? const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(Icons.check_circle_outline_rounded),
                  label: Text(
                    _submitting ? 'Memeriksa...' : 'Periksa Jawaban',
                  ),
                ),
              ),
            ],
          ),
        ),

        if (_challengeResult != null) ...[
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(15),
            decoration: BoxDecoration(
              color: _challengeResult!.correct
                  ? const Color(0xFFECFDF5)
                  : const Color(0xFFFEF2F2),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: _challengeResult!.correct
                    ? AppTheme.accent.withValues(alpha: 0.45)
                    : AppTheme.danger.withValues(alpha: 0.45),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(
                      _challengeResult!.correct
                          ? Icons.celebration_rounded
                          : Icons.info_outline_rounded,
                      color: _challengeResult!.correct
                          ? AppTheme.accent
                          : AppTheme.danger,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        _challengeResult!.correct
                            ? (_challengeResult!.pointsAwarded > 0
                                ? 'Benar! +${_challengeResult!.pointsAwarded} Poin Reputasi'
                                : 'Jawaban Tepat!')
                            : 'Belum Tepat, Coba Amati Simulasi Lagi',
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w800,
                          color: _challengeResult!.correct
                              ? const Color(0xFF065F46)
                              : const Color(0xFF991B1B),
                        ),
                      ),
                    ),
                  ],
                ),
                if (_challengeResult!.solution.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    _challengeResult!.solution,
                    style: const TextStyle(
                      fontSize: 12.5,
                      color: AppTheme.textPrimary,
                      height: 1.45,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ],
    );
  }
}

class _SimLabWebViewPane extends StatefulWidget {
  final SimLabItem lab;
  final bool isFullscreen;
  final VoidCallback onToggleFullscreen;

  const _SimLabWebViewPane({
    required this.lab,
    required this.isFullscreen,
    required this.onToggleFullscreen,
  });

  @override
  State<_SimLabWebViewPane> createState() => _SimLabWebViewPaneState();
}

class _SimLabWebViewPaneState extends State<_SimLabWebViewPane>
    with AutomaticKeepAliveClientMixin {
  late final WebViewController _controller;
  double _progress = 0;
  String? _errorText;
  bool _loaded = false;

  @override
  bool get wantKeepAlive => true;

  @override
  void initState() {
    super.initState();
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(const Color(0xFF071418))
      ..setNavigationDelegate(
        NavigationDelegate(
          onProgress: (p) {
            if (mounted) {
              setState(() => _progress = p / 100.0);
            }
          },
          onPageFinished: (_) {
            if (mounted) {
              setState(() => _loaded = true);
            }
          },
          onWebResourceError: (err) {
            if (mounted && err.isForMainFrame == true) {
              setState(() => _errorText = err.description);
            }
          },
        ),
      );
    _loadContent();
  }

  Future<void> _loadContent() async {
    if (!mounted) return;
    setState(() {
      _errorText = null;
      _progress = 0.05;
    });

    final baseOrigin = AppConfig.baseUrl.replaceFirst('/api/v1', '');
    if (widget.lab.engineUrl != null && widget.lab.engineUrl!.isNotEmpty) {
      await _controller.loadRequest(Uri.parse(widget.lab.engineUrl!));
      return;
    }

    if (widget.lab.isAiCustom) {
      try {
        final detail = await SimLabService.fetchDetail(widget.lab.slug);
        final html = detail.customHtml ?? '';
        if (html.isNotEmpty) {
          await _controller.loadHtmlString(html, baseUrl: '$baseOrigin/');
          return;
        }
      } catch (e) {
        if (mounted) {
          setState(() => _errorText = e.toString());
        }
        return;
      }
    }

    if (mounted) {
      setState(() => _errorText = 'Engine simulasi belum tersedia.');
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);

    if (_errorText != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.warning_amber_rounded,
                size: 46,
                color: AppTheme.warning,
              ),
              const SizedBox(height: 10),
              Text(
                _errorText!,
                textAlign: TextAlign.center,
                style: const TextStyle(color: AppTheme.textSecondary),
              ),
              const SizedBox(height: 14),
              ElevatedButton.icon(
                onPressed: _loadContent,
                icon: const Icon(Icons.refresh_rounded),
                label: const Text('Muat Ulang Simulasi'),
              ),
            ],
          ),
        ),
      );
    }

    return Stack(
      children: [
        WebViewWidget(controller: _controller),
        if (!_loaded || _progress < 1.0)
          Positioned(
            top: 0,
            left: 0,
            right: 0,
            child: LinearProgressIndicator(
              value: _progress > 0 && _progress < 1 ? _progress : null,
              minHeight: 3,
              backgroundColor: Colors.transparent,
            ),
          ),
        if (widget.isFullscreen)
          Positioned(
            top: 10,
            right: 12,
            child: SafeArea(
              child: Material(
                color: const Color(0xCC0F172A),
                borderRadius: BorderRadius.circular(24),
                child: InkWell(
                  borderRadius: BorderRadius.circular(24),
                  onTap: widget.onToggleFullscreen,
                  child: const Padding(
                    padding: EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.fullscreen_exit_rounded,
                          color: Colors.white,
                          size: 18,
                        ),
                        SizedBox(width: 5),
                        Text(
                          'Keluar Layar Penuh',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}
