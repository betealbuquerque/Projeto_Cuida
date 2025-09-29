<?php
require_once '../auth/verifica_login.php';
require_once '../includes/db.php';

$usuario_id = $_SESSION['usuario_id'];
date_default_timezone_set('America/Sao_Paulo'); 
$agora = date('Y-m-d H:i:s');
$response = [];

// Pega os dados de geolocalização enviados pelo JavaScript
$data = json_decode(file_get_contents('php://input'), true);
$latitude = isset($data['latitude']) ? $data['latitude'] : null;
$longitude = isset($data['longitude']) ? $data['longitude'] : null;

// Verifica se há um registro de entrada aberto
$stmt = $pdo->prepare("SELECT id FROM registros_horas WHERE usuario_id = ? AND data_hora_saida IS NULL");
$stmt->execute([$usuario_id]);
$registro_aberto = $stmt->fetch();

if ($registro_aberto) {
    // Se existe, registra a saída (sem geolocalização)
    $stmt = $pdo->prepare("UPDATE registros_horas SET data_hora_saida = ? WHERE id = ?");
    $stmt->execute([$agora, $registro_aberto['id']]);

    $response['message'] = 'Ponto de SAÍDA registrado com sucesso!';
    $response['type'] = 'warning';
} else {
    // Se não existe, registra a entrada (COM geolocalização)
    $stmt = $pdo->prepare(
        "INSERT INTO registros_horas (usuario_id, data_hora_entrada, latitude, longitude) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$usuario_id, $agora, $latitude, $longitude]);

    $response['message'] = 'Ponto de ENTRADA registrado com sucesso!';
    $response['type'] = 'success';
}

header('Content-Type: application/json');
echo json_encode($response);
exit();
?>