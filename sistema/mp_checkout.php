<?php
require_once __DIR__.'/mp_pagamentos.php';
function mp_checkout_url(string $url):bool{
 $p=parse_url($url);return is_array($p)&&($p['scheme']??'')==='https'&&in_array(strtolower($p['host']??''),['sandbox.mercadopago.com.br','sandbox.mercadopago.com'],true)&&!isset($p['user'],$p['pass'])&&!isset($p['user'])&&!isset($p['pass'])&&(!isset($p['port'])||$p['port']===443);
}
function mp_criar_checkout(PDO $pdo,int $empresa,int $integracao,int $mensalidade):string{
 $cfg=mp_config($pdo,$empresa,$integracao);
 $r=mp_reservar($pdo,$empresa,$integracao,$mensalidade,'CHECKOUT');
 $q=$pdo->prepare("UPDATE saas_mp_pagamentos SET status='processando' WHERE id=? AND status='pendente'");$q->execute([$r['id']]);if(!$q->rowCount())return 'existente';
 $http=0;$body='';$inicio=microtime(true);$status='incerto';
 try{
 $base='https://detailed-tan-moose-07.hostingersite.com/sistema/mp_checkout_retorno.php?tipo=';
 $payload=json_encode(['items'=>[['id'=>(string)$mensalidade,'title'=>'Mensalidade de teste','quantity'=>1,'currency_id'=>'BRL','unit_price'=>(float)$r['valor']]],'external_reference'=>$r['referencia'],'back_urls'=>['success'=>$base.'sucesso','failure'=>$base.'falha','pending'=>$base.'pendente']],JSON_THROW_ON_ERROR);
 $ch=curl_init($cfg['base_url'].'/checkout/preferences');if(!$ch)throw new RuntimeException();
 try{
 if(!curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['access_token'],'Content-Type: application/json','Accept: application/json','X-Idempotency-Key: '.$r['chave_idempotencia']],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 if(curl_exec($ch)===false)throw new RuntimeException();$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
 if(!in_array($http,[200,201],true))throw new RuntimeException();
 $p=json_decode($body,true,32,JSON_THROW_ON_ERROR);$pref=$p['id']??'';$url=$p['sandbox_init_point']??'';$item=$p['items'][0]??[];
 if(!is_string($pref)||!preg_match('/^[A-Za-z0-9_-]{1,150}$/D',$pref)||!is_string($url)||strlen($url)>2048||!mp_checkout_url($url)||($p['external_reference']??null)!==$r['referencia']||count($p['items']??[])!==1||($item['currency_id']??null)!=='BRL'||(int)($item['quantity']??0)!==1||!is_numeric($item['unit_price']??null)||round((float)$item['unit_price']*100)!==round((float)$r['valor']*100))throw new RuntimeException();
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("UPDATE saas_mp_pagamentos SET status='emitido',erro=NULL WHERE id=? AND status='processando'");$q->execute([$r['id']]);if($q->rowCount()!==1)throw new RuntimeException();
 $pdo->prepare('INSERT INTO saas_mp_checkout(pagamento_id,preferencia_externa,url_teste) VALUES(?,?,?)')->execute([$r['id'],$pref,$url]);$pdo->commit();$status='emitido';
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 }finally{curl_close($ch);}
 }catch(Throwable $ex){$pdo->prepare("UPDATE saas_mp_pagamentos SET status='incerto',erro='Preferência não confirmada; não emitir novamente.' WHERE id=? AND status='processando'")->execute([$r['id']]);}
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES(?,'saida','mp.checkout',?,?,?)")->execute([$integracao,$status==='emitido'?'sucesso':'falha',$http?:null,(int)round((microtime(true)-$inicio)*1000)]);
 return $status;
}
