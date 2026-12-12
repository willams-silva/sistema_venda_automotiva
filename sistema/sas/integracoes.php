<?php
require dirname(__DIR__).'/guard.php';
require_once dirname(__DIR__).'/integracao_status.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$erro='';
$provedores=['api'=>'API REST','asaas'=>'Asaas','mercado_pago'=>'Mercado Pago','whatsapp'=>'WhatsApp','webhook'=>'Webhooks'];
$ambientes=['teste'=>'Teste','producao'=>'Produção'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 $a=$_POST['acao']??'';
 if($a==='cadastrar'){
 $emp=(int)($_POST['empresa']??0);$p=$_POST['provedor']??'';$amb=$_POST['ambiente']??'';
 if(!isset($provedores[$p],$ambientes[$amb]))throw new Exception();
 $q=$pdo->prepare('INSERT INTO saas_integracoes(empresa_id,provedor,ambiente,ativo,atualizado_por) SELECT id,?,?,0,? FROM empresas WHERE id=? AND ativo=1');$q->execute([$p,$amb,$u['id'],$emp]);if(!$q->rowCount())throw new Exception();
 }elseif($a==='ativar'){
 ativar_integracao($pdo,(int)($_POST['id']??0),(int)$u['id']);
 }elseif($a==='desativar'){
 $pdo->prepare('UPDATE saas_integracoes SET ativo=0,atualizado_por=? WHERE id=?')->execute([$u['id'],(int)($_POST['id']??0)]);
 }else throw new Exception();
 header('Location: integracoes.php');exit;
 }catch(Throwable $ex){$erro='Operação não concluída. Confira os dados e possíveis duplicidades.';}
}
$empresas=$pdo->query('SELECT id,nome FROM empresas WHERE ativo=1 ORDER BY nome')->fetchAll();
$empresa=(int)($_GET['empresa']??0);$provedor=(string)($_GET['provedor']??'');$ambiente=(string)($_GET['ambiente']??'');
$w=[];$args=[];
if($empresa>0){$w[]='i.empresa_id=?';$args[]=$empresa;}
if(isset($provedores[$provedor])){$w[]='i.provedor=?';$args[]=$provedor;}
if(isset($ambientes[$ambiente])){$w[]='i.ambiente=?';$args[]=$ambiente;}
$q=$pdo->prepare('SELECT i.*,e.nome empresa,e.ativo empresa_ativa,u.nome autor FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id LEFT JOIN usuarios u ON u.id=i.atualizado_por'.($w?' WHERE '.implode(' AND ',$w):'').' ORDER BY e.nome,i.provedor,i.ambiente');$q->execute($args);$rows=$q->fetchAll();
function tokenIntegracao(){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Integrações</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><?php tokenIntegracao();?><button>Sair</button></form></header><section><p><a href="asaas_historico.php">Histórico Asaas — Sandbox</a></p><p><a href="asaas_conciliacoes.php">Conciliação Asaas — Sandbox</a></p><h1>Integrações</h1><p><a href="webhooks.php">Gerenciar Webhooks</a></p><p><a href="api_tokens.php">Tokens de acesso à API</a></p><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card"><h2>Nova integração</h2><p>Os provedores permanecem desativados até a implementação e validação de suas conexões.</p><form method="post"><?php tokenIntegracao();?><label>Empresa <select name="empresa" required><?php foreach($empresas as $r):?><option value="<?=(int)$r['id']?>"><?=e($r['nome'])?></option><?php endforeach;?></select></label><label>Provedor <select name="provedor"><?php foreach($provedores as $k=>$v):?><option value="<?=e($k)?>"><?=e($v)?></option><?php endforeach;?></select></label><label>Ambiente <select name="ambiente"><?php foreach($ambientes as $k=>$v):?><option value="<?=e($k)?>"><?=e($v)?></option><?php endforeach;?></select></label><button name="acao" value="cadastrar">Cadastrar</button></form></div><div class="card"><form method="get"><label>Empresa <select name="empresa"><option value="0">Todas</option><?php foreach($empresas as $r):?><option value="<?=(int)$r['id']?>" <?=$empresa==(int)$r['id']?'selected':''?>><?=e($r['nome'])?></option><?php endforeach;?></select></label><label>Provedor <select name="provedor"><option value="">Todos</option><?php foreach($provedores as $k=>$v):?><option value="<?=e($k)?>" <?=$provedor===$k?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label><label>Ambiente <select name="ambiente"><option value="">Todos</option><?php foreach($ambientes as $k=>$v):?><option value="<?=e($k)?>" <?=$ambiente===$k?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label><button>Filtrar</button> <a href="integracoes.php">Limpar</a></form></div><div class="card scroll"><table><thead><tr><th>Empresa</th><th>Provedor</th><th>Ambiente</th><th>Status</th><th>Atualização</th><th>Responsável</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['empresa'])?></td><td><?=e($provedores[$r['provedor']])?></td><td><?=e($ambientes[$r['ambiente']])?></td><td><?=$r['ativo']?'Ativa':'Desativada'?></td><td><?=e($r['atualizado_em'])?></td><td><?=e($r['autor']??'—')?></td><td><a href="integracao_credenciais.php?id=<?=(int)$r['id']?>">Credenciais</a> <?php if($r['ativo']):?><form method="post"><?php tokenIntegracao();?><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button name="acao" value="desativar">Desativar</button></form><?php else:$motivo=motivo_integracao($pdo,$r);if($motivo===''):?><form method="post"><?php tokenIntegracao();?><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button name="acao" value="ativar">Ativar</button></form><?php else:?><?=e($motivo)?><?php endif;endif;?></td></tr><?php endforeach;?></tbody></table></div><div class="card"><a href="mp_eventos.php">Histórico de Webhooks Mercado Pago — Teste</a></div><div class="card"><a href="mp_baixas.php">Baixas simuladas Mercado Pago</a></div><div class="card"><a href="mp_conciliacoes.php">Conciliação financeira Mercado Pago — Sandbox</a></div><div class="card"><a href="mp_estornos.php">Estornos e cancelamentos Mercado Pago — Sandbox</a></div><div class="card"><a href="mp_dashboard.php">Dashboard Mercado Pago — Sandbox</a></div></section></main></body></html>
