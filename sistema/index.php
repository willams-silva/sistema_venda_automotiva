<?php
require __DIR__.'/sessao.php';
require __DIR__.'/conexao.php';
$erro='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals(csrf(), (string)($_POST['csrf']??''))) { http_response_code(403); exit; }
    try {
        $q=db()->prepare("SELECT u.* FROM usuarios u LEFT JOIN empresas e ON e.id=u.empresa_id WHERE u.email=? AND u.ativo=1 AND ((u.perfil='saas' AND u.empresa_id IS NULL) OR (u.perfil<>'saas' AND e.ativo=1))");
        $q->execute([trim((string)($_POST['email']??''))]);
        $u=$q->fetch();
        if ($u && password_verify((string)($_POST['senha']??''),$u['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION=['uid'=>(int)$u['id']];
            header('Location: '.($u['perfil']==='saas'?'sas/':'painel/')); exit;
        }
        $erro='Credenciais inválidas.';
    } catch (Throwable $ex) { $erro='Serviço temporariamente indisponível.'; }
}
?><!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sistema Automotivo</title><style>body{font:16px system-ui;background:#172333;display:grid;place-items:center;min-height:100vh;margin:0;color:#172333}main{background:white;padding:32px;border-radius:16px;width:min(340px,80vw)}input,button{box-sizing:border-box;width:100%;padding:12px;margin:8px 0 16px;border:1px solid #bbb;border-radius:8px}button{background:#172333;color:white;font-weight:bold}label{display:block}</style><main><h1>Sistema Automotivo</h1><p>Acesso administrativo</p><?php if($erro): ?><p role="alert"><?=e($erro)?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>E-mail<input type="email" name="email" required autocomplete="username"></label><label>Senha<input type="password" name="senha" required autocomplete="current-password"></label><button>Entrar</button></form></main></html>
