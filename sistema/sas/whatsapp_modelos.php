<?php
require dirname(__DIR__).'/guard.php';require_once dirname(__DIR__).'/whatsapp_modelos.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$pagina='integracoes';header('Cache-Control: no-store');$id=(int)($_GET['id']??0);$eventos=whatsapp_modelos_eventos();
$q=$pdo->prepare("SELECT i.id,e.nome empresa FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='whatsapp' AND i.ambiente='teste' AND e.ativo=1");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r){http_response_code(404);exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 $pdo->beginTransaction();$q=$pdo->prepare("SELECT i.id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='whatsapp' AND i.ambiente='teste' AND e.ativo=1 FOR UPDATE");$q->execute([$id]);if(!$q->fetchColumn())throw new RuntimeException();
 $acao=$_POST['acao']??'';$codigo=(string)($_POST['codigo']??'');if(!isset($eventos[$codigo]))throw new RuntimeException();
 if($acao==='salvar'){
 $nome=trim((string)($_POST['nome_meta']??''));$idioma=trim((string)($_POST['idioma']??''));
 if(!preg_match('/^[a-z0-9_]{1,150}$/D',$nome)||!preg_match('/^[a-z]{2,3}(?:_[A-Z]{2})?$/D',$idioma))throw new RuntimeException();
 $q=$pdo->prepare("SELECT id FROM saas_whatsapp_modelos WHERE integracao_id=? AND codigo=? FOR UPDATE");$q->execute([$id,$codigo]);$mid=$q->fetchColumn();
 if($mid){$pdo->prepare("UPDATE saas_whatsapp_envios SET status='cancelado',erro='Modelo alterado' WHERE integracao_id=? AND modelo_id=? AND status='pendente'")->execute([$id,$mid]);$pdo->prepare("UPDATE saas_whatsapp_modelos SET nome_meta=?,idioma=?,ativo=0 WHERE id=? AND integracao_id=?")->execute([$nome,$idioma,$mid,$id]);}
 else{$pdo->prepare("INSERT INTO saas_whatsapp_modelos(integracao_id,codigo,nome_meta,idioma) VALUES (?,?,?,?)")->execute([$id,$codigo,$nome,$idioma]);}
 }elseif($acao==='desativar'){
 $pdo->prepare("UPDATE saas_whatsapp_modelos SET ativo=0 WHERE integracao_id=? AND codigo=?")->execute([$id,$codigo]);
 $pdo->prepare("UPDATE saas_whatsapp_envios v JOIN saas_whatsapp_modelos m ON m.id=v.modelo_id AND m.integracao_id=v.integracao_id SET v.status='cancelado',v.erro='Modelo desativado' WHERE v.integracao_id=? AND m.codigo=? AND v.status='pendente'")->execute([$id,$codigo]);
 }else throw new RuntimeException();
 $pdo->commit();$_SESSION['wa_modelo_msg']='Configuração salva. Modelo desativado até validação pela Meta.';
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$_SESSION['wa_modelo_msg']='Não foi possível salvar. Confira os campos.';}
 header('Location: whatsapp_modelos.php?id='.$id);exit;
}
$msg=$_SESSION['wa_modelo_msg']??'';unset($_SESSION['wa_modelo_msg']);$q=$pdo->prepare("SELECT * FROM saas_whatsapp_modelos WHERE integracao_id=?");$q->execute([$id]);$modelos=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $m)$modelos[$m['codigo']]=$m;
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Modelos WhatsApp</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="integracao_credenciais.php?id=<?=$id?>">Voltar</a><h1>Modelos WhatsApp — <?=e($r['empresa'])?></h1><p>Mapeie templates existentes na Meta. Utilize somente parâmetros posicionais no corpo, na ordem indicada. A aprovação remota ainda precisa ser verificada antes da ativação.</p><p><?=e($msg)?></p><?php foreach($eventos as $codigo=>$campos):$m=$modelos[$codigo]??[];?><div class="card"><h2><?=e($codigo)?></h2><p>Parâmetros: <?php foreach($campos as $n=>$campo):?> <?=e('{{'.($n+1).'}} = '.$campo)?>; <?php endforeach;?></p><p>Status: <?=!empty($m['ativo'])?'Ativo':'Desativado'?></p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="codigo" value="<?=e($codigo)?>"><label>Nome do template na Meta<input name="nome_meta" maxlength="150" required value="<?=e($m['nome_meta']??'')?>"></label><label>Idioma<input name="idioma" maxlength="20" required value="<?=e($m['idioma']??'pt_BR')?>"></label><button name="acao" value="salvar">Salvar desativado</button><button name="acao" value="desativar" formnovalidate>Desativar</button></form></div><?php endforeach;?></section></main></body></html>
