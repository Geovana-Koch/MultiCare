<?php
require_once 'config.php';
redirectIfNotLogged();

$conn = getConnection();
$round_id = $_GET['round_id'] ?? 0;

// Atualizar status do round
$stmt = $conn->prepare("UPDATE rounds SET status = 'concluido' WHERE id = ? AND usuario_id = ?");
$stmt->bind_param("ii", $round_id, $_SESSION['usuario_id']);
$stmt->execute();

header('Location: dashboard.php?msg=round_concluido');
exit();
?>