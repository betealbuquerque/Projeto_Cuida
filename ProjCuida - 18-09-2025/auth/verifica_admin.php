<?php
// Inclui a verificação de login padrão
require_once 'verifica_login.php';

// Verifica se o nível de acesso é de administrador
if (!isset($_SESSION['nivel_acesso']) || $_SESSION['nivel_acesso'] !== 'admin') {
    // Se não for admin, exibe uma mensagem de erro e encerra
    die("Acesso negado. Você não tem permissão para acessar esta página.");
    // Alternativamente, redirecione para o painel do usuário:
    // header("Location: /ProjCuida/cuidadores/index.php");
    // exit();
}
?>