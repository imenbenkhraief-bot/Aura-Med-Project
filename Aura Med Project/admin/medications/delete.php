<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit;
}

require_once '../../config/db.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Récupérer le médicament pour supprimer son image
$stmt = $pdo->prepare("SELECT image FROM medications WHERE id = ?");
$stmt->execute([$id]);
$med = $stmt->fetch();

if (!$med) {
    header('Location: index.php');
    exit;
}

// Supprimer l'image du serveur
if ($med['image'] && file_exists('../../uploads/medications/' . $med['image'])) {
    unlink('../../uploads/medications/' . $med['image']);
}

// Supprimer le médicament
$stmt = $pdo->prepare("DELETE FROM medications WHERE id = ?");
$stmt->execute([$id]);

header('Location: index.php?success=delete');
exit;