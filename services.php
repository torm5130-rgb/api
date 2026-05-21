<?php
require_once '../config/config.php';

$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$categories = getCategories($pdo);

$current_category = null;
$services = [];

if ($category_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $current_category = $stmt->fetch();
    $services = getServicesByCategory($pdo, $category_id);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Услуги</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Наши услуги</h1>
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="user-info">
                Привет, <?= htmlspecialchars($_SESSION['username']) ?>!
                <a href="logout.php">Выйти</a>
            </div>
        <?php endif; ?>
    </div>
    <?php include '../includes/nav.php'; ?>

    <div class="category-buttons">
        <?php foreach ($categories as $cat): ?>
            <a href="?category_id=<?= $cat['id'] ?>"
               class="category-btn <?= $category_id == $cat['id'] ? 'active' : '' ?>">
                <?= htmlspecialchars($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($current_category && !empty($services)): ?>
        <div class="services-grid">
            <?php foreach ($services as $service): ?>
                <div class="service-card">
                    <h3><?= htmlspecialchars($service['name']) ?></h3>
                    <p><?= htmlspecialchars($service['description']) ?></p>
                    <div class="price"><?= formatPrice($service['price']) ?></div>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <button class="btn add-to-cart-btn" data-id="<?= $service['id'] ?>">Заказать</button>
                    <?php else: ?>
                        <a href="login.php" class="btn">Войдите, чтобы заказать</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <a href="services.php" class="btn back-btn">Назад к категориям</a>
    <?php elseif ($category_id > 0 && empty($services)): ?>
        <div class="empty-message">
            <p>В этой категории пока нет услуг</p>
            <a href="services.php" class="btn">Назад</a>
        </div>
    <?php else: ?>
        <div class="welcome-message">
            <h2>Выберите категорию услуг</h2>
            <p>Нажмите на кнопку категории выше</p>
        </div>
    <?php endif; ?>
</div>
<script src="../assets/script.js"></script>
<script>
    document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            const id = btn.dataset.id;
            await addToCart(id);
        });
    });
</script>
</body>
</html>
