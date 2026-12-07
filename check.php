<?php
require 'db.php';
$title = 'Check Status';
$rows = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nid   = trim($_POST['national_id'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $stmt = $pdo->prepare("SELECT a.id, a.service, a.appointment_date, a.appointment_time, a.status
        FROM appointments a JOIN patients p ON p.id = a.patient_id
        WHERE p.national_id = ? AND p.phone = ?
        ORDER BY a.appointment_date DESC");
    $stmt->execute([$nid, $phone]);
    $rows = $stmt->fetchAll();
    if (!$rows) $error = 'No appointments found for these details.';
}

require 'header.php';
?>
<section class="page">
    <div class="card">
        <h2>Check your <span>Appointment</span></h2>

        <form method="post">
            <div class="form-row">
                <div class="form-group">
                    <label>National ID</label>
                    <input type="text" name="national_id" maxlength="14" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" maxlength="11" required>
                </div>
            </div>
            <button type="submit" class="download">Check</button>
        </form>

        <?php if ($error): ?><div class="alert error" style="margin-top:20px"><?= e($error) ?></div><?php endif; ?>

        <?php if ($rows): ?>
        <div class="table-wrap" style="margin-top:25px">
            <table>
                <tr><th>#</th><th>Service</th><th>Date</th><th>Time</th><th>Status</th></tr>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['id']) ?></td>
                    <td><?= e($r['service']) ?></td>
                    <td><?= e($r['appointment_date']) ?></td>
                    <td><?= e(substr($r['appointment_time'], 0, 5)) ?></td>
                    <td><span class="badge <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php require 'footer.php'; ?>