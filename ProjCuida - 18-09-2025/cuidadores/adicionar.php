<?php
require_once '../auth/verifica_login.php';
require_once '../includes/db.php';

// Apenas admin ou coordenador podem adicionar
if ($_SESSION['nivel_acesso'] !== 'admin' && $_SESSION['nivel_acesso'] !== 'coordenador') {
    die("Acesso negado.");
}

// Processa o formulário quando ele é enviado
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    
    // ALTERADO: Define e criptografa a senha padrão, ignorando qualquer input do formulário.
    $senha_padrao = '123456@';
    $senha_hash = password_hash($senha_padrao, PASSWORD_DEFAULT);
    
    // Admin define o nível, Coordenador cria como 'usuario'
    $nivel_acesso = ($_SESSION['nivel_acesso'] === 'admin') ? $_POST['nivel_acesso'] : 'usuario';
    
    // Coordenador se auto-atribui
    $coordenador_id = ($_SESSION['nivel_acesso'] === 'coordenador') ? $_SESSION['usuario_id'] : null;
    
    // ADICIONADO: Garante que o novo usuário seja forçado a trocar a senha.
    $precisa_trocar_senha = 1; // 1 = true

    // Prepara o INSERT com os campos corretos
    $stmt = $pdo->prepare(
        "INSERT INTO usuarios (nome, email, senha, nivel_acesso, coordenador_id, precisa_trocar_senha, ativo) 
         VALUES (?, ?, ?, ?, ?, ?, 1)"
    );
    $stmt->execute([$nome, $email, $senha_hash, $nivel_acesso, $coordenador_id, $precisa_trocar_senha]);
    
    header("Location: /cuidadores/index.php");
    exit();
}

require_once '../includes/header.php';
?>

<h2>Adicionar Novo Colaborador</h2>
<p class="text-muted">Um novo colaborador será criado com uma senha padrão. Ele será solicitado a alterar a senha no primeiro login.</p>

<form method="post" class="row g-3">
    <div class="col-md-6">
        <label for="nome" class="form-label">Nome Completo</label>
        <input type="text" class="form-control" id="nome" name="nome" required>
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label">E-mail</label>
        <input type="email" class="form-control" id="email" name="email" required>
    </div>

    <?php // REMOVIDO: O campo de senha não é mais necessário no formulário. ?>
    
    <?php if ($_SESSION['nivel_acesso'] === 'admin'): ?>
    <div class="col-md-6">
        <label for="nivel_acesso" class="form-label">Nível de Acesso</label>
        <select id="nivel_acesso" name="nivel_acesso" class="form-select">
            <option value="usuario" selected>Usuário (Cuidador)</option>
            <option value="coordenador">Coordenador</option>
            <option value="admin">Administrador</option>
        </select>
    </div>
    <?php endif; ?>
    
    <div class="col-12">
        <button type="submit" class="btn btn-primary">Salvar</button> 
        <a href="/cuidadores/index.php" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once '../includes/footer.php'; ?>