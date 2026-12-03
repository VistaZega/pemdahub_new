import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/lms_service.dart';

class LmsAssignmentScreen extends StatefulWidget {
  final LmsAssignmentItem assignment;

  const LmsAssignmentScreen({super.key, required this.assignment});

  @override
  State<LmsAssignmentScreen> createState() => _LmsAssignmentScreenState();
}

class _LmsAssignmentScreenState extends State<LmsAssignmentScreen> {
  late TextEditingController _textController;
  String? _selectedFilePath;
  String? _selectedFileName;
  bool _isSubmitting = false;

  @override
  void initState() {
    super.initState();
    _textController = TextEditingController(
      text: widget.assignment.submission?.submissionText ?? '',
    );
  }

  @override
  void dispose() {
    _textController.dispose();
    super.dispose();
  }

  Future<void> _pickFile() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'zip'],
    );
    if (result != null && result.files.single.path != null) {
      setState(() {
        _selectedFilePath = result.files.single.path;
        _selectedFileName = result.files.single.name;
      });
    }
  }

  Future<void> _openUrl(String url) async {
    final uri = Uri.tryParse(url);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  Future<void> _submit() async {
    setState(() => _isSubmitting = true);
    try {
      final msg = await LmsService.submitAssignment(
        assignmentId: widget.assignment.id,
        submissionText: _textController.text,
        filePath: _selectedFilePath,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg), backgroundColor: AppTheme.accent),
      );
      Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: AppTheme.danger),
      );
    } finally {
      if (mounted) {
        setState(() => _isSubmitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final a = widget.assignment;
    final sub = a.submission;
    final alreadySubmitted = sub != null && sub.status != 'draft';
    final needsRevision = alreadySubmitted && sub.needsRevision;
    final isGraded = alreadySubmitted && sub.score != null && !needsRevision;
    // Kondisi 1: Belum kirim -> bisa kirim ("Kirim Berkas")
    // Kondisi 2: Sudah kirim & diminta revisi (atau allowResubmit sebelum dinilai) -> "Kirim Ulang Revisi"
    // Kondisi 3: Sudah kirim & tidak boleh revisi -> tombol terkunci / disabled
    final canResubmit =
        alreadySubmitted && (needsRevision || (a.allowResubmit && !isGraded));
    final canSubmit = !alreadySubmitted || canResubmit;

    final String actionLabel;
    if (!alreadySubmitted) {
      actionLabel = 'Kirim Berkas';
    } else if (canResubmit) {
      actionLabel = 'Kirim Ulang Revisi';
    } else {
      actionLabel = isGraded
          ? 'Sudah Dinilai (Tidak Dapat Direvisi)'
          : 'Tugas Sudah Dikirim (Tidak Dapat Direvisi)';
    }

    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(title: const Text('Detail & Pengumpulan Tugas')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (a.courseName.isNotEmpty)
            Text(
              a.courseName,
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: AppTheme.primary,
              ),
            ),
          const SizedBox(height: 4),
          Text(
            a.title,
            style: const TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w800,
              color: AppTheme.textPrimary,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            a.deadline != null
                ? 'Tenggat: ${a.deadline} • Maks. Skor ${a.maxScore}'
                : 'Maks. Skor ${a.maxScore}',
            style: TextStyle(
              fontSize: 12,
              color: (!alreadySubmitted && a.isOverdue)
                  ? AppTheme.danger
                  : AppTheme.textSecondary,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 14),
          if (a.description.isNotEmpty)
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: AppTheme.surface,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Text(
                a.description,
                style: const TextStyle(fontSize: 13, height: 1.5),
              ),
            ),
          if (a.attachmentUrl != null && a.attachmentUrl!.isNotEmpty) ...[
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: () => _openUrl(a.attachmentUrl!),
              icon: const Icon(Icons.download_rounded),
              label: const Text('Unduh Lampiran Soal'),
            ),
          ],

          // Tampilan Jawaban & Berkas yang Sudah Pernah Dikirim
          if (alreadySubmitted) ...[
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: (needsRevision
                        ? AppTheme.warning
                        : (isGraded ? AppTheme.primary : AppTheme.accent))
                    .withValues(alpha: 0.06),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(
                  color: (needsRevision
                          ? AppTheme.warning
                          : (isGraded ? AppTheme.primary : AppTheme.accent))
                      .withValues(alpha: 0.35),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(
                        needsRevision
                            ? Icons.edit_note_rounded
                            : (isGraded
                                ? Icons.verified_rounded
                                : Icons.assignment_turned_in_rounded),
                        color: needsRevision
                            ? AppTheme.warning
                            : (isGraded ? AppTheme.primary : AppTheme.accent),
                        size: 20,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          needsRevision
                              ? 'Guru Meminta Revisi Tugas'
                              : (isGraded
                                  ? 'Sudah Dinilai • Nilai: ${sub.score!.toStringAsFixed(0)} / ${a.maxScore}'
                                  : 'Status: ${sub.status == 'late' ? 'TERLAMBAT DIKUMPULKAN' : 'SUDAH DIKERJAKAN'}'),
                          style: TextStyle(
                            fontWeight: FontWeight.w800,
                            fontSize: 13,
                            color: needsRevision
                                ? AppTheme.warning
                                : (isGraded
                                    ? AppTheme.primary
                                    : AppTheme.accent),
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (sub.submittedAt != null) ...[
                    const SizedBox(height: 6),
                    Text(
                      'Dikumpulkan pada: ${sub.submittedAt}',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppTheme.textSecondary,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                  if (needsRevision &&
                      sub.revisionNotes != null &&
                      sub.revisionNotes!.trim().isNotEmpty) ...[
                    const SizedBox(height: 10),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: AppTheme.warning.withValues(alpha: 0.5),
                        ),
                      ),
                      child: Text(
                        'Catatan Revisi Guru: ${sub.revisionNotes}',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                  if (!needsRevision &&
                      sub.feedback != null &&
                      sub.feedback!.trim().isNotEmpty) ...[
                    const SizedBox(height: 10),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: AppTheme.cardBorder),
                      ),
                      child: Text(
                        'Catatan Guru: ${sub.feedback}',
                        style: const TextStyle(fontSize: 12),
                      ),
                    ),
                  ],
                  const SizedBox(height: 12),
                  const Text(
                    'Catatan / Jawaban Teks Anda:',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: AppTheme.cardBorder),
                    ),
                    child: Text(
                      (sub.submissionText != null &&
                              sub.submissionText!.trim().isNotEmpty)
                          ? sub.submissionText!
                          : 'Tidak ada catatan teks (hanya lampiran berkas).',
                      style: TextStyle(
                        fontSize: 13,
                        height: 1.45,
                        color: (sub.submissionText != null &&
                                sub.submissionText!.trim().isNotEmpty)
                            ? AppTheme.textPrimary
                            : AppTheme.textSecondary,
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Berkas Terkirim:',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 4),
                  if (sub.files.isEmpty)
                    const Text(
                      'Tidak ada berkas yang dilampirkan.',
                      style: TextStyle(
                        fontSize: 12,
                        color: AppTheme.textSecondary,
                      ),
                    )
                  else
                    ...sub.files.map(_buildSubmittedFilePreview),
                ],
              ),
            ),
          ],

          // Form Edit/Upload (hanya tampil jika belum kirim atau boleh revisi)
          if (canSubmit) ...[
            const SizedBox(height: 20),
            Text(
              alreadySubmitted ? 'Perbarui Jawaban Revisi' : 'Jawaban Anda',
              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            TextField(
              controller: _textController,
              maxLines: 5,
              decoration: const InputDecoration(
                hintText: 'Ketik jawaban atau catatan pengumpulan di sini...',
              ),
            ),
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: _pickFile,
              icon: const Icon(Icons.attach_file_rounded),
              label: Text(
                _selectedFileName ??
                    (alreadySubmitted
                        ? 'Pilih Berkas Revisi Baru (Opsional)'
                        : 'Pilih Berkas / Foto (PDF, DOCX, JPG, PNG)'),
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],

          const SizedBox(height: 20),
          ElevatedButton(
            onPressed: (!canSubmit || _isSubmitting) ? null : _submit,
            style: ElevatedButton.styleFrom(
              backgroundColor:
                  canResubmit ? AppTheme.warning : AppTheme.primary,
            ),
            child: _isSubmitting
                ? const SizedBox(
                    width: 22,
                    height: 22,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.5,
                      valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                    ),
                  )
                : Text(actionLabel),
          ),
        ],
      ),
    );
  }

  Widget _buildSubmittedFilePreview(LmsSubmittedFile f) {
    final lower = f.url.toLowerCase();
    final isImage = f.type == 'image' ||
        lower.endsWith('.jpg') ||
        lower.endsWith('.jpeg') ||
        lower.endsWith('.png') ||
        lower.endsWith('.webp');
    final isPdf = f.type == 'pdf' || lower.contains('.pdf');

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                isPdf
                    ? Icons.picture_as_pdf_rounded
                    : (isImage
                        ? Icons.image_rounded
                        : Icons.insert_drive_file_rounded),
                color: isPdf
                    ? AppTheme.danger
                    : (isImage ? AppTheme.accent : AppTheme.primary),
                size: 20,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  f.name,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              TextButton.icon(
                onPressed: () => _openUrl(f.url),
                icon: const Icon(Icons.open_in_new_rounded, size: 16),
                label: const Text('Buka', style: TextStyle(fontSize: 11)),
                style: TextButton.styleFrom(
                  padding: const EdgeInsets.symmetric(horizontal: 8),
                  minimumSize: const Size(0, 30),
                ),
              ),
            ],
          ),
          if (isImage) ...[
            const SizedBox(height: 8),
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: Container(
                constraints: const BoxConstraints(maxHeight: 280),
                width: double.infinity,
                color: AppTheme.surface,
                child: InteractiveViewer(
                  minScale: 1.0,
                  maxScale: 4.0,
                  child: Image.network(
                    f.url,
                    fit: BoxFit.contain,
                    loadingBuilder: (context, child, progress) {
                      if (progress == null) return child;
                      return const SizedBox(
                        height: 160,
                        child: Center(child: CircularProgressIndicator()),
                      );
                    },
                    errorBuilder: (_, __, ___) => const Padding(
                      padding: EdgeInsets.all(16),
                      child: Text(
                        'Gagal memuat pratinjau gambar. Tekan "Buka" di kanan atas.',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontSize: 11,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ] else if (isPdf) ...[
            const SizedBox(height: 8),
            _InlinePdfBox(url: f.url),
          ],
        ],
      ),
    );
  }
}

class _InlinePdfBox extends StatefulWidget {
  final String url;

  const _InlinePdfBox({required this.url});

  @override
  State<_InlinePdfBox> createState() => _InlinePdfBoxState();
}

class _InlinePdfBoxState extends State<_InlinePdfBox> {
  late final WebViewController _controller;

  @override
  void initState() {
    super.initState();
    final encoded = Uri.encodeComponent(widget.url);
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..loadRequest(
        Uri.parse('https://docs.google.com/gview?embedded=true&url=$encoded'),
      );
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 360,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(8),
        child: WebViewWidget(controller: _controller),
      ),
    );
  }
}
