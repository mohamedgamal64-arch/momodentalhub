<?php
require 'db.php';
$title = 'Book Appointment';

$services   = ['Check-up & Consultation', 'Dental Cleaning', 'Filling',
               'Root Canal', 'Extraction', 'Orthodontic Consultation'];
$slots      = ['09:00', '10:00', '11:00', '12:00', '13:00'];
$maxPerSlot = 2;   // أقصى عدد مرضى في نفس الساعة

$errors    = [];
$bookingId = null;
$old       = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) استقبال البيانات وتنظيفها
    $old = [
        'full_name'   => trim($_POST['full_name'] ?? ''),
        'national_id' => trim($_POST['national_id'] ?? ''),
        'phone'       => trim($_POST['phone'] ?? ''),
        'age'         => (int)($_POST['age'] ?? 0),
        'gender'      => $_POST['gender'] ?? '',
        'service'     => $_POST['service'] ?? '',
        'date'        => $_POST['appointment_date'] ?? '',
        'time'        => $_POST['appointment_time'] ?? '',
        'notes'       => trim($_POST['notes'] ?? ''),
    ];

    // 2) التحقق من صحة البيانات (Validation)
    if (mb_strlen($old['full_name']) < 3)
        $errors[] = 'Please enter your full name.';
    if (!preg_match('/^\d{14}$/', $old['national_id']))
        $errors[] = 'National ID must be exactly 14 digits.';
    if (!preg_match('/^01[0-9]{9}$/', $old['phone']))
        $errors[] = 'Phone must be a valid Egyptian number (11 digits).';
    if ($old['age'] < 1 || $old['age'] > 110)
        $errors[] = 'Please enter a valid age.';
    if (!in_array($old['gender'], ['male', 'female'], true))
        $errors[] = 'Please select your gender.';
    if (!in_array($old['service'], $services, true))
        $errors[] = 'Please select a service.';
    if (!in_array($old['time'], $slots, true))
        $errors[] = 'Please select a time slot.';

    $d = DateTime::createFromFormat('Y-m-d', $old['date']);
    if (!$d || $d->format('Y-m-d') !== $old['date']) {
        $errors[] = 'Please choose a valid date.';
    } elseif ($old['date'] < date('Y-m-d')) {
        $errors[] = 'The date cannot be in the past.';
    } elseif (in_array($d->format('w'), ['5', '6'])) {   // 5=الجمعة 6=السبت
        $errors[] = 'The clinic is closed on Friday and Saturday.';
    }

    // 3) هل الساعة دي لسه فيها أماكن؟
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments
            WHERE appointment_date = ? AND appointment_time = ? AND status <> 'cancelled'");
        $stmt->execute([$old['date'], $old['time'] . ':00']);
        if ($stmt->fetchColumn() >= $maxPerSlot)
            $errors[] = 'This time slot is full. Please choose another one.';
    }

    // 4) الحفظ في قاعدة البيانات
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // هل المريض موجود قبل كده (بالرقم القومي)؟
            $stmt = $pdo->prepare("SELECT id FROM patients WHERE national_id = ?");
            $stmt->execute([$old['national_id']]);
            $patientId = $stmt->fetchColumn();

            if ($patientId) {
                // موجود: نحدّث بياناته ونتأكد إنه ماعندوش حجز نشط
                $pdo->prepare("UPDATE patients SET full_name=?, phone=?, age=?, gender=? WHERE id=?")
                    ->execute([$old['full_name'], $old['phone'], $old['age'], $old['gender'], $patientId]);

                $chk = $pdo->prepare("SELECT COUNT(*) FROM appointments
                    WHERE patient_id = ? AND status IN ('pending','confirmed')
                    AND appointment_date >= CURDATE()");
                $chk->execute([$patientId]);
                if ($chk->fetchColumn() > 0)
                    $errors[] = 'You already have an active appointment.';
            } else {
                // جديد: نضيفه
                $pdo->prepare("INSERT INTO patients (full_name, national_id, phone, age, gender)
                               VALUES (?,?,?,?,?)")
                    ->execute([$old['full_name'], $old['national_id'], $old['phone'],
                               $old['age'], $old['gender']]);
                $patientId = $pdo->lastInsertId();
            }

            if (!$errors) {
                $pdo->prepare("INSERT INTO appointments
                    (patient_id, service, appointment_date, appointment_time, notes)
                    VALUES (?,?,?,?,?)")
                    ->execute([$patientId, $old['service'], $old['date'],
                               $old['time'] . ':00', $old['notes'] ?: null]);
                $bookingId = $pdo->lastInsertId();
                $pdo->commit();
            } else {
                $pdo->rollBack();
            }
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}

require 'header.php';
?>

<section class="page">
    <div class="card">

    <?php if ($bookingId): ?>
        <h2>Booking <span>received!</span></h2>
        <div class="alert success">
            Your booking number is <strong>#<?= e($bookingId) ?></strong>.<br>
            Date: <?= e($old['date']) ?> at <?= e($old['time']) ?>.<br>
            Status: Pending. You can follow it from the "Check Status" page
            using your National ID and phone number.
        </div>
        <a href="index.php" class="download">Back to Home</a>

    <?php else: ?>
        <h2>Book an <span>Appointment</span></h2>

        <?php if ($errors): ?>
            <div class="alert error">
                <?php foreach ($errors as $err): ?><div>• <?= e($err) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="book.php">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?= e($old['full_name'] ?? '') ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>National ID (14 digits)</label>
                    <input type="text" name="national_id" maxlength="14" inputmode="numeric"
                           value="<?= e($old['national_id'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" maxlength="11" inputmode="numeric"
                           value="<?= e($old['phone'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Age</label>
                    <input type="number" name="age" min="1" max="110"
                           value="<?= e($old['age'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="">-- Select --</option>
                        <option value="male"   <?= ($old['gender'] ?? '') === 'male'   ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= ($old['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Service Needed</label>
                <select name="service" required>
                    <option value="">-- Select --</option>
                    <?php foreach ($services as $s): ?>
                        <option value="<?= e($s) ?>" <?= ($old['service'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Preferred Date</label>
                    <input type="date" name="appointment_date" min="<?= date('Y-m-d') ?>"
                           value="<?= e($old['date'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Time</label>
                    <select name="appointment_time" required>
                        <option value="">-- Select --</option>
                        <?php foreach ($slots as $t): ?>
                            <option value="<?= $t ?>" <?= ($old['time'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Describe your problem (optional)</label>
                <textarea name="notes" rows="3"><?= e($old['notes'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="download">Confirm Booking</button>
        </form>
    <?php endif; ?>

    </div>
</section>

<?php require 'footer.php'; ?>