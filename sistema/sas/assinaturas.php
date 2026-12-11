<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$erro='';$mensal=($_GET['tipo']??'')==='mensalidades';
function dataValida($s){return is_string($s)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s)&&checkdate((int)substr($s,5,2),(int)substr($s,8,2),(int)substr($s,0,4));}
try{
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
$a=$_POST['acao']??'';$id=(int)($_POST['id']??0);
$pdo->beginTransaction();
if(!$mensal&&$a==='salvar'){
$empresa=(int)($_POST['empresa']??0);$plano=(int)($_POST['plano']??0);$inicio=$_POST['inicio']??'';$venc=$_POST['vencimento']??'';
if(!dataValida($inicio)||!dataValida($venc)||$venc<$inicio)throw new Exception();
$q=$pdo->prepare('SELECT valor FROM saas_planos WHERE id=? AND ativo=1');$q->execute([$plano]);$valor=$q->fetchColumn();if($valor===false)throw new Exception();
if($id){$q=$pdo->prepare('UPDATE saas_assinaturas SET plano_id=?,inicio=?,vencimento=?,valor=? WHERE id=?');$q->execute([$plano,$inicio,$venc,$valor,$id]);}
else{$q=$pdo->prepare('INSERT INTO saas_assinaturas(empresa_id,plano_id,inicio,vencimento,valor) VALUES(?,?,?,?,?)');$q->execute([$empresa,$plano,$inicio,$venc,$valor]);}
}elseif(!$mensal&&$a==='status'){
$s=$_POST['status']??'';if(!in_array($s,['ativa','suspensa','cancelada'],true))throw new Exception();
$pdo->prepare('UPDATE saas_assinaturas SET status=? WHERE id=?')->execute([$s,$id]);
}elseif(!$mensal&&$a==='gerar'){
$pdo->prepare("INSERT INTO saas_mensalidades(assinatura_id,vencimento,valor) SELECT id,vencimento,valor FROM saas_assinaturas WHERE id=? AND status='ativa'")->execute([$id]);
}elseif($mensal&&$a==='pagar'){
$d=$_POST['pagamento']??'';if(!dataValida($d)||$d>date('Y-m-d'))throw new Exception();
$pdo->prepare("UPDATE saas_mensalidades SET status='paga',pagamento=? WHERE id=? AND status='pendente'")->execute([$d,$id]);
}elseif($mensal&&$a==='cancelar'){
$pdo->prepare("UPDATE saas_mensalidades SET status='cancelada' WHERE id=? AND status='pendente'")->execute([$id]);
}else throw new Exception();
$pdo->commit();header('Location: assinaturas.php'.($mensal?'?tipo=mensalidades':''));exit;
}
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Operação não concluída. Confira os dados e possíveis cobranças ou assinaturas duplicadas.';}
$rows=[];$empresas=[];$planos=[];$edit=null;
try{
if($mensal){$rows=$pdo->query('SELECT m.*,e.nome empresa FROM saas_mensalidades m JOIN saas_assinaturas a ON a.id=m.assinatura_id JOIN empresas e ON e.id=a.empresa_id ORDER BY m.vencimento DESC,m.id DESC')->fetchAll();}
else{$rows=$pdo->query('SELECT a.*,e.nome empresa,p.nome plano FROM saas_assinaturas a JOIN empresas e ON e.id=a.empresa_id JOIN saas_planos p ON p.id=a.plano_id ORDER BY e.nome')->fetchAll();$empresas=$pdo->query('SELECT id,nome FROM empresas WHERE ativo=1 ORDER BY nome')->fetchAll();$planos=$pdo->query('SELECT id,nome FROM saas_planos WHERE ativo=1 ORDER BY nome')->fetchAll();foreach($rows as $r){if((int)$r['id']===(int)($_GET['editar']??0))$edit=$r;}}
}catch(Throwable $ex){$erro='Confira se a migração de assinaturas foi executada.';}
function campos($id){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$id?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=$mensal?'Mensalidades':'Assinaturas'?></title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina=$mensal?'mensalidades':'assinaturas';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><?php campos(0);?><button>Sair</button></form></header><section><h1><?=$mensal?'Mensalidades':'Assinaturas'?></h1><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><?php if(!$mensal):?><div class="card"><h2><?=$edit?'Editar assinatura':'Nova assinatura'?></h2><form method="post"><?php campos($edit['id']??0);?><?php if($edit):?><p><?=e($edit['empresa'])?></p><?php else:?><label>Empresa <select name="empresa" required><?php foreach($empresas as $r):?><option value="<?=(int)$r['id']?>"><?=e($r['nome'])?></option><?php endforeach;?></select></label><?php endif;?><label>Plano <select name="plano" required><?php foreach($planos as $r):?><option value="<?=(int)$r['id']?>" <?=($edit['plano_id']??0)==$r['id']?'selected':''?>><?=e($r['nome'])?></option><?php endforeach;?></select></label><label>Início <input type="date" name="inicio" required value="<?=e($edit['inicio']??date('Y-m-d'))?>"></label><label>Vencimento <input type="date" name="vencimento" required value="<?=e($edit['vencimento']??'')?>"></label><button name="acao" value="salvar">Salvar</button> <a href="assinaturas.php">Cancelar</a></form></div><?php endif;?><div class="card scroll"><table><thead><tr><th>Empresa</th><?php if(!$mensal):?><th>Plano</th><?php endif;?><th>Vencimento</th><th>Valor</th><th>Status</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['empresa'])?></td><?php if(!$mensal):?><td><?=e($r['plano'])?></td><?php endif;?><td><?=e($r['vencimento'])?></td><td>R$ <?=number_format((float)$r['valor'],2,',','.')?></td><td><?=e($r['status'])?><?=in_array($r['status'],['ativa','pendente'])&&$r['vencimento']<date('Y-m-d')?' — Vencida':''?><?php if($mensal&&$r['pagamento']):?> (<?=e($r['pagamento'])?>)<?php endif;?></td><td><?php if(!$mensal):?><a href="?editar=<?=(int)$r['id']?>">Editar / Renovar</a><form method="post"><?php campos($r['id']);?><select name="status"><?php foreach(['ativa','suspensa','cancelada'] as $s):?><option <?=$s===$r['status']?'selected':''?>><?=e($s)?></option><?php endforeach;?></select><button name="acao" value="status">Alterar status</button><?php if($r['status']==='ativa'):?><button name="acao" value="gerar">Gerar cobrança</button><?php endif;?></form><?php elseif($r['status']==='pendente'):?><form method="post"><?php campos($r['id']);?><input type="date" name="pagamento" value="<?=date('Y-m-d')?>"><button name="acao" value="pagar">Registrar pagamento</button><button name="acao" value="cancelar" onclick="return confirm('Cancelar cobrança?')">Cancelar cobrança</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section></main></body></html>