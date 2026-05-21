<div class="nav">
    <a href="index.php">Главная</a>
    <a href="services.php">Услуги</a>
    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="profile.php">Мой профиль</a>
        <a href="cart.php">Корзина</a>
        <a href="orders.php">Мои заказы</a>
        <?php if ($_SESSION['user_id'] == 1): ?>
            <a href="admin.php" style="color: #ff9800; font-weight: bold;">Админ-панель</a>
        <?php endif; ?>
        <a href="logout.php" style="color: #dc3545;">Выйти</a>
    <?php else: ?>
        <a href="login.php">Вход</a>
        <a href="register.php">Регистрация</a>
    <?php endif; ?>
</div>
