import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/lms_service.dart';
import 'lms_assignment_screen.dart';

class LmsCourseDetailScreen extends StatefulWidget {
  final LmsCourseItem course;

  const LmsCourseDetailScreen({super.key, required this.course});

  @override
  State<LmsCourseDetailScreen> createState() => _LmsCourseDetailScreenState();
}

class _LmsCourseDetailScreenState extends State<LmsCourseDetailScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  late Future<LmsCourseDetail> _future;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _future = LmsService.getCourseDetail(widget.course.id);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = LmsService.getCourseDetail(widget.course.id);
    });
    await _future;
  }

  Future<void> _openMaterial(LmsMaterialItem material) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return DraggableScrollableSheet(
          initialChildSize: 0.72,
          minChildSize: 0.45,
          maxChildSize: 0.94,
          expand: false,
          builder: (_, controller) {
            return Padding(
              padding: const EdgeInsets.all(20),
              child: ListView(
                controller: controller,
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
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          material.materialType.toUpperCase(),
                          style: const TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.primary,
                          ),
                        ),
                      ),
                      const Spacer(),
                      IconButton(
                        onPressed: () => Navigator.of(ctx).pop(),
                        icon: const Icon(Icons.close_rounded),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    material.title,
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 14),
                  if (material.content.isNotEmpty)
                    Text(
                      material.content,
                      style: const TextStyle(
                        fontSize: 14,
                        height: 1.55,
                        color: AppTheme.textPrimary,
                      ),
                    )
                  else
                    const Text(
                      'Materi ini berupa berkas atau tautan eksternal. Klik tombol di bawah untuk membukanya.',
                      style: TextStyle(
                        fontSize: 13,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                  const SizedBox(height: 20),
                  if (material.fileUrl != null && material.fileUrl!.isNotEmpty)
                    OutlinedButton.icon(
                      onPressed: () async {
                        final uri = Uri.tryParse(material.fileUrl!);
                        if (uri != null) {
                          await launchUrl(
                            uri,
                            mode: LaunchMode.externalApplication,
                          );
                        }
                      },
                      icon: const Icon(Icons.open_in_new_rounded),
                      label: const Text('Buka Berkas / Video / Tautan'),
                    ),
                  const SizedBox(height: 12),
                  ElevatedButton.icon(
                    onPressed: () async {
                      try {
                        await LmsService.completeMaterial(material.id);
                        if (!ctx.mounted) return;
                        Navigator.of(ctx).pop();
                        _refresh();
                      } catch (e) {
                        if (!ctx.mounted) return;
                        ScaffoldMessenger.of(ctx).showSnackBar(
                          SnackBar(content: Text(e.toString())),
                        );
                      }
                    },
                    icon: const Icon(Icons.check_circle_outline_rounded),
                    label: Text(
                      material.isCompleted
                          ? 'Sudah Selesai Dibaca'
                          : 'Tandai Selesai Dipelajari',
                    ),
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              widget.course.subjectName,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
            ),
            Text(
              widget.course.teacherName,
              style: const TextStyle(
                fontSize: 11,
                color: AppTheme.textSecondary,
              ),
            ),
          ],
        ),
        bottom: TabBar(
          controller: _tabController,
          labelColor: AppTheme.primary,
          indicatorColor: AppTheme.primary,
          tabs: const [
            Tab(text: 'Materi'),
            Tab(text: 'Tugas'),
          ],
        ),
      ),
      body: FutureBuilder<LmsCourseDetail>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      snapshot.error.toString(),
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppTheme.textSecondary),
                    ),
                    const SizedBox(height: 12),
                    ElevatedButton(
                      onPressed: _refresh,
                      child: const Text('Coba Lagi'),
                    ),
                  ],
                ),
              ),
            );
          }

          final detail = snapshot.data!;
          return TabBarView(
            controller: _tabController,
            children: [
              _buildModulesAndMaterialsList(detail),
              _buildAssignmentsList(detail.assignments),
            ],
          );
        },
      ),
    );
  }

  Widget _buildModulesAndMaterialsList(LmsCourseDetail detail) {
    if (detail.modules.isEmpty && detail.materials.isEmpty) {
      return const Center(
        child: Text(
          'Belum ada modul atau materi pada kursus ini.',
          style: TextStyle(color: AppTheme.textSecondary),
        ),
      );
    }

    if (detail.modules.isEmpty) {
      return _buildFlatMaterialsList(detail.materials);
    }

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView.builder(
        padding: EdgeInsets.zero,
        itemCount: detail.modules.length,
        itemBuilder: (context, modIndex) {
          final mod = detail.modules[modIndex];
          return Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: double.infinity,
                color: AppTheme.surface,
                padding:
                    const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      mod.title,
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.primary,
                      ),
                    ),
                    if (mod.description.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        mod.description,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              if (mod.materials.isEmpty)
                const Padding(
                  padding: EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  child: Text(
                    'Belum ada materi pada modul ini.',
                    style:
                        TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                  ),
                )
              else
                ...mod.materials.map(_buildMaterialTile),
            ],
          );
        },
      ),
    );
  }

  Widget _buildFlatMaterialsList(List<LmsMaterialItem> materials) {
    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView.builder(
        padding: EdgeInsets.zero,
        itemCount: materials.length,
        itemBuilder: (context, index) => _buildMaterialTile(materials[index]),
      ),
    );
  }

  Widget _buildMaterialTile(LmsMaterialItem m) {
    final hasText = m.content.trim().isNotEmpty;
    final hasFile = m.fileUrl != null && m.fileUrl!.trim().isNotEmpty;
    final type = m.materialType.toLowerCase();

    final IconData leadingIcon;
    final Color leadingColor;
    final String fileBadgeLabel;

    if (type == 'pdf' || (hasFile && m.fileUrl!.toLowerCase().contains('.pdf'))) {
      fileBadgeLabel = 'PDF';
    } else if (type == 'video') {
      fileBadgeLabel = 'VIDEO';
    } else if (type == 'image') {
      fileBadgeLabel = 'GAMBAR';
    } else if (type == 'link') {
      fileBadgeLabel = 'TAUTAN';
    } else {
      fileBadgeLabel = 'FILE';
    }

    if (hasText && hasFile) {
      leadingIcon = Icons.library_books_rounded;
      leadingColor = const Color(0xFF7C3AED);
    } else if (hasFile) {
      if (fileBadgeLabel == 'PDF') {
        leadingIcon = Icons.picture_as_pdf_rounded;
        leadingColor = AppTheme.danger;
      } else if (fileBadgeLabel == 'VIDEO') {
        leadingIcon = Icons.play_circle_fill_rounded;
        leadingColor = const Color(0xFFE11D48);
      } else if (fileBadgeLabel == 'GAMBAR') {
        leadingIcon = Icons.image_rounded;
        leadingColor = const Color(0xFF0D9488);
      } else if (fileBadgeLabel == 'TAUTAN') {
        leadingIcon = Icons.link_rounded;
        leadingColor = AppTheme.primaryLight;
      } else {
        leadingIcon = Icons.attach_file_rounded;
        leadingColor = AppTheme.warning;
      }
    } else {
      leadingIcon = Icons.article_rounded;
      leadingColor = AppTheme.primary;
    }

    return Column(
      children: [
        ListTile(
          contentPadding:
              const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          leading: CircleAvatar(
            backgroundColor: leadingColor.withValues(alpha: 0.12),
            child: Icon(leadingIcon, color: leadingColor, size: 22),
          ),
          title: Text(
            m.title,
            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
          ),
          subtitle: Padding(
            padding: const EdgeInsets.only(top: 5),
            child: Wrap(
              spacing: 6,
              runSpacing: 4,
              children: [
                if (hasText) _typeBadge('TEKS', AppTheme.primary),
                if (hasFile) _typeBadge(fileBadgeLabel, leadingColor),
                if (!hasText && !hasFile)
                  _typeBadge(m.materialType.toUpperCase(), AppTheme.textSecondary),
              ],
            ),
          ),
          trailing: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (m.isCompleted)
                const Padding(
                  padding: EdgeInsets.only(right: 4),
                  child: Icon(
                    Icons.check_circle_rounded,
                    color: AppTheme.accent,
                    size: 20,
                  ),
                ),
              const Icon(Icons.chevron_right_rounded),
            ],
          ),
          onTap: () => _openMaterial(m),
        ),
        const Divider(height: 1, thickness: 1, color: AppTheme.cardBorder),
      ],
    );
  }

  Widget _typeBadge(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }

  Widget _buildAssignmentsList(List<LmsAssignmentItem> assignments) {
    if (assignments.isEmpty) {
      return const Center(
        child: Text(
          'Belum ada tugas pada kursus ini.',
          style: TextStyle(color: AppTheme.textSecondary),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView.separated(
        itemCount: assignments.length,
        separatorBuilder: (_, __) =>
            const Divider(height: 1, thickness: 1, color: AppTheme.cardBorder),
        itemBuilder: (context, index) {
          final a = assignments[index];
          final sub = a.submission;
          final hasSubmitted = sub != null && sub.status != 'draft';
          final statusColor = hasSubmitted
              ? (sub.score != null ? AppTheme.primary : AppTheme.accent)
              : (a.isOverdue ? AppTheme.danger : AppTheme.warning);
          final statusText = hasSubmitted
              ? (sub.score != null
                  ? 'Nilai: ${sub.score!.toStringAsFixed(0)}'
                  : 'Terkumpul')
              : (a.isOverdue ? 'Terlambat' : 'Belum Kumpul');

          return ListTile(
            contentPadding:
                const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            leading: CircleAvatar(
              backgroundColor: statusColor.withValues(alpha: 0.12),
              child: Icon(Icons.assignment_rounded, color: statusColor, size: 20),
            ),
            title: Text(
              a.title,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
            ),
            subtitle: Text(
              a.deadline != null ? 'Tenggat: ${a.deadline}' : 'Tanpa tenggat',
              style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
            ),
            trailing: Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color: statusColor.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                statusText,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: statusColor,
                ),
              ),
            ),
            onTap: () async {
              final updated = await Navigator.of(context).push<bool>(
                MaterialPageRoute<bool>(
                  builder: (_) => LmsAssignmentScreen(assignment: a),
                ),
              );
              if (updated == true) _refresh();
            },
          );
        },
      ),
    );
  }
}
