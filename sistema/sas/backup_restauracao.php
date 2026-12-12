<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');$pdo=db();$pagina='backup_config';
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id){http_response_code(400);exit;}
$q=$pdo->prepare("SELECT b.id,b.tipo,b.status,b.arquivo,b.tamanho,b.sha256,b.concluido_em,(SELECT a.resultado FROM saas_backup_auditoria a WHERE a.backup_id=b.id AND (a.acao='verificacao_integridade' OR a.acao LIKE 'integridade_%') ORDER BY a.criado_em DESC,a.id DESC LIMIT 1) integridade FROM saas_backups b WHERE b.id=?");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r){http_response_code(404);exit;}
$elegivel=$r['status']==='concluido'&&$r['integridade']==='sucesso'&&str_ends_with((string)$r['arquivo'],'.enc');
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Preparar recuperação</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php require __DIR__.'/menu.php';?><main><section><h1>Preparar recuperação #<?=$id?></h1><p><a href="backup_historico.php">Voltar ao histórico</a></p><div class="card"><p>Tipo: <?=e($r['tipo'])?></p><p>Status: <?=e($r['status'])?></p><p>Última integridade: <?=e($r['integridade']??'Não verificado')?></p><p>Conclusão: <?=e($r['concluido_em']??'—')?></p><p>SHA-256: <?=e($r['sha256']??'—')?></p><h2><?=$elegivel?'Elegível para preparação':'Preparação bloqueada'?></h2><p>Esta tela não executa restauração. O operador autorizado deve verificar novamente o arquivo no terminal e recuperar somente em diretório privado.</p><?php if($elegivel):?><pre>php sistema/backup_verificar.php <?=$id?>
php sistema/backup_recuperar.php <?=$id?> --confirmar</pre><?php endif;?><p>Importação MySQL e extração ZIP em produção não são permitidas por esta interface.</p></div></section></main></body></html>
