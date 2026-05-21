<?php
session_start();

$host = 'localhost';
$dbname = 'Avar.services2';   // измените при необходимости
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}

function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function formatPrice($price) {
    return number_format($price, 0, '', ' ') . ' ₽';
}

function getCategories($pdo) {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY sort_order");
    return $stmt->fetchAll();
}

function getServicesByCategory($pdo, $category_id) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE category_id = ? AND is_active = 1");
    $stmt->execute([$category_id]);
    return $stmt->fetchAll();
}
?>
