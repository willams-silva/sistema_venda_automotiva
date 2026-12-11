<?php
require dirname(__DIR__).'/guard.php';
$u=usuario(); if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db(); $erro='';
$tipo=($_GET['tipo']??'')==='recursos'?'recursos':'planos';
$tabela=$tipo==='recursos'?'saas_recursos':'saas_planos';
$plano=$tipo==='planos';
try {
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 $id=(int)($_POST['id']??0); $acao=$_POST['acao']??'';
 $pdo->beginTransaction();
 if($acao==='salvar'){
  $nome=trim((string)($_POST['nome']??''));
  if($nome==='' || strlen($nome)>150)throw new InvalidArgumentException();
  $args=[$nome]; $campos='nome=?';
  if($plano){
   $valor=str_replace(',','.',(string)($_POST['valor']??''));
   $periodo=$_POST['periodicidade']??'';
   if(!preg_match('/^\d{1,8}(\.\d{1,2})?$/D',$valor)||!in_array($periodo,['mensal','trimestral','semestral','anual'],true))throw new InvalidArgumentException();
   $campos.=',valor=?,periodicidade=?'; $args[]=$valor; $args[]=$periodo;
  }
  if($id>0){$q=$pdo->prepare("UPDATE $tabela SET $campos WHERE id=?");$q->execute(array_merge($args,[$id]));}
  else{$q=$pdo->prepare("INSERT INTO $tabela SET $campos");$q->execute($args);$id=(int)$pdo->lastInsertId();}
  if($plano){
   $pdo->prepare('DELETE FROM saas_plano_recursos WHERE plano_id=?')->execute([$id]);
   $q=$pdo->prepare('INSERT INTO saas_plano_recursos(plano_id,recurso_id) VALUES(?,?)');
   foreach(array_unique(array_map('intval',(array)($_POST['recursos']??[]))) as $rid){$q->execute([$id,$rid]);}
  }
 }elseif($acao==='status' && $id>0){$pdo->prepare("UPDATE $tabela SET ativo=NOT ativo WHERE id=?")->execute([$id]);}
 elseif($acao==='excluir' && $id>0){$pdo->prepare("DELETE FROM $tabela WHERE id=?")->execute([$id]);}
 else{throw new InvalidArgumentException();}
 $pdo->commit();header('Location: planos.php?tipo='.$tipo);exit;
}
$rows=$pdo->query("SELECT * FROM $tabela ORDER BY nome,id")->fetchAll();
$recursos=$plano?$pdo->query('SELECT * FROM saas_recursos ORDER BY nome')->fetchAll():[];
$edit=null;$selecionados=[];
foreach($rows as $r){if((int)$r['id']===(int)($_GET['editar']??0)){$edit=$r;break;}}
if($plano && $edit){$q=$pdo->prepare('SELECT recurso_id FROM saas_plano_recursos WHERE plano_id=?');$q->execute([$edit['id']]);$selecionados=$q->fetchAll(PDO::FETCH_COLUMN);}
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Não foi possível concluir. Confira os dados, vínculos e a migração do banco.';$rows=$rows??[];$recursos=$recursos??[];$edit=$edit??null;$selecionados=$selecionados??[];}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e(ucfirst($tipo))?></title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina=$tipo;require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Sair</button></form></header><section><div class="heading"><h1><?=e(ucfirst($tipo))?></h1><a class="btn primary" href="?tipo=<?=e($tipo)?>#cadastro">+ Cadastrar</a></div><div class="card" id="cadastro"><h2><?=$edit?'Editar':'Novo cadastro'?></h2><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>"><label>Nome <input name="nome" required maxlength="150" value="<?=e($edit['nome']??'')?>"></label><?php if($plano):?><label>Valor (R$) <input name="valor" required type="number" min="0" max="99999999.99" step="0.01" value="<?=e($edit['valor']??'0.00')?>"></label><label>Periodicidade <select name="periodicidade"><?php foreach(['mensal','trimestral','semestral','anual'] as $p):?><option value="<?=e($p)?>" <?=($edit['periodicidade']??'mensal')===$p?'selected':''?>><?=e(ucfirst($p))?></option><?php endforeach;?></select></label><fieldset><legend>Recursos vinculados</legend><?php foreach($recursos as $r):?><label><input type="checkbox" name="recursos[]" value="<?=(int)$r['id']?>" <?=in_array($r['id'],$selecionados)?'checked':''?>><?=e($r['nome'])?><?=$r['ativo']?'':' (inativo)'?></label><?php endforeach;?></fieldset><?php endif;?><button>Salvar</button> <a href="?tipo=<?=e($tipo)?>">Cancelar</a></form></div><div class="card scroll"><table><thead><tr><th>Nome</th><?php if($plano):?><th>Valor</th><th>Periodicidade</th><?php endif;?><th>Status</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['nome'])?></td><?php if($plano):?><td>R$ <?=number_format((float)$r['valor'],2,',','.')?></td><td><?=e($r['periodicidade'])?></td><?php endif;?><td><?=$r['ativo']?'Ativo':'Inativo'?></td><td><a href="?tipo=<?=e($tipo)?>&amp;editar=<?=(int)$r['id']?>">Editar</a> <?php foreach(['status'=>$r['ativo']?'Desativar':'Ativar','excluir'=>'Excluir'] as $acao=>$label):?><form method="post" style="display:inline" <?=$acao==='excluir'?'onsubmit="return confirm(\'Confirma a exclusão?\')"':''?>><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button name="acao" value="<?=e($acao)?>"><?=e($label)?></button></form><?php endforeach;?></td></tr><?php endforeach;?></tbody></table></div></section></main></body></html>