<?php
require __DIR__.'/guard.php';
$u=usuario();$pdo=db();$id=(int)($_GET['id']??0);$saas=$u['perfil']==='saas';
$q=$pdo->prepare('SELECT * FROM saas_chamados WHERE id=? AND (?=1 OR empresa_id=?)');$q->execute([$id,(int)$saas,$u['empresa_id']]);$t=$q->fetch();if(!$t){http_response_code(404);exit;}
$voltar=($saas?'sas/chamado_atendimento.php':'painel/suporte.php').'?id='.$id;
if(isset($_GET['download'])){
$q=$pdo->prepare('SELECT a.nome,a.mime,a.tamanho,a.conteudo FROM saas_chamado_anexos a JOIN saas_chamados c ON c.id=a.chamado_id WHERE a.id=? AND c.id=? AND (?=1 OR c.empresa_id=?)');$q->execute([(int)$_GET['download'],$id,(int)$saas,$u['empresa_id']]);$f=$q->fetch();if(!$f){http_response_code(404);exit;}
header('Content-Type: application/octet-stream');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode($f['nome']));header('Content-Length: '.$f['tamanho']);echo $f['conteudo'];exit;
}
$erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
try{
$f=$_FILES['arquivo']??null;if(!$f||$f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])||$f['size']<1||$f['size']>5242880)throw new Exception();
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);$ext=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];if(!isset($ext[$mime]))throw new Exception();
$nome=substr(preg_replace('/[^a-zA-Z0-9_-]/','_',pathinfo($f['name'],PATHINFO_FILENAME)),0,180).'.'.$ext[$mime];$data=file_get_contents($f['tmp_name']);if($data===false||strlen($data)>5242880)throw new Exception();
$pdo->beginTransaction();$q=$pdo->prepare('SELECT status FROM saas_chamados WHERE id=? AND (?=1 OR empresa_id=?) FOR UPDATE');$q->execute([$id,(int)$saas,$u['empresa_id']]);$s=$q->fetchColumn();if(!$s||$s==='fechado')throw new Exception();
$pdo->prepare('INSERT INTO saas_chamado_anexos(chamado_id,usuario_id,nome,mime,tamanho,conteudo) VALUES(?,?,?,?,?,?)')->execute([$id,$u['id'],$nome,$mime,strlen($data),$data]);$pdo->prepare('UPDATE saas_chamados SET atualizado_em=NOW() WHERE id=? AND (?=1 OR empresa_id=?)')->execute([$id,(int)$saas,$u['empresa_id']]);$pdo->commit();header('Location: suporte_anexos.php?id='.$id);exit;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Não foi possível anexar. Confira o formato, tamanho e status do chamado.';}
}
$q=$pdo->prepare('SELECT a.id,a.nome,a.tamanho,a.criado_em FROM saas_chamado_anexos a JOIN saas_chamados c ON c.id=a.chamado_id WHERE c.id=? AND (?=1 OR c.empresa_id=?) ORDER BY a.id DESC');$q->execute([$id,(int)$saas,$u['empresa_id']]);$rows=$q->fetchAll();
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Anexos</title><link rel="stylesheet" href="sas/tema.css?v=2"></head><body><main><section><a href="<?=e($voltar)?>">Voltar ao chamado</a><h1>Anexos do chamado #<?=$id?></h1><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><?php if($t['status']!=='fechado'):?><div class="card"><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Arquivo (PDF, JPEG ou PNG, até 5 MB) <input type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png" required></label><button>Enviar anexo</button></form></div><?php endif;?><div class="card"><?php foreach($rows as $r):?><p><a href="?id=<?=$id?>&amp;download=<?=(int)$r['id']?>"><?=e($r['nome'])?></a> — <?=number_format($r['tamanho']/1024,1,',','.')?> KB — <?=e($r['criado_em'])?></p><?php endforeach;?></div></section></main></body></html>