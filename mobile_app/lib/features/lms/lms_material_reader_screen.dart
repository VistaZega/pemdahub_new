import 'dart:async';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/pdf_preview_box.dart';
import '../../core/widgets/rich_math_text.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/lms_service.dart';

class LmsMaterialReaderScreen extends StatefulWidget {
  final LmsMaterialItem material;
  final String courseTitle;
  final bool isPreviewOnly;

  const LmsMaterialReaderScreen({
    super.key,
    required this.material,
    required this.courseTitle,
    this.isPreviewOnly = false,
  });

  @override
  State<LmsMaterialReaderScreen> createState() =>
      _LmsMaterialReaderScreenState();
}

class _LmsMaterialReaderScreenState extends State<LmsMaterialReaderScreen> {
  bool _isMarking = false;
  late bool _isCompleted;
  bool _embedFullscreen = false;
  WebViewController? _webController;
  Timer? _readTimer;
  int _remainingSeconds = 0;

  @override
  void initState() {
    super.initState();
    _isCompleted = widget.material.isCompleted;
    _initEmbeddedViewer();
    if (!widget.isPreviewOnly &&
        !_isCompleted &&
        widget.material.minReadSeconds > 0) {
      _remainingSeconds = widget.material.minReadSeconds;
      _readTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
        if (!mounted) {
          timer.cancel();
          return;
        }
        if (_remainingSeconds <= 1) {
          timer.cancel();
          setState(() => _remainingSeconds = 0);
        } else {
          setState(() => _remainingSeconds--);
        }
      });
    }
  }

  @override
  void dispose() {
    _readTimer?.cancel();
    super.dispose();
  }

  bool get _hasFile =>
      widget.material.fileUrl != null &&
      widget.material.fileUrl!.trim().isNotEmpty;

  String get _effectiveType {
    if (!_hasFile) return 'text';
    if (widget.material.detectedType.isNotEmpty) {
      return widget.material.detectedType;
    }
    final url = widget.material.fileUrl!.toLowerCase();
    final type = widget.material.materialType.toLowerCase();
    if (url.contains('youtube.com') || url.contains('youtu.be')) {
      return 'youtube';
    }
    if (type == 'pdf' || url.contains('.pdf')) return 'pdf';
    if (type == 'image' ||
        url.endsWith('.jpg') ||
        url.endsWith('.jpeg') ||
        url.endsWith('.png') ||
        url.endsWith('.webp')) {
      return 'image';
    }
    if (type == 'video' || url.endsWith('.mp4') || url.endsWith('.webm')) {
      return 'video';
    }
    if (type == 'interactive') return 'interactive';
    if (type == 'link') return 'link';
    return 'document';
  }

  bool get _usesWebView =>
      _effectiveType == 'youtube' ||
      _effectiveType == 'interactive' ||
      _effectiveType == 'link' ||
      _effectiveType == 'video';

  void _initEmbeddedViewer() {
    if (!_hasFile || !_usesWebView) return;

    final rawUrl = widget.material.fileUrl!;
    final controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted);

    if (_effectiveType == 'youtube') {
      final embed = (widget.material.embedUrl != null &&
              widget.material.embedUrl!.isNotEmpty)
          ? widget.material.embedUrl!
          : rawUrl;
      final html = '''
        <!DOCTYPE html>
        <html>
        <head>
          <meta name="viewport" content="width=device-width, initial-scale=1.0">
          <style>
            body, html { margin: 0; padding: 0; width: 100%; height: 100%; background: #000; overflow: hidden; }
            iframe { width: 100%; height: 100%; border: 0; }
          </style>
        </head>
        <body>
          <iframe
            src="$embed"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            referrerpolicy="strict-origin-when-cross-origin"
            allowfullscreen>
          </iframe>
        </body>
        </html>
      ''';
      controller.loadHtmlString(html, baseUrl: 'https://perguruanpembda.com');
    } else if (_effectiveType == 'video') {
      final html = '''
        <!DOCTYPE html><html><body style="margin:0;background:#000;display:flex;align-items:center;justify-content:center;height:100vh;">
        <video controls playsinline style="width:100%;max-height:100vh;" src="$rawUrl"></video>
        </body></html>
      ''';
      controller.loadHtmlString(html);
    } else {
      controller.loadRequest(Uri.parse(rawUrl));
    }

    _webController = controller;
  }

  Future<void> _openExternal() async {
    if (!_hasFile) return;
    final uri = Uri.tryParse(widget.material.fileUrl!);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  Future<void> _markCompleted() async {
    setState(() => _isMarking = true);
    try {
      await LmsService.completeMaterial(widget.material.id);
      if (!mounted) return;
      setState(() => _isCompleted = true);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Materi berhasil ditandai selesai!'),
          backgroundColor: AppTheme.accent,
        ),
      );
      Navigator.of(context).pop(true);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.danger),
      );
    } finally {
      if (mounted) {
        setState(() => _isMarking = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final m = widget.material;
    final hasHtml = m.rawHtml.trim().isNotEmpty;
    final hasPlainText = m.content.trim().isNotEmpty;

    if (_embedFullscreen && (_webController != null || _effectiveType == 'pdf')) {
      return Scaffold(
        appBar: AppBar(
          title: Text(m.title, maxLines: 1, overflow: TextOverflow.ellipsis),
          actions: [
            IconButton(
              tooltip: 'Keluar Layar Penuh',
              onPressed: () => setState(() => _embedFullscreen = false),
              icon: const Icon(Icons.fullscreen_exit_rounded),
            ),
            IconButton(
              tooltip: 'Buka di Aplikasi Luar',
              onPressed: _openExternal,
              icon: const Icon(Icons.open_in_new_rounded),
            ),
          ],
        ),
        body: _effectiveType == 'pdf'
            ? PdfPreviewBox(
                url: m.fileUrl!,
                height: MediaQuery.of(context).size.height,
              )
            : WebViewWidget(controller: _webController!),
      );
    }

    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              widget.courseTitle,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 12,
                color: AppTheme.primary,
                fontWeight: FontWeight.w700,
              ),
            ),
            Text(
              m.title,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
            ),
          ],
        ),
        actions: [
          if (_hasFile)
            IconButton(
              tooltip: _effectiveType == 'document'
                  ? 'Unduh Dokumen'
                  : 'Buka di Aplikasi Luar',
              onPressed: _openExternal,
              icon: Icon(
                _effectiveType == 'document'
                    ? Icons.download_rounded
                    : Icons.open_in_new_rounded,
              ),
            ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(18, 16, 18, 28),
        children: [
          Text(
            m.title,
            style: const TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.w800,
              color: AppTheme.textPrimary,
              height: 1.3,
            ),
          ),
          const SizedBox(height: 12),
          const Divider(height: 1, color: AppTheme.cardBorder),
          const SizedBox(height: 16),

          // 1. Teks Materi (HTML + dukungan rumus KaTeX)
          if (hasHtml)
            RichMathText(
              content: m.rawHtml,
              fontSize: 15,
              textColor: AppTheme.textPrimary,
              backgroundColor: Colors.white,
            )
          else if (hasPlainText)
            RichMathText(
              content: m.content,
              fontSize: 15,
              textColor: AppTheme.textPrimary,
              backgroundColor: Colors.white,
            ),

          // 2. Preview Gambar Langsung (Zoomable)
          if (_effectiveType == 'image') ...[
            if (hasHtml || hasPlainText) const SizedBox(height: 20),
            const Text(
              'Pratinjau Gambar',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: AppTheme.textSecondary,
              ),
            ),
            const SizedBox(height: 8),
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: Container(
                decoration: BoxDecoration(
                  color: AppTheme.surface,
                  border: Border.all(color: AppTheme.cardBorder),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: InteractiveViewer(
                  minScale: 1.0,
                  maxScale: 4.0,
                  child: Image.network(
                    m.fileUrl!,
                    fit: BoxFit.contain,
                    loadingBuilder: (context, child, loadingProgress) {
                      if (loadingProgress == null) return child;
                      return const SizedBox(
                        height: 220,
                        child: Center(child: CircularProgressIndicator()),
                      );
                    },
                    errorBuilder: (_, __, ___) => const Padding(
                      padding: EdgeInsets.all(24),
                      child: Text(
                        'Gagal memuat pratinjau gambar. Gunakan tombol di bawah.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: AppTheme.textSecondary),
                      ),
                    ),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: _openExternal,
              icon: const Icon(Icons.download_rounded),
              label: const Text('Unduh Gambar'),
            ),
          ],

          // 3. Preview PDF Langsung di Halaman (Mozilla PDF.js)
          if (_effectiveType == 'pdf' && _hasFile) ...[
            if (hasHtml || hasPlainText) const SizedBox(height: 20),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'Pratinjau Dokumen PDF',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textSecondary,
                  ),
                ),
                TextButton.icon(
                  onPressed: () => setState(() => _embedFullscreen = true),
                  icon: const Icon(Icons.fullscreen_rounded, size: 18),
                  label: const Text('Layar Penuh'),
                ),
              ],
            ),
            PdfPreviewBox(url: m.fileUrl!, height: 460),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: _openExternal,
              icon: const Icon(Icons.download_rounded),
              label: const Text('Unduh Dokumen PDF'),
            ),
          ],

          // 4. Preview Tersemat (YouTube, Video, Lab Virtual / Game, Tautan Web)
          if (_usesWebView && _webController != null) ...[
            if (hasHtml || hasPlainText) const SizedBox(height: 20),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  _sectionLabel(),
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textSecondary,
                  ),
                ),
                TextButton.icon(
                  onPressed: () => setState(() => _embedFullscreen = true),
                  icon: const Icon(Icons.fullscreen_rounded, size: 18),
                  label: const Text('Layar Penuh'),
                ),
              ],
            ),
            Container(
              height: (_effectiveType == 'youtube' || _effectiveType == 'video')
                  ? 230
                  : 460,
              decoration: BoxDecoration(
                border: Border.all(color: AppTheme.cardBorder),
                borderRadius: BorderRadius.circular(12),
              ),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: WebViewWidget(controller: _webController!),
              ),
            ),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: _openExternal,
              icon: Icon(
                _effectiveType == 'pdf' || _effectiveType == 'video'
                    ? Icons.download_rounded
                    : Icons.open_in_new_rounded,
              ),
              label: Text(_externalActionLabel()),
            ),
          ],

          // 4. Dokumen yang Memang Perlu Diunduh (DOCX, XLSX, PPTX, ZIP)
          if (_effectiveType == 'document' && _hasFile) ...[
            if (hasHtml || hasPlainText) const SizedBox(height: 20),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: AppTheme.surface,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.cardBorder),
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.description_rounded,
                    color: AppTheme.warning,
                    size: 28,
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Text(
                      'Berkas Dokumen Lampiran',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      minimumSize: const Size(0, 40),
                      padding: const EdgeInsets.symmetric(horizontal: 14),
                    ),
                    onPressed: _openExternal,
                    icon: const Icon(Icons.download_rounded, size: 18),
                    label: const Text('Unduh'),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
      bottomNavigationBar: widget.isPreviewOnly
          ? SafeArea(
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                color: AppTheme.primary.withValues(alpha: 0.08),
                child: const Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.visibility_rounded, size: 16, color: AppTheme.primary),
                    SizedBox(width: 6),
                    Text(
                      'Pratinjau Tampilan Siswa (Mode Guru)',
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.primary,
                      ),
                    ),
                  ],
                ),
              ),
            )
          : SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                child: ElevatedButton.icon(
                  onPressed: (_isMarking || (!_isCompleted && _remainingSeconds > 0))
                      ? null
                      : _markCompleted,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: _isCompleted ? AppTheme.accent : AppTheme.primary,
                  ),
                  icon: _isMarking
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                          ),
                        )
                      : Icon(
                          _remainingSeconds > 0 && !_isCompleted
                              ? Icons.hourglass_top_rounded
                              : (_isCompleted
                                  ? Icons.check_circle_rounded
                                  : Icons.check_circle_outline_rounded),
                        ),
                  label: Text(
                    _remainingSeconds > 0 && !_isCompleted
                        ? 'Baca Materi Terlebih Dahulu (${_remainingSeconds}d)'
                        : (_isCompleted
                            ? 'Sudah Selesai Dipelajari'
                            : 'Tandai Selesai Dipelajari'),
                  ),
                ),
              ),
            ),
    );
  }

  String _sectionLabel() {
    switch (_effectiveType) {
      case 'youtube':
        return 'Video Pembelajaran (YouTube)';
      case 'video':
        return 'Pemutar Video';
      case 'pdf':
        return 'Pratinjau Dokumen PDF';
      case 'interactive':
        return 'Lab Virtual / Aktivitas Interaktif';
      case 'link':
        return 'Pratinjau Tautan Materi';
      default:
        return 'Pratinjau Materi';
    }
  }

  String _externalActionLabel() {
    switch (_effectiveType) {
      case 'youtube':
        return 'Buka di Aplikasi YouTube';
      case 'video':
        return 'Unduh / Putar di Aplikasi Lain';
      case 'pdf':
        return 'Unduh Dokumen PDF';
      case 'interactive':
        return 'Buka Lab / Game di Browser';
      case 'link':
        return 'Buka Tautan di Browser';
      default:
        return 'Unduh / Buka Berkas';
    }
  }
}
