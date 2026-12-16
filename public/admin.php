<?php
// admin.php - لوحة الأدمن: إضافة حيوانات + الموافقة/الرفض على الطلبات
require __DIR__ . '/../includes/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // ---------- إضافة حيوان جديد ----------
    if (($_POST['action'] ?? '') == 'add_pet') {
        $name = trim($_POST['name']);

        if ($name == '') {
            set_flash('Pet name is required', 'error');         // FR-28
        } else {
            $type = in_array($_POST['type'], ['Dog', 'Cat', 'Bird']) ? $_POST['type'] : 'Dog';
            $stmt = $db->prepare("INSERT INTO pets (name, type, breed, age, gender, image_url, description, status)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, 'Available')");
            $stmt->execute([
                $name, $type,
                trim($_POST['breed']), trim($_POST['age']), trim($_POST['gender']),
                trim($_POST['image_url']), trim($_POST['description'])
            ]);
            set_flash('Pet added');
        }
    }

    // ---------- رفض طلب ----------
    if (($_POST['action'] ?? '') == 'reject') {
        $stmt = $db->prepare("UPDATE requests SET status = 'Rejected' WHERE id = ? AND status = 'Pending'");
        $stmt->execute([(int)$_POST['request_id']]);
        set_flash('Request rejected');
    }

    // ---------- الموافقة على طلب ----------
    if (($_POST['action'] ?? '') == 'approve') {
        $reqId = (int)$_POST['request_id'];

        // transaction: يا كل الخطوات تنجح يا ولا وحدة (NFR-13)
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("SELECT * FROM requests WHERE id = ? AND status = 'Pending'");
            $stmt->execute([$reqId]);
            $req = $stmt->fetch();

            $pet = false;
            if ($req) {
                $stmt = $db->prepare("SELECT * FROM pets WHERE id = ? AND status = 'Available'");
                $stmt->execute([$req['pet_id']]);
                $pet = $stmt->fetch();
            }

            if ($req && $pet) {
                // 1) الطلب يصير Approved
                $db->prepare("UPDATE requests SET status = 'Approved' WHERE id = ?")->execute([$reqId]);
                // 2) الحيوان يصير Adopted
                $db->prepare("UPDATE pets SET status = 'Adopted' WHERE id = ?")->execute([$pet['id']]);
                // 3) باقي الطلبات Pending على نفس الحيوان تصير Rejected
                $db->prepare("UPDATE requests SET status = 'Rejected'
                              WHERE pet_id = ? AND status = 'Pending' AND id != ?")->execute([$pet['id'], $reqId]);
                $db->commit();
                set_flash('Request approved');
            } else {
                $db->rollBack();
                set_flash('This request cannot be approved', 'error');   // FR-36
            }
        } catch (Exception $ex) {
            $db->rollBack();
            set_flash('Something went wrong. Please try again.', 'error');  // NFR-14
        }
    }

    header('Location: admin.php');   // نمنع إعادة إرسال الفورم عند عمل Refresh
    exit;
}

// ---------- جلب البيانات للعرض ----------
$pets = $db->query('SELECT * FROM pets ORDER BY id DESC')->fetchAll();
$requests = $db->query('SELECT r.*, p.name AS pet_name, p.type, u.name AS user_name
                        FROM requests r
                        JOIN pets  p ON p.id = r.pet_id
                        JOIN users u ON u.id = r.user_id
                        ORDER BY r.id DESC')->fetchAll();

$page  = 'admin';
$title = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<h1>Admin Dashboard 🛠️</h1>
<?= get_flash() ?>

<div class="two-cols">

    <!-- نموذج إضافة حيوان -->
    <div class="card">
        <h2>Add a pet ➕</h2>
        <form method="post">
            <input type="hidden" name="action" value="add_pet">
            <input type="text" name="name" placeholder="Name" required>
            <select name="type">
                <option>Dog</option>
                <option>Cat</option>
                <option>Bird</option>
            </select>
            <input type="text" name="breed" placeholder="Breed">
            <input type="text" name="age" placeholder="Age (e.g. 2 yrs)">
            <select name="gender">
                <option>Male</option>
                <option>Female</option>
            </select>
            <input type="text" name="image_url" placeholder="Image URL (optional)">
            <textarea name="description" rows="3" placeholder="Description"></textarea>
            <button class="btn btn-main" type="submit">Add pet</button>
        </form>
    </div>

    <!-- قائمة الحيوانات -->
    <div class="card">
        <h2>Pets (<?= count($pets) ?>)</h2>
        <?php foreach ($pets as $p): ?>
            <div class="list-row">
                <span><?= pet_emoji($p['type']) ?> <?= e($p['name']) ?></span>
                <?= badge($p['status']) ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- جدول الطلبات -->
<div class="card">
    <h2>Adoption requests</h2>
    <?php if (!$requests): ?><p class="empty">No requests yet.</p><?php endif; ?>

    <?php foreach ($requests as $r): ?>
        <div class="list-row">
            <div class="grow">
                <b><?= pet_emoji($r['type']) ?> <?= e($r['pet_name']) ?></b> ← <?= e($r['user_name']) ?>
                <small>(<?= e($r['created_at']) ?>)</small><br>
                <small><?= e($r['message']) ?></small>
            </div>
            <?= badge($r['status']) ?>

            <?php if ($r['status'] == 'Pending'): ?>
                <form method="post" class="inline">
                    <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                    <button class="btn btn-ok"     name="action" value="approve" type="submit">Approve</button>
                    <button class="btn btn-danger" name="action" value="reject"  type="submit">Reject</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
