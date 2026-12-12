<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');$pdo=db();$pagina='backup_config';
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id){http_response_code(400);exit;}
$q=$pdo->prepare('SELECT id FROM saas_backups WHERE id=?');$q->execute([$id]);if(!$q->fetchColumn()){http_response_code(404);exit;}
$q=$pdo->prepare("SELECT acao,resultado,criado_em FROM saas_backup_auditoria WHERE backup_id=? AND (acao='verificacao_integridade' OR acao LIKE 'integridade_%') ORDER BY criado_em DESC,id DESC LIMIT 100");$q->execute([$id]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verificações</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php require __DIR__.'/menu.php';?><main><section><h1>Verificações do backup #<?=$id?></h1><p><a href="backup_historico.php">Voltar ao histórico</a></p><div class="card scroll"><table><thead><tr><th>Data</th><th>Resultado</th><th>Evento</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['criado_em'])?></td><td><?=e($r['resultado'])?></td><td><?=e($r['acao'])?></td></tr><?php endforeach;?></tbody></table><?php if(!$rows):?><p>Nenhuma verificação registrada.</p><?php endif;?><p>Últimas 100 verificações.</p></div></section></main></body></html>
