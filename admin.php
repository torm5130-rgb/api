<?php
require_once '../config/config.php';
checkAuth();

if ($_SESSION['user_id'] != 1) {
    header('Location: index.php');
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_service'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = (float)$_POST['price'];
        $category_id = (int)$_POST['category_id'];

        $stmt = $pdo->prepare("INSERT INTO services (name, description, price, category_id, is_active) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute([$name, $description, $price, $category_id]);
        $success = "Услуга добавлена!";
    }

    if (isset($_POST['edit_service'])) {
        $id = (int)$_POST['service_id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = (float)$_POST['price'];
        $category_id = (int)$_POST['category_id'];

        $stmt = $pdo->prepare("UPDATE services SET name = ?, description = ?, price = ?, category_id = ? WHERE id = ?");
        $stmt->execute([$name, $description, $price, $category_id, $id]);
        $success = "Услуга обновлена!";
    }

    if (isset($_POST['delete_service'])) {
        $id = (int)$_POST['service_id'];
        $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Услуга удалена!";
    }

    if (isset($_POST['update_order_status'])) {
        $order_id = (int)$_POST['order_id'];
        $status = $_POST['status'];
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);
        $success = "Статус заказа обновлен!";
    }
}

if ($action == 'delete_order' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: admin.php?tab=orders');
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();
$services = $pdo->query("SELECT s.*, c.name as category_name FROM services s JOIN categories c ON s.category_id = c.id ORDER BY s.id DESC")->fetchAll();
$orders = $pdo->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.id DESC")->fetchAll();

$edit_service = null;
if ($action == 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $edit_service = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Админ-панель</h1>
        <div class="user-info">
            Админ: <?= htmlspecialchars($_SESSION['username']) ?>!
            <a href="logout.php">Выйти</a>
        </div>
    </div>

    <?php include '../includes/nav.php'; ?>

    <?php if (isset($success)): ?>
        <div class="message success"><?= $success ?></div>
    <?php endif; ?>

    <div class="admin-tabs">
        <a href="?tab=services" class="admin-tab <?= (!isset($_GET['tab']) || $_GET['tab'] == 'services') ? 'active' : '' ?>">Услуги</a>
        <a href="?tab=orders" class="admin-tab <?= (isset($_GET['tab']) && $_GET['tab'] == 'orders') ? 'active' : '' ?>">Заказы</a>
        <a href="?tab=add" class="admin-tab <?= (isset($_GET['tab']) && $_GET['tab'] == 'add') ? 'active' : '' ?>">Добавить услугу</a>
    </div>

    <?php if (!isset($_GET['tab']) || $_GET['tab'] == 'services'): ?>
        <div class="admin-section">
            <h2>Список услуг</h2>
            <?php if (empty($services)): ?>
                <p>Услуг пока нет</p>
            <?php else: ?>
                <table>
                    <thead><tr><th>ID</th><th>Название</th><th>Категория</th><th>Цена</th><th>Действия</th></tr></thead>
                    <tbody>
                    <?php foreach ($services as $service): ?>
                        <tr>
                            <td><?= $service['id'] ?></td>
                            <td><?= htmlspecialchars($service['name']) ?></td>
                            <td><?= htmlspecialchars($service['category_name']) ?></td>
                            <td><?= formatPrice($service['price']) ?></td>
                            <td>
                                <a href="?action=edit&id=<?= $service['id'] ?>&tab=services" class="btn-small">Редактировать</a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Удалить услугу «<?= htmlspecialchars($service['name']) ?>»?')">
                                    <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                                    <button type="submit" name="delete_service" class="btn-small">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <?php if ($edit_service): ?>
                <h3>Редактирование услуги: <?= htmlspecialchars($edit_service['name']) ?></h3>
                <form method="POST">
                    <input type="hidden" name="service_id" value="<?= $edit_service['id'] ?>">
                    <div class="form-group"><label>Название услуги</label><input type="text" name="name" value="<?= htmlspecialchars($edit_service['name']) ?>" required></div>
                    <div class="form-group"><label>Описание</label><textarea name="description" rows="3"><?= htmlspecialchars($edit_service['description']) ?></textarea></div>
                    <div class="form-group"><label>Цена</label><input type="number" name="price" step="0.01" value="<?= $edit_service['price'] ?>" required></div>
                    <div class="form-group"><label>Категория</label>
                        <select name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $edit_service['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="edit_service" class="btn">Сохранить изменения</button>
                    <a href="admin.php?tab=services" class="btn" style="background:#6c757d">Отмена</a>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['tab']) && $_GET['tab'] == 'add'): ?>
        <div class="admin-section">
            <h2>Добавить новую услугу</h2>
            <form method="POST">
                <div class="form-group"><label>Название услуги *</label><input type="text" name="name" required></div>
                <div class="form-group"><label>Описание</label><textarea name="description" rows="3"></textarea></div>
                <div class="form-group"><label>Цена *</label><input type="number" name="price" step="0.01" required></div>
                <div class="form-group"><label>Категория *</label>
                    <select name="category_id" required>
                        <option value="">Выберите категорию</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="add_service" class="btn">Добавить услугу</button>
                <a href="admin.php" class="btn">Назад</a>
            </form>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['tab']) && $_GET['tab'] == 'orders'): ?>
        <div class="admin-section">
            <h2>Все заказы пользователей</h2>
            <?php if (empty($orders)): ?>
                <p>Заказов пока нет</p>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <h3>Заказ №<?= $order['id'] ?></h3>
                        <p><strong>Покупатель:</strong> <?= htmlspecialchars($order['username']) ?></p>
                        <p><strong>Сумма:</strong> <?= formatPrice($order['total_price']) ?></p>

                        <form method="POST" style="display: inline-block; margin-right: 10px;">
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            <select name="status">
                                <option value="new" <?= $order['status'] == 'new' ? 'selected' : '' ?>>Новый</option>
                                <option value="processing" <?= $order['status'] == 'processing' ? 'selected' : '' ?>>В обработке</option>
                                <option value="completed" <?= $order['status'] == 'completed' ? 'selected' : '' ?>>Выполнен</option>
                                <option value="cancelled" <?= $order['status'] == 'cancelled' ? 'selected' : '' ?>>Отменен</option>
                            </select>
                            <button type="submit" name="update_order_status" class="btn-small">Обновить статус</button>
                        </form>

                        <a href="?action=delete_order&id=<?= $order['id'] ?>&tab=orders" class="btn-small" onclick="return confirm('Удалить заказ №<?= $order['id'] ?>')">Удалить заказ</a>

                        <h4>Состав заказа:</h4>
                        <?php
                        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                        $stmt->execute([$order['id']]);
                        $items = $stmt->fetchAll();
                        ?>
                        <?php if (empty($items)): ?>
                            <p>Нет товаров в заказе</p>
                        <?php else: ?>
                            <table><thead><tr><th>Услуга</th><th>Цена</th><th>Количество</th><th>Сумма</th></tr></thead>
                                <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr><td><?= htmlspecialchars($item['service_name']) ?></td><td><?= formatPrice($item['price']) ?></td><td><?= $item['quantity'] ?></td><td><?= formatPrice($item['price'] * $item['quantity']) ?></td></tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
