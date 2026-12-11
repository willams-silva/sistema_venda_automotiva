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
    $reason = 'erro_configuracao';
    if (!is_file(dirname(__DIR__) . '/config/local.php')) {
        $reason = 'arquivo_local_ausente';
    } elseif ($e instanceof PDOException) {
        $code = (int) ($e->errorInfo[1] ?? 0);
        $reason = [1045=>'acesso_negado',1044=>'sem_permissao_banco',1049=>'banco_inexistente',1146=>'tabela_ausente',2002=>'servidor_inacessivel',2003=>'servidor_inacessivel'][$code] ?? 'erro_pdo';
    }
    error_log('Automotivo DB: ' . $reason);
    http_response_code(503);
    echo json_encode(['status'=>'indisponivel','diagnostico'=>$reason]);
}
