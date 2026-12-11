<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/conexao.php';
try {
    $pdo = db();
    $pdo->query('SELECT id FROM empresas LIMIT 0');
    $pdo->query('SELECT id FROM usuarios LIMIT 0');
    echo json_encode(['status'=>'online','database'=>'ok']);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['status'=>'indisponivel']);
}
