import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/parent_models.dart';
import '../../data/services/parent_service.dart';

class ParentBillingTab extends StatefulWidget {
  final int? studentId;

  const ParentBillingTab({super.key, required this.studentId});

  @override
  State<ParentBillingTab> createState() => _ParentBillingTabState();
}

class _ParentBillingTabState extends State<ParentBillingTab> {
  Future<ParentBillingData>? _future;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  @override
  void didUpdateWidget(covariant ParentBillingTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.studentId != widget.studentId) {
      _reload();
    }
  }

  void _reload() {
    final id = widget.studentId;
    if (id == null || id <= 0) {
      setState(() => _future = null);
      return;
    }
    setState(() {
      _future = ParentService.getBilling(id);
    });
  }

  String _rp(double amount) {
    final formatted = NumberFormat('#,###').format(amount.round()).replaceAll(',', '.');
    return 'Rp $formatted';
  }

  Color _billColor(String status) {
    switch (status.toLowerCase()) {
      case 'paid':
      case 'lunas':
        return AppTheme.accent;
      case 'partial':
      case 'sebagian':
        return AppTheme.warning;
      default:
        return AppTheme.danger;
    }
  }

  String _billStatusLabel(String status) {
    switch (status.toLowerCase()) {
      case 'paid':
        return 'LUNAS';
      case 'partial':
        return 'DICICIL';
      case 'unpaid':
        return 'BELUM LUNAS';
      default:
        return status.toUpperCase();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Tagihan & Keuangan SPP')),
      body: widget.studentId == null
          ? const Center(child: Text('Pilih siswa terlebih dahulu pada tab Beranda.'))
          : RefreshIndicator(
              onRefresh: () async => _reload(),
              child: FutureBuilder<ParentBillingData>(
                future: _future,
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return const Center(child: CircularProgressIndicator());
                  }
                  if (snapshot.hasError) {
                    return ListView(
                      padding: const EdgeInsets.all(24),
                      children: [
                        const SizedBox(height: 50),
                        Text(snapshot.error.toString(), textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        Center(
                          child: ElevatedButton(
                            onPressed: _reload,
                            child: const Text('Coba Lagi'),
                          ),
                        ),
                      ],
                    );
                  }
                  final data = snapshot.data;
                  if (data == null) return const SizedBox.shrink();

                  return ListView(
                    padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
                    children: [
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(
                            colors: [AppTheme.primary, AppTheme.primaryLight],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          borderRadius: BorderRadius.circular(18),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Sisa Tunggakan Tagihan',
                              style: TextStyle(
                                color: Colors.white.withValues(alpha: 0.85),
                                fontSize: 12.5,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              _rp(data.totalRemaining),
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 24,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    'Total Tagihan\n${_rp(data.totalAmount)}',
                                    style: TextStyle(
                                      color: Colors.white.withValues(alpha: 0.9),
                                      fontSize: 12,
                                    ),
                                  ),
                                ),
                                Expanded(
                                  child: Text(
                                    'Sudah Dibayar\n${_rp(data.totalPaid)}',
                                    style: TextStyle(
                                      color: Colors.white.withValues(alpha: 0.9),
                                      fontSize: 12,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 16),
                      const Text(
                        'Daftar Rincian Tagihan',
                        style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 8),
                      if (data.bills.isEmpty)
                        const Card(
                          child: Padding(
                            padding: EdgeInsets.all(16),
                            child: Text('Tidak ada data tagihan siswa.'),
                          ),
                        )
                      else
                        ...data.bills.map((bill) {
                          final color = _billColor(bill.status);
                          return Card(
                            margin: const EdgeInsets.only(bottom: 10),
                            child: Padding(
                              padding: const EdgeInsets.all(14),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Expanded(
                                        child: Text(
                                          bill.title,
                                          style: const TextStyle(
                                            fontSize: 14,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ),
                                      Container(
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 9,
                                          vertical: 4,
                                        ),
                                        decoration: BoxDecoration(
                                          color: color.withValues(alpha: 0.12),
                                          borderRadius: BorderRadius.circular(10),
                                        ),
                                        child: Text(
                                          _billStatusLabel(bill.status),
                                          style: TextStyle(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w800,
                                            color: color,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    'Tagihan: ${_rp(bill.amount)} • Dibayar: ${_rp(bill.paidAmount)}',
                                    style: const TextStyle(
                                      fontSize: 12,
                                      color: AppTheme.textSecondary,
                                    ),
                                  ),
                                  if (bill.remainingAmount > 0) ...[
                                    const SizedBox(height: 4),
                                    Text(
                                      'Sisa: ${_rp(bill.remainingAmount)}${bill.dueDate != null ? ' • Jatuh Tempo: ${bill.dueDate}' : ''}',
                                      style: const TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w700,
                                        color: AppTheme.danger,
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                            ),
                          );
                        }),
                    ],
                  );
                },
              ),
            ),
    );
  }
}
