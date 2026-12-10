import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/extras_models.dart';
import '../../data/services/extras_service.dart';

class OsisVotingScreen extends StatefulWidget {
  const OsisVotingScreen({super.key});

  @override
  State<OsisVotingScreen> createState() => _OsisVotingScreenState();
}

class _OsisVotingScreenState extends State<OsisVotingScreen> {
  late Future<OsisOverviewData> _future;
  bool _voting = false;

  @override
  void initState() {
    super.initState();
    _future = ExtrasService.getOsisOverview();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = ExtrasService.getOsisOverview();
    });
    await _future;
  }

  void _showVisionMissionSheet(OsisCandidateItem c) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.68,
        minChildSize: 0.45,
        maxChildSize: 0.9,
        builder: (_, ctrl) => ListView(
          controller: ctrl,
          padding: const EdgeInsets.all(18),
          children: [
            Row(
              children: [
                CircleAvatar(
                  backgroundColor: AppTheme.primary,
                  child: Text(
                    '${c.candidateNumber}',
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.w900,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Paslon #${c.candidateNumber} • ${c.leaderName}',
                        style: const TextStyle(
                          fontSize: 15.5,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      if (c.viceName != null && c.viceName!.isNotEmpty)
                        Text(
                          'Wakil: ${c.viceName}',
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                    ],
                  ),
                ),
              ],
            ),
            if (c.vision != null && c.vision!.trim().isNotEmpty) ...[
              const SizedBox(height: 16),
              const Text(
                'Visi',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 4),
              Text(
                c.vision!,
                style: const TextStyle(fontSize: 13, height: 1.5),
              ),
            ],
            if (c.mission.isNotEmpty) ...[
              const SizedBox(height: 14),
              const Text(
                'Misi',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 6),
              ...c.mission.asMap().entries.map(
                    (e) => Padding(
                      padding: const EdgeInsets.only(bottom: 5),
                      child: Text(
                        '${e.key + 1}. ${e.value}',
                        style: const TextStyle(fontSize: 13, height: 1.45),
                      ),
                    ),
                  ),
            ],
            if (c.workPrograms.isNotEmpty) ...[
              const SizedBox(height: 14),
              const Text(
                'Program Kerja Unggulan',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 6),
              ...c.workPrograms.map(
                (p) => Padding(
                  padding: const EdgeInsets.only(bottom: 4),
                  child: Text(
                    '• $p',
                    style: const TextStyle(fontSize: 13, height: 1.45),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Future<void> _confirmVote(
    OsisElectionDetail election,
    OsisCandidateItem candidate,
  ) async {
    if (_voting) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: const Text('Konfirmasi Pilihan (LUBER)'),
        content: Text(
          'Anda akan memilih Paslon Nomor ${candidate.candidateNumber} (${candidate.leaderName}).\n\nSuara yang sudah dikirim bersifat rahasia dan tidak dapat diubah lagi. Lanjutkan?',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            child: const Text('Ya, Pilih Paslon Ini'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;
    setState(() => _voting = true);

    try {
      final receipt = await ExtrasService.submitOsisVote(
        electionId: election.id,
        candidateId: candidate.id,
      );
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (ctx) => AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          title: const Row(
            children: [
              Icon(Icons.how_to_vote_rounded, color: AppTheme.accent, size: 26),
              SizedBox(width: 8),
              Expanded(child: Text('Suara Sah Tercatat')),
            ],
          ),
          content: Text(
            '${receipt.message}\n\nNomor Pilihan: #${receipt.candidateNumber} (${receipt.candidateName})\nToken Bukti: ${receipt.voteToken ?? '-'}\nWaktu: ${receipt.votedAt}',
          ),
          actions: [
            FilledButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: const Text('Tutup'),
            ),
          ],
        ),
      );
      if (mounted) await _refresh();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: AppTheme.danger,
          behavior: SnackBarBehavior.floating,
        ),
      );
    } finally {
      if (mounted) setState(() => _voting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Pemilihan OSIS'),
        actions: [
          IconButton(
            tooltip: 'Muat Ulang',
            onPressed: _refresh,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<OsisOverviewData>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return ListView(
                padding: const EdgeInsets.all(24),
                children: [
                  const SizedBox(height: 60),
                  Text(
                    snapshot.error.toString(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: AppTheme.textSecondary),
                  ),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: _refresh,
                    child: const Text('Coba Lagi'),
                  ),
                ],
              );
            }

            final data = snapshot.data!;
            final election = data.election;
            if (election == null) {
              return ListView(
                padding: const EdgeInsets.all(24),
                children: const [
                  SizedBox(height: 60),
                  Icon(
                    Icons.how_to_vote_outlined,
                    size: 48,
                    color: AppTheme.textSecondary,
                  ),
                  SizedBox(height: 12),
                  Text(
                    'Belum ada agenda Pemilihan OSIS aktif untuk unit sekolah Anda saat ini.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AppTheme.textSecondary),
                  ),
                ],
              );
            }

            return ListView(
              padding: const EdgeInsets.all(16),
              children: [
                _buildElectionHeader(election),
                const SizedBox(height: 12),
                if (data.voter.hasVoted) _buildVotedBanner(data.voter),
                const SizedBox(height: 12),
                const Text(
                  'Daftar Pasangan Calon',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 10),
                ...data.candidates.map(
                  (c) => _buildCandidateCard(election, data.voter, c),
                ),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildElectionHeader(OsisElectionDetail e) {
    final statusLabel = e.isVotingOpen
        ? 'PEMUNGUTAN SUARA DIBUKA'
        : (e.isClosed ? 'PEMUNGUTAN SUARA SELESAI' : 'AKAN DATANG');

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF065F46), Color(0xFF0D9488)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.2),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Text(
              statusLabel,
              style: const TextStyle(
                color: Colors.white,
                fontSize: 10,
                fontWeight: FontWeight.w800,
              ),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            e.title,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 17.5,
              fontWeight: FontWeight.w900,
            ),
          ),
          Text(
            '${e.schoolName}${e.period.isNotEmpty ? ' • Periode ${e.period}' : ''}',
            style: const TextStyle(color: Colors.white70, fontSize: 12),
          ),
          if (e.startTimeLabel != null && e.endTimeLabel != null) ...[
            const SizedBox(height: 6),
            Text(
              'Jadwal: ${e.startTimeLabel} - ${e.endTimeLabel}',
              style: const TextStyle(color: Colors.white70, fontSize: 11.5),
            ),
          ],
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'Partisipasi: ${e.totalVotes} suara',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                Text(
                  '${e.turnoutPercentage.toStringAsFixed(1)}%',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildVotedBanner(OsisVoterStatus v) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppTheme.accent.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppTheme.accent.withValues(alpha: 0.35)),
      ),
      child: Row(
        children: [
          const Icon(Icons.verified_rounded, color: AppTheme.accent, size: 22),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Anda Sudah Memberikan Suara',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.accent,
                  ),
                ),
                if (v.voteToken != null)
                  Text(
                    'Token: ${v.voteToken}${v.votedAtLabel != null ? ' • ${v.votedAtLabel}' : ''}',
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppTheme.textSecondary,
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCandidateCard(
    OsisElectionDetail election,
    OsisVoterStatus voter,
    OsisCandidateItem c,
  ) {
    final canVote = election.isVotingOpen && !voter.hasVoted && !_voting;

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: Image.network(
                    c.photoUrl,
                    width: 64,
                    height: 64,
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) => Container(
                      width: 64,
                      height: 64,
                      color: AppTheme.primary.withValues(alpha: 0.12),
                      child: Center(
                        child: Text(
                          '#${c.candidateNumber}',
                          style: const TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.w900,
                            color: AppTheme.primary,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 2,
                            ),
                            decoration: BoxDecoration(
                              color: AppTheme.primary,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text(
                              'PASLON #${c.candidateNumber}',
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 10,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ),
                          if (c.isWinner) ...[
                            const SizedBox(width: 6),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 2,
                              ),
                              decoration: BoxDecoration(
                                color: const Color(0xFFFEF3C7),
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: const Text(
                                'TERPILIH',
                                style: TextStyle(
                                  color: Color(0xFFB45309),
                                  fontSize: 10,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                          ],
                        ],
                      ),
                      const SizedBox(height: 5),
                      Text(
                        c.leaderName,
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      if (c.viceName != null && c.viceName!.isNotEmpty)
                        Text(
                          'Wakil: ${c.viceName}',
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                      if (c.secretaryName != null &&
                          c.secretaryName!.isNotEmpty)
                        Text(
                          'Sekretaris: ${c.secretaryName}',
                          style: const TextStyle(
                            fontSize: 11.5,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                      if (c.treasurerName != null &&
                          c.treasurerName!.isNotEmpty)
                        Text(
                          'Bendahara: ${c.treasurerName}',
                          style: const TextStyle(
                            fontSize: 11.5,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                    ],
                  ),
                ),
              ],
            ),
            if (c.quoteSlogan != null && c.quoteSlogan!.trim().isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(
                '"${c.quoteSlogan}"',
                style: const TextStyle(
                  fontSize: 12,
                  fontStyle: FontStyle.italic,
                  color: AppTheme.textSecondary,
                ),
              ),
            ],
            if (election.showResults && c.votePercentage != null) ...[
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(6),
                      child: LinearProgressIndicator(
                        value: (c.votePercentage! / 100).clamp(0.0, 1.0),
                        minHeight: 8,
                        backgroundColor: AppTheme.surface,
                        color: const Color(0xFF0D9488),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    '${c.votePercentage!.toStringAsFixed(1)}% (${c.voteCount ?? 0})',
                    style: const TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF0D9488),
                    ),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: () => _showVisionMissionSheet(c),
                    child: const Text('Visi & Misi'),
                  ),
                ),
                if (canVote) ...[
                  const SizedBox(width: 10),
                  Expanded(
                    child: FilledButton.icon(
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF0D9488),
                      ),
                      onPressed: () => _confirmVote(election, c),
                      icon: const Icon(Icons.how_to_vote_rounded, size: 18),
                      label: const Text(
                        'Pilih',
                        style: TextStyle(fontWeight: FontWeight.w800),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ],
        ),
      ),
    );
  }
}
