import 'package:flutter/material.dart';
import 'package:flutter_widget_from_html_core/flutter_widget_from_html_core.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/lms_service.dart';

class LmsMaterialReaderScreen extends StatefulWidget {
  final LmsMaterialItem material;
  final String courseTitle;

  const LmsMaterialReaderScreen({
    super.key,
    required this.material,
    required this.courseTitle,
  });

  @override
  State<LmsMaterialReaderScreen> createState() =>
      _LmsMaterialReaderScreenState();
}

class _LmsMaterialReaderScreenState extends State<LmsMaterialReaderScreen> {
  bool _isMarking = false;
  late bool _isCompleted;
  bool _pdfFullscreen = false;
  WebViewController? _pdfWebController;

  @override
  void initState() {
    super.initState();
    _isCompleted = widget.material.isCompleted;
    if (_isPdf) {
      final encodedUrl = Uri.encodeComponent(widget.material.fileUrl!);
      final viewerUrl =
          'https://docs.google.com/gview?embedded=true&url=$encodedUrl';
      _pdfWebController = WebViewController()
        ..setJavaScriptMode(JavaScriptMode.unrestricted)
        ..loadRequest(Uri.parse(viewerUrl));
    }
  }

  bool get _hasFile =>
      widget.material.fileUrl != null &&
      widget.material.fileUrl!.trim().isNotEmpty;

  bool get _isPdf {
    if (!_hasFile) return false;
    final type = widget.material.materialType.toLowerCase();
    final url = widget.material.fileUrl!.toLowerCase();
    return type == 'pdf' || url.contains('.pdf');
  }

  bool get _isImage {
    if (!_hasFile) return false;
    final type = widget.material.materialType.toLowerCase();
    final url = widget.material.fileUrl!.toLowerCase();
    return type == 'image' ||
        url.endsWith('.jpg') ||
        url.endsWith('.jpeg') ||
        url.endsWith('.png') ||
        url.endsWith('.webp') ||
        url.endsWith('.gif');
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

    if (_pdfFullscreen && _isPdf && _pdfWebController != null) {
      return Scaffold(
        appBar: AppBar(
          title: Text(m.title, maxLines: 1, overflow: TextOverflow.ellipsis),
          actions: [
            IconButton(
              tooltip: 'Keluar Layar Penuh',
              onPressed: () => setState(() => _pdfFullscreen = false),
              icon: const Icon(Icons.fullscreen_exit_rounded),
            ),
            IconButton(
              tooltip: 'Unduh / Buka Eksternal',
              onPressed: _openExternal,
              icon: const Icon(Icons.download_rounded),
            ),
          ],
        ),
        body: WebViewWidget(controller: _pdfWebController!),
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
              tooltip: 'Unduh / Buka Eksternal',
              onPressed: _openExternal,
              icon: const Icon(Icons.download_rounded),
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

          // 1. Teks Materi (HTML terformat rapi)
          if (hasHtml)
            HtmlWidget(
              m.rawHtml,
              textStyle: const TextStyle(
                fontSize: 15,
                height: 1.65,
                color: AppTheme.textPrimary,
              ),
              customStylesBuilder: (element) {
                if (element.localName == 'p') {
                  return {'margin-bottom': '12px', 'text-align': 'left'};
                }
                if (element.localName == 'li') {
                  return {'margin-bottom': '6px'};
                }
                if (element.localName == 'h1' ||
                    element.localName == 'h2' ||
                    element.localName == 'h3') {
                  return {
                    'margin-top': '14px',
                    'margin-bottom': '8px',
                    'font-weight': 'bold',
                  };
                }
                return null;
              },
            )
          else if (hasPlainText)
            Text(
              m.content,
              style: const TextStyle(
                fontSize: 15,
                height: 1.65,
                color: AppTheme.textPrimary,
              ),
            ),

          // 2. Preview Gambar Langsung (Zoomable)
          if (_isImage) ...[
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
                        'Gagal memuat pratinjau gambar. Gunakan tombol unduh di bawah.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: AppTheme.textSecondary),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],

          // 3. Preview PDF Langsung di Halaman (WebView + Google Docs Viewer)
          if (_isPdf && _pdfWebController != null) ...[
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
                  onPressed: () => setState(() => _pdfFullscreen = true),
                  icon: const Icon(Icons.fullscreen_rounded, size: 18),
                  label: const Text('Layar Penuh'),
                ),
              ],
            ),
            Container(
              height: 480,
              decoration: BoxDecoration(
                border: Border.all(color: AppTheme.cardBorder),
                borderRadius: BorderRadius.circular(12),
              ),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: WebViewWidget(controller: _pdfWebController!),
              ),
            ),
          ],

          // 4. Tombol Unduh / Buka Eksternal
          if (_hasFile) ...[
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: _openExternal,
              icon: const Icon(Icons.download_rounded),
              label: Text(
                _isPdf || _isImage
                    ? 'Unduh / Buka di Aplikasi Lain'
                    : 'Buka / Unduh Berkas Materi',
              ),
            ),
          ],
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
          child: ElevatedButton.icon(
            onPressed: _isMarking ? null : _markCompleted,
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
                    _isCompleted
                        ? Icons.check_circle_rounded
                        : Icons.check_circle_outline_rounded,
                  ),
            label: Text(
              _isCompleted
                  ? 'Sudah Selesai Dipelajari'
                  : 'Tandai Selesai Dipelajari',
            ),
          ),
        ),
      ),
    );
  }
}
