<?php
// pet.php - تفاصيل الحيوان + تقديم طلب التبني
require __DIR__ . '/../includes/config.php';

$id   = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM pets WHERE id = ?');
$stmt->execute([$id]);
$pet = $stmt->fetch();

if (!$pet) {
    set_flash('Pet not found', 'error');
    header('Location: browse.php');
    exit;
}

$error = '';

// ---------- هل عند المستخدم طلب Pending على هالحيوان؟ ----------
$alreadyApplied = false;
if (is_logged_in() && !is_admin()) {
    $stmt = $db->prepare("SELECT id FROM requests WHERE user_id = ? AND pet_id = ? AND status = 'Pending'");
    $stmt->execute([$_SESSION['user']['id'], $id]);
    $alreadyApplied = (bool)$stmt->fetch();
}

// ---------- إرسال الطلب ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (!is_logged_in()) {                      // زائر: نحوله لصفحة Login (FR-19)
        header('Location: index.php');
        exit;
    }

    $message = trim($_POST['message'] ?? '');

    if (is_admin()) {
        $error = 'Admins cannot apply for adoption';             // FR-22
    } elseif ($pet['status'] != 'Available') {
        $error = 'This pet is no longer available';               // FR-17
    } elseif ($alreadyApplied) {
        $error = 'You already applied';                           // FR-21
    } elseif ($message == '') {
        $error = 'Please write a short message';
    } else {
        $stmt = $db->prepare("INSERT INTO requests (user_id, pet_id, message, status, created_at)
                              VALUES (?, ?, ?, 'Pending', ?)");
        $stmt->execute([$_SESSION['user']['id'], $id, $message, date('Y-m-d')]);
        set_flash('Your request was sent! 🎉');
        header('Location: applications.php');
        exit;
    }
}

$page  = 'browse';
$title = $pet['name'];
require __DIR__ . '/../includes/header.php';
?>

<div class="detail">
    <div class="detail-img"><?= pet_image($pet) ?></div>

    <div class="card detail-info">
        <h1><?= e($pet['name']) ?> <?= badge($pet['status']) ?></h1>
        <p><b>Type:</b> <?= e($pet['type']) ?></p>
        <p><b>Breed:</b> <?= e($pet['breed']) ?></p>
        <p><b>Age:</b> <?= e($pet['age']) ?></p>
        <p><b>Gender:</b> <?= e($pet['gender']) ?></p>
        <p><?= nl2br(e($pet['description'])) ?></p>

        <?php if ($error): ?><div class="msg error"><?= e($error) ?></div><?php endif; ?>

        <?php if ($pet['status'] == 'Adopted'): ?>
            <div class="msg error">This pet has been adopted and is no longer available.</div>

        <?php elseif (is_admin()): ?>
            <div class="msg info">Admins cannot apply for adoption.</div>

        <?php elseif ($alreadyApplied): ?>
            <div class="msg info">You already applied</div>

        <?php else: ?>
            <form method="post">
                <label>Why are you a good match?</label>
                <textarea name="message" rows="4" placeholder="Tell us a bit about you and your home..." required></textarea>
                <button class="btn btn-main" type="submit">Apply to adopt</button>
            </form>
        <?php endif; ?>

        <a class="btn btn-light" href="browse.php">← Back</a>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
