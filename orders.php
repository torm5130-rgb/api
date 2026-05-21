<?php
require_once '../config/config.php';
checkAuth();

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои заказы</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Мои заказы</h1>
        <div class="user-info">
            Привет, <?= htmlspecialchars($_SESSION['username']) ?>!
            <a href="logout.php">Выйти</a>
        </div>
    </div>
    <?php include '../includes/nav.php'; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="message success">Заказ успешно оформлен! Спасибо!</div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="empty-cart">
            <h2>У вас пока нет заказов</h2>
            <p><a href="services.php" class="btn">Перейти к услугам</a></p>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <div class="order-card">
                <h3>Заказ №<?= $order['id'] ?></h3>
                <p>Статус: <strong><?= $order['status'] ?></strong></p>
                <p>Сумма: <strong class="price"><?= formatPrice($order['total_price']) ?></strong></p>
                <h4>Состав заказа:</h4>
                <?php
                $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $stmt->execute([$order['id']]);
                $items = $stmt->fetchAll();
                ?>
                <table class="cart-table">
                    <thead><tr><th>Услуга</th><th>Цена</th><th>Количество</th><th>Сумма</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['service_name']) ?></td>
                            <td><?= formatPrice($item['price']) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td><?= formatPrice($item['price'] * $item['quantity']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>