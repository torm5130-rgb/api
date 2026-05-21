<?php require_once '../config/config.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Главная - Услуги Аварца</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Услуги Аварца</h1>
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="user-info">
                Привет, <?= htmlspecialchars($_SESSION['username']) ?>!
                <a href="logout.php">Выйти</a>
            </div>
        <?php endif; ?>
    </div>

    <?php include '../includes/nav.php'; ?>

    <div class="welcome-section">
        <?php if (isset($_SESSION['user_id'])): ?>
            <h1 class="hero-title">Добро пожаловать, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
            <p class="hero-subtitle">Выберите услугу</p>

            <div class="button-group">
                <a href="services.php" class="btn btn-large">Перейти к услугам</a>
                <?php if ($_SESSION['user_id'] == 1): ?>
                    <a href="admin.php" class="btn btn-large btn-admin">Админ-панель</a>
                <?php endif; ?>
            </div>

            <?php if ($_SESSION['user_id'] == 1): ?>
                <div class="admin-badge">
                    <div class="button-group">
                        <a href="admin.php?tab=services" class="btn">Управление услугами</a>
                        <a href="admin.php?tab=orders" class="btn">Управление заказами</a>
                        <a href="admin.php?tab=add" class="btn">Добавить услугу</a>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <h1 class="hero-title">"Услуги Аварца"</h1>
            <p class="hero-subtitle">Любые услуги - от уборки до программирования</p>

            <div class="button-group">
                <a href="login.php" class="btn btn-large">Войти</a>
                <a href="register.php" class="btn btn-large btn-success">Регистрация</a>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
