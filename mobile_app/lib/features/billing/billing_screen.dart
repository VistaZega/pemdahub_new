import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/utility_models.dart';
import '../../data/services/utility_service.dart';

class BillingScreen extends StatefulWidget {
  const BillingScreen({super.key});

  @override
  State<BillingScreen> createState() => _BillingScreenState();
}

class _BillingScreenState extends State<BillingScreen> {
  int? _selectedYearId;
  String _billFilter = 'all'; // all, overdue, upcoming, paid
  late Future<StudentBillingData> _future;

  @override
  void initState() {
    super.initState();
    _future = UtilityService.getBilling();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = UtilityService.getBilling(academicYearId: _selectedYearId);
    });
    await _future;
  }

  void _selectYear(int yearId) {
    setState(() {
      _selectedYearId = yearId;
      _future = UtilityService.getBilling(academicYearId: yearId);
    });
  }

  String _rp(double amount) {
    final formatted = NumberFormat('#,###').format(amount.round()).replaceAll(',', '.');
    return 'Rp $formatted';
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Tagihan & Pembayaran'),
          actions: [
            IconButton(
              tooltip: 'Muat Ulang',
              onPressed: _refresh,
              icon: const Icon(Icons.refresh_rounded),
            ),
          ],
          bottom: const TabBar(
            labelStyle: TextStyle(fontWeight: FontWeight.w700),
            tabs: [
              Tab(text: 'Rincian Tagihan'),
              Tab(text: 'Riwayat Bayar'),
            ],
          ),
        ),
        body: FutureBuilder<StudentBillingData>(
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
                  const Icon(
                    Icons.cloud_off_rounded,
                    size: 52,
                    color: AppTheme.textSecondary,
                  ),
                  const SizedBox(height: 12),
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
            return TabBarView(
              children: [
                _buildBillsTab(data),
                _buildPaymentsTab(data),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildBillsTab(StudentBillingData data) {
    final filteredBills = data.bills.where((b) {
      if (_billFilter == 'all') return true;
      return b.category == _billFilter;
    }).toList();

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (data.academicYears.length > 1) ...[
            SizedBox(
              height: 36,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: data.academicYears.length,
                separatorBuilder: (_, __) => const SizedBox(width: 8),
                itemBuilder: (context, index) {
                  final yr = data.academicYears[index];
                  final activeId =
                      _selectedYearId ?? data.selectedAcademicYearId;
                  final selected = yr.id == activeId;
                  return ChoiceChip(
                    label: Text(
                      'TP ${yr.year}',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: selected ? Colors.white : AppTheme.textPrimary,
                      ),
                    ),
                    selected: selected,
                    selectedColor: AppTheme.primary,
                    onSelected: (_) => _selectYear(yr.id),
                  );
                },
              ),
            ),
            const SizedBox(height: 12),
          ],
          _buildSummaryCard(data.summary),
          const SizedBox(height: 12),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _filterChip('all', 'Semua (${data.bills.length})'),
                const SizedBox(width: 6),
                _filterChip(
                  'overdue',
                  'Tunggakan (${data.summary.tunggakanCount})',
                ),
                const SizedBox(width: 6),
                _filterChip(
                  'upcoming',
                  'Berjalan (${data.summary.upcomingCount})',
                ),
                const SizedBox(width: 6),
                _filterChip('paid', 'Lunas (${data.summary.lunasCount})'),
              ],
            ),
          ),
          const SizedBox(height: 12),
          if (filteredBills.isEmpty)
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: AppTheme.cardBorder),
              ),
              child: const Column(
                children: [
                  Icon(
                    Icons.receipt_long_rounded,
                    size: 40,
                    color: AppTheme.textSecondary,
                  ),
                  SizedBox(height: 8),
                  Text(
                    'Tidak ada data tagihan pada filter ini.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AppTheme.textSecondary),
                  ),
                ],
              ),
            )
          else
            ...filteredBills.map(_buildBillCard),
        ],
      ),
    );
  }

  Widget _filterChip(String key, String label) {
    final selected = _billFilter == key;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: selected ? Colors.white : AppTheme.textPrimary,
        ),
      ),
      selected: selected,
      selectedColor: AppTheme.primary,
      onSelected: (_) => setState(() => _billFilter = key),
    );
  }

  Widget _buildSummaryCard(BillingSummary s) {
    final hasArrears = s.tunggakanAmount > 0;
    final statusColor = s.isPaidOff
        ? const Color(0xFF059669)
        : (hasArrears ? AppTheme.danger : AppTheme.warning);
    final statusTitle = s.isPaidOff
        ? 'LUNAS'
        : (hasArrears ? 'ADA TUNGGAKAN JATUH TEMPO' : 'BELUM LUNAS');

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: s.isPaidOff
              ? const [Color(0xFF047857), Color(0xFF10B981)]
              : (hasArrears
                  ? const [Color(0xFFB91C1C), Color(0xFFEF4444)]
                  : const [Color(0xFF1E3A8A), Color(0xFF2563EB)]),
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
              statusTitle,
              style: const TextStyle(
                color: Colors.white,
                fontSize: 10.5,
                fontWeight: FontWeight.w800,
                letterSpacing: 0.4,
              ),
            ),
          ),
          const SizedBox(height: 10),
          Text(
            hasArrears
                ? _rp(s.tunggakanAmount)
                : (s.isPaidOff ? 'Rp 0' : _rp(s.totalSisa)),
            style: const TextStyle(
              color: Colors.white,
              fontSize: 24,
              fontWeight: FontWeight.w900,
            ),
          ),
          Text(
            hasArrears
                ? 'Tunggakan jatuh tempo (${s.tunggakanCount} item)'
                : (s.isPaidOff
                    ? 'Seluruh tagihan tahun pelajaran ini telah lunas'
                    : 'Sisa tagihan aktif tahun pelajaran ini'),
            style: const TextStyle(color: Colors.white70, fontSize: 12),
          ),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                _summaryMini('Total Tagihan', _rp(s.totalTagihan)),
                _summaryDivider(),
                _summaryMini('Sudah Dibayar', _rp(s.totalBayar)),
                _summaryDivider(),
                _summaryMini('Lunas', '${s.lunasCount}/${s.totalBillsCount}'),
              ],
            ),
          ),
          if (statusColor == AppTheme.danger && s.upcomingAmount > 0) ...[
            const SizedBox(height: 8),
            Text(
              'Belum jatuh tempo: ${_rp(s.upcomingAmount)} (${s.upcomingCount} item)',
              style: const TextStyle(color: Colors.white70, fontSize: 11),
            ),
          ],
        ],
      ),
    );
  }

  Widget _summaryMini(String label, String val) {
    return Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(color: Colors.white70, fontSize: 10),
          ),
          const SizedBox(height: 2),
          Text(
            val,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 11.5,
              fontWeight: FontWeight.w800,
            ),
          ),
        ],
      ),
    );
  }

  Widget _summaryDivider() {
    return Container(
      width: 1,
      height: 26,
      margin: const EdgeInsets.symmetric(horizontal: 8),
      color: Colors.white24,
    );
  }

  Widget _buildBillCard(StudentBillItem bill) {
    final Color statusColor;
    final String badgeText;
    if (bill.category == 'paid') {
      statusColor = AppTheme.accent;
      badgeText = 'LUNAS';
    } else if (bill.category == 'overdue') {
      statusColor = AppTheme.danger;
      badgeText = 'JATUH TEMPO';
    } else if (bill.status == 'cicilan') {
      statusColor = AppTheme.warning;
      badgeText = 'CICILAN';
    } else {
      statusColor = AppTheme.primaryLight;
      badgeText = 'BELUM BAYAR';
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        bill.typeName,
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        bill.dueDateLabel != null
                            ? '${bill.periodLabel} • Jatuh tempo ${bill.dueDateLabel}'
                            : bill.periodLabel,
                        style: const TextStyle(
                          fontSize: 11.5,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    badgeText,
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                      color: statusColor,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                _amountCol('Tagihan', _rp(bill.amount), AppTheme.textPrimary),
                _amountCol('Dibayar', _rp(bill.paidAmount), AppTheme.accent),
                _amountCol(
                  'Sisa',
                  _rp(bill.remainingAmount),
                  bill.remainingAmount > 0 ? statusColor : AppTheme.textSecondary,
                ),
              ],
            ),
            if (bill.discountAmount > 0 || bill.lateFee > 0) ...[
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 4,
                children: [
                  if (bill.discountAmount > 0)
                    Text(
                      'Potongan: ${_rp(bill.discountAmount)}',
                      style: const TextStyle(
                        fontSize: 11,
                        color: AppTheme.accent,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  if (bill.lateFee > 0)
                    Text(
                      'Denda keterlambatan: ${_rp(bill.lateFee)}',
                      style: const TextStyle(
                        fontSize: 11,
                        color: AppTheme.danger,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                ],
              ),
            ],
            if (bill.notes != null && bill.notes!.trim().isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                'Catatan: ${bill.notes}',
                style: const TextStyle(
                  fontSize: 11.5,
                  color: AppTheme.textSecondary,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _amountCol(String label, String val, Color color) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(fontSize: 10.5, color: AppTheme.textSecondary),
        ),
        Text(
          val,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: FontWeight.w800,
            color: color,
          ),
        ),
      ],
    );
  }

  Widget _buildPaymentsTab(StudentBillingData data) {
    return RefreshIndicator(
      onRefresh: _refresh,
      child: data.payments.isEmpty
          ? ListView(
              padding: const EdgeInsets.all(24),
              children: const [
                SizedBox(height: 60),
                Icon(
                  Icons.payments_outlined,
                  size: 48,
                  color: AppTheme.textSecondary,
                ),
                SizedBox(height: 12),
                Text(
                  'Belum ada riwayat pembayaran pada tahun pelajaran ini.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: AppTheme.textSecondary),
                ),
              ],
            )
          : ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: data.payments.length,
              itemBuilder: (context, index) {
                final p = data.payments[index];
                final badgeColor = p.isVerified ? AppTheme.accent : AppTheme.warning;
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
                                p.billName,
                                style: const TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                            Text(
                              _rp(p.amountPaid),
                              style: const TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.accent,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 3,
                              ),
                              decoration: BoxDecoration(
                                color: AppTheme.primary.withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: Text(
                                p.paymentMethodLabel,
                                style: const TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w700,
                                  color: AppTheme.primary,
                                ),
                              ),
                            ),
                            const SizedBox(width: 6),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 3,
                              ),
                              decoration: BoxDecoration(
                                color: badgeColor.withValues(alpha: 0.12),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: Text(
                                p.isVerified ? 'Terverifikasi' : 'Menunggu Verifikasi',
                                style: TextStyle(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w700,
                                  color: badgeColor,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          '${p.paymentDateLabel}'
                          '${p.receiptNumber != null && p.receiptNumber!.isNotEmpty ? ' • No. Kwitansi: ${p.receiptNumber}' : ''}',
                          style: const TextStyle(
                            fontSize: 11.5,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
    );
  }
}
