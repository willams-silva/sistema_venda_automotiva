<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');$pdo=db();$pagina='backup_config';$erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 $freq=$_POST['frequencia']??'';$hora=$_POST['horario']??'';$dias=filter_var($_POST['retencao_dias']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>7,'max_range'=>365]]);
 $arquivos=($_POST['incluir_arquivos']??'')==='1'?1:0;
 if(!in_array($freq,['diaria','semanal'],true)||!is_string($hora)||!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$hora)||$dias===false){$erro='Confira os campos informados.';}
 else{
 try{$pdo->beginTransaction();
 $pdo->prepare("UPDATE saas_backup_config SET automatico=0,frequencia=?,horario=?,retencao_dias=?,incluir_arquivos=?,atualizado_por=? WHERE id=1")->execute([$freq,$hora.':00',$dias,$arquivos,$u['id']]);
 $pdo->prepare("INSERT INTO saas_backup_auditoria(usuario_id,acao,resultado) VALUES (?,'configuracao_atualizada','sucesso')")->execute([$u['id']]);
 $pdo->commit();header('Location: backup_config.php?salvo=1');exit;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Não foi possível salvar as configurações.';error_log('Backup: falha ao salvar configuração');}
 }
}
$r=$pdo->query("SELECT c.*,u.nome autor FROM saas_backup_config c LEFT JOIN usuarios u ON u.id=c.atualizado_por WHERE c.id=1")->fetch(PDO::FETCH_ASSOC);
if(!$r){http_response_code(503);exit('Configuração de backup indisponível.');}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Backup e Restauração</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Sair</button></form></header><section><h1>Backup e Restauração</h1><p><a href="backups.php">Gerar backup e consultar histórico</a> | <a href="backup_auditoria.php">Logs e auditoria</a></p><div class="card"><h2>Configurações gerais</h2><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php elseif(isset($_GET['salvo'])):?><p role="status">Configurações salvas.</p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Backup automático <input type="checkbox" disabled> Bloqueado até homologação do mecanismo de execução.</label><label>Frequência<select name="frequencia"><option value="diaria" <?=$r['frequencia']==='diaria'?'selected':''?>>Diária</option><option value="semanal" <?=$r['frequencia']==='semanal'?'selected':''?>>Semanal</option></select></label><label>Horário<input type="time" name="horario" required value="<?=e(substr($r['horario'],0,5))?>"></label><label>Retenção em dias<input type="number" name="retencao_dias" min="7" max="365" required value="<?=(int)$r['retencao_dias']?>"></label><label><input type="checkbox" name="incluir_arquivos" value="1" <?=$r['incluir_arquivos']?'checked':''?>> Incluir arquivos do sistema (preferência para futura execução)</label><button>Salvar configurações</button></form><p>Última alteração: <?=e((string)$r['atualizado_em'])?> — <?=e($r['autor']??'Sistema')?></p></div><div class="card"><h2>Segurança</h2><p>Armazenamento privado, execução CLI, verificação SHA-256 e restauração controlada serão implementados nas próximas etapas. Nenhum arquivo de backup é gerado nesta tela.</p></div></section></main></body></html>
