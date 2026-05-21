<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: *");
header('Content-Type: application/json');

require_once 'config/config.php';   // ваш существующий config.php (там PDO и сессии)
require_once 'includes/functions.php'; // новый файл со всеми API-функциями

$method = $_SERVER['REQUEST_METHOD'];

// Разбираем путь: /api.php/cart/15 -> ['cart', '15']
$params = explode('/', trim($_GET['q'] ?? '', '/'));
$type = $params[0] ?? '';
$id   = $params[1] ?? null;

switch ($method) {
    case 'GET':
        switch ($type) {
            case 'categories':
                getCategoriesApi($pdo);
                break;
            case 'services':
                if ($id) getServiceById($pdo, $id);
                else getServicesApi($pdo);
                break;
            case 'cart':
                getCartApi($pdo);
                break;
            case 'orders':
                if ($id) getOrderById($pdo, $id);
                else getOrdersApi($pdo);
                break;
            case 'admin':
                if ($id === 'orders') getAllOrdersApi($pdo);
                else errorResponse('Неизвестный эндпоинт', 404);
                break;
            default:
                errorResponse('Неизвестный GET endpoint', 404);
        }
        break;

    case 'POST':
        switch ($type) {
            case 'cart':
                $data = json_decode(file_get_contents('php://input'), true);
                cartAction($pdo, $data);
                break;
            case 'admin':
                if ($id === 'service') {
                    $data = json_decode(file_get_contents('php://input'), true);
                    adminServiceAction($pdo, $data);
                } else errorResponse('Неизвестный POST endpoint', 404);
                break;
            case 'auth':
                if ($id === 'login') loginApi($pdo);
                elseif ($id === 'logout') logoutApi();
                elseif ($id === 'me') getMeApi($pdo);
                else errorResponse('Неизвестный auth endpoint', 404);
                break;
            default:
                errorResponse('Неизвестный POST endpoint', 404);
        }
        break;

    case 'DELETE':
        if ($type === 'cart' && $id) {
            deleteCartItemApi($pdo, $id);
        } else {
            errorResponse('Неверный DELETE запрос', 400);
        }
        break;

    case 'PATCH':
        if ($type === 'admin' && $id === 'order-status') {
            $data = json_decode(file_get_contents('php://input'), true);
            updateOrderStatusApi($pdo, $data);
        } else {
            errorResponse('Неверный PATCH запрос', 400);
        }
        break;

    default:
        errorResponse('Метод не поддерживается', 405);
}