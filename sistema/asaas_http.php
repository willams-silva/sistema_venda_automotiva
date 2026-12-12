<?php
require_once __DIR__.'/asaas_config.php';
function asaas_testar(PDO $pdo,int $empresa,int $integracao):int{
 $cfg=asaas_config($pdo,$empresa,$integracao);
 $ch=curl_init($cfg['base_url'].'/customers?limit=1');
 if(!$ch)throw new RuntimeException('Transporte indisponível.');
 $start=microtime(true);$http=null;$ok=false;$bytes=0;
 try{
 if(!curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['access_token: '.$cfg['api_key'],'Accept: application/json','User-Agent: SistemaAutomotivo/1.0'],CURLOPT_HTTPGET=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$bytes){$bytes+=strlen($chunk);return $bytes<=1048576?strlen($chunk):0;}]))throw new RuntimeException('Configuração HTTP indisponível.');
 $result=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$ok=$result!==false&&$http===200;
 return $ok?200:($http===200?0:$http);
 }finally{
 curl_close($ch);
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES(?,'saida','asaas.teste_conexao',?,?,?)")->execute([$integracao,$ok?'sucesso':'falha',$http?:null,(int)((microtime(true)-$start)*1000)]);
 }
}
