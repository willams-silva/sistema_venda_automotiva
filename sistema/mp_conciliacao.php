<?php
require_once __DIR__.'/mp_processar_eventos.php';
function mp_conciliar(PDO $pdo,int $empresa,int $integracao,int $pagamento):string{
 if(getenv('SAAS_MP_TEST_ENABLED')!=='1'||getenv('SAAS_MP_BAIXA_SANDBOX_ENABLED')!=='1')throw new RuntimeException('Conciliação de teste desabilitada.');
 $sql="SELECT p.*,m.valor valor_mensalidade,b.valor_bruto,b.taxa,b.valor_liquido,b.recebido_em FROM saas_mp_pagamentos p JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id JOIN saas_integracoes i ON i.id=p.integracao_id JOIN empresas e ON e.id=a.empresa_id JOIN saas_mp_baixas_sandbox b ON b.pagamento_id=p.id AND b.mensalidade_id=m.id WHERE p.id=? AND i.id=? AND a.empresa_id=? AND i.empresa_id=a.empresa_id AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 AND p.status='aprovado'";
 $args=[$pagamento,$integracao,$empresa];$q=$pdo->prepare($sql);$q->execute($args);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r||!$r['pagamento_externo'])return 'pendente';
 $p=mp_consultar_pagamento($pdo,$empresa,$integracao,(string)$r['pagamento_externo']);
 $cent=static fn($v)=>is_numeric($v)?(int)round((float)$v*100):null;
 $bruto=$cent($p['transaction_amount']??null);$liq=$cent($p['transaction_details']['net_received_amount']??null);$taxa=0;$fees=$p['fee_details']??null;$valid=is_array($fees);
 if($valid)foreach($fees as $f){$v=$cent($f['amount']??null);if($v===null||$v<0||($f['fee_payer']??null)!=='collector'){$valid=false;break;}$taxa+=$v;}
 $ok=$valid&&$bruto!==null&&$liq!==null&&$bruto>0&&$liq>=0&&$bruto-$liq===$taxa&&$bruto===$cent($r['valor_bruto'])&&$bruto===$cent($r['valor'])&&$bruto===$cent($r['valor_mensalidade'])&&$liq===$cent($r['valor_liquido'])&&$taxa===$cent($r['taxa'])&&($p['status']??null)==='approved'&&($p['currency_id']??null)==='BRL'&&($p['external_reference']??null)===$r['referencia']&&!$r['erro'];
 $status=$ok?'conciliado':'divergente';
 $pdo->beginTransaction();try{
 $q=$pdo->prepare($sql.' FOR UPDATE');$q->execute($args);$now=$q->fetch(PDO::FETCH_ASSOC);if(!$now||$now!==$r){$pdo->rollBack();return 'pendente';}
 $q=$pdo->prepare("SELECT status FROM saas_mp_conciliacoes WHERE pagamento_id=? FOR UPDATE");$q->execute([$pagamento]);if($q->fetchColumn()==='estornado'){$pdo->commit();return 'estornado';}
 $pdo->prepare("INSERT INTO saas_mp_conciliacoes(pagamento_id,valor_bruto,valor_liquido,taxa,recebido_em,status,conciliado_em) VALUES(?,?,?,?,?,?,IF(?='conciliado',NOW(),NULL)) ON DUPLICATE KEY UPDATE valor_bruto=VALUES(valor_bruto),valor_liquido=VALUES(valor_liquido),taxa=VALUES(taxa),status=VALUES(status),conciliado_em=VALUES(conciliado_em)")->execute([$pagamento,$r['valor_bruto'],$r['valor_liquido'],$r['taxa'],$r['recebido_em'],$status,$status]);
 $pdo->commit();return $status;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
