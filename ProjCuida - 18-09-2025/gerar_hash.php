<?php
// Defina a senha que você quer usar
$senhaPlana = '123456@';

// Gera o hash compatível com seu ambiente PHP
$hashGerado = password_hash($senhaPlana, PASSWORD_DEFAULT);

// Exibe o hash gerado
echo "A senha é: " . $senhaPlana . "<br>";
echo "O hash seguro para o banco de dados é: <br>";
echo "<strong>" . $hashGerado . "</strong>";
?>