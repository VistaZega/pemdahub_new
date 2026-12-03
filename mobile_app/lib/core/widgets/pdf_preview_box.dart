import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../theme/app_theme.dart';

/// Menampilkan pratinjau PDF langsung di dalam halaman menggunakan Mozilla PDF.js
/// (tanpa bergantung pada Google Docs Viewer yang sering gagal memuat).
class PdfPreviewBox extends StatefulWidget {
  final String url;
  final double height;

  const PdfPreviewBox({
    super.key,
    required this.url,
    this.height = 420,
  });

  @override
  State<PdfPreviewBox> createState() => _PdfPreviewBoxState();
}

class _PdfPreviewBoxState extends State<PdfPreviewBox> {
  late final WebViewController _controller;

  @override
  void initState() {
    super.initState();
    final normalizedUrl = widget.url.startsWith('http://perguruanpembda.com')
        ? widget.url.replaceFirst('http://', 'https://')
        : widget.url;
    final safeUrlJson = jsonEncode(normalizedUrl);
    final html = '''
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=4.0, user-scalable=yes">
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 8px;
      background: #f1f5f9;
      font-family: -apple-system, BlinkMacSystemFont, sans-serif;
    }
    #status {
      text-align: center;
      padding: 24px 12px;
      color: #475569;
      font-size: 13px;
    }
    canvas {
      display: block;
      width: 100%;
      height: auto;
      margin: 0 auto 10px auto;
      background: #ffffff;
      border-radius: 6px;
      box-shadow: 0 1px 4px rgba(15, 23, 42, 0.12);
    }
  </style>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
</head>
<body>
  <div id="status">Memuat dokumen PDF...</div>
  <div id="pages"></div>
  <script>
    (async function() {
      const statusEl = document.getElementById('status');
      const pagesEl = document.getElementById('pages');
      const pdfUrl = $safeUrlJson;
      try {
        if (!window.pdfjsLib) {
          throw new Error('PDF.js gagal dimuat');
        }
        const pdf = await pdfjsLib.getDocument({
          url: pdfUrl,
          disableWorker: true,
          withCredentials: false
        }).promise;
        statusEl.textContent = pdf.numPages + ' halaman';
        statusEl.style.padding = '4px 0 8px 0';
        statusEl.style.fontSize = '11px';

        const containerWidth = Math.max(window.innerWidth - 16, 300);
        for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
          const page = await pdf.getPage(pageNum);
          const unscaled = page.getViewport({ scale: 1.0 });
          const scale = Math.min((containerWidth * (window.devicePixelRatio || 1)) / unscaled.width, 2.5);
          const viewport = page.getViewport({ scale: scale });

          const canvas = document.createElement('canvas');
          const ctx = canvas.getContext('2d');
          canvas.width = viewport.width;
          canvas.height = viewport.height;
          pagesEl.appendChild(canvas);

          await page.render({ canvasContext: ctx, viewport: viewport }).promise;
        }
      } catch (err) {
        const msg = (err && (err.status === 404 || String(err).includes('404')))
          ? 'Berkas PDF tidak ditemukan di server (404).'
          : 'Pratinjau PDF tidak dapat dimuat langsung.<br>Gunakan tombol <b>Buka</b> di kanan atas.';
        statusEl.innerHTML = msg;
        statusEl.style.color = '#dc2626';
      }
    })();
  </script>
</body>
</html>
''';

    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..loadHtmlString(html, baseUrl: 'https://perguruanpembda.com');
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      height: widget.height,
      decoration: BoxDecoration(
        color: AppTheme.surface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: WebViewWidget(controller: _controller),
      ),
    );
  }
}
