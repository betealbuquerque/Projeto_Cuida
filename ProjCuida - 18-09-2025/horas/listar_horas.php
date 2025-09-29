<?php
require_once '../auth/verifica_login.php';
require_once '../includes/db.php';

$usuario_id_alvo = $_GET['id'];

// REGRA DE SEGURANÇA:
// Se o usuário logado NÃO for admin, ele só pode ver as próprias horas.
// Forçamos o ID a ser o dele mesmo, ignorando o que veio na URL.
if ($_SESSION['nivel_acesso'] !== 'admin') {
    $usuario_id_alvo = $_SESSION['usuario_id'];
}

// Pega o nome do usuário
$stmt_user = $pdo->prepare("SELECT nome FROM usuarios WHERE id = ?");
$stmt_user->execute([$usuario_id_alvo]);
$usuario = $stmt_user->fetch();

// Pega os registros de horas
$stmt_horas = $pdo->prepare("SELECT * FROM registros_horas WHERE usuario_id = ? ORDER BY data_hora_entrada DESC");
$stmt_horas->execute([$usuario_id_alvo]);
$registros = $stmt_horas->fetchAll();

require_once '../includes/header.php';
?>
<h2>Registros de Horas de <?php echo htmlspecialchars($usuario['nome']); ?></h2>
<table class="table table-striped">
    <thead><tr><th>Entrada</th><th>Saída</th><th>Total de Horas</th></tr></thead>
    <tbody>
        <?php foreach ($registros as $reg): ?>
        <tr>
            <td><?php echo date('d/m/Y H:i:s', strtotime($reg['data_hora_entrada'])); ?></td>
            <td><?php echo $reg['data_hora_saida'] ? date('d/m/Y H:i:s', strtotime($reg['data_hora_saida'])) : '<span class="badge bg-warning text-dark">Em andamento</span>'; ?></td>
            <td><?php if ($reg['data_hora_saida']) { echo (new DateTime($reg['data_hora_entrada']))->diff(new DateTime($reg['data_hora_saida']))->format('%H:%I:%S'); } else { echo '-'; } ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<a href="../cuidadores/index.php" class="btn btn-primary">Voltar</a>
<?php require_once '../includes/footer.php'; ?>