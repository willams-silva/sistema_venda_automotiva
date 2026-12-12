<?php
require dirname(__DIR__).'/guard.php';
require dirname(__DIR__).'/mp_http.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');$pdo=db();$id=(int)($_GET['id']??0);
$q=$pdo->prepare("SELECT i.empresa_id,e.nome FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r){http_response_code(404);exit;}
$msg='';$ok=false;$habilitado=getenv('SAAS_MP_TEST_ENABLED')==='1'&&extension_loaded('curl');
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 if(!$habilitado){$msg='Ambiente de teste ou cURL indisponível.';}
 elseif(time()-(int)($_SESSION['mp_ultimo_teste']??0)<30){$msg='Aguarde 30 segundos entre testes.';}
 else{$_SESSION['mp_ultimo_teste']=time();try{$http=mp_testar($pdo,(int)$r['empresa_id'],$id);$ok=$http===200;$msg=match($http){200=>'Consulta de métodos de pagamento bem-sucedida.',401=>'Credencial não autorizada (401).',403=>'Acesso negado (403).',429=>'Limite de consultas atingido (429).',0=>'Falha de comunicação.',default=>'Resposta HTTP '.$http.'.'};}catch(Throwable $ex){$msg='Não foi possível testar. Verifique credenciais e configuração do servidor.';}}
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Teste Mercado Pago</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="integracao_credenciais.php?id=<?=$id?>">Voltar</a><h1>Teste de conexão Mercado Pago</h1><p><a href="mp_pagamentos.php?id=<?=$id?>">Pagamentos de teste</a></p><div class="card"><p><?=e($r['nome'])?> — Ambiente de teste</p><p>Servidor: <?=$habilitado?'Habilitado':'Desabilitado ou cURL ausente'?></p><p>Consulta somente leitura, sem criação de pagamentos.</p><?php if($msg!==''):?><p role="status"><?=e($msg)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button <?=$habilitado?'':'disabled'?>>Testar conexão</button></form></div></section></main></body></html>
