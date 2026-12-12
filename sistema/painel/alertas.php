<?php
require dirname(__DIR__).'/guard.php';
$u=exigir_empresa();$pdo=db();$erro='';
$vis="a.ativo=1 AND (a.inicio IS NULL OR a.inicio<=NOW()) AND (a.fim IS NULL OR a.fim>=NOW()) AND (a.publico='todas_empresas' OR (a.publico='empresa' AND a.empresa_id=?))";
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))||($_POST['acao']??'')!=='ler'){http_response_code(403);exit;}
$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id){http_response_code(400);exit;}
$q=$pdo->prepare("INSERT INTO saas_alerta_leituras(alerta_id,usuario_id) SELECT a.id,? FROM saas_alertas a WHERE a.id=? AND ".$vis." ON DUPLICATE KEY UPDATE lido_em=lido_em");
$q->execute([$u['id'],$id,$u['empresa_id']]);header('Location: alertas.php');exit;
}
$q=$pdo->prepare("SELECT a.id,a.titulo,a.mensagem,a.tipo,l.lido_em FROM saas_alertas a LEFT JOIN saas_alerta_leituras l ON l.alerta_id=a.id AND l.usuario_id=? WHERE ".$vis." ORDER BY a.id DESC");
$q->execute([$u['id'],$u['empresa_id']]);$avisos=$q->fetchAll();
function tokenAl($id=0){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$id?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Alertas</title><link rel="stylesheet" href="../sas/tema.css?v=2"></head><body><main><header><strong><?=e($u['nome'])?></strong><a href="index.php">Início</a></header><section><h1>Alertas e comunicados</h1><h2>Meus avisos</h2><?php foreach($avisos as $r):?><article class="card"><h3><?=e($r['titulo'])?></h3><p><?=e($r['tipo'])?> — <?=$r['lido_em']?'Lido':'Não lido'?></p><p><?=nl2br(e($r['mensagem']))?></p><?php if(!$r['lido_em']):?><form method="post"><?php tokenAl($r['id']);?><button name="acao" value="ler">Marcar como lido</button></form><?php endif;?></article><?php endforeach;?><?php if(!$avisos):?><p>Nenhum aviso disponível.</p><?php endif;?></section></main></body></html>