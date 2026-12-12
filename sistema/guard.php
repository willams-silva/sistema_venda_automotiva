<?php
require_once __DIR__.'/sessao.php';
require_once __DIR__.'/conexao.php';
require_once __DIR__.'/manutencao.php';
require_once __DIR__.'/cobranca_guard.php';
function usuario(): array {
    if (!sessao_valida()) { encerrar_sessao(); header('Location: /sistema/'); exit; }
    $q=db()->prepare("SELECT u.id,u.nome,u.perfil,u.empresa_id FROM usuarios u LEFT JOIN empresas e ON e.id=u.empresa_id WHERE u.id=? AND u.ativo=1 AND ((u.perfil='saas' AND u.empresa_id IS NULL) OR (u.perfil<>'saas' AND e.ativo=1))");
    $q->execute([$_SESSION['uid']]); $u=$q->fetch();
    if (!$u) { encerrar_sessao(); header('Location: /sistema/'); exit; }
    $_SESSION['atividade_em']=time();
    verificar_manutencao($u);
    verificar_cobranca($u);
    return $u;
}


function tem_acesso(string $codigo): bool {
    $u=usuario();
    if($u['perfil']==='saas') return false;
    $q=db()->prepare("SELECT 1 FROM saas_usuario_cargos uc JOIN saas_cargos c ON c.id=uc.cargo_id JOIN saas_cargo_acessos ca ON ca.cargo_id=c.id JOIN saas_acessos a ON a.id=ca.acesso_id WHERE uc.usuario_id=? AND c.empresa_id=? AND c.ativo=1 AND a.codigo=? LIMIT 1");
    $q->execute([$u['id'],$u['empresa_id'],$codigo]);
    return (bool)$q->fetchColumn();
}
function exigir_acesso(string $codigo): void {
    if(!tem_acesso($codigo)){http_response_code(403);exit('Acesso negado.');}
}

function exigir_saas(): array {
    $u=usuario();
    if($u['perfil']!=='saas'||$u['empresa_id']!==null){http_response_code(403);exit('Acesso negado.');}
    return $u;
}
function exigir_empresa(): array {
    $u=usuario();
    if(!in_array($u['perfil'],['administrador','vendedor','financeiro'],true)||empty($u['empresa_id'])){http_response_code(403);exit('Acesso negado.');}
    return $u;
}
function exigir_permissao_empresa(string $codigo): array {
    $u=exigir_empresa();
    exigir_acesso($codigo);
    return $u;
}
