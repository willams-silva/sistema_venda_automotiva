<?php
require __DIR__.'/sessao.php';
require __DIR__.'/conexao.php';
require_once __DIR__.'/login_limites.php';
require_once __DIR__.'/identidade.php';
require_once __DIR__.'/manutencao.php';
require_once __DIR__.'/cobranca_guard.php';
$marca=identidade_saas();
$erro='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals(csrf(), (string)($_POST['csrf']??''))) { http_response_code(403); exit; }
    try {
        $email=$_POST['email']??'';$senha=$_POST['senha']??'';
        if(!is_string($email)||!is_string($senha)||strlen($email)>254||strlen($senha)>1024){http_response_code(400);exit('Credenciais inválidas.');}
        $pdo=db();$keys=login_chaves($email);
        if(!login_reservar($pdo,$keys)){
            login_evento($pdo,$keys,'bloqueado');http_response_code(429);header('Retry-After: '.(900-time()%900));
            exit('Muitas tentativas. Aguarde alguns minutos e tente novamente.');
        }
        $q=$pdo->prepare("SELECT u.* FROM usuarios u LEFT JOIN empresas e ON e.id=u.empresa_id WHERE u.email=? AND u.ativo=1 AND ((u.perfil='saas' AND u.empresa_id IS NULL) OR (u.perfil<>'saas' AND e.ativo=1))");
        $q->execute([trim($email)]);
        $u=$q->fetch();
        $valid=password_verify($senha,$u?$u['senha_hash']:'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
        if ($u && $valid) {
            verificar_manutencao($u);
            verificar_cobranca($u);
            if(!session_regenerate_id(true))throw new RuntimeException('Falha de sessão');
            login_evento($pdo,$keys,'sucesso');
            $_SESSION=['uid'=>(int)$u['id'],'login_em'=>time(),'atividade_em'=>time()];
            header('Location: '.($u['perfil']==='saas'?'sas/':'painel/')); exit;
        }
        login_evento($pdo,$keys,'falha');
        $erro='Credenciais inválidas.';
    } catch (Throwable $ex) { $erro='Serviço temporariamente indisponível.'; }
}
?><!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($marca['nome_sistema'])?></title><style>body{font:16px system-ui;background:<?=e($marca['cor_secundaria'])?>;display:grid;place-items:center;min-height:100vh;margin:0;color:#172333}main{background:white;padding:32px;border-radius:16px;width:min(340px,80vw)}input,button{box-sizing:border-box;width:100%;padding:12px;margin:8px 0 16px;border:1px solid #bbb;border-radius:8px}button{background:<?=e($marca['cor_primaria'])?>;color:<?=contraste_saas($marca['cor_primaria'])?>;font-weight:bold}label{display:block}</style><main><?php if($marca['logo_url']):?><img src="<?=e($marca['logo_url'])?>" alt="" referrerpolicy="no-referrer" style="max-width:100%;max-height:100px;object-fit:contain"><?php endif;?><h1><?=e($marca['nome_sistema'])?></h1><p><?=e($marca['mensagem_login'])?></p><?php if($erro): ?><p role="alert"><?=e($erro)?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>E-mail<input type="email" name="email" required autocomplete="username"></label><label>Senha<input type="password" name="senha" required autocomplete="current-password"></label><button>Entrar</button></form></main></html>
