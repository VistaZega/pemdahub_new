class BillingAcademicYear {
  final int id;
  final String year;
  final bool isActive;

  const BillingAcademicYear({
    required this.id,
    required this.year,
    required this.isActive,
  });

  factory BillingAcademicYear.fromJson(Map<String, dynamic> json) {
    return BillingAcademicYear(
      id: (json['id'] as num?)?.toInt() ?? 0,
      year: (json['year'] as String?) ?? '',
      isActive: json['is_active'] == true,
    );
  }
}

class BillingSummary {
  final double totalTagihan;
  final double totalBayar;
  final double totalSisa;
  final double tunggakanAmount;
  final int tunggakanCount;
  final double upcomingAmount;
  final int upcomingCount;
  final int lunasCount;
  final int totalBillsCount;
  final bool isPaidOff;

  const BillingSummary({
    this.totalTagihan = 0,
    this.totalBayar = 0,
    this.totalSisa = 0,
    this.tunggakanAmount = 0,
    this.tunggakanCount = 0,
    this.upcomingAmount = 0,
    this.upcomingCount = 0,
    this.lunasCount = 0,
    this.totalBillsCount = 0,
    this.isPaidOff = true,
  });

  factory BillingSummary.fromJson(Map<String, dynamic> json) {
    return BillingSummary(
      totalTagihan: (json['total_tagihan'] as num?)?.toDouble() ?? 0,
      totalBayar: (json['total_bayar'] as num?)?.toDouble() ?? 0,
      totalSisa: (json['total_sisa'] as num?)?.toDouble() ?? 0,
      tunggakanAmount: (json['tunggakan_amount'] as num?)?.toDouble() ?? 0,
      tunggakanCount: (json['tunggakan_count'] as num?)?.toInt() ?? 0,
      upcomingAmount: (json['upcoming_amount'] as num?)?.toDouble() ?? 0,
      upcomingCount: (json['upcoming_count'] as num?)?.toInt() ?? 0,
      lunasCount: (json['lunas_count'] as num?)?.toInt() ?? 0,
      totalBillsCount: (json['total_bills_count'] as num?)?.toInt() ?? 0,
      isPaidOff: json['is_paid_off'] == true,
    );
  }
}

class StudentBillItem {
  final int id;
  final String typeName;
  final bool isRecurring;
  final int? month;
  final int? year;
  final String periodLabel;
  final String? dueDateLabel;
  final double amount;
  final double discountAmount;
  final double lateFee;
  final double paidAmount;
  final double remainingAmount;
  final String status;
  final String statusLabel;
  final String category;
  final String? notes;

  const StudentBillItem({
    required this.id,
    required this.typeName,
    required this.isRecurring,
    this.month,
    this.year,
    required this.periodLabel,
    this.dueDateLabel,
    required this.amount,
    required this.discountAmount,
    required this.lateFee,
    required this.paidAmount,
    required this.remainingAmount,
    required this.status,
    required this.statusLabel,
    required this.category,
    this.notes,
  });

  factory StudentBillItem.fromJson(Map<String, dynamic> json) {
    return StudentBillItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      typeName: (json['type_name'] as String?) ?? 'Tagihan',
      isRecurring: json['is_recurring'] == true,
      month: (json['month'] as num?)?.toInt(),
      year: (json['year'] as num?)?.toInt(),
      periodLabel: (json['period_label'] as String?) ?? '-',
      dueDateLabel: json['due_date_label'] as String?,
      amount: (json['amount'] as num?)?.toDouble() ?? 0,
      discountAmount: (json['discount_amount'] as num?)?.toDouble() ?? 0,
      lateFee: (json['late_fee'] as num?)?.toDouble() ?? 0,
      paidAmount: (json['paid_amount'] as num?)?.toDouble() ?? 0,
      remainingAmount: (json['remaining_amount'] as num?)?.toDouble() ?? 0,
      status: (json['status'] as String?) ?? 'belum_bayar',
      statusLabel: (json['status_label'] as String?) ?? 'Belum Dibayar',
      category: (json['category'] as String?) ?? 'upcoming',
      notes: json['notes'] as String?,
    );
  }
}

class PaymentHistoryItem {
  final int id;
  final String billName;
  final double amountPaid;
  final String paymentMethodLabel;
  final String paymentDateLabel;
  final String? receiptNumber;
  final bool isVerified;
  final String? notes;

  const PaymentHistoryItem({
    required this.id,
    required this.billName,
    required this.amountPaid,
    required this.paymentMethodLabel,
    required this.paymentDateLabel,
    this.receiptNumber,
    required this.isVerified,
    this.notes,
  });

  factory PaymentHistoryItem.fromJson(Map<String, dynamic> json) {
    return PaymentHistoryItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      billName: (json['bill_name'] as String?) ?? 'Pembayaran',
      amountPaid: (json['amount_paid'] as num?)?.toDouble() ?? 0,
      paymentMethodLabel: (json['payment_method_label'] as String?) ?? '-',
      paymentDateLabel: (json['payment_date_label'] as String?) ?? '-',
      receiptNumber: json['receipt_number'] as String?,
      isVerified: json['is_verified'] == true,
      notes: json['notes'] as String?,
    );
  }
}

class StudentBillingData {
  final List<BillingAcademicYear> academicYears;
  final int? selectedAcademicYearId;
  final BillingSummary summary;
  final List<StudentBillItem> bills;
  final List<PaymentHistoryItem> payments;

  const StudentBillingData({
    required this.academicYears,
    this.selectedAcademicYearId,
    required this.summary,
    required this.bills,
    required this.payments,
  });

  factory StudentBillingData.fromJson(Map<String, dynamic> json) {
    final rawYears = (json['academic_years'] as List<dynamic>?) ?? [];
    final rawBills = (json['bills'] as List<dynamic>?) ?? [];
    final rawPayments = (json['payments'] as List<dynamic>?) ?? [];
    return StudentBillingData(
      academicYears: rawYears
          .map((e) => BillingAcademicYear.fromJson(e as Map<String, dynamic>))
          .toList(),
      selectedAcademicYearId:
          (json['selected_academic_year_id'] as num?)?.toInt(),
      summary: BillingSummary.fromJson(
        (json['summary'] as Map<String, dynamic>?) ?? {},
      ),
      bills: rawBills
          .map((e) => StudentBillItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      payments: rawPayments
          .map((e) => PaymentHistoryItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CalendarActiveDays {
  final int ganjil;
  final int genap;
  final int total;

  const CalendarActiveDays({
    this.ganjil = 0,
    this.genap = 0,
    this.total = 0,
  });

  factory CalendarActiveDays.fromJson(Map<String, dynamic> json) {
    return CalendarActiveDays(
      ganjil: (json['ganjil'] as num?)?.toInt() ?? 0,
      genap: (json['genap'] as num?)?.toInt() ?? 0,
      total: (json['total'] as num?)?.toInt() ?? 0,
    );
  }
}

class CalendarEventItem {
  final int id;
  final String title;
  final String originalTitle;
  final String startDate;
  final String endDate;
  final String dateLabel;
  final String monthKey;
  final String monthLabel;
  final String type;
  final bool isHoliday;
  final String level;
  final String colorHex;
  final String? description;
  final bool isUpcoming;

  const CalendarEventItem({
    required this.id,
    required this.title,
    required this.originalTitle,
    required this.startDate,
    required this.endDate,
    required this.dateLabel,
    required this.monthKey,
    required this.monthLabel,
    required this.type,
    required this.isHoliday,
    required this.level,
    required this.colorHex,
    this.description,
    required this.isUpcoming,
  });

  factory CalendarEventItem.fromJson(Map<String, dynamic> json) {
    return CalendarEventItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '-',
      originalTitle: (json['original_title'] as String?) ?? '',
      startDate: (json['start_date'] as String?) ?? '',
      endDate: (json['end_date'] as String?) ?? '',
      dateLabel: (json['date_label'] as String?) ?? '-',
      monthKey: (json['month_key'] as String?) ?? '',
      monthLabel: (json['month_label'] as String?) ?? '',
      type: (json['type'] as String?) ?? 'event',
      isHoliday: json['is_holiday'] == true,
      level: (json['level'] as String?) ?? 'school',
      colorHex: (json['color_hex'] as String?) ?? '#2563eb',
      description: json['description'] as String?,
      isUpcoming: json['is_upcoming'] == true,
    );
  }
}

class EducationalCalendarData {
  final String? academicYear;
  final String schoolName;
  final CalendarActiveDays activeDays;
  final List<CalendarEventItem> events;

  const EducationalCalendarData({
    this.academicYear,
    required this.schoolName,
    required this.activeDays,
    required this.events,
  });

  factory EducationalCalendarData.fromJson(Map<String, dynamic> json) {
    final rawEvents = (json['events'] as List<dynamic>?) ?? [];
    return EducationalCalendarData(
      academicYear: json['academic_year'] as String?,
      schoolName: (json['school_name'] as String?) ?? 'Perguruan Pembda',
      activeDays: CalendarActiveDays.fromJson(
        (json['active_days'] as Map<String, dynamic>?) ?? {},
      ),
      events: rawEvents
          .map((e) => CalendarEventItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class AppNotificationItem {
  final int id;
  final String title;
  final String message;
  final String type;
  final bool isRead;
  final String? createdAt;

  const AppNotificationItem({
    required this.id,
    required this.title,
    required this.message,
    required this.type,
    required this.isRead,
    this.createdAt,
  });

  AppNotificationItem copyWith({bool? isRead}) {
    return AppNotificationItem(
      id: id,
      title: title,
      message: message,
      type: type,
      isRead: isRead ?? this.isRead,
      createdAt: createdAt,
    );
  }

  factory AppNotificationItem.fromJson(Map<String, dynamic> json) {
    return AppNotificationItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? 'Notifikasi',
      message: (json['message'] as String?) ?? '',
      type: (json['type'] as String?) ?? 'info',
      isRead: json['is_read'] == true || json['is_read'] == 1,
      createdAt: json['created_at'] as String?,
    );
  }
}

class NotificationPageData {
  final int currentPage;
  final int lastPage;
  final int total;
  final List<AppNotificationItem> items;

  const NotificationPageData({
    required this.currentPage,
    required this.lastPage,
    required this.total,
    required this.items,
  });

  factory NotificationPageData.fromJson(Map<String, dynamic> json) {
    final rawItems = (json['data'] as List<dynamic>?) ?? [];
    return NotificationPageData(
      currentPage: (json['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (json['last_page'] as num?)?.toInt() ?? 1,
      total: (json['total'] as num?)?.toInt() ?? rawItems.length,
      items: rawItems
          .map((e) => AppNotificationItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
