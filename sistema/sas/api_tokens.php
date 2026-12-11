<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');
$pdo=db();$erro='';$token=null;
$escopos=['empresa:ler'=>'Consultar dados da empresa'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 $a=$_POST['acao']??'';
 if($a==='criar'){
 $empresa=(int)($_POST['empresa']??0);$nome=trim((string)($_POST['nome']??''));$dias=(int)($_POST['dias']??0);$s=$_POST['escopos']??[];
 if($nome===''||strlen($nome)>120||$dias<1||$dias>365||!is_array($s)||!$s)throw new Exception();
 foreach($s as $v)if(!is_string($v)||!isset($escopos[$v]))throw new Exception();
 $s=array_values(array_unique($s));$novo='auto_'.bin2hex(random_bytes(32));
 $q=$pdo->prepare("INSERT INTO saas_api_tokens(empresa_id,nome,token_hash,prefixo,escopos,criado_por,expira_em) SELECT id,?,?,?,?,?,DATE_ADD(NOW(),INTERVAL ? DAY) FROM empresas WHERE id=? AND ativo=1");
 $q->execute([$nome,hash('sha256',$novo),substr($novo,0,13),json_encode($s,JSON_THROW_ON_ERROR),$u['id'],$dias,$empresa]);if(!$q->rowCount())throw new Exception();$token=$novo;
 }elseif($a==='revogar'){
 $q=$pdo->prepare('UPDATE saas_api_tokens SET revogado_em=NOW(),revogado_por=? WHERE id=? AND revogado_em IS NULL');$q->execute([$u['id'],(int)($_POST['id']??0)]);
 header('Location: api_tokens.php');exit;
 }else throw new Exception();
 }catch(Throwable $ex){$erro='Operação não concluída. Confira os dados.';}
}
$empresas=$pdo->query('SELECT id,nome FROM empresas WHERE ativo=1 ORDER BY nome')->fetchAll();
$empresa=(int)($_GET['empresa']??0);
$q=$pdo->prepare('SELECT t.id,t.nome,t.prefixo,t.escopos,t.criado_em,t.expira_em,t.ultimo_uso,t.revogado_em,e.nome empresa,CASE WHEN t.revogado_em IS NOT NULL THEN "Revogado" WHEN t.expira_em<=NOW() THEN "Expirado" ELSE "Válido" END situacao FROM saas_api_tokens t JOIN empresas e ON e.id=t.empresa_id WHERE (?=0 OR t.empresa_id=?) ORDER BY t.id DESC LIMIT 200');$q->execute([$empresa,$empresa]);$rows=$q->fetchAll();
function tokenApi(){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Tokens API</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="integracoes.php">Voltar</a><h1>Tokens de acesso à API</h1><p>A emissão não ativa a API. Os endpoints ainda precisam ser implementados.</p><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><?php if($token!==null):?><div class="card"><h2>Token criado</h2><p>Copie agora. Não será exibido novamente.</p><input readonly value="<?=e($token)?>" onclick="this.select()"><p><a href="api_tokens.php">Fechar token</a></p></div><?php endif;?><div class="card"><form method="post"><?php tokenApi();?><label>Empresa <select name="empresa" required><?php foreach($empresas as $r):?><option value="<?=(int)$r['id']?>"><?=e($r['nome'])?></option><?php endforeach;?></select></label><label>Nome <input name="nome" required maxlength="120"></label><label>Validade em dias <input type="number" name="dias" min="1" max="365" value="90" required></label><?php foreach($escopos as $k=>$v):?><label><input type="checkbox" name="escopos[]" value="<?=e($k)?>"><?=e($v)?></label><?php endforeach;?><button name="acao" value="criar">Gerar token</button></form></div><div class="card"><form method="get"><select name="empresa"><option value="0">Todas as empresas</option><?php foreach($empresas as $r):?><option value="<?=(int)$r['id']?>" <?=$empresa==(int)$r['id']?'selected':''?>><?=e($r['nome'])?></option><?php endforeach;?></select><button>Filtrar</button></form></div><div class="card scroll"><table><thead><tr><th>Empresa</th><th>Nome</th><th>Prefixo</th><th>Escopos</th><th>Criação</th><th>Validade</th><th>Último uso</th><th>Status</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['empresa'])?></td><td><?=e($r['nome'])?></td><td><?=e($r['prefixo'])?>…</td><td><?=e($r['escopos'])?></td><td><?=e($r['criado_em'])?></td><td><?=e($r['expira_em'])?></td><td><?=e($r['ultimo_uso']??'—')?></td><td><?=e($r['situacao'])?></td><td><?php if(!$r['revogado_em']):?><form method="post" onsubmit="return confirm('Revogar definitivamente este token?')"><?php tokenApi();?><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button name="acao" value="revogar">Revogar</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table><p>Até 200 registros recentes por filtro.</p></div></section></main></body></html>
