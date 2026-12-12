<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');$pdo=db();$pagina='backup_config';$erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 $tipo=$_POST['tipo']??'banco';
 if(!in_array($tipo,['banco','arquivos'],true)){http_response_code(400);exit;}
 if(($_POST['confirmar']??'')!=='1'){$erro='Confirme a solicitação.';}
 else{try{
 $pdo->beginTransaction();
 if(!$pdo->query("SELECT id FROM saas_backup_config WHERE id=1 FOR UPDATE")->fetchColumn())throw new RuntimeException();
 $q=$pdo->prepare("SELECT id FROM saas_backups WHERE tipo=? AND status IN ('pendente','processando') LIMIT 1");$q->execute([$tipo]);if($q->fetchColumn()){
 $pdo->rollBack();$erro='Já existe um backup deste tipo aguardando ou em processamento.';
 }else{
 $pdo->prepare("INSERT INTO saas_backups(tipo,origem,solicitado_por) VALUES (?,'manual',?)")->execute([$tipo,$u['id']]);$id=$pdo->lastInsertId();
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,usuario_id,acao,resultado) VALUES (?,?,'backup_solicitado','sucesso')")->execute([$id,$u['id']]);
 $pdo->commit();header('Location: backups.php?solicitado=1');exit;
 }
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Não foi possível registrar a solicitação.';error_log('Backup: falha na solicitação');}}
}
$rows=$pdo->query("SELECT b.id,b.tipo,b.origem,b.status,b.tamanho,b.criado_em,b.iniciado_em,b.concluido_em,b.erro,u.nome autor FROM saas_backups b LEFT JOIN usuarios u ON u.id=b.solicitado_por ORDER BY b.id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Backups</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Sair</button></form></header><section><h1>Backups do SaaS</h1><p><a href="backup_historico.php">Histórico completo e indicadores</a></p><div class="card"><a href="backup_config.php">Configurações de backup</a><h2>Backup manual do banco</h2><p>A solicitação entra na fila. A geração depende do worker CLI configurado no servidor. O ZIP inclui somente arquivos previamente autorizados no servidor.</p><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php elseif(isset($_GET['solicitado'])):?><p role="status">Solicitação registrada. Aguarde o processamento.</p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Tipo<select name="tipo"><option value="banco">Banco de dados</option><option value="arquivos">Arquivos permitidos (ZIP)</option></select></label><label><input type="checkbox" name="confirmar" value="1" required> Confirmo a solicitação do backup selecionado.</label><button>Gerar backup agora</button></form></div><div class="card scroll"><h2>Últimos 100 backups</h2><a href="backups.php">Atualizar status</a><table><thead><tr><?php foreach(['ID','Tipo','Origem','Status','Tamanho (bytes)','Solicitado em','Iniciado em','Concluído em','Erro','Responsável'] as $h):?><th><?=e($h)?></th><?php endforeach;?></tr></thead><tbody><?php foreach($rows as $r):?><tr><?php foreach($r as $v):?><td><?=e((string)$v)?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div></section></main></body></html>
