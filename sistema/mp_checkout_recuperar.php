<?php
require_once __DIR__.'/mp_checkout.php';
function mp_recuperar_checkout(PDO $pdo,int $empresa,int $integracao,string $ref,string $pref):bool{
 if(!preg_match('/^[A-Za-z0-9_-]{1,150}$/D',$pref))throw new InvalidArgumentException();
 $cfg=mp_config($pdo,$empresa,$integracao);
 $q=$pdo->prepare("SELECT p.* FROM saas_mp_pagamentos p JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id WHERE p.integracao_id=? AND a.empresa_id=? AND p.referencia=? AND p.forma='CHECKOUT' AND p.status IN ('incerto','processando') AND p.atualizado_em<DATE_SUB(NOW(),INTERVAL 2 MINUTE)");$q->execute([$integracao,$empresa,$ref]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)return false;
 $body='';$http=0;$inicio=microtime(true);$ok=false;
 try{
 $ch=curl_init($cfg['base_url'].'/checkout/preferences/'.rawurlencode($pref));if(!$ch)throw new RuntimeException();
 try{if(!curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['access_token'],'Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 if(curl_exec($ch)===false)throw new RuntimeException();$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);if($http!==200)return false;$p=json_decode($body,true,32,JSON_THROW_ON_ERROR);
 }finally{curl_close($ch);}
 $url=$p['sandbox_init_point']??'';$item=$p['items'][0]??[];
 if(($p['id']??null)!==$pref||($p['external_reference']??null)!==$ref||!is_string($url)||strlen($url)>2048||!mp_checkout_url($url)||count($p['items']??[])!==1||($item['currency_id']??null)!=='BRL'||(string)($item['id']??'')!==(string)$r['mensalidade_id']||(int)($item['quantity']??0)!==1||!is_numeric($item['unit_price']??null)||round((float)$item['unit_price']*100)!==round((float)$r['valor']*100))return false;
 $pdo->beginTransaction();try{
 $q=$pdo->prepare("UPDATE saas_mp_pagamentos SET status='emitido',erro=NULL WHERE id=? AND status IN ('incerto','processando')");$q->execute([$r['id']]);if($q->rowCount()!==1){$pdo->rollBack();return false;}
 $pdo->prepare('INSERT INTO saas_mp_checkout(pagamento_id,preferencia_externa,url_teste) VALUES(?,?,?)')->execute([$r['id'],$pref,$url]);$pdo->commit();$ok=true;return true;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 }finally{$pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES(?,'saida','mp.checkout_recuperar',?,?,?)")->execute([$integracao,$ok?'sucesso':'falha',$http?:null,(int)round((microtime(true)-$inicio)*1000)]);}
}
