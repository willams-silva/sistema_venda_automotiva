<?php
require_once __DIR__.'/asaas_config.php';
function asaas_consultar_pagamento(PDO $pdo,int $empresa,int $integracao,string $payment):array{
 if(!preg_match('/^pay_[A-Za-z0-9_]{1,95}$/D',$payment))throw new RuntimeException('ID inválido');
 $cfg=asaas_config($pdo,$empresa,$integracao);$body='';
 $ch=curl_init($cfg['base_url'].'/payments/'.rawurlencode($payment));if(!$ch)throw new RuntimeException();
 try{
 if(!curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['access_token: '.$cfg['api_key'],'Accept: application/json','User-Agent: SistemaAutomotivo/1.0'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 if(curl_exec($ch)===false||(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)throw new RuntimeException('Consulta indisponível');
 $p=json_decode($body,true,32,JSON_THROW_ON_ERROR);if(($p['id']??null)!==$payment)throw new RuntimeException('Resposta divergente');return $p;
 }finally{curl_close($ch);}
}
function asaas_processar_evento(PDO $pdo,int $id):string{
 if(getenv('SAAS_ASAAS_TEST_ENABLED')!=='1'||getenv('SAAS_ASAAS_WEBHOOK_ENABLED')!=='1')return 'desativado';
 $q=$pdo->prepare("SELECT w.*,i.empresa_id FROM saas_webhook_entradas w JOIN saas_integracoes i ON i.id=w.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE w.id=? AND w.status='pendente' AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1");$q->execute([$id]);$ev=$q->fetch(PDO::FETCH_ASSOC);if(!$ev)return 'ignorado';
 $d=json_decode($ev['payload'],true,32,JSON_THROW_ON_ERROR);$payment=(string)($d['payment']['id']??'');
 $p=asaas_consultar_pagamento($pdo,(int)$ev['empresa_id'],(int)$ev['integracao_id'],$payment);
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("SELECT w.id FROM saas_webhook_entradas w JOIN saas_integracoes i ON i.id=w.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE w.id=? AND w.status='pendente' AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1 FOR UPDATE");$q->execute([$id]);if(!$q->fetchColumn()){$pdo->commit();return 'ignorado';}
 $q=$pdo->prepare("SELECT w.*,c.cliente_externo,m.valor valor_mensalidade,m.status status_mensalidade FROM saas_asaas_cobrancas w JOIN saas_asaas_clientes c ON c.id=w.cliente_id JOIN saas_mensalidades m ON m.id=w.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id WHERE c.integracao_id=? AND a.empresa_id=? AND w.cobranca_externa=? FOR UPDATE");$q->execute([$ev['integracao_id'],$ev['empresa_id'],$payment]);$r=$q->fetch(PDO::FETCH_ASSOC);
 $status='ignorado';$erro='Cobrança local não localizada.';
 if($r){
 $externo=$p['status']??null;
 $valido=is_string($externo)&&strlen($externo)<=80&&($p['customer']??null)===$r['cliente_externo']&&($p['externalReference']??null)===$r['referencia']&&($p['billingType']??null)===$r['forma']&&($p['dueDate']??null)===$r['vencimento']&&is_numeric($p['value']??null)&&round((float)$p['value']*100)===round((float)$r['valor']*100)&&round((float)$r['valor']*100)===round((float)$r['valor_mensalidade']*100);
 if(!$valido){$status='falhou';$erro='Dados da cobrança divergentes.';}
 else{
 $pdo->prepare("UPDATE saas_asaas_cobrancas SET status_externo=? WHERE id=?")->execute([$externo,$r['id']]);
 $status='processado';$erro=null;
 // Preserve original simulated ledger; exclude disputed or reversed amounts from reconciled totals.
 if($externo==='REFUNDED'){
 $pdo->prepare("UPDATE saas_asaas_conciliacoes SET status='estornado' WHERE cobranca_id=?")->execute([$r['id']]);
 }elseif(in_array($externo,['REFUND_REQUESTED','REFUND_IN_PROGRESS','PARTIALLY_REFUNDED','CHARGEBACK_REQUESTED','CHARGEBACK_DISPUTE','AWAITING_CHARGEBACK_REVERSAL'],true)||in_array($ev['tipo'],['PAYMENT_PARTIALLY_REFUNDED','PAYMENT_REFUND_IN_PROGRESS','PAYMENT_CHARGEBACK_REQUESTED','PAYMENT_CHARGEBACK_DISPUTE','PAYMENT_AWAITING_CHARGEBACK_REVERSAL'],true)){
 $pdo->prepare("UPDATE saas_asaas_conciliacoes SET status='divergente' WHERE cobranca_id=? AND status<>'estornado'")->execute([$r['id']]);
 $status='falhou';$erro='Estorno parcial ou contestação: revisão manual necessária.';
 }elseif(!empty($p['deleted'])){
 $pdo->prepare("UPDATE saas_asaas_cobrancas SET status='cancelada' WHERE id=? AND status='emitida'")->execute([$r['id']]);
 $pdo->prepare("UPDATE saas_asaas_conciliacoes SET status='divergente' WHERE cobranca_id=? AND status<>'estornado'")->execute([$r['id']]);
 }elseif($externo==='RECEIVED'&&empty($p['deleted'])){
 $data=$p['paymentDate']??'';if(!is_string($data)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$data)||!checkdate((int)substr($data,5,2),(int)substr($data,8,2),(int)substr($data,0,4)))throw new RuntimeException('Data inválida');
 $liquido=is_numeric($p['netValue']??null)?$p['netValue']:null;
 $pdo->prepare("INSERT INTO saas_asaas_conciliacoes(cobranca_id,evento_id,valor_recebido,valor_liquido,recebido_em,status) VALUES(?,?,?,?,?,'pendente') ON DUPLICATE KEY UPDATE cobranca_id=saas_asaas_conciliacoes.cobranca_id")->execute([$r['id'],$id,$r['valor'],$liquido,$data.' 00:00:00']);
 $pdo->prepare("UPDATE saas_asaas_cobrancas SET status='recebida' WHERE id=? AND status='emitida'")->execute([$r['id']]);
 }
 }
 }
 $pdo->prepare("UPDATE saas_webhook_entradas SET status=?,erro=?,processado_em=NOW() WHERE id=?")->execute([$status,$erro,$id]);$pdo->commit();return $status;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
