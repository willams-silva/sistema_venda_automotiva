<?php
require_once __DIR__.'/mp_estornos.php';
function mp_reconciliar_estorno(PDO $pdo,int $empresa,int $integracao,int $operacao):string{
 if(getenv('SAAS_MP_TEST_ENABLED')!=='1'||getenv('SAAS_MP_ESTORNOS_SANDBOX_ENABLED')!=='1')throw new RuntimeException('Teste desabilitado.');
 $sql="SELECT s.*,p.pagamento_externo,p.referencia,p.valor total FROM saas_mp_estornos_sandbox s JOIN saas_mp_pagamentos p ON p.id=s.pagamento_id JOIN saas_integracoes i ON i.id=p.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE s.id=? AND i.id=? AND e.id=? AND e.ativo=1 AND i.provedor='mercado_pago' AND i.ambiente='teste' AND (s.status IN ('confirmado','incerto') OR (s.status='processando' AND s.atualizado_em<DATE_SUB(NOW(),INTERVAL 2 MINUTE)))";
 $args=[$operacao,$integracao,$empresa];$q=$pdo->prepare($sql);$q->execute($args);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r||!$r['pagamento_externo'])throw new RuntimeException('Operação indisponível.');
 $p=mp_consultar_pagamento($pdo,$empresa,$integracao,(string)$r['pagamento_externo']);
 $cent=static fn($v)=>is_numeric($v)?(int)round((float)$v*100):null;
 $total=$cent($p['transaction_amount']??null);$ref=$cent($p['transaction_amount_refunded']??null);
 if(($p['live_mode']??null)!==false||($p['external_reference']??null)!==$r['referencia']||($p['currency_id']??null)!=='BRL'||$total===null||$total<=0||$total!==$cent($r['total'])||$ref===null||$ref<0||$ref>$total)throw new RuntimeException('Dados divergentes.');
 $cancel=$r['tipo']==='cancelamento';$externo=$r['operacao_externa'];
 if($cancel){if(($p['status']??null)!=='cancelled'||$ref!==0)return 'incerto';$externo=$r['pagamento_externo'];}
 else{
 // Never attribute a refund by amount alone.
 if(!$externo||!is_array($p['refunds']??null))return 'incerto';
 $matches=array_filter($p['refunds'],static fn($f)=>(string)($f['id']??'')===(string)$externo&&($f['status']??null)==='approved'&&$cent($f['amount']??null)===$cent($r['valor']));
 if(count($matches)!==1||$ref<$cent($r['valor']))return 'incerto';
 if(!in_array($p['status']??null,['approved','refunded'],true))return 'incerto';
 }
 $status=$cancel?'cancelado':($ref===$total?'estornado':'aprovado');
 $pdo->beginTransaction();try{
 $q=$pdo->prepare($sql.' FOR UPDATE');$q->execute($args);if($q->fetch(PDO::FETCH_ASSOC)!==$r){$pdo->rollBack();return 'incerto';}
 $pdo->prepare("UPDATE saas_mp_estornos_sandbox SET status='confirmado',operacao_externa=?,erro=NULL WHERE id=?")->execute([$externo,$operacao]);
 $pdo->prepare("UPDATE saas_mp_pagamentos SET status=?,status_externo=?,erro=? WHERE id=?")->execute([$status,$p['status'],(!$cancel&&$ref>0&&$ref<$total)?'Estorno parcial confirmado; revisão financeira necessária.':null,$r['pagamento_id']]);
 $pdo->prepare("UPDATE saas_mp_conciliacoes SET status=?,conciliado_em=NULL WHERE pagamento_id=?")->execute([$status==='estornado'?'estornado':'divergente',$r['pagamento_id']]);
 $pdo->commit();return 'confirmado';
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
