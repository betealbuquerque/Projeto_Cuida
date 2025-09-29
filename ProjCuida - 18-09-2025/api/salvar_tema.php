<?php
// api/salvar_tema.php
require_once '../auth/verifica_login.php';
require_once '../includes/db.php';

// Pega os dados enviados pelo JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['theme']) && ($data['theme'] === 'light' || $data['theme'] === 'dark')) {
    $theme = $data['theme'];
    
    // Atualiza o banco de dados
    $stmt = $pdo->prepare("UPDATE usuarios SET theme = ? WHERE id = ?");
    $stmt->execute([$theme, $_SESSION['usuario_id']]);
    
    // Atualiza a sessão
    $_SESSION['theme'] = $theme;

    // Retorna uma resposta de sucesso
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'theme' => $theme]);
} else {
    // Retorna um erro se os dados forem inválidos
    header('Content-Type: application/json');
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Tema inválido.']);
}
?>