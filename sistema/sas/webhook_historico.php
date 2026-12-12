<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');
$pdo=db();$erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 $id=(int)($_POST['id']??0);$acao=$_POST['acao']??'';
 if($acao==='cancelar'){
 $q=$pdo->prepare("UPDATE saas_webhook_entregas SET status='cancelado',proxima_tentativa=NULL WHERE id=? AND status='pendente'");
 }elseif($acao==='reenviar'){
 $q=$pdo->prepare("UPDATE saas_webhook_entregas w JOIN saas_webhook_destinos d ON d.id=w.destino_id JOIN saas_integracoes i ON i.id=d.integracao_id JOIN empresas e ON e.id=i.empresa_id SET w.status='pendente',w.tentativas=0,w.proxima_tentativa=NOW(),w.iniciado_em=NULL,w.erro=NULL,w.http_status=NULL WHERE w.id=? AND w.status='falhou' AND w.tipo='teste.ping' AND d.ativo=1 AND i.ativo=1 AND i.ambiente='teste' AND i.provedor='webhook' AND e.ativo=1");
 }else throw new RuntimeException();
 $q->execute([$id]);if(!$q->rowCount())throw new RuntimeException();
 header('Location: webhook_historico.php?fluxo=saida');exit;
 }catch(Throwable $ex){$erro='Operação indisponível para este registro.';}
}
$fluxo=($_GET['fluxo']??'')==='saida'?'saida':'entrada';
$empresa=max(0,(int)($_GET['empresa']??0));
$status=(string)($_GET['status']??'');
$statuses=$fluxo==='entrada'?['pendente','processando','processado','falhou','ignorado']:['pendente','processando','entregue','falhou','cancelado'];
if(!in_array($status,$statuses,true))$status='';
function wh_data($v,$default){if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))return $default;$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v?$v:$default;}
$inicio=wh_data($_GET['inicio']??null,date('Y-m-d',strtotime('-30 days')));$fim=wh_data($_GET['fim']??null,date('Y-m-d'));if($inicio>$fim){$tmp=$inicio;$inicio=$fim;$fim=$tmp;}
$empresas=$pdo->query('SELECT id,nome FROM empresas ORDER BY nome')->fetchAll();
$base=$fluxo==='entrada'?"SELECT w.id,w.evento_externo evento,w.tipo,w.status,w.tentativas,w.criado_em,w.processado_em concluido,w.erro,NULL http_status,e.nome empresa,i.ambiente FROM saas_webhook_entradas w JOIN saas_integracoes i ON i.id=w.integracao_id JOIN empresas e ON e.id=i.empresa_id":"SELECT w.id,w.evento_id evento,w.tipo,w.status,w.tentativas,w.criado_em,w.entregue_em concluido,w.erro,w.http_status,e.nome empresa,i.ambiente FROM saas_webhook_entregas w JOIN saas_webhook_destinos d ON d.id=w.destino_id JOIN saas_integracoes i ON i.id=d.integracao_id JOIN empresas e ON e.id=i.empresa_id";
$q=$pdo->prepare($base." WHERE (?=0 OR e.id=?) AND (?='' OR w.status=?) AND w.criado_em>=? AND w.criado_em<DATE_ADD(?,INTERVAL 1 DAY) ORDER BY w.id DESC LIMIT 200");$q->execute([$empresa,$empresa,$status,$status,$inicio,$fim]);$rows=$q->fetchAll();
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Histórico de Webhooks</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="webhooks.php">Voltar</a><h1>Histórico de Webhooks</h1><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card"><form method="get"><label>Fluxo<select name="fluxo"><option value="entrada" <?=$fluxo==='entrada'?'selected':''?>>Entrada</option><option value="saida" <?=$fluxo==='saida'?'selected':''?>>Saída</option></select></label><label>Empresa<select name="empresa"><option value="0">Todas</option><?php foreach($empresas as $r):?><option value="<?=(int)$r['id']?>" <?=$empresa===(int)$r['id']?'selected':''?>><?=e($r['nome'])?></option><?php endforeach;?></select></label><label>Status<select name="status"><option value="">Todos</option><?php foreach($statuses as $s):?><option value="<?=e($s)?>" <?=$status===$s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select></label><label>Início<input type="date" name="inicio" value="<?=e($inicio)?>"></label><label>Fim<input type="date" name="fim" value="<?=e($fim)?>"></label><button>Filtrar</button></form></div><div class="card scroll"><table><thead><tr><th>Empresa</th><th>Ambiente</th><th>Evento</th><th>Tipo</th><th>Status</th><th>Tentativas</th><th>Criação</th><th>Conclusão</th><th>HTTP</th><th>Erro</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['empresa'])?></td><td><?=e($r['ambiente'])?></td><td><?=e($r['evento'])?></td><td><?=e($r['tipo'])?></td><td><?=e($r['status'])?></td><td><?=(int)$r['tentativas']?></td><td><?=e($r['criado_em'])?></td><td><?=e($r['concluido']??'—')?></td><td><?=e((string)($r['http_status']??'—'))?></td><td><?=e($r['erro']??'—')?></td><td><?php if($fluxo==='saida'&&in_array($r['status'],['pendente','falhou'],true)):?><form method="post" onsubmit="return confirm('Confirmar operação? Um reenvio pode duplicar efeitos no destinatário.')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button name="acao" value="<?=$r['status']==='pendente'?'cancelar':'reenviar'?>"><?=$r['status']==='pendente'?'Cancelar':'Reenviar'?></button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table><p><?=count($rows)?> registro(s) exibido(s), limite de 200. Conteúdo bruto não exibido.</p></div></section></main></body></html>
