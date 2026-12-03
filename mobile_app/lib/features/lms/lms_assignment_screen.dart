import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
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
    final canSubmit = !alreadySubmitted || a.allowResubmit;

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
              color: a.isOverdue ? AppTheme.danger : AppTheme.textSecondary,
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
              onPressed: () async {
                final uri = Uri.tryParse(a.attachmentUrl!);
                if (uri != null) {
                  await launchUrl(uri, mode: LaunchMode.externalApplication);
                }
              },
              icon: const Icon(Icons.download_rounded),
              label: const Text('Unduh Lampiran Soal'),
            ),
          ],
          if (alreadySubmitted) ...[
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: AppTheme.accent.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: AppTheme.accent.withValues(alpha: 0.35),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Status: ${sub.status.toUpperCase()}'
                    '${sub.score != null ? ' • Nilai: ${sub.score}' : ''}',
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      color: AppTheme.accent,
                    ),
                  ),
                  if (sub.submittedAt != null)
                    Text(
                      'Dikumpulkan: ${sub.submittedAt}',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                  if (sub.feedback != null && sub.feedback!.isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Text(
                      'Catatan Guru: ${sub.feedback}',
                      style: const TextStyle(fontSize: 12),
                    ),
                  ],
                ],
              ),
            ),
          ],
          const SizedBox(height: 20),
          if (canSubmit) ...[
            const Text(
              'Jawaban Anda',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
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
                _selectedFileName ?? 'Pilih Berkas / Foto (PDF, DOCX, JPG, PNG)',
                overflow: TextOverflow.ellipsis,
              ),
            ),
            const SizedBox(height: 20),
            ElevatedButton(
              onPressed: _isSubmitting ? null : _submit,
              child: _isSubmitting
                  ? const SizedBox(
                      width: 22,
                      height: 22,
                      child: CircularProgressIndicator(
                        strokeWidth: 2.5,
                        valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                      ),
                    )
                  : Text(alreadySubmitted ? 'Kirim Ulang Tugas' : 'Kirim Tugas'),
            ),
          ],
        ],
      ),
    );
  }
}
