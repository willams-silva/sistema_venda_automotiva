<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$tipo=($_GET['tipo']??'')==='receber'?'receber':'pagar';$titulo=$tipo==='pagar'?'Contas a pagar':'Contas a receber';$erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
try{
$id=(int)($_POST['id']??0);$acao=$_POST['acao']??'';
if($acao==='salvar'){
$d=trim((string)($_POST['descricao']??''));$v=str_replace(',','.',(string)($_POST['valor']??''));$dt=$_POST['vencimento']??'';
if($d===''||strlen($d)>255||!preg_match('/^\d{1,10}(\.\d{1,2})?$/D',$v)||(float)$v<=0||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$dt)||!checkdate((int)substr($dt,5,2),(int)substr($dt,8,2),(int)substr($dt,0,4)))throw new Exception();
$f=$tipo==='pagar'?((int)($_POST['parte']??0)?:null):null;$e=$tipo==='receber'?((int)($_POST['parte']??0)?:null):null;
$args=[$d,$v,$dt,$f,$e];
if($id){$q=$pdo->prepare("UPDATE saas_financeiro SET descricao=?,valor=?,vencimento=?,fornecedor_id=?,empresa_id=? WHERE id=? AND tipo=? AND status='pendente' AND mensalidade_id IS NULL");$q->execute(array_merge($args,[$id,$tipo]));}
else{$q=$pdo->prepare('INSERT INTO saas_financeiro(descricao,valor,vencimento,fornecedor_id,empresa_id,tipo) VALUES(?,?,?,?,?,?)');$q->execute(array_merge($args,[$tipo]));}
}elseif($acao==='cancelar'){
$pdo->prepare("UPDATE saas_financeiro SET status='cancelado' WHERE id=? AND tipo=? AND status='pendente' AND mensalidade_id IS NULL")->execute([$id,$tipo]);
}elseif($acao==='liquidar'){
$forma=(int)($_POST['forma']??0);
$pdo->beginTransaction();
$lock=$pdo->prepare('SELECT id FROM usuarios WHERE id=? FOR UPDATE');$lock->execute([$u['id']]);
$cx=$pdo->prepare('SELECT id FROM saas_caixas WHERE usuario_id=? AND fechamento IS NULL FOR UPDATE');$cx->execute([$u['id']]);$caixa=$cx->fetchColumn();if(!$caixa)throw new Exception('Abra o caixa antes de liquidar.');
$q=$pdo->prepare("UPDATE saas_financeiro SET status='liquidado',liquidacao=NOW(),forma_pgto_id=?,caixa_id=? WHERE id=? AND tipo=? AND status='pendente' AND mensalidade_id IS NULL AND EXISTS(SELECT 1 FROM saas_formas_pgto WHERE id=? AND ativo=1)");$q->execute([$forma,$caixa,$id,$tipo,$forma]);if(!$q->rowCount())throw new Exception();$pdo->commit();
}else throw new Exception();
header('Location: financeiro.php?tipo='.$tipo);exit;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Operação não concluída. Confira os dados, vínculos e se o caixa está aberto.';}
}
$q=$pdo->prepare('SELECT f.*,s.nome fornecedor,e.nome empresa,p.nome forma FROM saas_financeiro f LEFT JOIN saas_fornecedores s ON s.id=f.fornecedor_id LEFT JOIN empresas e ON e.id=f.empresa_id LEFT JOIN saas_formas_pgto p ON p.id=f.forma_pgto_id WHERE f.tipo=? ORDER BY f.vencimento,f.id');$q->execute([$tipo]);$rows=$q->fetchAll();
$partes=$pdo->query($tipo==='pagar'?'SELECT id,nome FROM saas_fornecedores ORDER BY nome':'SELECT id,nome FROM empresas ORDER BY nome')->fetchAll();$formas=$pdo->query('SELECT id,nome FROM saas_formas_pgto WHERE ativo=1 ORDER BY nome')->fetchAll();$edit=null;$total=['pendente'=>0,'liquidado'=>0,'cancelado'=>0];
foreach($rows as $r){$total[$r['status']]+=(float)$r['valor'];if((int)$r['id']===(int)($_GET['editar']??0)&&$r['status']==='pendente'&&!$r['mensalidade_id'])$edit=$r;}
function ft($id){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$id?>"><?php }
function moeda($v){return 'R$ '.number_format((float)$v,2,',','.');}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($titulo)?></title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina=$tipo;require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><?php ft(0);?><button>Sair</button></form></header><section><h1><?=e($titulo)?></h1><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card">Pendente: <?=moeda($total['pendente'])?> | Liquidado: <?=moeda($total['liquidado'])?> | Cancelado: <?=moeda($total['cancelado'])?></div><div class="card"><h2><?=$edit?'Editar lançamento':'Novo lançamento'?></h2><form method="post"><?php ft($edit['id']??0);?><label>Descrição <input name="descricao" required maxlength="255" value="<?=e($edit['descricao']??'')?>"></label><label>Valor <input name="valor" type="number" min="0.01" max="9999999999.99" step="0.01" required value="<?=e($edit['valor']??'')?>"></label><label>Vencimento <input name="vencimento" type="date" required value="<?=e($edit['vencimento']??date('Y-m-d'))?>"></label><label><?=$tipo==='pagar'?'Fornecedor':'Empresa'?> <select name="parte"><option value="">Sem vínculo</option><?php foreach($partes as $p):?><option value="<?=(int)$p['id']?>" <?=($edit[$tipo==='pagar'?'fornecedor_id':'empresa_id']??0)==$p['id']?'selected':''?>><?=e($p['nome'])?></option><?php endforeach;?></select></label><button name="acao" value="salvar">Salvar</button> <a href="?tipo=<?=e($tipo)?>">Cancelar</a></form></div><div class="card scroll"><table><thead><tr><th>Descrição</th><th>Fornecedor/Empresa</th><th>Valor</th><th>Vencimento</th><th>Status</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['descricao'])?></td><td><?=e($r['fornecedor']??$r['empresa']??'')?></td><td><?=moeda($r['valor'])?></td><td><?=e($r['vencimento'])?></td><td><?=e($r['status'])?><?=$r['status']==='pendente'&&$r['vencimento']<date('Y-m-d')?' — Vencido':''?><?php if($r['liquidacao']):?> <?=e($r['liquidacao'])?> <?=e($r['forma']??'')?><?php endif;?></td><td><?php if($r['status']==='pendente'&&!$r['mensalidade_id']):?><a href="?tipo=<?=e($tipo)?>&amp;editar=<?=(int)$r['id']?>">Editar</a><form method="post"><?php ft($r['id']);?><select name="forma"><option value="">Forma de pagamento</option><?php foreach($formas as $p):?><option value="<?=(int)$p['id']?>"><?=e($p['nome'])?></option><?php endforeach;?></select><button name="acao" value="liquidar">Liquidar</button><button name="acao" value="cancelar" onclick="return confirm('Cancelar lançamento?')">Cancelar</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section></main></body></html>