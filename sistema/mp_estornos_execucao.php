<?php
require_once __DIR__.'/mp_estornos.php';
require_once __DIR__.'/mp_config.php';
function mp_executar_estorno(PDO $pdo,int $empresa,int $integracao,int $operacao):string{
 if(getenv('SAAS_MP_TEST_ENABLED')!=='1'||getenv('SAAS_MP_ESTORNOS_SANDBOX_ENABLED')!=='1')throw new RuntimeException('Teste desabilitado.');
 $cfg=mp_config($pdo,$empresa,$integracao);
 $sql="SELECT s.*,p.pagamento_externo,p.referencia,p.valor total FROM saas_mp_estornos_sandbox s JOIN saas_mp_pagamentos p ON p.id=s.pagamento_id JOIN saas_integracoes i ON i.id=p.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE s.id=? AND i.id=? AND e.id=? AND e.ativo=1 AND i.provedor='mercado_pago' AND i.ambiente='teste' AND s.status='pendente'";
 $q=$pdo->prepare($sql);$q->execute([$operacao,$integracao,$empresa]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException('Operação indisponível.');
 $id=(string)$r['pagamento_externo'];if(!preg_match('/^\d{1,100}$/D',$id))throw new RuntimeException('Pagamento inválido.');
 $p=mp_consultar_pagamento($pdo,$empresa,$integracao,$id);
 $cent=static fn($v)=>is_numeric($v)?(int)round((float)$v*100):null;
 $total=$cent($p['transaction_amount']??null);$ref=$cent($p['transaction_amount_refunded']??null);$v=$cent($r['valor']);
 if(($p['live_mode']??null)!==false||($p['external_reference']??null)!==$r['referencia']||($p['currency_id']??null)!=='BRL'||$total===null||$total!==$cent($r['total'])||$ref===null||$ref<0||$ref>$total)throw new RuntimeException('Dados divergentes.');
 $cancel=$r['tipo']==='cancelamento';
 if($cancel){if(!in_array($p['status']??null,['pending','in_process'],true)||$ref!==0)throw new RuntimeException('Cancelamento indisponível.');}
 else{if(($p['status']??null)!=='approved'||$v===null||$v<=0||$v>$total-$ref||($r['tipo']==='estorno_total'&&$v!==$total-$ref)||($r['tipo']==='estorno_parcial'&&$v===$total-$ref))throw new RuntimeException('Saldo alterado.');}
 $q=$pdo->prepare("UPDATE saas_mp_estornos_sandbox SET status='processando' WHERE id=? AND status='pendente'");$q->execute([$operacao]);if($q->rowCount()!==1)throw new RuntimeException('Operação já iniciada.');
 try{
 $url='https://api.mercadopago.com/v1/payments/'.$id.($cancel?'':'/refunds');
 $body=json_encode($cancel?['status'=>'cancelled']:['amount'=>$v/100],JSON_THROW_ON_ERROR);
 $ch=curl_init($url);$raw='';
 curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>$cancel?'PUT':'POST',CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['access_token'],'Content-Type: application/json','X-Idempotency-Key: '.$r['chave_idempotencia']],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$raw){if(strlen($raw)+strlen($chunk)>1048576)return 0;$raw.=$chunk;return strlen($chunk);}]);
 $ok=curl_exec($ch);$http=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if(!$ok||$http<200||$http>=300)throw new RuntimeException('Resultado não confirmado.');
 $d=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
 if($cancel){if((string)($d['id']??'')!==$id||($d['status']??null)!=='cancelled'||($d['live_mode']??null)!==false)throw new RuntimeException();$externo=$id;}
 else{$externo=(string)($d['id']??'');if(!preg_match('/^\d{1,100}$/D',$externo)||(string)($d['payment_id']??'')!==$id||$cent($d['amount']??null)!==$v||($d['status']??null)!=='approved')throw new RuntimeException();}
 $pdo->prepare("UPDATE saas_mp_estornos_sandbox SET status='confirmado',operacao_externa=?,erro=NULL WHERE id=? AND status='processando'")->execute([$externo,$operacao]);return 'confirmado';
 }catch(Throwable $ex){$pdo->prepare("UPDATE saas_mp_estornos_sandbox SET status='incerto',erro='Resultado externo não confirmado; verificar antes de repetir.' WHERE id=? AND status='processando'")->execute([$operacao]);return 'incerto';}
}
