<?php
session_start();

// Se o usuário já estiver logado, redireciona para o painel.
// Caso contrário, para a página de login.
if (isset($_SESSION['usuario_id'])) {
    header("Location: /cuidadores/index.php");
} else {
    header("Location: /auth/login.php");
}
exit();
?>