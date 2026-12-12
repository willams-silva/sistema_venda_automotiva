<?php
require dirname(__DIR__).'/guard.php';
require_once dirname(__DIR__).'/asaas_clientes.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');$pdo=db();$msg='';
$id=(int)($_GET['id']??0);
$q=$pdo->prepare("SELECT i.id,i.empresa_id,e.nome FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1");$q->execute([$id]);$r=$q->fetch();if(!$r){http_response_code(404);exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{$status=asaas_cadastrar_cliente($pdo,(int)$r['empresa_id'],$id,trim((string)($_POST['nome']??'')),(string)($_POST['documento']??''),trim((string)($_POST['email']??'')));$msg=$status==='sincronizado'?'Cliente cadastrado no Sandbox.':'Resultado incerto. Confira o Asaas antes de qualquer nova tentativa.';}catch(Throwable $ex){$msg='Cadastro indisponível. Confira os dados, credenciais e vínculo existente.';}
}
$q=$pdo->prepare("SELECT nome,cliente_externo,status,atualizado_em FROM saas_asaas_clientes WHERE integracao_id=?");$q->execute([$id]);$cliente=$q->fetch();
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Cliente Asaas</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="asaas_teste.php?id=<?=$id?>">Voltar</a><h1>Cliente Asaas — Sandbox</h1><div class="card"><p><?=e($r['nome'])?></p><p>Utilize exclusivamente dados fictícios de teste aceitos pelo Sandbox.</p><?php if($msg):?><p role="status"><?=e($msg)?></p><?php endif;?><?php if($cliente):?><p>Nome: <?=e($cliente['nome'])?></p><p>Status: <?=e($cliente['status'])?></p><p>Identificador: <?=e($cliente['cliente_externo']??'Não confirmado')?></p><p>Atualização: <?=e($cliente['atualizado_em'])?></p><?php else:?><form method="post" onsubmit="return confirm('Cadastrar cliente no Sandbox?')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Nome de teste<input name="nome" maxlength="200" required></label><label>CPF/CNPJ de teste<input name="documento" maxlength="18" required></label><label>E-mail de teste<input type="email" name="email" maxlength="254"></label><button>Cadastrar no Sandbox</button></form><?php endif;?></div></section></main></body></html>
