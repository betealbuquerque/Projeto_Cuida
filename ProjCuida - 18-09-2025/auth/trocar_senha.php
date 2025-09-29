<?php
require_once '../auth/verifica_login.php';
require_once '../includes/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nova_senha = $_POST['nova_senha'];
    $confirma_senha = $_POST['confirma_senha'];

    if (empty($nova_senha) || strlen($nova_senha) < 6) {
        $error = "A nova senha deve ter pelo menos 6 caracteres.";
    } elseif ($nova_senha !== $confirma_senha) {
        $error = "As senhas não coincidem.";
    } else {
        $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);

        // Atualiza a senha e marca que não precisa mais trocar
        $stmt = $pdo->prepare("UPDATE usuarios SET senha = ?, precisa_trocar_senha = 0 WHERE id = ?");
        if ($stmt->execute([$nova_senha_hash, $_SESSION['usuario_id']])) {
            // Atualiza a sessão e redireciona
            unset($_SESSION['precisa_trocar_senha']);
            $success = "Senha alterada com sucesso! Você será redirecionado em 3 segundos...";
            header("Refresh: 3; url=/cuidadores/index.php");
        } else {
            $error = "Ocorreu um erro ao atualizar a senha.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Troca de Senha Obrigatória - ProjCuida</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">

    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>

</head>

<body>
    <div class="login-container">
        <h2 class="text-center mb-4">Alterar Senha</h2>
        <p class="text-center text-muted">Por segurança, você precisa definir uma nova senha para continuar.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php else: ?>
            <form method="post">
                <div class="mb-3">
                    <label for="nova_senha" class="form-label">Nova Senha</label>
                    <input type="password" class="form-control" id="nova_senha" name="nova_senha" required>
                </div>
                <div class="mb-3">
                    <label for="confirma_senha" class="form-label">Confirmar Nova Senha</label>
                    <input type="password" class="form-control" id="confirma_senha" name="confirma_senha" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Salvar Nova Senha</button>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>