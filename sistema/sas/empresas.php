<?php
require dirname(__DIR__).'/guard.php';
$u=usuario(); if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db(); $erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 $acao=$_POST['acao']??''; $id=(int)($_POST['id']??0); $nome=trim((string)($_POST['nome']??''));
 try{
 if($acao==='salvar' && $nome!=='' && strlen($nome)<=150){
 if($id>0){$q=$pdo->prepare('UPDATE empresas SET nome=? WHERE id=?');$q->execute([$nome,$id]);}
 else{$q=$pdo->prepare('INSERT INTO empresas(nome) VALUES(?)');$q->execute([$nome]);}
 }elseif($acao==='status' && $id>0){$q=$pdo->prepare('UPDATE empresas SET ativo=? WHERE id=?');$q->execute([($_POST['ativo']??'')==='1'?1:0,$id]);}
 else{throw new InvalidArgumentException();}
 header('Location: empresas.php');exit;
 }catch(Throwable $ex){$erro='Não foi possível salvar. Confira os dados.';}
}
$rows=$pdo->query('SELECT id,nome,ativo FROM empresas ORDER BY nome,id')->fetchAll();
$edit=null;foreach($rows as $r){if((int)$r['id']===(int)($_GET['editar']??0)){$edit=$r;break;}}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Empresas</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina="empresas"; require __DIR__."/menu.php"; ?><main><header><strong><?=e($u["nome"])?></strong><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Sair</button></form></header><section><div class="heading"><h1>Empresas</h1><a class="btn primary" href="empresas.php#cadastro">+ Cadastrar empresa</a></div><div class="card" id="cadastro"><h2><?=$edit?'Editar empresa':'Nova empresa'?></h2><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>"><label>Nome da empresa <input name="nome" required maxlength="150" value="<?=e($edit['nome']??'')?>"></label> <button>Salvar</button> <?php if($edit):?><a href="empresas.php">Cancelar</a><?php endif;?></form></div><div class="card scroll"><table><thead><tr><th>Nome</th><th>Status</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['nome'])?></td><td><?=$r['ativo']?'Ativa':'Bloqueada'?></td><td><a href="?editar=<?=(int)$r['id']?>">Editar</a> <form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="acao" value="status"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><input type="hidden" name="ativo" value="<?=$r['ativo']?'0':'1'?>"><button><?=$r['ativo']?'Bloquear':'Ativar'?></button></form></td></tr><?php endforeach;?></tbody></table><?php if(!$rows):?><p>Nenhuma empresa cadastrada.</p><?php endif;?></div></section></main></body></html>
