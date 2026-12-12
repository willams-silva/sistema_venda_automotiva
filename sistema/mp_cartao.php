<?php
require_once __DIR__.'/mp_pagamentos.php';
function mp_emitir_cartao(PDO $pdo,int $empresa,int $integracao,int $mensalidade,string $email,string $token,string $metodo,int $parcelas):string{
 if(!preg_match('/^[A-Za-z0-9_-]{8,256}$/D',$token)||!preg_match('/^[a-z0-9_]{2,40}$/D',$metodo)||$metodo==='pix'||$parcelas<1||$parcelas>12)throw new InvalidArgumentException('Dados inválidos.');
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254)throw new InvalidArgumentException('Email inválido.');
 $cfg=mp_config($pdo,$empresa,$integracao);
 $r=mp_reservar($pdo,$empresa,$integracao,$mensalidade,'CARTAO');
 $q=$pdo->prepare("UPDATE saas_mp_pagamentos SET status='processando' WHERE id=? AND status='pendente'");$q->execute([$r['id']]);if(!$q->rowCount())return 'existente';
 $http=0;$body='';$inicio=microtime(true);$status='incerto';$externo=null;$id=null;
 try{
 $payload=json_encode(['transaction_amount'=>(float)$r['valor'],'description'=>'Mensalidade de teste','payment_method_id'=>$metodo,'token'=>$token,'installments'=>$parcelas,'payer'=>['email'=>$email],'external_reference'=>$r['referencia']],JSON_THROW_ON_ERROR);
 $ch=curl_init($cfg['base_url'].'/v1/payments');if(!$ch)throw new RuntimeException();
 try{
 if(!curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['access_token'],'Content-Type: application/json','Accept: application/json','X-Idempotency-Key: '.$r['chave_idempotencia']],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 if(curl_exec($ch)===false)throw new RuntimeException();
 $http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
 if(in_array($http,[200,201],true)){
 $p=json_decode($body,true,32,JSON_THROW_ON_ERROR);$pid=(string)($p['id']??'');
 if(($p['live_mode']??null)!==false||($p['payment_type_id']??null)!=='credit_card'||!preg_match('/^[0-9]{1,100}$/D',$pid)||($p['external_reference']??null)!==$r['referencia']||($p['payment_method_id']??null)!==$metodo||($p['currency_id']??null)!=='BRL'||!is_numeric($p['transaction_amount']??null)||round((float)$p['transaction_amount']*100)!==round((float)$r['valor']*100)||!is_string($p['status']??null)||strlen($p['status'])>80)throw new RuntimeException();
 $id=$pid;$externo=$p['status'];$status='emitido';
 }
 }finally{curl_close($ch);}
 }catch(Throwable $ex){$status='incerto';}
 $pdo->prepare("UPDATE saas_mp_pagamentos SET status=?,pagamento_externo=?,status_externo=?,erro=? WHERE id=? AND status='processando'")->execute([$status,$id,$externo,$status==='incerto'?'Resultado não confirmado; consultar referência antes de nova emissão.':null,$r['id']]);
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES(?,'saida','mp.emitir_cartao',?,?,?)")->execute([$integracao,$status==='emitido'?'sucesso':'falha',$http?:null,(int)round((microtime(true)-$inicio)*1000)]);
 return $status;
}
