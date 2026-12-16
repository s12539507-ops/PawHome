<?php
// applications.php - طلباتي (للمستخدم العادي فقط)
require __DIR__ . '/../includes/config.php';
require_user();

$userId = $_SESSION['user']['id'];

// ---------- إلغاء طلب ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_id'])) {
    // الشرط: الطلب إله + حالته Pending (BR-2) - غير هيك ما يتغير شي
    $stmt = $db->prepare("UPDATE requests SET status = 'Cancelled'
                          WHERE id = ? AND user_id = ? AND status = 'Pending'");
    $stmt->execute([(int)$_POST['cancel_id'], $userId]);
    set_flash('Request cancelled');
    header('Location: applications.php');
    exit;
}

// ---------- جلب طلبات المستخدم الحالي فقط (FR-23) ----------
$stmt = $db->prepare('SELECT r.*, p.name AS pet_name, p.type, p.image_url
                      FROM requests r JOIN pets p ON p.id = r.pet_id
                      WHERE r.user_id = ? ORDER BY r.id DESC');
$stmt->execute([$userId]);
$requests = $stmt->fetchAll();

$page  = 'apps';
$title = 'My Applications';
require __DIR__ . '/../includes/header.php';
?>

<h1>My Applications 📋</h1>
<?= get_flash() ?>

<?php if (!$requests): ?>
    <p class="empty">You have no applications yet. <a href="browse.php">Browse pets</a></p>
<?php endif; ?>

<?php foreach ($requests as $r): ?>
    <div class="card row">
        <div class="thumb"><?= pet_image(['name' => $r['pet_name'], 'type' => $r['type'], 'image_url' => $r['image_url']]) ?></div>
        <div class="grow">
            <h3><?= e($r['pet_name']) ?></h3>
            <small>Submitted on <?= e($r['created_at']) ?></small>
        </div>
        <?= badge($r['status']) ?>

        <?php if ($r['status'] == 'Pending'): ?>
            <form method="post">
                <input type="hidden" name="cancel_id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-danger" type="submit">Cancel</button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
