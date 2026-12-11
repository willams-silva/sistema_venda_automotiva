<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$erro='';
$estados=['pendente','processando','enviado','falhou','cancelado'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 $id=(int)($_POST['id']??0);$a=$_POST['acao']??'';
 if($a==='cancelar')$q=$pdo->prepare("UPDATE saas_email_envios SET status='cancelado',proxima_tentativa=NULL WHERE id=? AND status='pendente'");
 elseif($a==='reprocessar'&&($_POST['confirmar']??'')==='1')$q=$pdo->prepare("UPDATE saas_email_envios SET status='pendente',tentativas=0,proxima_tentativa=NULL,iniciado_em=NULL,erro=NULL WHERE id=? AND status='falhou'");
 else throw new Exception();
 $q->execute([$id]);if(!$q->rowCount())throw new Exception();
 header('Location: email_envios.php');exit;
 }catch(Throwable $ex){$erro='Operação não realizada. Confira o status da mensagem.';}
}
$status=(string)($_GET['status']??'');$empresa=(int)($_GET['empresa']??0);$inicio=(string)($_GET['inicio']??'');$fim=(string)($_GET['fim']??'');
function dataEmail($s){$d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);return $d&&$d->format('Y-m-d')===$s;}
$where=[];$args=[];
if(in_array($status,$estados,true)){$where[]='x.status=?';$args[]=$status;}
if($empresa>0){$where[]='x.empresa_id=?';$args[]=$empresa;}
if(dataEmail($inicio)){$where[]='x.criado_em>=?';$args[]=$inicio.' 00:00:00';}
if(dataEmail($fim)){$where[]='x.criado_em<DATE_ADD(?,INTERVAL 1 DAY)';$args[]=$fim;}
$base=' FROM saas_email_envios x LEFT JOIN empresas e ON e.id=x.empresa_id'.($where?' WHERE '.implode(' AND ',$where):'');
$q=$pdo->prepare('SELECT COUNT(*)'.$base);$q->execute($args);$total=(int)$q->fetchColumn();$pag=max(1,min(max(1,(int)ceil($total/50)),(int)($_GET['pag']??1)));$offset=($pag-1)*50;
$q=$pdo->prepare('SELECT x.id,x.destinatario,x.assunto,x.status,x.tentativas,x.criado_em,x.enviado_em,x.erro,e.nome empresa'.$base." ORDER BY x.id DESC LIMIT 50 OFFSET $offset");$q->execute($args);$rows=$q->fetchAll();
$cont=array_fill_keys($estados,0);foreach($pdo->query('SELECT status,COUNT(*) total FROM saas_email_envios GROUP BY status')->fetchAll() as $r)$cont[$r['status']]=(int)$r['total'];
$empresas=$pdo->query('SELECT id,nome FROM empresas ORDER BY nome')->fetchAll();
$det=null;if(!empty($_GET['ver'])){$q=$pdo->prepare('SELECT * FROM saas_email_envios WHERE id=?');$q->execute([(int)$_GET['ver']]);$det=$q->fetch();}
function linkEmail($extra){return '?'.http_build_query(array_merge(array_intersect_key($_GET,array_flip(['status','empresa','inicio','fim','pag'])),$extra));}
function tokenEmail($id){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$id?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Central de notificações</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='configuracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><h1>Central de notificações</h1><p><a href="email_modelos.php">Modelos</a> | <a href="email_teste.php">Teste SMTP</a></p><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card"><?php foreach($cont as $s=>$n):?><p><?=e(ucfirst($s))?>: <strong><?=$n?></strong></p><?php endforeach;?></div><div class="card"><form method="get"><label>Status <select name="status"><option value="">Todos</option><?php foreach($estados as $s):?><option value="<?=e($s)?>" <?=$s===$status?'selected':''?>><?=e($s)?></option><?php endforeach;?></select></label><label>Empresa <select name="empresa"><option value="0">Todas</option><?php foreach($empresas as $r):?><option value="<?=(int)$r['id']?>" <?=$empresa==(int)$r['id']?'selected':''?>><?=e($r['nome'])?></option><?php endforeach;?></select></label><label>De <input type="date" name="inicio" value="<?=e($inicio)?>"></label><label>Até <input type="date" name="fim" value="<?=e($fim)?>"></label><button>Filtrar</button> <a href="email_envios.php">Limpar</a></form></div><?php if($det):?><div class="card"><h2>Mensagem #<?=(int)$det['id']?></h2><p>Para: <?=e($det['destinatario'])?></p><p>Assunto: <?=e($det['assunto'])?></p><p><?=nl2br(e($det['corpo']))?></p><a href="<?=e(linkEmail([]))?>">Fechar detalhes</a></div><?php endif;?><div class="card scroll"><table><thead><tr><th>Empresa</th><th>Destinatário</th><th>Assunto</th><th>Status</th><th>Tentativas</th><th>Criação</th><th>Envio</th><th>Erro</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['empresa']??'—')?></td><td><?=e($r['destinatario'])?></td><td><?=e($r['assunto'])?></td><td><?=e($r['status'])?></td><td><?=(int)$r['tentativas']?></td><td><?=e($r['criado_em'])?></td><td><?=e($r['enviado_em']??'—')?></td><td><?=e($r['erro']??'—')?></td><td><a href="<?=e(linkEmail(['ver'=>$r['id']]))?>">Consultar</a><?php if($r['status']==='pendente'||$r['status']==='falhou'):?><form method="post"><?php tokenEmail($r['id']);?><?php if($r['status']==='pendente'):?><button name="acao" value="cancelar">Cancelar</button><?php else:?><label><input type="checkbox" name="confirmar" value="1" required> Revisei o risco de envio duplicado</label><button name="acao" value="reprocessar">Reprocessar</button><?php endif;?></form><?php endif;?></td></tr><?php endforeach;?></tbody></table><p><?=$total?> registros — página <?=$pag?><?php if($pag>1):?> <a href="<?=e(linkEmail(['pag'=>$pag-1]))?>">Anterior</a><?php endif;?><?php if($pag*50<$total):?> <a href="<?=e(linkEmail(['pag'=>$pag+1]))?>">Próxima</a><?php endif;?></p></div></section></main></body></html>
