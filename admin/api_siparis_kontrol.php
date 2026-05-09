<?php
header('Content-Type: application/json');
require_once '../db.php';
$sayi = $pdo->query("SELECT COUNT(*) as count FROM Orders WHERE Status = 'pending'")->fetch(PDO::FETCH_ASSOC);
echo json_encode($sayi);
?>