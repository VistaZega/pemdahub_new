<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentBill;
use App\Services\EducationalCalendarService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentUtilityMobileController extends Controller
{
    private const MONTH_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const MONTH_SHORT = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    private const STATUS_LABELS = [
        'belum_bayar' => 'Belum Dibayar',
        'cicilan' => 'Dibayar Sebagian',
        'lunas' => 'Lunas',
    ];

    public function __construct(
        protected EducationalCalendarService $calendarService
    ) {
    }

    /**
     * Rincian tagihan SPP/biaya pendidikan & riwayat pembayaran siswa.
     */
    public function billing(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }

        $academicYears = AcademicYear::orderByDesc('year')->get();
        $activeYear = AcademicYear::where('is_active', true)->first();

        $selectedYearId = $request->filled('academic_year_id')
            ? (int) $request->query('academic_year_id')
            : ($activeYear?->id ?? $academicYears->first()?->id);

        $query = StudentBill::where('student_id', $student->id)
            ->with(['paymentType', 'academicYear', 'semester'])
            ->orderByDesc('year')
            ->orderByDesc('month');

        if ($selectedYearId) {
            $query->where('academic_year_id', $selectedYearId);
        }

        $bills = $query->get()
            ->sortBy(function (StudentBill $b) {
                if ($b->status === 'lunas') {
                    return 0;
                }
                if ((float) $b->paid_amount > 0) {
                    return 1;
                }
                return 2;
            })
            ->unique(function (StudentBill $b) {
                return $b->payment_type_id . '_' . $b->academic_year_id . '_' . ($b->month ?? ('id_' . $b->id));
            })
            ->values();

        $getResolvedYear = function (StudentBill $b) use ($activeYear): int {
            $yr = (int) $b->year;
            if ($yr >= 2024 && $yr <= 2035) {
                return $yr;
            }
            $ayName = $b->academicYear?->year ?? $activeYear?->year ?? '2026/2027';
            if (preg_match('/(20\d{2})/', $ayName, $m)) {
                $startYear = (int) $m[1];
                $mNum = (int) $b->month;
                return ($mNum >= 7 && $mNum <= 12) ? $startYear : $startYear + 1;
            }
            return (int) date('Y');
        };

        $getDueDate = function (StudentBill $b) use ($getResolvedYear): ?Carbon {
            if ($b->month) {
                $year = $getResolvedYear($b);
                return Carbon::create($year, (int) $b->month, 10)->endOfDay();
            }
            return null;
        };

        $now = now('Asia/Jakarta');
        $tunggakanAmount = 0.0;
        $tunggakanCount = 0;
        $upcomingAmount = 0.0;
        $upcomingCount = 0;

        $formattedBills = $bills->map(function (StudentBill $b) use (
            $getResolvedYear,
            $getDueDate,
            $now,
            &$tunggakanAmount,
            &$tunggakanCount,
            &$upcomingAmount,
            &$upcomingCount
        ) {
            $amount = (float) $b->amount;
            $paid = (float) $b->paid_amount;
            $remaining = max(0.0, $amount - $paid);
            $dueDate = $getDueDate($b);
            $resolvedYear = $b->month ? $getResolvedYear($b) : ($b->year ?: null);
            $isOverdue = $b->status !== 'lunas' && ($b->isOverdue() || ($dueDate !== null && $now->isAfter($dueDate)));

            if ($b->status === 'lunas') {
                $category = 'paid';
            } elseif ($isOverdue) {
                $category = 'overdue';
                $tunggakanAmount += $remaining;
                $tunggakanCount++;
            } else {
                $category = 'upcoming';
                $upcomingAmount += $remaining;
                $upcomingCount++;
            }

            $monthNum = $b->month ? (int) $b->month : null;
            $periodLabel = $monthNum
                ? ((self::MONTH_NAMES[$monthNum] ?? "Bulan {$monthNum}") . ($resolvedYear ? " {$resolvedYear}" : ''))
                : ($b->academicYear?->year ? "TP {$b->academicYear->year}" : 'Non-Rutin');

            $dueDateLabel = $dueDate
                ? $dueDate->format('d') . ' ' . (self::MONTH_SHORT[(int) $dueDate->format('n')] ?? $dueDate->format('M')) . ' ' . $dueDate->format('Y')
                : null;

            $academicMonthOrder = $monthNum
                ? ($monthNum >= 7 ? $monthNum - 7 : $monthNum + 5)
                : 99;

            $categoryRank = match ($category) {
                'overdue' => 0,
                'upcoming' => 1,
                default => 2,
            };

            return [
                '_sort' => ($categoryRank * 100) + $academicMonthOrder,
                'id' => (int) $b->id,
                'type_name' => (string) ($b->paymentType?->type_name ?? 'Biaya Pendidikan'),
                'is_recurring' => (bool) ($b->paymentType?->is_recurring ?? false),
                'month' => $monthNum,
                'year' => $resolvedYear ? (int) $resolvedYear : null,
                'period_label' => $periodLabel,
                'due_date_label' => $dueDateLabel,
                'amount' => $amount,
                'discount_amount' => (float) ($b->discount_amount ?? 0),
                'late_fee' => (float) ($b->late_fee ?? 0),
                'paid_amount' => $paid,
                'remaining_amount' => $remaining,
                'status' => (string) $b->status,
                'status_label' => self::STATUS_LABELS[$b->status] ?? ucfirst((string) $b->status),
                'category' => $category,
                'notes' => $b->notes,
            ];
        })->sortBy('_sort')->map(function (array $row) {
            unset($row['_sort']);
            return $row;
        })->values();

        $totalTagihan = (float) $bills->sum('amount');
        $totalBayar = (float) $bills->sum('paid_amount');
        $totalSisa = (float) $bills->sum(fn (StudentBill $b) => max(0.0, (float) $b->amount - (float) $b->paid_amount));
        $lunasCount = $bills->where('status', 'lunas')->count();
        $totalBillsCount = $bills->count();
        $isPaidOff = ($totalSisa <= 0 && $tunggakanAmount <= 0 && ($totalBillsCount === 0 || $lunasCount === $totalBillsCount));

        $paymentsQuery = Payment::with(['bill.paymentType'])
            ->where('student_id', $student->id)
            ->when($selectedYearId, function ($q) use ($selectedYearId) {
                $q->whereHas('bill', fn ($bq) => $bq->where('academic_year_id', $selectedYearId));
            })
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $formattedPayments = $paymentsQuery->map(function (Payment $p) {
            $billName = (string) ($p->bill?->paymentType?->type_name ?? 'Pembayaran');
            if ($p->bill?->month) {
                $mShort = self::MONTH_SHORT[(int) $p->bill->month] ?? '';
                if ($mShort !== '') {
                    $billName .= " ({$mShort})";
                }
            }

            $dateLabel = $p->payment_date
                ? $p->payment_date->format('d') . ' ' . (self::MONTH_SHORT[(int) $p->payment_date->format('n')] ?? $p->payment_date->format('M')) . ' ' . $p->payment_date->format('Y, H:i')
                : '-';

            return [
                'id' => (int) $p->id,
                'bill_name' => $billName,
                'amount_paid' => (float) $p->amount_paid,
                'payment_method_label' => (string) $p->getPaymentMethodLabel(),
                'payment_date_label' => $dateLabel,
                'receipt_number' => $p->receipt_number,
                'is_verified' => (bool) $p->is_verified,
                'notes' => $p->notes,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'academic_years' => $academicYears->map(fn (AcademicYear $y) => [
                    'id' => (int) $y->id,
                    'year' => (string) $y->year,
                    'is_active' => (bool) $y->is_active,
                ])->values(),
                'selected_academic_year_id' => $selectedYearId,
                'summary' => [
                    'total_tagihan' => $totalTagihan,
                    'total_bayar' => $totalBayar,
                    'total_sisa' => $totalSisa,
                    'tunggakan_amount' => $tunggakanAmount,
                    'tunggakan_count' => $tunggakanCount,
                    'upcoming_amount' => $upcomingAmount,
                    'upcoming_count' => $upcomingCount,
                    'lunas_count' => $lunasCount,
                    'total_bills_count' => $totalBillsCount,
                    'is_paid_off' => $isPaidOff,
                ],
                'bills' => $formattedBills,
                'payments' => $formattedPayments,
            ],
        ]);
    }

    /**
     * Kalender pendidikan siswa berdasarkan unit sekolah & tahun pelajaran aktif.
     */
    public function calendar(Request $request): JsonResponse
    {
        $student = $this->resolveStudent($request);
        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 404);
        }

        $academicYear = AcademicYear::where('is_active', true)->first()
            ?? AcademicYear::orderByDesc('id')->first();
        $school = $student->school;

        if (!$academicYear) {
            return response()->json([
                'success' => true,
                'data' => [
                    'academic_year' => null,
                    'school_name' => (string) ($school?->name ?? 'Perguruan Pembda'),
                    'active_days' => [
                        'ganjil' => 0,
                        'genap' => 0,
                        'total' => 0,
                    ],
                    'events' => [],
                ],
            ]);
        }

        $ganjilDays = $this->calendarService->calculateActiveDaysForSemester($school, $academicYear, 1);
        $genapDays = $this->calendarService->calculateActiveDaysForSemester($school, $academicYear, 2);
        $totalDays = $this->calendarService->calculateActiveDays($school, $academicYear);

        $todayStr = now('Asia/Jakarta')->toDateString();
        $rawEvents = $this->calendarService->getCalendarEvents($school, $academicYear);

        $events = collect($rawEvents)->map(function (array $e) use ($todayStr) {
            $start = Carbon::parse($e['start']);
            // getCalendarEvents memakai end eksklusif (+1 hari) untuk FullCalendar
            $end = Carbon::parse($e['end'])->subDay();
            if ($end->lt($start)) {
                $end = $start->copy();
            }

            $startShort = $start->format('d') . ' ' . (self::MONTH_SHORT[(int) $start->format('n')] ?? $start->format('M')) . ' ' . $start->format('Y');
            if ($start->isSameDay($end)) {
                $dateLabel = $startShort;
            } elseif ($start->month === $end->month && $start->year === $end->year) {
                $dateLabel = $start->format('d') . ' - ' . $end->format('d') . ' ' . (self::MONTH_SHORT[(int) $end->format('n')] ?? $end->format('M')) . ' ' . $end->format('Y');
            } else {
                $endShort = $end->format('d') . ' ' . (self::MONTH_SHORT[(int) $end->format('n')] ?? $end->format('M')) . ' ' . $end->format('Y');
                $dateLabel = "{$startShort} - {$endShort}";
            }

            $props = $e['extendedProps'] ?? [];

            return [
                'id' => (int) ($e['id'] ?? 0),
                'title' => (string) ($e['title'] ?? ''),
                'original_title' => (string) ($props['original_title'] ?? $e['title'] ?? ''),
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'date_label' => $dateLabel,
                'month_key' => $start->format('Y-m'),
                'month_label' => (self::MONTH_NAMES[(int) $start->format('n')] ?? $start->format('F')) . ' ' . $start->format('Y'),
                'type' => (string) ($props['type'] ?? 'event'),
                'is_holiday' => (bool) ($props['is_holiday'] ?? false),
                'level' => (string) ($props['level'] ?? 'school'),
                'color_hex' => (string) ($e['backgroundColor'] ?? '#2563eb'),
                'description' => $props['description'] ?? null,
                'is_upcoming' => $end->toDateString() >= $todayStr,
            ];
        })->sortBy([
            ['start_date', 'asc'],
            ['id', 'asc'],
        ])->values();

        return response()->json([
            'success' => true,
            'data' => [
                'academic_year' => 'TP ' . $academicYear->year,
                'school_name' => (string) ($school?->name ?? 'Perguruan Pembda'),
                'active_days' => [
                    'ganjil' => (int) $ganjilDays,
                    'genap' => (int) $genapDays,
                    'total' => (int) $totalDays,
                ],
                'events' => $events,
            ],
        ]);
    }

    private function resolveStudent(Request $request): ?Student
    {
        $user = $request->user();
        if (!$user) {
            return null;
        }

        return Student::with(['school', 'classroom', 'major', 'user'])
            ->where('user_id', $user->id)
            ->first();
    }
}
