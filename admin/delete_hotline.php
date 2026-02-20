<?php
session_start();
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }
require '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id'])) {
    $stmt = $pdo->prepare("DELETE FROM hotlines WHERE id = ?");
    $stmt->execute([(int)$_POST['id']]);
}
header('Location: add_hotline.php');
exit;
