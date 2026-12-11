<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$erro='';
$defs=['fornecedores'=>['saas_fornecedores','Fornecedores',['nome','documento','telefone','email']],'formas'=>['saas_formas_pgto','Formas de pagamento',['nome']],'frequencias'=>['saas_frequencias','Frequências',['nome','dias']]];
$tipo=$_GET['tipo']??'fornecedores';if(!isset($defs[$tipo]))$tipo='fornecedores';
[$t,$titulo,$fields]=$defs[$tipo];$status=$tipo!=='frequencias';
$labels=['nome'=>'Nome','documento'=>'CPF/CNPJ','telefone'=>'Telefone','email'=>'E-mail','dias'=>'Intervalo em dias'];
$limits=['nome'=>$tipo==='fornecedores'?150:100,'documento'=>30,'telefone'=>30,'email'=>190];
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
try{
$id=(int)($_POST['id']??0);$acao=$_POST['acao']??'';
if($acao==='salvar'){
$args=[];$sets=[];
foreach($fields as $f){$v=trim((string)($_POST[$f]??''));
if($f==='dias'){if(!ctype_digit($v)||(float)$v>36500||(int)$v<1)throw new Exception();$v=(int)$v;}
else{if(strlen($v)>$limits[$f]||($f==='nome'&&$v==='')||($f==='email'&&$v!==''&&!filter_var($v,FILTER_VALIDATE_EMAIL)))throw new Exception();if($v==='')$v=null;}
$args[]=$v;$sets[]=$f.'=?';}
$set=implode(',',$sets);
if($id>0){$args[]=$id;$pdo->prepare("UPDATE $t SET $set WHERE id=?")->execute($args);}
else{$pdo->prepare("INSERT INTO $t SET $set")->execute($args);}
}elseif($acao==='status'&&$status&&$id>0){$pdo->prepare("UPDATE $t SET ativo=NOT ativo WHERE id=?")->execute([$id]);}
elseif($acao==='excluir'&&$id>0){$pdo->prepare("DELETE FROM $t WHERE id=?")->execute([$id]);}
else throw new Exception();
header('Location: cadastros_financeiros.php?tipo='.$tipo);exit;
}catch(Throwable $ex){$erro='Não foi possível concluir. Confira os dados, duplicidades e registros vinculados.';}
}
$rows=[];$edit=null;
try{$rows=$pdo->query("SELECT * FROM $t ORDER BY nome,id")->fetchAll();foreach($rows as $r)if((int)$r['id']===(int)($_GET['editar']??0))$edit=$r;}catch(Throwable $ex){$erro='Confira a migração financeira do banco.';}
function tokenCadastro($id){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$id?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($titulo)?></title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina=$tipo;require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><?php tokenCadastro(0);?><button>Sair</button></form></header><section><div class="heading"><h1><?=e($titulo)?></h1><a class="btn primary" href="?tipo=<?=e($tipo)?>#cadastro">+ Cadastrar</a></div><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card" id="cadastro"><h2><?=$edit?'Editar':'Novo cadastro'?></h2><form method="post"><?php tokenCadastro($edit['id']??0);?><?php foreach($fields as $f):?><label><?=e($labels[$f])?> <input name="<?=e($f)?>" type="<?=$f==='dias'?'number':($f==='email'?'email':'text')?>" <?=$f==='dias'?'min="1" max="36500" step="1"':'maxlength="'.(int)$limits[$f].'"'?> <?=in_array($f,['nome','dias'])?'required':''?> value="<?=e((string)($edit[$f]??''))?>"></label><?php endforeach;?><button name="acao" value="salvar">Salvar</button> <a href="?tipo=<?=e($tipo)?>">Cancelar</a></form></div><div class="card scroll"><table><thead><tr><?php foreach($fields as $f):?><th><?=e($labels[$f])?></th><?php endforeach;?><?php if($status):?><th>Status</th><?php endif;?><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><?php foreach($fields as $f):?><td><?=e((string)($r[$f]??''))?></td><?php endforeach;?><?php if($status):?><td><?=$r['ativo']?'Ativo':'Inativo'?></td><?php endif;?><td><a href="?tipo=<?=e($tipo)?>&amp;editar=<?=(int)$r['id']?>">Editar</a> <form method="post" style="display:inline"><?php tokenCadastro($r['id']);?><?php if($status):?><button name="acao" value="status"><?=$r['ativo']?'Desativar':'Ativar'?></button><?php endif;?><button name="acao" value="excluir" onclick="return confirm('Confirma a exclusão?')">Excluir</button></form></td></tr><?php endforeach;?></tbody></table><?php if(!$rows):?><p>Nenhum registro cadastrado.</p><?php endif;?></div></section></main></body></html>