<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$erro='';
$tipos=['grupos'=>'saas_grupos_acessos','acessos'=>'saas_acessos','cargos'=>'saas_cargos'];
$tipo=$_GET['tipo']??'grupos';if(!isset($tipos[$tipo]))$tipo='grupos';$t=$tipos[$tipo];
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
try{
$pdo->beginTransaction();$id=(int)($_POST['id']??0);$acao=$_POST['acao']??'';
if($acao==='excluir'&&$id>0){$pdo->prepare("DELETE FROM $t WHERE id=?")->execute([$id]);}
elseif($acao==='status'&&$tipo==='cargos'&&$id>0){$pdo->prepare("UPDATE $t SET ativo=NOT ativo WHERE id=?")->execute([$id]);}
elseif($acao==='salvar'){
$n=trim((string)($_POST['nome']??''));if($n===''||strlen($n)>150)throw new Exception();
$campos='nome=?';$args=[$n];
if($tipo==='acessos'){$c=trim((string)($_POST['codigo']??''));if(!preg_match('/^[a-z][a-z0-9_.-]{0,99}$/D',$c))throw new Exception();$campos.=',grupo_id=?,codigo=?';$args[]=(int)$_POST['grupo'];$args[]=$c;}
if($tipo==='cargos'&&!$id){$campos.=',empresa_id=?';$args[]=(int)$_POST['empresa'];}
if($id){$pdo->prepare("UPDATE $t SET $campos WHERE id=?")->execute(array_merge($args,[$id]));}
else{$pdo->prepare("INSERT INTO $t SET $campos")->execute($args);$id=(int)$pdo->lastInsertId();}
if($tipo==='cargos'){
$pdo->prepare('DELETE FROM saas_cargo_acessos WHERE cargo_id=?')->execute([$id]);
$q=$pdo->prepare('INSERT INTO saas_cargo_acessos(cargo_id,acesso_id) VALUES(?,?)');
foreach(array_unique(array_map('intval',(array)($_POST['acessos']??[]))) as $a)$q->execute([$id,$a]);
}
}elseif($acao==='vincular'&&$tipo==='cargos'){
$q=$pdo->prepare("INSERT INTO saas_usuario_cargos(usuario_id,cargo_id) SELECT u.id,c.id FROM usuarios u JOIN saas_cargos c ON c.empresa_id=u.empresa_id WHERE u.id=? AND c.id=? AND c.ativo=1 AND u.ativo=1 AND u.perfil<>'saas'");$q->execute([(int)$_POST['usuario'],$id]);if(!$q->rowCount())throw new Exception();
}elseif($acao==='desvincular'&&$tipo==='cargos'){$pdo->prepare('DELETE FROM saas_usuario_cargos WHERE usuario_id=? AND cargo_id=?')->execute([(int)$_POST['usuario'],$id]);}
else throw new Exception();
$pdo->commit();header('Location: permissoes.php?tipo='.$tipo);exit;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Não foi possível concluir. Confira os dados, vínculos e duplicidades.';}
}
$rows=$pdo->query("SELECT * FROM $t ORDER BY nome,id")->fetchAll();$grupos=$pdo->query('SELECT * FROM saas_grupos_acessos ORDER BY nome')->fetchAll();$empresas=$pdo->query('SELECT id,nome FROM empresas ORDER BY nome')->fetchAll();$acessos=$pdo->query('SELECT * FROM saas_acessos ORDER BY nome')->fetchAll();$edit=null;$sel=[];
foreach($rows as $r)if((int)$r['id']===(int)($_GET['editar']??0))$edit=$r;
if($edit&&$tipo==='cargos'){$q=$pdo->prepare('SELECT acesso_id FROM saas_cargo_acessos WHERE cargo_id=?');$q->execute([$edit['id']]);$sel=$q->fetchAll(PDO::FETCH_COLUMN);}
function token($id){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$id?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Permissões</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina=$tipo;require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><?php token(0);?><button>Sair</button></form></header><section><h1><?=e(ucfirst($tipo))?></h1><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card"><h2><?=$edit?'Editar':'Cadastrar'?></h2><form method="post"><?php token($edit['id']??0);?><label>Nome <input name="nome" required maxlength="150" value="<?=e($edit['nome']??'')?>"></label><?php if($tipo==='acessos'):?><label>Código <input name="codigo" required value="<?=e($edit['codigo']??'')?>"></label><label>Grupo <select name="grupo" required><?php foreach($grupos as $g):?><option value="<?=(int)$g['id']?>" <?=($edit['grupo_id']??0)==$g['id']?'selected':''?>><?=e($g['nome'])?></option><?php endforeach;?></select></label><?php elseif($tipo==='cargos'):?><?php if(!$edit):?><label>Empresa <select name="empresa" required><?php foreach($empresas as $g):?><option value="<?=(int)$g['id']?>"><?=e($g['nome'])?></option><?php endforeach;?></select></label><?php endif;?><fieldset><legend>Acessos</legend><?php foreach($acessos as $a):?><label><input type="checkbox" name="acessos[]" value="<?=(int)$a['id']?>" <?=in_array($a['id'],$sel)?'checked':''?>><?=e($a['nome'])?></label><?php endforeach;?></fieldset><?php endif;?><button name="acao" value="salvar">Salvar</button> <a href="?tipo=<?=e($tipo)?>">Cancelar</a></form></div><div class="card scroll"><table><thead><tr><th>Nome</th><th>Detalhes</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['nome'])?></td><td><?php if($tipo==='acessos'):?><?=e($r['codigo'])?><?php elseif($tipo==='cargos'):?><?php foreach($empresas as $g)if($g['id']==$r['empresa_id'])echo e($g['nome']);?> — <?=$r['ativo']?'Ativo':'Inativo'?><?php endif;?></td><td><a href="?tipo=<?=e($tipo)?>&amp;editar=<?=(int)$r['id']?>">Editar</a><form method="post" style="display:inline"><?php token($r['id']);?><?php if($tipo==='cargos'):?><button name="acao" value="status">Alterar status</button><?php endif;?><button name="acao" value="excluir" onclick="return confirm('Excluir registro?')">Excluir</button></form><?php if($tipo==='cargos'):$q=$pdo->prepare("SELECT u.id,u.nome,EXISTS(SELECT 1 FROM saas_usuario_cargos v WHERE v.usuario_id=u.id AND v.cargo_id=?) vinculado FROM usuarios u WHERE u.empresa_id=? ORDER BY u.nome");$q->execute([$r['id'],$r['empresa_id']]);foreach($q->fetchAll() as $v):?><form method="post"><?php token($r['id']);?><input type="hidden" name="usuario" value="<?=(int)$v['id']?>"><?=e($v['nome'])?> <button name="acao" value="<?=$v['vinculado']?'desvincular':'vincular'?>"><?=$v['vinculado']?'Desvincular':'Vincular'?></button></form><?php endforeach;endif;?></td></tr><?php endforeach;?></tbody></table></div></section></main></body></html>