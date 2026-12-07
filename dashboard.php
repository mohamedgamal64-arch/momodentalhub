<?php
session_start();
require 'db.php';

// حماية: لو مش مسجل دخول ارجعه لصفحة الدخول
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// ---------- معالجة الأوامر (تغيير حالة / حذف) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die('Invalid request.');
    }
    $id = (int)($_POST['id'] ?? 0);

    if (($_POST['action'] ?? '') === 'status') {
        $allowed = ['pending', 'confirmed', 'completed', 'cancelled'];
        $status  = $_POST['status'] ?? '';
        if (in_array($status, $allowed, true)) {
            $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?")->execute([$status, $id]);
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM appointments WHERE id = ?")->execute([$id]);
    }

    header('Location: dashboard.php');   // يمنع إعادة الإرسال عند عمل Refresh
    exit;
}

// ---------- الفلاتر ----------
$fStatus = $_GET['status'] ?? '';
$fDate   = $_GET['date'] ?? '';
$q       = trim($_GET['q'] ?? '');

$where = []; $params = [];
if ($fStatus !== '') { $where[] = 'a.status = ?';           $params[] = $fStatus; }
if ($fDate   !== '') { $where[] = 'a.appointment_date = ?'; $params[] = $fDate; }
if ($q !== '') {
    $where[] = '(p.full_name LIKE ? OR p.phone LIKE ? OR p.national_id LIKE ?)';
    $like = "%$q%";
    array_push($params, $like, $like, $like);
}

$sql = "SELECT a.*, p.full_name, p.national_id, p.phone, p.age, p.gender
        FROM appointments a JOIN patients p ON p.id = a.patient_id"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY a.appointment_date, a.appointment_time";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// ---------- إحصائيات ----------
$stats = $pdo->query("SELECT status, COUNT(*) FROM appointments GROUP BY status")
             ->fetchAll(PDO::FETCH_KEY_PAIR);
$totalPatients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();

$title = 'Dashboard';
$noToggle = true;      // لوحة التحكم من غير زرار الدارك مود
require 'header.php';
?>

<section class="page">
    <h2>Admin <span>Dashboard</span></h2>

    <div class="stats">
        <div class="stat"><b><?= e($totalPatients) ?></b>Patients</div>
        <div class="stat"><b><?= e($stats['pending'] ?? 0) ?></b>Pending</div>
        <div class="stat"><b><?= e($stats['confirmed'] ?? 0) ?></b>Confirmed</div>
        <div class="stat"><b><?= e($stats['completed'] ?? 0) ?></b>Completed</div>
        <div class="stat"><b><?= e($stats['cancelled'] ?? 0) ?></b>Cancelled</div>
    </div>

    <form method="get" class="filters">
        <input type="text" name="q" placeholder="Search name / phone / ID" value="<?= e($q) ?>">
        <input type="date" name="date" value="<?= e($fDate) ?>">
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="download">Filter</button>
    </form>

    <div class="table-wrap">
        <table>
            <tr>
                <th>#</th><th>Patient</th><th>National ID</th><th>Phone</th>
                <th>Age/Gender</th><th>Service</th><th>Date</th><th>Time</th>
                <th>Notes</th><th>Status</th><th>Actions</th>
            </tr>
            <?php if (!$rows): ?>
                <tr><td colspan="11">No appointments found.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['id']) ?></td>
                <td><?= e($r['full_name']) ?></td>
                <td><?= e($r['national_id']) ?></td>
                <td><?= e($r['phone']) ?></td>
                <td><?= e($r['age']) ?> / <?= e($r['gender']) ?></td>
                <td><?= e($r['service']) ?></td>
                <td><?= e($r['appointment_date']) ?></td>
                <td><?= e(substr($r['appointment_time'], 0, 5)) ?></td>
                <td><?= e($r['notes']) ?></td>
                <td><span class="badge <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                <td class="actions">
                    <!-- تغيير الحالة -->
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                        <select name="status">
                            <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?>
                                <option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="mini">Save</button>
                    </form>
                    <!-- حذف -->
                    <form method="post" onsubmit="return confirm('Delete this appointment?')">
                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                        <button type="submit" class="mini danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</section>

<?php require 'footer.php'; ?>