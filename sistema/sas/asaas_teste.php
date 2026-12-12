<?php
require dirname(__DIR__).'/guard.php';
require_once dirname(__DIR__).'/asaas_http.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');
$pdo=db();$id=(int)($_GET['id']??0);$msg='';
$q=$pdo->prepare("SELECT i.id,i.empresa_id,e.nome FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1");$q->execute([$id]);$r=$q->fetch();if(!$r){http_response_code(404);exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 if(time()-(int)($_SESSION['asaas_ultimo_teste']??0)<30){$msg='Aguarde 30 segundos entre testes.';}
 else{$_SESSION['asaas_ultimo_teste']=time();try{$http=asaas_testar($pdo,(int)$r['empresa_id'],$id);$msg=$http===200?'Conexão Sandbox aprovada.':('Conexão não aprovada. HTTP '.($http?:'indisponível'));}catch(Throwable $ex){$msg='Teste indisponível. Confira credenciais, cURL e configuração do servidor.';}}
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Teste Asaas</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="integracao_credenciais.php?id=<?=$id?>">Voltar</a><h1>Teste de conexão Asaas</h1><p><a href="asaas_clientes.php?id=<?=$id?>">Cadastro de cliente Sandbox</a></p><div class="card"><p><?=e($r['nome'])?> — Sandbox</p><p>Consulta somente leitura. Nenhum cliente ou cobrança será criado.</p><p>Sandbox: <?=getenv('SAAS_ASAAS_TEST_ENABLED')==='1'?'Habilitado':'Desabilitado'?> | cURL: <?=extension_loaded('curl')?'Disponível':'Indisponível'?></p><?php if($msg):?><p role="status"><?=e($msg)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Testar conexão</button></form></div></section></main></body></html>
