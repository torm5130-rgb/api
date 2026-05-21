<?php
// ------------------- Вспомогательные функции -------------------
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function errorResponse($message, $code = 400) {
    jsonResponse(['error' => true, 'message' => $message], $code);
}

function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        errorResponse('Необходима авторизация', 401);
    }
}

function requireAdmin() {
    requireAuth();
    if ($_SESSION['user_id'] != 1) {
        errorResponse('Доступ запрещён', 403);
    }
}

// ------------------- GET /categories -------------------
function getCategoriesApi($pdo) {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY sort_order");
    jsonResponse($stmt->fetchAll());
}

// ------------------- GET /services -------------------
function getServicesApi($pdo) {
    $cat = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
    if ($cat) {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE category_id = ? AND is_active = 1");
        $stmt->execute([$cat]);
    } else {
        $stmt = $pdo->query("SELECT s.*, c.name as category_name FROM services s JOIN categories c ON s.category_id = c.id WHERE s.is_active = 1");
    }
    jsonResponse($stmt->fetchAll());
}

function getServiceById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ? AND is_active = 1");
    $stmt->execute([$id]);
    $service = $stmt->fetch();
    if (!$service) errorResponse('Услуга не найдена', 404);
    jsonResponse($service);
}

// ------------------- GET /cart -------------------
function getCartApi($pdo) {
    requireAuth();
    $stmt = $pdo->prepare("
        SELECT c.id as cart_id, c.quantity, s.id as service_id, s.name, s.price 
        FROM cart c JOIN services s ON c.service_id = s.id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $items = $stmt->fetchAll();
    $total = 0;
    foreach ($items as &$item) {
        $item['total'] = $item['price'] * $item['quantity'];
        $total += $item['total'];
    }
    jsonResponse(['items' => $items, 'total' => $total]);
}

// ------------------- POST /cart (action: add, update, checkout) -------------------
function cartAction($pdo, $data) {
    requireAuth();
    $action = $data['action'] ?? '';
    $service_id = (int)($data['service_id'] ?? 0);
    $cart_id = (int)($data['cart_id'] ?? 0);
    $quantity = (int)($data['quantity'] ?? 1);

    switch ($action) {
        case 'add':
            if (!$service_id) errorResponse('Не указан service_id');
            $stmt = $pdo->prepare("SELECT id FROM cart WHERE user_id = ? AND service_id = ?");
            $stmt->execute([$_SESSION['user_id'], $service_id]);
            if ($stmt->fetch()) {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND service_id = ?");
                $stmt->execute([$_SESSION['user_id'], $service_id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO cart (user_id, service_id, quantity) VALUES (?, ?, 1)");
                $stmt->execute([$_SESSION['user_id'], $service_id]);
            }
            jsonResponse(['success' => true, 'message' => 'Товар добавлен']);
            break;

        case 'update':
            if (!$cart_id) errorResponse('Не указан cart_id');
            if ($quantity <= 0) {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $stmt->execute([$cart_id, $_SESSION['user_id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cart_id, $_SESSION['user_id']]);
            }
            jsonResponse(['success' => true]);
            break;

       case 'checkout':
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, s.name, s.price 
            FROM cart c JOIN services s ON c.service_id = s.id 
            WHERE c.user_id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $items = $stmt->fetchAll();
        if (empty($items)) errorResponse('Корзина пуста', 400);
    }

        $total = array_sum(array_map(function($i) { return $i['price'] * $i['quantity']; }, $items));
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_price) VALUES (?, ?)");
                $stmt->execute([$_SESSION['user_id'], $total]);
                $order_id = $pdo->lastInsertId();
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, service_id, service_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
                foreach ($items as $item) {
                    $stmt->execute([$order_id, $item['service_id'], $item['name'], $item['price'], $item['quantity']]);
                }
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $pdo->commit();
                jsonResponse(['success' => true, 'order_id' => $order_id]);
            } catch (Exception $e) {
                $pdo->rollBack();
                errorResponse('Ошибка оформления: ' . $e->getMessage(), 500);
            }
            break;

        default:
            errorResponse('Неверное действие');
    }


// ------------------- DELETE /cart/{id} -------------------
function deleteCartItemApi($pdo, $cart_id) {
    requireAuth();
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $_SESSION['user_id']]);
    jsonResponse(['success' => true]);
}

// ------------------- GET /orders и /orders/{id} -------------------
function getOrdersApi($pdo) {
    requireAuth();
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$_SESSION['user_id']]);
    jsonResponse($stmt->fetchAll());
}

function getOrderById($pdo, $id) {
    requireAuth();
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    $order = $stmt->fetch();
    if (!$order) errorResponse('Заказ не найден', 404);
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$id]);
    $order['items'] = $stmt->fetchAll();
    jsonResponse($order);
}

// ------------------- GET /admin/orders (все заказы) -------------------
function getAllOrdersApi($pdo) {
    requireAdmin();
    $stmt = $pdo->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.id DESC");
    jsonResponse($stmt->fetchAll());
}

// ------------------- PATCH /admin/order-status -------------------
function updateOrderStatusApi($pdo, $data) {
    requireAdmin();
    $order_id = $data['order_id'] ?? 0;
    $status = $data['status'] ?? '';
    $allowed = ['new', 'processing', 'completed', 'cancelled'];
    if (!in_array($status, $allowed)) errorResponse('Неверный статус');
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);
    jsonResponse(['success' => true]);
}

// ------------------- POST /admin/service (добавить, редактировать, удалить) -------------------
function adminServiceAction($pdo, $data) {
    requireAdmin();
    if (isset($data['delete_id'])) {
        $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([$data['delete_id']]);
        jsonResponse(['success' => true, 'message' => 'Услуга удалена']);
    } elseif (isset($data['edit_id'])) {
        $stmt = $pdo->prepare("UPDATE services SET name=?, description=?, price=?, category_id=? WHERE id=?");
        $stmt->execute([$data['name'], $data['description'], $data['price'], $data['category_id'], $data['edit_id']]);
        jsonResponse(['success' => true, 'message' => 'Услуга обновлена']);
    } elseif (isset($data['name'])) {
        $stmt = $pdo->prepare("INSERT INTO services (name, description, price, category_id, is_active) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute([$data['name'], $data['description'], $data['price'], $data['category_id']]);
        jsonResponse(['success' => true, 'message' => 'Услуга добавлена', 'id' => $pdo->lastInsertId()]);
    } else {
        errorResponse('Неверные данные');
    }
}

// ------------------- POST /auth/login -------------------
function loginApi($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    $login = trim($data['login'] ?? '');
    $password = $data['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        jsonResponse(['success' => true, 'user' => ['id' => $user['id'], 'username' => $user['username']]]);
    } else {
        errorResponse('Неверный логин или пароль', 401);
    }
}

// ------------------- POST /auth/logout -------------------
function logoutApi() {
    session_destroy();
    jsonResponse(['success' => true]);
}

// ------------------- POST /auth/me -------------------
function getMeApi($pdo) {
    if (!isset($_SESSION['user_id'])) {
        errorResponse('Не авторизован', 401);
    }
    $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    jsonResponse($stmt->fetch());
}
