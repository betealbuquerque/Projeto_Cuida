<?php
set_time_limit(60);
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<pre style='font-family: monospace; border: 1px solid #ccc; padding: 15px; background-color: #f5f5f5;'>";
echo "<strong>INICIANDO SCRIPT DE CONFIGURAÇÃO FINAL...</strong><br>";

try {
    require_once 'includes/db.php';
    echo "1. Conexão com o banco de dados: OK.<br>";

    // Garante que a estrutura da coluna senha está correta
    $pdo->exec("ALTER TABLE usuarios MODIFY COLUMN senha VARCHAR(255) NOT NULL;");
    echo "2. Estrutura da coluna 'senha' garantida como VARCHAR(255).<br>";

    // Limpeza das tabelas
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0;');
    $pdo->exec('TRUNCATE TABLE registros_horas;');
    $pdo->exec('TRUNCATE TABLE usuarios;');
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
    echo "3. Tabelas limpas com sucesso.<br>";

    // GERA O HASH DA SENHA DINAMICAMENTE NO SEU AMBIENTE
    $senha_padrao = '123456@';
    $hash_senha = password_hash($senha_padrao, PASSWORD_DEFAULT);
    echo "4. Hash para a senha '" . $senha_padrao . "' gerado com sucesso: " . $hash_senha . "<br>";

    // Insere os dados usando o hash recém-gerado
    $stmt1 = $pdo->prepare("
        INSERT INTO `usuarios` (`nome`, `email`, `senha`, `nivel_acesso`, `ativo`, `precisa_trocar_senha`) VALUES
        ('Admin Geral', 'admin@projcuida.com', ?, 'admin', 1, 1),
        ('Carlos Silva - Coordenador', 'carlos.coord@projcuida.com', ?, 'coordenador', 1, 1);
    ");
    $stmt1->execute([$hash_senha, $hash_senha]);

    $stmt2 = $pdo->prepare("
        INSERT INTO `usuarios` (`nome`, `email`, `senha`, `nivel_acesso`, `ativo`, `precisa_trocar_senha`, `coordenador_id`) VALUES
        ('Joana Silva - Cuidadora', 'joana.silva@email.com', ?, 'usuario', 1, 1, 2);
    ");
    $stmt2->execute([$hash_senha]);
    echo "5. Usuários de exemplo inseridos com sucesso.<br>";

    echo "<hr><strong><span style='color:green;'>BANCO DE DADOS CONFIGURADO COM SUCESSO!</span></strong><br>";
    echo "<strong style='color:red;'>AVISO: Por favor, apague o arquivo 'setup_database.php' do seu servidor agora mesmo.</strong>";

} catch (PDOException $e) {
    if (isset($pdo)) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
    }
    echo "<hr><strong style='color:red;'>ERRO:</strong> " . $e->getMessage();
}

echo "</pre>";
?>