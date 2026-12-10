<?php
// Servidor auxiliar sin acceso a las credenciales ni a las sesiones de la aplicación.
header('Content-Type: application/json; charset=utf-8');
$body = file_get_contents('php://input', false, null, 0, 65536);
echo json_encode(['fixture' => true, 'method' => $_SERVER['REQUEST_METHOD'], 'data' => json_decode($body, true)], JSON_THROW_ON_ERROR);
