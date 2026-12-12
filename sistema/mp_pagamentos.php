<?php
require_once __DIR__.'/mp_config.php';
function mp_uuid():string{
 $b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);return vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));
}
function mp_reservar(PDO $pdo,int $empresa,int $integracao,int $mensalidade,string $forma):array{
 if(!in_array($forma,['PIX','CARTAO','CHECKOUT'],true))throw new InvalidArgumentException('Forma inválida.');
 mp_config($pdo,$empresa,$integracao);
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("SELECT m.id,m.valor FROM saas_mensalidades m JOIN saas_assinaturas a ON a.id=m.assinatura_id JOIN empresas e ON e.id=a.empresa_id JOIN saas_integracoes i ON i.empresa_id=e.id WHERE m.id=? AND e.id=? AND i.id=? AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 AND a.status='ativa' AND m.status='pendente' AND m.valor>0 FOR UPDATE");
 $q->execute([$mensalidade,$empresa,$integracao]);$m=$q->fetch(PDO::FETCH_ASSOC);if(!$m)throw new RuntimeException('Mensalidade indisponível.');
 $q=$pdo->prepare("SELECT * FROM saas_mp_pagamentos WHERE integracao_id=? AND mensalidade_id=? FOR UPDATE");$q->execute([$integracao,$mensalidade]);$r=$q->fetch(PDO::FETCH_ASSOC);
 if($r){if($r['forma']!==$forma||$r['valor']!==$m['valor'])throw new RuntimeException('Reserva existente divergente.');$pdo->commit();return $r;}
 $pdo->prepare("INSERT INTO saas_mp_pagamentos(integracao_id,mensalidade_id,referencia,chave_idempotencia,forma,valor) VALUES(?,?,?,?,?,?)")->execute([$integracao,$mensalidade,mp_uuid(),mp_uuid(),$forma,$m['valor']]);
 $id=$pdo->lastInsertId();$q=$pdo->prepare('SELECT * FROM saas_mp_pagamentos WHERE id=?');$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);$pdo->commit();return $r;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
function mp_consultar_referencia(PDO $pdo,int $empresa,int $integracao,string $ref):array{
 if(!preg_match('/^[a-f0-9-]{36}$/D',$ref))throw new InvalidArgumentException();
 $cfg=mp_config($pdo,$empresa,$integracao);
 $q=$pdo->prepare("SELECT p.id FROM saas_mp_pagamentos p JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id WHERE p.integracao_id=? AND p.referencia=? AND a.empresa_id=?");$q->execute([$integracao,$ref,$empresa]);if(!$q->fetchColumn())throw new RuntimeException('Reserva não localizada.');
 $body='';$http=0;$inicio=microtime(true);
 try{
 $ch=curl_init($cfg['base_url'].'/v1/payments/search?'.http_build_query(['external_reference'=>$ref,'limit'=>2]));if(!$ch)throw new RuntimeException();
 try{
 if(!curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['access_token'],'Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 if(curl_exec($ch)===false)throw new RuntimeException('Consulta indisponível.');
 $http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);if($http!==200)throw new RuntimeException('Consulta recusada.');
 $d=json_decode($body,true,32,JSON_THROW_ON_ERROR);if(!isset($d['results'])||!is_array($d['results']))throw new RuntimeException('Resposta inválida.');
 return $d;
 }finally{curl_close($ch);}
 }finally{$pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES(?,'saida','mp.consultar_referencia',?,?,?)")->execute([$integracao,$http===200?'sucesso':'falha',$http?:null,(int)round((microtime(true)-$inicio)*1000)]);}
}
