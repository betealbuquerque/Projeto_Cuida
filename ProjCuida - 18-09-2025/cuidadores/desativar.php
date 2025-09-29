<?php
require_once '../auth/verifica_login.php'; // Garante login
require_once '../includes/db.php';

// Apenas admin ou coordenador podem acessar
if ($_SESSION['nivel_acesso'] !== 'admin' && $_SESSION['nivel_acesso'] !== 'coordenador') {
    die("Acesso negado.");
}

$id_usuario = $_GET['id'];
$novo_status = $_GET['status']; // 0 para desativar, 1 para ativar

// Coordenador só pode desativar seus próprios usuários
if ($_SESSION['nivel_acesso'] === 'coordenador') {
    $stmt = $pdo->prepare("SELECT coordenador_id FROM usuarios WHERE id = ?");
    $stmt->execute([$id_usuario]);
    $usuario_alvo = $stmt->fetch();
    if (!$usuario_alvo || $usuario_alvo['coordenador_id'] != $_SESSION['usuario_id']) {
        die("Você não tem permissão para modificar este usuário.");
    }
}

// Atualiza o status
$stmt = $pdo->prepare("UPDATE usuarios SET ativo = ? WHERE id = ?");
$stmt->execute([$novo_status, $id_usuario]);

header("Location: /cuidadores/index.php");
exit();
?>