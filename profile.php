<?php
require_once '../config/config.php';
checkAuth();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мой профиль</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Мой профиль</h1>
        <div class="user-info">
            Привет, <?= htmlspecialchars($_SESSION['username']) ?>!
            <a href="logout.php">Выйти</a>
        </div>
    </div>
    <?php include '../includes/nav.php'; ?>
    <div class="profile-info">
        <p><strong>ID:</strong> <?= $user['id'] ?></p>
        <p><strong>Логин:</strong> <?= htmlspecialchars($user['username']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
    </div>
</div>
</body>
</html>
