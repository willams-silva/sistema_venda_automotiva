<?php
require_once __DIR__.'/mp_processar_eventos.php';
function mp_baixa_sandbox(PDO $pdo,int $empresa,int $integracao,int $pagamento):bool{
 if(getenv('SAAS_MP_TEST_ENABLED')!=='1'||getenv('SAAS_MP_BAIXA_SANDBOX_ENABLED')!=='1')return false;
 $sql="SELECT p.*,m.valor valor_mensalidade FROM saas_mp_pagamentos p JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id JOIN saas_integracoes i ON i.id=p.integracao_id JOIN empresas e ON e.id=a.empresa_id WHERE p.id=? AND p.integracao_id=? AND a.empresa_id=? AND i.empresa_id=a.empresa_id AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 AND p.status='aprovado'";
 $q=$pdo->prepare($sql);$q->execute([$pagamento,$integracao,$empresa]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r||!$r['pagamento_externo']||$r['erro'])return false;
 $p=mp_consultar_pagamento($pdo,$empresa,$integracao,(string)$r['pagamento_externo']);
 $bruto=$p['transaction_amount']??null;$liquido=$p['transaction_details']['net_received_amount']??null;
 if(($p['status']??null)!=='approved'||($p['external_reference']??null)!==$r['referencia']||($p['currency_id']??null)!=='BRL'||!is_numeric($bruto)||!is_numeric($liquido))return false;
 $b=(int)round((float)$bruto*100);$l=(int)round((float)$liquido*100);
 if($b<=0||$l<0||$l>$b||$b!==(int)round((float)$r['valor']*100)||$b!==(int)round((float)$r['valor_mensalidade']*100))return false;
 $fees=$p['fee_details']??null;if(!is_array($fees))return false;$f=0;
 foreach($fees as $fee){if(($fee['fee_payer']??null)!=='collector'||!is_numeric($fee['amount']??null)||(float)$fee['amount']<0)return false;$f+=(int)round((float)$fee['amount']*100);}
 if($f!==$b-$l)return false;
 if(!is_string($p['date_approved']??null)||!preg_match('/^\d{4}-\d{2}-\d{2}T/',$p['date_approved']))return false;
 $date=(new DateTimeImmutable($p['date_approved']))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
 $pdo->beginTransaction();try{
 $q=$pdo->prepare($sql.' FOR UPDATE');$q->execute([$pagamento,$integracao,$empresa]);$now=$q->fetch(PDO::FETCH_ASSOC);
 if(!$now||$now['erro']||$now['pagamento_externo']!==$r['pagamento_externo']||$now['valor']!==$r['valor']||$now['valor_mensalidade']!==$r['valor_mensalidade']){$pdo->rollBack();return false;}
 $q=$pdo->prepare('SELECT id FROM saas_mp_baixas_sandbox WHERE pagamento_id=? OR mensalidade_id=? FOR UPDATE');$q->execute([$pagamento,$r['mensalidade_id']]);if($q->fetch()){$pdo->commit();return false;}
 $pdo->prepare('INSERT INTO saas_mp_baixas_sandbox(pagamento_id,mensalidade_id,valor_bruto,taxa,valor_liquido,recebido_em) VALUES(?,?,?,?,?,?)')->execute([$pagamento,$r['mensalidade_id'],number_format($b/100,2,'.',''),number_format($f/100,2,'.',''),number_format($l/100,2,'.',''),$date]);$pdo->commit();return true;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
