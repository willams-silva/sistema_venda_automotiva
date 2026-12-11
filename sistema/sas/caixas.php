<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$erro='';
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
try{
$pdo->beginTransaction();
$q=$pdo->prepare('SELECT id FROM usuarios WHERE id=? FOR UPDATE');$q->execute([$u['id']]);
$q=$pdo->prepare('SELECT id FROM saas_caixas WHERE usuario_id=? AND fechamento IS NULL FOR UPDATE');$q->execute([$u['id']]);$aberto=$q->fetchColumn();
$a=$_POST['acao']??'';
if($a==='abrir'&&!$aberto){
$v=str_replace(',','.',(string)($_POST['saldo']??''));if(!preg_match('/^\d{1,10}(\.\d{1,2})?$/D',$v))throw new Exception();
$pdo->prepare('INSERT INTO saas_caixas(usuario_id,saldo_inicial) VALUES(?,?)')->execute([$u['id'],$v]);
}elseif($a==='fechar'&&$aberto&&(int)$_POST['id']==(int)$aberto){
$q=$pdo->prepare("UPDATE saas_caixas SET fechamento=NOW(),saldo_final=saldo_inicial+(SELECT COALESCE(SUM(CASE WHEN tipo='receber' THEN valor ELSE -valor END),0) FROM saas_financeiro WHERE caixa_id=? AND status='liquidado') WHERE id=? AND fechamento IS NULL");$q->execute([$aberto,$aberto]);
}else throw new Exception();
$pdo->commit();header('Location: caixas.php');exit;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Não foi possível concluir a operação. Confira o caixa e os valores.';}
}
$rows=$pdo->query("SELECT c.*,u.nome,COALESCE(f.entradas,0) entradas,COALESCE(f.saidas,0) saidas FROM saas_caixas c JOIN usuarios u ON u.id=c.usuario_id LEFT JOIN (SELECT caixa_id,SUM(CASE WHEN tipo='receber' THEN valor ELSE 0 END) entradas,SUM(CASE WHEN tipo='pagar' THEN valor ELSE 0 END) saidas FROM saas_financeiro WHERE status='liquidado' GROUP BY caixa_id) f ON f.caixa_id=c.id ORDER BY c.id DESC")->fetchAll();
$atual=null;foreach($rows as $r)if(!$r['fechamento']&&$r['usuario_id']==$u['id']){$atual=$r;break;}
function dinheiro($v){return 'R$ '.number_format((float)$v,2,',','.');}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Caixas</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='caixas';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Sair</button></form></header><section><h1>Caixas</h1><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card"><h2><?=$atual?'Caixa aberto':'Caixa fechado'?></h2><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php if($atual):?><p>Saldo inicial: <?=dinheiro($atual['saldo_inicial'])?> | Entradas: <?=dinheiro($atual['entradas'])?> | Saídas: <?=dinheiro($atual['saidas'])?> | Saldo: <?=dinheiro($atual['saldo_inicial']+$atual['entradas']-$atual['saidas'])?></p><input type="hidden" name="id" value="<?=(int)$atual['id']?>"><button name="acao" value="fechar" onclick="return confirm('Fechar caixa?')">Fechar caixa</button><?php else:?><label>Saldo inicial <input name="saldo" type="number" min="0" max="9999999999.99" step="0.01" value="0.00" required></label><button name="acao" value="abrir">Abrir caixa</button><?php endif;?></form></div><div class="card scroll"><h2>Histórico de caixas</h2><table><thead><tr><th>Responsável</th><th>Abertura</th><th>Fechamento</th><th>Inicial</th><th>Entradas</th><th>Saídas</th><th>Final</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['nome'])?></td><td><?=e($r['abertura'])?></td><td><?=e($r['fechamento']??'Aberto')?></td><td><?=dinheiro($r['saldo_inicial'])?></td><td><?=dinheiro($r['entradas'])?></td><td><?=dinheiro($r['saidas'])?></td><td><?=$r['fechamento']?dinheiro($r['saldo_final']):'—'?></td></tr><?php endforeach;?></tbody></table></div></section></main></body></html>