import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_widget_from_html_core/flutter_widget_from_html_core.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../theme/app_theme.dart';

/// Merender teks HTML biasa secara instan dengan HtmlWidget,
/// atau otomatis memakai KaTeX WebView apabila konten mengandung rumus LaTeX
/// ($...$, $$...$$, \(...\), \[...\]).
class RichMathText extends StatefulWidget {
  final String content;
  final double fontSize;
  final FontWeight fontWeight;
  final Color textColor;
  final Color backgroundColor;

  const RichMathText({
    super.key,
    required this.content,
    this.fontSize = 15,
    this.fontWeight = FontWeight.w400,
    this.textColor = AppTheme.textPrimary,
    this.backgroundColor = Colors.transparent,
  });

  static final RegExp _mathRegex = RegExp(
    r'(\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|\$[^\$]+?\$)',
  );

  static bool containsMath(String text) {
    return _mathRegex.hasMatch(text);
  }

  @override
  State<RichMathText> createState() => _RichMathTextState();
}

class _RichMathTextState extends State<RichMathText> {
  WebViewController? _controller;
  double _webHeight = 48;

  bool get _hasMath => RichMathText.containsMath(widget.content);

  String get _normalizedContent {
    final raw = widget.content;
    final hasHtmlTags = RegExp(r'<(p|br|div|ul|ol|li|h[1-6])\b', caseSensitive: false)
        .hasMatch(raw);
    if (!hasHtmlTags && raw.contains('\n')) {
      return raw.replaceAll('\r\n', '\n').replaceAll('\n', '<br>');
    }
    return raw;
  }

  @override
  void initState() {
    super.initState();
    if (_hasMath) {
      _initWebView();
    }
  }

  @override
  void didUpdateWidget(covariant RichMathText oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.content != widget.content) {
      if (_hasMath) {
        _webHeight = 48;
        _initWebView();
      } else {
        _controller = null;
      }
    }
  }

  String _colorHex(Color c) {
    final r = (c.r * 255).round().toRadixString(16).padLeft(2, '0');
    final g = (c.g * 255).round().toRadixString(16).padLeft(2, '0');
    final b = (c.b * 255).round().toRadixString(16).padLeft(2, '0');
    return '#$r$g$b';
  }

  void _initWebView() {
    final colorCss = _colorHex(widget.textColor);
    final bgCss = widget.backgroundColor == Colors.transparent
        ? 'transparent'
        : _colorHex(widget.backgroundColor);
    final weightCss = widget.fontWeight.value;
    final contentJson = jsonEncode(_normalizedContent);

    final html = '''
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.css">
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/contrib/auto-render.min.js"></script>
  <style>
    * { box-sizing: border-box; }
    html, body {
      margin: 0;
      padding: 0;
      background: $bgCss;
      color: $colorCss;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      font-size: ${widget.fontSize}px;
      font-weight: $weightCss;
      line-height: 1.6;
      overflow-x: auto;
      overflow-y: hidden;
    }
    #content p { margin: 0 0 10px 0; }
    #content p:last-child { margin-bottom: 0; }
    .katex-display { overflow-x: auto; overflow-y: hidden; padding: 4px 0; }
  </style>
</head>
<body>
  <div id="content"></div>
  <script>
    const raw = $contentJson;
    const el = document.getElementById('content');
    el.innerHTML = raw;

    function reportHeight() {
      const h = Math.max(document.body.scrollHeight, el.scrollHeight, 24);
      if (window.SizeChannel) {
        SizeChannel.postMessage(String(h));
      }
    }

    function tryRender() {
      if (window.renderMathInElement) {
        renderMathInElement(el, {
          delimiters: [
            {left: '\$\$', right: '\$\$', display: true},
            {left: '\$', right: '\$', display: false},
            {left: '\\\\(', right: '\\\\)', display: false},
            {left: '\\\\[', right: '\\\\]', display: true}
          ],
          throwOnError: false
        });
        reportHeight();
        setTimeout(reportHeight, 150);
      } else {
        setTimeout(tryRender, 60);
      }
    }

    reportHeight();
    tryRender();
  </script>
</body>
</html>
''';

    final controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(Colors.transparent)
      ..addJavaScriptChannel(
        'SizeChannel',
        onMessageReceived: (msg) {
          final parsed = double.tryParse(msg.message);
          if (parsed != null && parsed > 0 && mounted) {
            final next = parsed + 6;
            if ((next - _webHeight).abs() > 2) {
              setState(() => _webHeight = next);
            }
          }
        },
      )
      ..loadHtmlString(html, baseUrl: 'https://perguruanpembda.com');

    _controller = controller;
  }

  @override
  Widget build(BuildContext context) {
    if (!_hasMath || _controller == null) {
      return HtmlWidget(
        _normalizedContent,
        textStyle: TextStyle(
          fontSize: widget.fontSize,
          height: 1.6,
          fontWeight: widget.fontWeight,
          color: widget.textColor,
        ),
        customStylesBuilder: (element) {
          if (element.localName == 'p') {
            return {'margin-bottom': '10px'};
          }
          if (element.localName == 'li') {
            return {'margin-bottom': '6px'};
          }
          return null;
        },
      );
    }

    return SizedBox(
      height: _webHeight,
      width: double.infinity,
      child: WebViewWidget(controller: _controller!),
    );
  }
}
