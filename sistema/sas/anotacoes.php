<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$erro='';
$empresas=$pdo->query('SELECT id,nome FROM empresas ORDER BY nome')->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
try{
$id=(int)($_POST['id']??0);$a=$_POST['acao']??'';
if($a==='salvar'){
$t=trim((string)($_POST['titulo']??''));$c=trim((string)($_POST['conteudo']??''));$emp=(int)($_POST['empresa']??0);
if($t===''||strlen($t)>200||$c===''||strlen($c)>16000||($emp&&!in_array($emp,array_column($empresas,'id'))))throw new Exception();
if($id)$pdo->prepare('UPDATE saas_anotacoes SET titulo=?,conteudo=?,empresa_id=? WHERE id=? AND arquivada=0')->execute([$t,$c,$emp?:null,$id]);
else $pdo->prepare('INSERT INTO saas_anotacoes(autor_id,empresa_id,titulo,conteudo) VALUES(?,?,?,?)')->execute([$u['id'],$emp?:null,$t,$c]);
}elseif($id&&in_array($a,['arquivar','restaurar'],true)){$pdo->prepare('UPDATE saas_anotacoes SET arquivada=? WHERE id=?')->execute([(int)($a==='arquivar'),$id]);}else throw new Exception();
header('Location: anotacoes.php');exit;
}catch(Throwable $ex){$erro='Não foi possível salvar. Confira os dados.';}
}
$edit=null;if(!empty($_GET['editar'])){$q=$pdo->prepare('SELECT * FROM saas_anotacoes WHERE id=? AND arquivada=0');$q->execute([(int)$_GET['editar']]);$edit=$q->fetch();}
$busca=trim((string)($_GET['busca']??''));$emp=(int)($_GET['empresa']??0);$arq=($_GET['arquivo']??'')==='1';$where=['a.arquivada=?'];$args=[(int)$arq];
if($busca!==''){$where[]='(a.titulo LIKE ? OR a.conteudo LIKE ?)';$args[]='%'.$busca.'%';$args[]='%'.$busca.'%';}
if($emp){$where[]='a.empresa_id=?';$args[]=$emp;}
$q=$pdo->prepare('SELECT a.*,u.nome autor,e.nome empresa FROM saas_anotacoes a JOIN usuarios u ON u.id=a.autor_id LEFT JOIN empresas e ON e.id=a.empresa_id WHERE '.implode(' AND ',$where).' ORDER BY a.atualizado_em DESC,a.id DESC');$q->execute($args);$rows=$q->fetchAll();
function nt($id=0){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$id?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Anotações</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='anotacoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><?php nt();?><button>Sair</button></form></header><section><h1>Anotações administrativas</h1><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card"><h2><?=$edit?'Editar anotação':'Nova anotação'?></h2><form method="post"><?php nt($edit['id']??0);?><label>Título <input name="titulo" required maxlength="200" value="<?=e($edit['titulo']??'')?>"></label><label>Empresa <select name="empresa"><option value="0">Geral / interna</option><?php foreach($empresas as $x):?><option value="<?=(int)$x['id']?>" <?=($edit['empresa_id']??0)==$x['id']?'selected':''?>><?=e($x['nome'])?></option><?php endforeach;?></select></label><label>Anotação <textarea name="conteudo" required maxlength="16000"><?=e($edit['conteudo']??'')?></textarea></label><button name="acao" value="salvar">Salvar</button> <a href="anotacoes.php">Cancelar</a></form></div><div class="card"><form method="get"><input name="busca" placeholder="Pesquisar anotações" value="<?=e($busca)?>"><select name="empresa"><option value="0">Todas as empresas</option><?php foreach($empresas as $x):?><option value="<?=(int)$x['id']?>" <?=$emp==$x['id']?'selected':''?>><?=e($x['nome'])?></option><?php endforeach;?></select><select name="arquivo"><option value="0">Ativas</option><option value="1" <?=$arq?'selected':''?>>Arquivadas</option></select><button>Filtrar</button></form></div><?php foreach($rows as $x):?><article class="card"><h2><?=e($x['titulo'])?></h2><p><?=e($x['empresa']??'Geral / interna')?> | Autor: <?=e($x['autor'])?></p><p>Criada: <?=e($x['criado_em'])?> | Atualizada: <?=e($x['atualizado_em'])?></p><p><?=nl2br(e($x['conteudo']))?></p><?php if(!$arq):?><a href="?editar=<?=(int)$x['id']?>">Editar</a><?php endif;?><form method="post"><?php nt($x['id']);?><button name="acao" value="<?=$arq?'restaurar':'arquivar'?>"><?=$arq?'Restaurar':'Arquivar'?></button></form></article><?php endforeach;?><?php if(!$rows):?><p>Nenhuma anotação encontrada.</p><?php endif;?></section></main></body></html>