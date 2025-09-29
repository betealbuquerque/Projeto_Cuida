<?php
require_once '../auth/verifica_admin.php'; // Protege a página
require_once '../includes/db.php';
$id = $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $nivel_acesso = $_POST['nivel_acesso']; // Novo campo
    // ... outros campos ...
    
    // Lógica de atualização
    $sql = "UPDATE usuarios SET nome = ?, email = ?, nivel_acesso = ? WHERE id = ?";
    $params = [$nome, $email, $nivel_acesso, $id];

    if (!empty($_POST['senha'])) {
        $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
        $sql = "UPDATE usuarios SET nome = ?, email = ?, senha = ?, nivel_acesso = ? WHERE id = ?";
        $params = [$nome, $email, $senha, $nivel_acesso, $id];
    }
    
    $pdo->prepare($sql)->execute($params);
    header("Location: /cuidadores/index.php"); 
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$cuidador = $stmt->fetch();
require_once '../includes/header.php';
?>

<h2>Editar Cuidador</h2>
<form method="post" class="row g-3">
    <div class="col-md-6">
        <label for="nome" class="form-label">Nome Completo</label>
        <input type="text" class="form-control" id="nome" name="nome" value="<?php echo htmlspecialchars($cuidador['nome']); ?>" required>
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label">E-mail</label>
        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($cuidador['email']); ?>" required>
    </div>
    <div class="col-md-6">
        <label for="senha" class="form-label">Nova Senha (deixe em branco para não alterar)</label>
        <input type="password" class="form-control" id="senha" name="senha">
    </div>
    
    <div class="col-md-6">
        <label for="nivel_acesso" class="form-label">Nível de Acesso</label>
        <select id="nivel_acesso" name="nivel_acesso" class="form-select">
            <option value="usuario" <?php echo ($cuidador['nivel_acesso'] == 'usuario') ? 'selected' : ''; ?>>Usuário</option>
            <option value="admin" <?php echo ($cuidador['nivel_acesso'] == 'admin') ? 'selected' : ''; ?>>Administrador</option>
        </select>
    </div>
    
    <div class="col-12">
        <button type="submit" class="btn btn-primary">Salvar Alterações</button>
        <a href="index.php" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once '../includes/footer.php'; ?>