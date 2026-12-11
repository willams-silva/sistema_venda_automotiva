<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();$saas=$u['perfil']==='saas';if($saas||!$u['empresa_id']){http_response_code(403);exit;}$pdo=db();$erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!$saas||!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
try{
$id=(int)($_POST['id']??0);$a=$_POST['acao']??'';
if($a==='salvar'){
$t=trim((string)($_POST['titulo']??''));$d=trim((string)($_POST['descricao']??''));$url=trim((string)($_POST['url']??''));
if($t===''||strlen($t)>200||$d===''||strlen($d)>16000||strlen($url)>2048||($url!==''&&(!filter_var($url,FILTER_VALIDATE_URL)||strtolower(parse_url($url,PHP_URL_SCHEME))!=='https')))throw new Exception();
if($id)$pdo->prepare('UPDATE saas_tutoriais SET titulo=?,descricao=?,url=? WHERE id=?')->execute([$t,$d,$url?:null,$id]);
else $pdo->prepare('INSERT INTO saas_tutoriais(titulo,descricao,url) VALUES(?,?,?)')->execute([$t,$d,$url?:null]);
}elseif($a==='status'&&$id){$pdo->prepare('UPDATE saas_tutoriais SET ativo=NOT ativo WHERE id=?')->execute([$id]);}else throw new Exception();
header('Location: tutoriais.php');exit;
}catch(Throwable $ex){$erro='Não foi possível salvar. Confira os dados e utilize um link HTTPS válido.';}
}
$rows=$pdo->query('SELECT * FROM saas_tutoriais '.($saas?'':'WHERE ativo=1 ').'ORDER BY titulo')->fetchAll();$edit=null;
if($saas)foreach($rows as $r)if((int)$r['id']===(int)($_GET['editar']??0))$edit=$r;
function tt($id=0){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$id?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Central de ajuda</title><link rel="stylesheet" href="../sas/tema.css?v=2"></head><body><?php if($saas){$pagina='tutoriais';require __DIR__.'/menu.php';}?><main><header><strong><?=e($u['nome'])?></strong><?php if(!$saas):?><a href="index.php">Painel da revenda</a><?php endif;?><form method="post" action="../logout.php"><?php tt();?><button>Sair</button></form></header><section><h1>Central de ajuda</h1><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><?php if($saas):?><div class="card"><h2><?=$edit?'Editar tutorial':'Novo tutorial'?></h2><form method="post"><?php tt($edit['id']??0);?><label>Título <input name="titulo" required maxlength="200" value="<?=e($edit['titulo']??'')?>"></label><label>Instruções <textarea name="descricao" required maxlength="16000"><?=e($edit['descricao']??'')?></textarea></label><label>Link HTTPS do vídeo ou material <input type="url" name="url" maxlength="2048" value="<?=e($edit['url']??'')?>"></label><button name="acao" value="salvar">Salvar</button> <a href="tutoriais.php">Cancelar</a></form></div><?php endif;?><?php foreach($rows as $r):?><article class="card"><h2><?=e($r['titulo'])?></h2><p><?=nl2br(e($r['descricao']))?></p><?php if($r['url']&&strtolower(parse_url($r['url'],PHP_URL_SCHEME))==='https'):?><p><a href="<?=e($r['url'])?>" target="_blank" rel="noopener noreferrer">Abrir vídeo ou material</a></p><?php endif;?><?php if($saas):?><p><?=$r['ativo']?'Publicado':'Não publicado'?></p><a href="?editar=<?=(int)$r['id']?>">Editar</a><form method="post"><?php tt($r['id']);?><button name="acao" value="status"><?=$r['ativo']?'Desativar':'Publicar'?></button></form><?php endif;?></article><?php endforeach;?><?php if(!$rows):?><p>Nenhum tutorial disponível.</p><?php endif;?></section></main></body></html>