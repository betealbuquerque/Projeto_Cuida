<?php
require_once '../auth/verifica_admin.php'; // Garante que apenas um admin acesse esta página
require_once '../includes/db.php';

// Pega o ID do usuário a ser excluído da URL
$id_para_excluir = $_GET['id'];

// Pega o ID do administrador que está logado na sessão
$id_do_admin_logado = $_SESSION['usuario_id'];

// REGRA DE SEGURANÇA:
// Verifica se o ID a ser excluído é o mesmo do admin logado.
if ($id_para_excluir == $id_do_admin_logado) {
    // Se forem iguais, impede a exclusão e exibe uma mensagem de erro.
    die("Erro: Você não pode excluir seu próprio usuário.");
} else {
    // Se forem diferentes, prossegue com a exclusão.
    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
    $stmt->execute([$id_para_excluir]);
    header("Location: /cuidadores/index.php");
    exit();
}
?>