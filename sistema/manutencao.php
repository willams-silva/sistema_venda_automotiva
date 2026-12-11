<?php
require_once __DIR__.'/identidade.php';
function verificar_manutencao(array $u): void {
    if($u['perfil']==='saas')return;
    $c=db()->query('SELECT manutencao,mensagem_manutencao FROM saas_configuracoes WHERE id=1')->fetch();
    if(!$c)throw new RuntimeException('Configuração indisponível');
    if(!$c['manutencao'])return;
    $marca=identidade_saas();
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    $msg=trim((string)$c['mensagem_manutencao'])?:'Estamos realizando melhorias. Tente novamente mais tarde.';
    ?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manutenção</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:<?=e($marca['cor_secundaria'])?>;font:16px system-ui;color:#172333}main{box-sizing:border-box;width:min(92vw,520px);background:white;padding:32px;border-radius:16px;text-align:center}a{color:#172333}img{max-width:100%;max-height:90px}</style></head><body><main><?php if($marca['logo_url']):?><img src="<?=e($marca['logo_url'])?>" alt="" referrerpolicy="no-referrer"><?php endif;?><p><?=e($marca['nome_sistema'])?></p><h1>Sistema em manutenção</h1><p><?=e($msg)?></p><p><a href="/sistema/">Voltar ao login</a></p></main></body></html><?php
    exit;
}
