<?php
require_once __DIR__.'/mp_config.php';
function mp_testar(PDO $pdo,int $empresa,int $integracao):int{
 $cfg=mp_config($pdo,$empresa,$integracao);$inicio=microtime(true);$http=0;$bytes=0;
 try{
 $ch=curl_init($cfg['base_url'].'/v1/payment_methods');if(!$ch)throw new RuntimeException();
 try{
 if(!curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['access_token'],'Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$bytes){$bytes+=strlen($chunk);return $bytes<=1048576?strlen($chunk):0;}]))throw new RuntimeException();
 if(curl_exec($ch)!==false)$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
 }finally{curl_close($ch);}
 return $http;
 }finally{
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES(?,'saida','mp.teste_conexao',?,?,?)")->execute([$integracao,$http===200?'sucesso':'falha',$http?:null,(int)round((microtime(true)-$inicio)*1000)]);
 }
}
