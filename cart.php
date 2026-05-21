<?php
require_once '../config/config.php';
checkAuth();

$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, s.id as service_id, s.name, s.price
    FROM cart c 
    JOIN services s ON c.service_id = s.id 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Корзина</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Моя корзина</h1>
        <div class="user-info">
            Привет, <?= htmlspecialchars($_SESSION['username']) ?>!
            <a href="logout.php">Выйти</a>
        </div>
    </div>
    <?php include '../includes/nav.php'; ?>

    <?php if (empty($cart_items)): ?>
        <div class="empty-cart">
            <h2>Ваша корзина пуста</h2>
            <p>Добавьте услуги на странице <a href="services.php">услуг</a></p>
        </div>
    <?php else: ?>
        <table class="cart-table">
            <thead>
            <tr><th>Услуга</th><th>Цена</th><th>Количество</th><th>Сумма</th><th>Действия</th></tr>
            </thead>
            <tbody>
            <?php foreach ($cart_items as $item): ?>
                <?php $item_total = $item['price'] * $item['quantity']; ?>
                <tr data-cart-id="<?= $item['cart_id'] ?>">
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= formatPrice($item['price']) ?></td>
                    <td class="quantity-group">
                        <button class="qty-btn" data-delta="-1">-</button>
                        <span class="qty-num"><?= $item['quantity'] ?></span>
                        <button class="qty-btn" data-delta="1">+</button>
                    </td>
                    <td><strong class="item-total"><?= formatPrice($item_total) ?></strong></td>
                    <td>
                        <button class="remove-link" data-cart-id="<?= $item['cart_id'] ?>">Удалить</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr><td colspan="3"><strong>ИТОГО:</strong></td><td colspan="2"><strong class="grand-total"><?= formatPrice($total) ?></strong></td></tr>
            </tfoot>
        </table>
        <div class="total">
            <button id="checkout-btn" class="btn">Оформить заказ</button>
        </div>
    <?php endif; ?>
</div>
<script src="../assets/script.js"></script>
<script>
    document.querySelectorAll('.qty-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const row = btn.closest('tr');
            const cartId = row.dataset.cartId;
            const delta = parseInt(btn.dataset.delta);
            const quantitySpan = row.querySelector('.qty-num');
            let newQty = parseInt(quantitySpan.innerText) + delta;
            if (newQty <= 0) {
                await deleteCartItem(cartId);
            } else {
                await updateCartItem(cartId, newQty);
            }
        });
    });
    document.querySelectorAll('.remove-link').forEach(link => {
        link.addEventListener('click', async (e) => {
            e.preventDefault();
            const cartId = link.dataset.cartId;
            await deleteCartItem(cartId);
        });
    });
    document.querySelector('#checkout-btn')?.addEventListener('click', () => checkout());
</script>
</body>
</html>
