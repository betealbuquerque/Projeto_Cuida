<?php
// Configurações do Banco de Dados
$host = 'localhost';
$db   = 'projcuida';
$user = 'root'; // Altere para seu usuário
$pass = 'root';     // Altere para sua senha

// Tenta realizar a conexão
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}
?>