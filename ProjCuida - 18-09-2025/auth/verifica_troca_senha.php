<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Se a sessão indica que a troca é necessária E a página atual NÃO É a de troca de senha
if (isset($_SESSION['precisa_trocar_senha']) && $_SESSION['precisa_trocar_senha'] === true && basename($_SERVER['PHP_SELF']) !== 'trocar_senha.php') {
    header('Location: /auth/trocar_senha.php');
    exit();
}
?>