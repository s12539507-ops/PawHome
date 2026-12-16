<?php
// browse.php - عرض الحيوانات مع بحث وفلترة (بدون تسجيل دخول)
require __DIR__ . '/../includes/config.php';

$pets = $db->query('SELECT * FROM pets ORDER BY id DESC')->fetchAll();

$page  = 'browse';
$title = 'Browse Pets';
require __DIR__ . '/../includes/header.php';
?>

<div class="hero">
    <h1>Find your new best friend 💛</h1>
    <p>Every pet here is waiting for a loving home.</p>
</div>

<?= get_flash() ?>

<div class="filters">
    <input type="text" id="search" placeholder="🔍 Search by name or breed">
    <div class="chips">
        <button class="chip active" data-type="All">All</button>
        <button class="chip" data-type="Dog">Dog</button>
        <button class="chip" data-type="Cat">Cat</button>
        <button class="chip" data-type="Bird">Bird</button>
    </div>
</div>

<div class="grid" id="grid">
    <?php foreach ($pets as $p): ?>
        <a class="card pet-card" href="pet.php?id=<?= (int)$p['id'] ?>"
           data-name="<?= e(strtolower($p['name'])) ?>"
           data-breed="<?= e(strtolower($p['breed'])) ?>"
           data-type="<?= e($p['type']) ?>">
            <?= pet_image($p) ?>
            <h3><?= e($p['name']) ?></h3>
            <span class="badge type"><?= e($p['type']) ?></span>
            <span class="badge type"><?= e($p['age']) ?></span>
            <?= badge($p['status']) ?>
        </a>
    <?php endforeach; ?>
</div>

<p id="empty" class="empty" style="display:none">No pets found</p>

<script>
// البحث والفلترة بدون إعادة تحميل الصفحة (FR-12, FR-13)
var search = document.getElementById('search');
var chips  = document.querySelectorAll('.chip');
var cards  = document.querySelectorAll('.pet-card');
var type   = 'All';

function filterPets() {
    var text  = search.value.toLowerCase().trim();
    var shown = 0;

    cards.forEach(function (card) {
        var matchText = card.dataset.name.includes(text) || card.dataset.breed.includes(text);
        var matchType = (type == 'All' || card.dataset.type == type);

        if (matchText && matchType) { card.style.display = ''; shown++; }
        else                        { card.style.display = 'none'; }
    });

    document.getElementById('empty').style.display = (shown == 0) ? 'block' : 'none';
}

search.addEventListener('input', filterPets);

chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
        chips.forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        type = chip.dataset.type;
        filterPets();
    });
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
