<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$pagina='integracoes';header('Cache-Control: no-store');
$id=(int)($_GET['id']??0);
$q=$pdo->prepare("SELECT i.id,i.empresa_id,e.nome empresa FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='whatsapp' AND i.ambiente='teste' AND e.ativo=1");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r){http_response_code(404);exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 $acao=$_POST['acao']??'';$contato=(int)($_POST['contato']??0);
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT i.id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='whatsapp' AND i.ambiente='teste' AND e.ativo=1 FOR UPDATE");$q->execute([$id]);if(!$q->fetchColumn())throw new RuntimeException();
 if($acao==='cadastrar'){
 $telefone=trim((string)($_POST['telefone']??''));
 if(!preg_match('/^\+[1-9][0-9]{7,14}$/D',$telefone))throw new RuntimeException();
 $pdo->prepare("INSERT INTO saas_whatsapp_contatos(integracao_id,telefone) VALUES (?,?)")->execute([$id,$telefone]);
 }elseif(in_array($acao,['autorizar','revogar','financeiro_autorizar','financeiro_revogar'],true)){
 $q=$pdo->prepare("SELECT * FROM saas_whatsapp_contatos WHERE id=? AND integracao_id=? FOR UPDATE");$q->execute([$contato,$id]);$c=$q->fetch(PDO::FETCH_ASSOC);if(!$c)throw new RuntimeException();
 if($acao==='financeiro_autorizar'){
 $origem=trim((string)($_POST['origem']??''));
 if(!$c['consentimento']||$c['revogado_em']!==null||($_POST['confirmar']??'')!=='1'||$origem===''||strlen($origem)>255)throw new RuntimeException();
 $q=$pdo->prepare("SELECT id FROM usuarios WHERE id=? AND empresa_id=? AND ativo=1 AND perfil IN ('administrador','financeiro')");$q->execute([$c['usuario_id'],$r['empresa_id']]);if(!$q->fetchColumn())throw new RuntimeException();
 $pdo->prepare("UPDATE saas_whatsapp_contatos SET financeiro_autorizado=1,financeiro_autorizado_em=NOW(),financeiro_origem=? WHERE id=? AND integracao_id=?")->execute([$origem,$contato,$id]);
 }elseif($acao==='financeiro_revogar'){
 $pdo->prepare("UPDATE saas_whatsapp_contatos SET financeiro_autorizado=0 WHERE id=? AND integracao_id=?")->execute([$contato,$id]);
 $pdo->prepare("UPDATE saas_whatsapp_envios v JOIN saas_whatsapp_modelos m ON m.id=v.modelo_id AND m.integracao_id=v.integracao_id SET v.status='cancelado',v.erro='Autorização financeira revogada' WHERE v.contato_id=? AND v.integracao_id=? AND v.status='pendente' AND m.codigo IN ('mensalidade_gerada','lembrete_vencimento','mensalidade_vencida','pagamento_confirmado')")->execute([$contato,$id]);
 }elseif($acao==='autorizar'){
 $origem=trim((string)($_POST['origem']??''));
 if(($_POST['confirmar']??'')!=='1'||$origem===''||strlen($origem)>255||(int)$c['consentimento']===1)throw new RuntimeException();
 $uid=(int)($_POST['usuario_id']??0);if($uid){$q=$pdo->prepare("SELECT id FROM usuarios WHERE id=? AND empresa_id=? AND ativo=1 AND perfil<>'saas'");$q->execute([$uid,$r['empresa_id']]);if(!$q->fetchColumn())throw new RuntimeException();}
 $pdo->prepare("UPDATE saas_whatsapp_contatos SET consentimento=1,consentimento_em=NOW(),origem_consentimento=?,revogado_em=NULL,usuario_id=? WHERE id=? AND integracao_id=?")->execute([$origem,$uid?:null,$contato,$id]);
 }else{
 $pdo->prepare("UPDATE saas_whatsapp_contatos SET consentimento=0,financeiro_autorizado=0,revogado_em=NOW() WHERE id=? AND integracao_id=? AND consentimento=1")->execute([$contato,$id]);
 $pdo->prepare("UPDATE saas_whatsapp_envios SET status='cancelado',erro='Consentimento revogado' WHERE contato_id=? AND integracao_id=? AND status='pendente'")->execute([$contato,$id]);
 }
 }else throw new RuntimeException();
 $pdo->commit();$_SESSION['wa_contato_msg']='Operação registrada.';
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$_SESSION['wa_contato_msg']='Não foi possível concluir. Confira o número, duplicidade e autorização.';}
 header('Location: whatsapp_contatos.php?id='.$id);exit;
}
$msg=$_SESSION['wa_contato_msg']??'';unset($_SESSION['wa_contato_msg']);
$q=$pdo->prepare("SELECT id,nome FROM usuarios WHERE empresa_id=? AND ativo=1 AND perfil<>'saas' ORDER BY nome");$q->execute([$r['empresa_id']]);$usuarios=$q->fetchAll(PDO::FETCH_ASSOC);
$filtro=$_GET['status']??'';$busca=trim((string)($_GET['busca']??''));$sql="SELECT * FROM saas_whatsapp_contatos WHERE integracao_id=?";$args=[$id];if(in_array($filtro,['0','1'],true)){$sql.=' AND consentimento=?';$args[]=(int)$filtro;}if($busca!==''){$sql.=" AND LOCATE(?,telefone)>0";$args[]=substr($busca,0,16);}
$q=$pdo->prepare($sql.' ORDER BY telefone LIMIT 200');$q->execute($args);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contatos WhatsApp</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="integracoes.php">Voltar</a><h1>Contatos WhatsApp — <?=e($r['empresa'])?></h1><p>Ambiente de teste. Cadastre apenas números autorizados para testes. Cadastro não equivale a consentimento.</p><p><?=e($msg)?></p><div class="card"><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="acao" value="cadastrar"><label>Telefone internacional<input name="telefone" placeholder="+5581999999999" maxlength="16" required></label><button>Cadastrar sem autorização</button></form></div><div class="card"><form method="get"><input type="hidden" name="id" value="<?=$id?>"><input name="busca" value="<?=e($busca)?>" placeholder="Buscar telefone"><select name="status"><option value="">Todos</option><option value="1" <?=$filtro==='1'?'selected':''?>>Autorizados</option><option value="0" <?=$filtro==='0'?'selected':''?>>Não autorizados</option></select><button>Filtrar</button></form></div><div class="card scroll"><table><thead><tr><th>Telefone</th><th>Consentimento</th><th>Origem</th><th>Autorizado em</th><th>Revogado em</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $c):?><tr><td><?=e($c['telefone'])?></td><td><?=$c['consentimento']?'Autorizado':'Não autorizado'?></td><td><?=e($c['origem_consentimento']??'')?></td><td><?=e($c['consentimento_em']??'')?></td><td><?=e($c['revogado_em']??'')?></td><td><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="contato" value="<?=(int)$c['id']?>"><?php if($c['consentimento']):?><button name="acao" value="revogar">Revogar autorização</button><?php else:?><label>Usuário titular (necessário para chamados)<select name="usuario_id"><option value="0">Sem vínculo</option><?php foreach($usuarios as $usr):?><option value="<?=(int)$usr['id']?>"><?=e($usr['nome'])?></option><?php endforeach;?></select></label><label>Origem e referência da autorização<input name="origem" maxlength="255" required></label><label><input type="checkbox" name="confirmar" value="1" required> Confirmo que o titular autorizou as mensagens desta empresa pelo WhatsApp.</label><button name="acao" value="autorizar">Registrar autorização</button><?php endif;?></form><?php if($c['consentimento']):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="contato" value="<?=(int)$c['id']?>"><?php if(!empty($c['financeiro_autorizado'])):?><button name="acao" value="financeiro_revogar">Revogar autorização financeira</button><?php else:?><label>Origem da autorização financeira<input name="origem" maxlength="255" required></label><label><input type="checkbox" name="confirmar" value="1" required> Titular autorizou notificações financeiras.</label><button name="acao" value="financeiro_autorizar">Autorizar financeiro</button><?php endif;?></form><?php endif;?></td></tr><?php endforeach;?></tbody></table><p>Até 200 contatos. Para corrigir um número, revogue o antigo e cadastre o correto; não transfira consentimento.</p></div></section></main></body></html>
