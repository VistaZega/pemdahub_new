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
                    ...sub.files.map(
                      (f) => Container(
                        margin: const EdgeInsets.only(bottom: 6),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(color: AppTheme.cardBorder),
                        ),
                        child: ListTile(
                          dense: true,
                          leading: const Icon(
                            Icons.insert_drive_file_rounded,
                            color: AppTheme.primary,
                            size: 20,
                          ),
                          title: Text(
                            f.name,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                          trailing: const Icon(
                            Icons.open_in_new_rounded,
                            size: 18,
                            color: AppTheme.primary,
                          ),
                          onTap: () => _openUrl(f.url),
                        ),
                      ),
                    ),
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
}
