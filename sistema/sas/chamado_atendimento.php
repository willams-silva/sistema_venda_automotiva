<?php
require dirname(__DIR__).'/guard.php';
require_once dirname(__DIR__).'/email_fila.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$id=(int)($_GET['id']??0);$erro='';
$estados=['aberto'=>'Aberto','em_atendimento'=>'Em atendimento','aguardando_cliente'=>'Aguardando cliente','resolvido'=>'Resolvido','fechado'=>'Fechado'];
$transicoes=['aberto'=>['em_atendimento','aguardando_cliente','resolvido','fechado'],'em_atendimento'=>['aguardando_cliente','resolvido','fechado'],'aguardando_cliente'=>['em_atendimento','resolvido','fechado'],'resolvido'=>['em_atendimento','fechado'],'fechado'=>['aberto']];
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
try{
$pdo->beginTransaction();$q=$pdo->prepare('SELECT * FROM saas_chamados WHERE id=? FOR UPDATE');$q->execute([$id]);$t=$q->fetch();if(!$t)throw new Exception();
$a=$_POST['acao']??'';$msg='';
if($a==='responsavel'&&$t['status']!=='fechado'){
$rid=(int)($_POST['responsavel']??0);$nome='Sem responsável';
if($rid){$q=$pdo->prepare("SELECT nome FROM usuarios WHERE id=? AND perfil='saas' AND ativo=1");$q->execute([$rid]);$nome=$q->fetchColumn();if($nome===false)throw new Exception();}
$pdo->prepare('UPDATE saas_chamados SET responsavel_id=? WHERE id=?')->execute([$rid?:null,$id]);$msg='Responsável alterado: '.$nome;
}elseif($a==='status'){
$s=$_POST['status']??'';if(!in_array($s,$transicoes[$t['status']],true))throw new Exception();
$pdo->prepare("UPDATE saas_chamados SET status=?,fechado_em=CASE WHEN ?='fechado' THEN NOW() ELSE NULL END WHERE id=?")->execute([$s,$s,$id]);$msg='Status: '.$estados[$t['status']].' → '.$estados[$s];
}elseif($a==='responder'&&$t['status']!=='fechado'){
$msg=trim((string)($_POST['mensagem']??''));if($msg===''||strlen($msg)>16000)throw new Exception();
}else throw new Exception();
$pdo->prepare('INSERT INTO saas_chamado_interacoes(chamado_id,usuario_id,mensagem) VALUES(?,?,?)')->execute([$id,$u['id'],$msg]);
$interacao=(int)$pdo->lastInsertId();
if($a==='responder'){
 if(getenv('SAAS_WHATSAPP_TEST_ENABLED')==='1'&&getenv('SAAS_WHATSAPP_SUPORTE_TEST_ENABLED')==='1'){
 $pdo->exec('SAVEPOINT wa_resposta');
 try{$pdo->prepare('INSERT INTO saas_whatsapp_respostas_eventos(interacao_id) VALUES (?)')->execute([$interacao]);}
 catch(Throwable $ex){$pdo->exec('ROLLBACK TO SAVEPOINT wa_resposta');error_log('Falha ao registrar evento WhatsApp de chamado');}
 $pdo->exec('RELEASE SAVEPOINT wa_resposta');
 }
 $q=$pdo->prepare("SELECT e.nome empresa,u.email,u.id FROM empresas e JOIN usuarios u ON u.empresa_id=e.id AND u.ativo=1 AND u.perfil<>'saas' WHERE e.id=? AND e.ativo=1 AND u.id=?");
 $q->execute([$t['empresa_id'],$t['solicitante_id']]);$dest=$q->fetch();
 if($dest&&filter_var($dest['email'],FILTER_VALIDATE_EMAIL)){
  $pdo->exec('SAVEPOINT notificacao_chamado');
  try{enfileirar_email('chamado_resposta',(int)$t['empresa_id'],$dest['email'],['empresa'=>$dest['empresa'],'chamado'=>'#'.$id],'chamado_resposta:'.$interacao.':'.$dest['id']);}
  catch(Throwable $ex){$pdo->exec('ROLLBACK TO SAVEPOINT notificacao_chamado');error_log('Falha ao enfileirar notificação de chamado #'.$id);}
  $pdo->exec('RELEASE SAVEPOINT notificacao_chamado');
 }
}
$pdo->prepare('UPDATE saas_chamados SET atualizado_em=NOW() WHERE id=?')->execute([$id]);
$pdo->commit();header('Location: chamado_atendimento.php?id='.$id);exit;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Não foi possível concluir. Confira o status, responsável e mensagem.';}
}
$q=$pdo->prepare('SELECT c.*,e.nome empresa,k.nome categoria,u.nome solicitante,r.nome responsavel FROM saas_chamados c JOIN empresas e ON e.id=c.empresa_id JOIN saas_chamado_categorias k ON k.id=c.categoria_id JOIN usuarios u ON u.id=c.solicitante_id LEFT JOIN usuarios r ON r.id=c.responsavel_id WHERE c.id=?');$q->execute([$id]);$t=$q->fetch();if(!$t){http_response_code(404);exit('Chamado não encontrado.');}
$tecnicos=$pdo->query("SELECT id,nome FROM usuarios WHERE perfil='saas' AND ativo=1 ORDER BY nome")->fetchAll();
$q=$pdo->prepare('SELECT i.*,u.nome FROM saas_chamado_interacoes i JOIN usuarios u ON u.id=i.usuario_id WHERE chamado_id=? ORDER BY i.id');$q->execute([$id]);$historico=$q->fetchAll();
function atToken(){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Atendimento</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='chamados';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><?php atToken();?><button>Sair</button></form></header><section><a href="chamados.php">Voltar aos chamados</a><p><a href="../suporte_anexos.php?id=<?=$id?>">Anexos do chamado</a></p><h1>#<?=$id?> — <?=e($t['assunto'])?></h1><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card"><p>Empresa: <?=e($t['empresa'])?> | Categoria: <?=e($t['categoria'])?> | Prioridade: <?=e($t['prioridade'])?></p><p>Solicitante: <?=e($t['solicitante'])?> | Responsável: <?=e($t['responsavel']??'Não atribuído')?></p><p>Status: <?=e($estados[$t['status']])?> | Abertura: <?=e($t['criado_em'])?> | Fechamento: <?=e($t['fechado_em']??'—')?></p><p><?=nl2br(e($t['descricao']))?></p></div><div class="card"><h2>Atendimento</h2><?php if($t['status']!=='fechado'):?><form method="post"><?php atToken();?><label>Responsável <select name="responsavel"><option value="0">Sem responsável</option><?php foreach($tecnicos as $r):?><option value="<?=(int)$r['id']?>" <?=$r['id']==$t['responsavel_id']?'selected':''?>><?=e($r['nome'])?></option><?php endforeach;?></select></label><button name="acao" value="responsavel">Atribuir</button></form><?php endif;?><form method="post"><?php atToken();?><label>Novo status <select name="status"><?php foreach($transicoes[$t['status']] as $s):?><option value="<?=e($s)?>"><?=e($estados[$s])?></option><?php endforeach;?></select></label><button name="acao" value="status"><?=$t['status']==='fechado'?'Reabrir chamado':'Alterar status'?></button></form></div><div class="card"><h2>Histórico</h2><?php foreach($historico as $r):?><article><strong><?=e($r['nome'])?></strong> — <?=e($r['criado_em'])?><p><?=nl2br(e($r['mensagem']))?></p></article><hr><?php endforeach;?><?php if(!$historico):?><p>Nenhuma interação.</p><?php endif;?><?php if($t['status']!=='fechado'):?><form method="post"><?php atToken();?><label>Resposta <textarea name="mensagem" required maxlength="16000"></textarea></label><button name="acao" value="responder">Registrar resposta</button></form><?php endif;?></div></section></main></body></html>