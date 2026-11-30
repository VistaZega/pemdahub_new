<?php
/**
 * PembdaHUB — Tool Reset Kuota AI Siswa (Harian)
 * Akses: https://perguruanpembda.com/reset-ai-quota.php?secret=pembda99
 *
 * Parameter opsional:
 * - &name=LENTA        -> Reset kuota hari ini untuk siswa yang namanya mengandung kata tersebut
 * - &student_id=123    -> Reset kuota hari ini untuk student_id tertentu
 * - &all=1             -> Reset semua kuota siswa untuk hari ini
 * - &dry_run=1         -> Preview tanpa mengubah database
 */

if (($_GET['secret'] ?? '') !== 'pembda99') {
    http_response_code(403);
    die('<h1>403 Forbidden</h1><p>Secret key tidak valid.</p>');
}

$root = realpath(__DIR__ . '/../');
if (!$root || !file_exists("{$root}/vendor/autoload.php")) {
    $root = '/var/www/pembdahub';
}
if (!file_exists("{$root}/vendor/autoload.php")) {
    $root = '/home/u474310197/domains/perguruanpembda.com/public_html/pembdahub';
}

require "{$root}/vendor/autoload.php";
$app = require_once "{$root}/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$today = now()->toDateString();
$dryRun = ($_GET['dry_run'] ?? '') === '1';
$nameFilter = trim((string) ($_GET['name'] ?? ''));
$studentId = isset($_GET['student_id']) && is_numeric($_GET['student_id']) ? (int) $_GET['student_id'] : null;
$resetAll = ($_GET['all'] ?? '') === '1';

$actionMessage = null;
$affectedCount = 0;

if ($studentId !== null) {
    $query = DB::table('ai_student_usages')
        ->where('usage_date', $today)
        ->where('student_id', $studentId);

    if ($dryRun) {
        $affectedCount = $query->count();
        $actionMessage = "[DRY RUN] Akan mereset {$affectedCount} data kuota hari ini untuk Student ID #{$studentId}.";
    } else {
        $affectedCount = $query->update(['prompt_count' => 0, 'updated_at' => now()]);
        $actionMessage = "Berhasil mereset kuota hari ini untuk Student ID #{$studentId} ({$affectedCount} baris diperbarui).";
    }
} elseif ($nameFilter !== '') {
    $studentIds = DB::table('students')
        ->where('full_name', 'like', '%' . $nameFilter . '%')
        ->pluck('id');

    $query = DB::table('ai_student_usages')
        ->where('usage_date', $today)
        ->whereIn('student_id', $studentIds);

    if ($dryRun) {
        $affectedCount = $query->count();
        $actionMessage = "[DRY RUN] Akan mereset {$affectedCount} data kuota hari ini untuk nama mengandung '" . htmlspecialchars($nameFilter) . "'.";
    } else {
        $affectedCount = $query->update(['prompt_count' => 0, 'updated_at' => now()]);
        $actionMessage = "Berhasil mereset kuota hari ini untuk nama '" . htmlspecialchars($nameFilter) . "' ({$affectedCount} baris diperbarui).";
    }
} elseif ($resetAll) {
    $query = DB::table('ai_student_usages')->where('usage_date', $today);
    if ($dryRun) {
        $affectedCount = $query->count();
        $actionMessage = "[DRY RUN] Akan mereset semua ({$affectedCount}) data kuota hari ini.";
    } else {
        $affectedCount = $query->update(['prompt_count' => 0, 'updated_at' => now()]);
        $actionMessage = "Berhasil mereset semua kuota AI hari ini ({$affectedCount} baris diperbarui).";
    }
}

$limit = (int) (DB::table('settings')->where('key', 'ai_student_daily_limit')->value('value') ?? 30);
if ($limit <= 0) {
    $limit = 30;
}

$usages = DB::table('ai_student_usages as u')
    ->join('students as s', 's.id', '=', 'u.student_id')
    ->leftJoin('schools as sc', 'sc.id', '=', 's.school_id')
    ->where('u.usage_date', $today)
    ->orderByDesc('u.prompt_count')
    ->select('u.student_id', 's.full_name', 'sc.name as school_name', 'u.prompt_count', 'u.updated_at')
    ->get();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kuota AI Siswa — PembdaHUB</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 24px; }
        .wrap { max-width: 900px; margin: 0 auto; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 14px; padding: 20px; margin-bottom: 20px; }
        h1 { margin: 0 0 6px; font-size: 20px; color: #f8fafc; }
        .muted { color: #94a3b8; font-size: 13px; }
        .alert { background: #064e3b; border: 1px solid #10b981; color: #a7f3d0; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 600; }
        .btn { display: inline-block; padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; cursor: pointer; border: none; }
        .btn-primary { background: #f59e0b; color: #0f172a; }
        .btn-danger { background: #dc2626; color: #fff; }
        .btn-secondary { background: #334155; color: #e2e8f0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13px; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #334155; }
        th { color: #94a3b8; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; }
        .badge { padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .badge-full { background: #7f1d1d; color: #fecaca; }
        .badge-ok { background: #064e3b; color: #6ee7b7; }
        form.inline { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-top: 12px; }
        input[type="text"] { padding: 8px 12px; border-radius: 8px; border: 1px solid #475569; background: #0f172a; color: #fff; font-size: 13px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>⚡ Reset Kuota AI Siswa (<?= htmlspecialchars($today) ?>)</h1>
        <p class="muted">Batas harian aktif: <strong><?= $limit ?></strong> permintaan / siswa / hari.</p>

        <?php if ($actionMessage): ?>
            <div class="alert"><?= $actionMessage ?></div>
        <?php endif; ?>

        <form method="get" class="inline">
            <input type="hidden" name="secret" value="pembda99">
            <input type="text" name="name" value="<?= htmlspecialchars($nameFilter) ?>" placeholder="Cari nama siswa (mis. LENTA)...">
            <button type="submit" class="btn btn-primary">Reset Berdasarkan Nama</button>
            <a href="?secret=pembda99&all=1" onclick="return confirm('Yakin reset semua kuota AI hari ini?')" class="btn btn-danger">Reset Semua Hari Ini</a>
            <a href="?secret=pembda99" class="btn btn-secondary">Refresh</a>
        </form>
    </div>

    <div class="card">
        <h2 style="margin:0 0 8px;font-size:16px;">Daftar Pemakaian Kuota Hari Ini (<?= $usages->count() ?> siswa)</h2>
        <?php if ($usages->isEmpty()): ?>
            <p class="muted">Belum ada siswa yang memakai kuota AI hari ini.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Siswa</th>
                        <th>Unit</th>
                        <th>Terpakai</th>
                        <th>Sisa</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($usages as $row):
                    $remaining = max(0, $limit - (int) $row->prompt_count);
                    $isFull = $remaining <= 0;
                ?>
                    <tr>
                        <td>#<?= (int) $row->student_id ?></td>
                        <td><strong><?= htmlspecialchars($row->full_name) ?></strong></td>
                        <td><?= htmlspecialchars($row->school_name ?? '-') ?></td>
                        <td>
                            <span class="badge <?= $isFull ? 'badge-full' : 'badge-ok' ?>">
                                <?= (int) $row->prompt_count ?> / <?= $limit ?>
                            </span>
                        </td>
                        <td><?= $remaining ?></td>
                        <td>
                            <a href="?secret=pembda99&student_id=<?= (int) $row->student_id ?>" class="btn btn-primary">Reset ke 0</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
