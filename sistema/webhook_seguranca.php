<?php
require_once __DIR__.'/integracao_crypto.php';
function webhook_assinar(string $corpo,string $segredo,int $timestamp):string{
 if(strlen($segredo)<32)throw new InvalidArgumentException('Segredo insuficiente.');
 return 'sha256='.hash_hmac('sha256',$timestamp.'.'.$corpo,$segredo);
}
function webhook_verificar(string $corpo,string $segredo,string $timestamp,string $assinatura):bool{
 if(strlen($corpo)>1048576||strlen($segredo)<32||!preg_match('/^[0-9]{10}$/D',$timestamp)||!preg_match('/^sha256=[a-f0-9]{64}$/D',$assinatura))return false;
 $ts=(int)$timestamp;
 if(abs(time()-$ts)>300)return false;
 return hash_equals(webhook_assinar($corpo,$segredo,$ts),$assinatura);
}
function webhook_segredo(PDO $pdo,int $empresa,int $integracao):string{
 $s=ler_credencial($pdo,$empresa,$integracao,'signing_secret');
 if(strlen($s)<32)throw new RuntimeException('Credencial indisponível.');
 return $s;
}
function webhook_destino_validar(string $url):array{
 if(strlen($url)>2048||!filter_var($url,FILTER_VALIDATE_URL))throw new InvalidArgumentException('URL inválida.');
 $p=parse_url($url);
 if(!$p||strtolower($p['scheme']??'')!=='https'||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||isset($p['query'])||($p['port']??443)!==443)throw new InvalidArgumentException('Destino inválido.');
 $host=strtolower($p['host']??'');
 if(!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D',$host)||strlen($host)>253)throw new InvalidArgumentException('Host inválido.');
 $ips=gethostbynamel($host);
 if(!$ips)throw new RuntimeException('DNS indisponível.');
 foreach($ips as $ip){
 if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)||preg_match('/^(0\.|100\.(?:6[4-9]|[7-9][0-9]|1[01][0-9]|12[0-7])\.|169\.254\.|192\.0\.0\.|192\.0\.2\.|198\.(?:18|19)\.|198\.51\.100\.|203\.0\.113\.|22[4-9]\.|23[0-9]\.|24[0-9]\.|25[0-5]\.)/',$ip))throw new RuntimeException('Endereço não permitido.');
 }
 // O transporte deve fixar este IP com CURLOPT_RESOLVE, usar IPv4,
 // desativar proxies e redirecionamentos e validar TLS.
 return ['host'=>$host,'ip'=>$ips[0],'url'=>$url];
}
