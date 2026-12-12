<?php
require_once __DIR__.'/asaas_config.php';
function asaas_emitir(PDO $pdo,int $empresa,int $integracao,int $mensalidade,string $forma,bool $automatico=false):string{
 if(!in_array($forma,['PIX','BOLETO'],true))throw new RuntimeException('Forma inválida.');
 $cfg=asaas_config($pdo,$empresa,$integracao);
 $pdo->beginTransaction();
 try{
 if($automatico){$q=$pdo->prepare("SELECT forma,antecedencia_dias FROM saas_asaas_recorrencia WHERE integracao_id=? AND ativo=1 FOR UPDATE");$q->execute([$integracao]);$rec=$q->fetch(PDO::FETCH_ASSOC);if(!$rec||$rec['forma']!==$forma)throw new RuntimeException('Recorrência desativada ou alterada.');}
 $q=$pdo->prepare("SELECT c.id cliente_id,c.cliente_externo,m.valor,m.vencimento FROM saas_asaas_clientes c JOIN saas_integracoes i ON i.id=c.integracao_id JOIN empresas e ON e.id=i.empresa_id JOIN saas_assinaturas a ON a.empresa_id=e.id JOIN saas_mensalidades m ON m.assinatura_id=a.id WHERE i.id=? AND e.id=? AND e.ativo=1 AND i.provedor='asaas' AND i.ambiente='teste' AND c.status='sincronizado' AND c.cliente_externo IS NOT NULL AND a.status='ativa' AND m.id=? AND m.status='pendente' AND m.valor>0 AND m.vencimento>=CURDATE() FOR UPDATE");
 $q->execute([$integracao,$empresa,$mensalidade]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException('Mensalidade indisponível.');
 if($automatico){$hoje=(string)$pdo->query('SELECT CURDATE()')->fetchColumn();$limite=(new DateTimeImmutable($hoje))->modify('+'.min(30,(int)$rec['antecedencia_dias']).' days')->format('Y-m-d');if($r['vencimento']>$limite)throw new RuntimeException('Fora da antecedência.');}
 $b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);$ref=vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));
 $q=$pdo->prepare("INSERT INTO saas_asaas_cobrancas(cliente_id,mensalidade_id,referencia,forma,valor,vencimento,status) VALUES(?,?,?,?,?,?,'processando')");
 $q->execute([$r['cliente_id'],$mensalidade,$ref,$forma,$r['valor'],$r['vencimento']]);$id=(int)$pdo->lastInsertId();$pdo->commit();
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 $body='';$http=0;$external=null;$remote=null;$ch=null;
 try{
 $ch=curl_init($cfg['base_url'].'/payments');
 if(!$ch||!curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['customer'=>$r['cliente_externo'],'billingType'=>$forma,'value'=>(float)$r['valor'],'dueDate'=>$r['vencimento'],'externalReference'=>$ref,'description'=>'Mensalidade de teste'],JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['access_token: '.$cfg['api_key'],'Content-Type: application/json','User-Agent: SistemaAutomotivo/1.0'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$d=json_decode($body,true);
 if($ok!==false&&$http>=200&&$http<300&&is_string($d['id']??null)&&preg_match('/^pay_[A-Za-z0-9_]{1,95}$/D',$d['id'])&&($d['customer']??null)===$r['cliente_externo']&&($d['externalReference']??null)===$ref&&($d['billingType']??null)===$forma&&($d['dueDate']??null)===$r['vencimento']&&is_numeric($d['value']??null)&&round((float)$d['value']*100)===round((float)$r['valor']*100)){$external=$d['id'];$remote=substr((string)($d['status']??''),0,80);}
 }catch(Throwable $ex){}finally{if($ch)curl_close($ch);}
 $status=$external?'emitida':'incerto';
 $pdo->prepare("UPDATE saas_asaas_cobrancas SET cobranca_externa=?,status_externo=?,status=?,erro=? WHERE id=? AND status='processando'")->execute([$external,$remote,$status,$external?null:'Emissão não confirmada; não repetir.',$id]);
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,referencia) VALUES(?,'saida','asaas.cobranca.emitir',?,?,?)")->execute([$integracao,$external?'sucesso':'falha',$http?:null,$ref]);return $status;
}

function asaas_recuperar_cobranca(PDO $pdo,int $empresa,int $integracao,string $ref):bool{
 $cfg=asaas_config($pdo,$empresa,$integracao);
 $q=$pdo->prepare("SELECT w.id,w.valor,w.vencimento,w.forma,c.cliente_externo FROM saas_asaas_cobrancas w JOIN saas_asaas_clientes c ON c.id=w.cliente_id WHERE c.integracao_id=? AND w.referencia=? AND w.cobranca_externa IS NULL AND w.status IN ('incerto','processando','falhou') AND w.atualizado_em<DATE_SUB(NOW(),INTERVAL 2 MINUTE)");
 $q->execute([$integracao,$ref]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException('Cobrança indisponível.');
 $body='';$http=0;$ok=false;$ch=curl_init($cfg['base_url'].'/payments?'.http_build_query(['externalReference'=>$ref,'limit'=>2]));if(!$ch)throw new RuntimeException();
 try{
 if(!curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['access_token: '.$cfg['api_key'],'Accept: application/json','User-Agent: SistemaAutomotivo/1.0'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 $res=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$d=json_decode($body,true);
 if($res===false||$http!==200||!is_array($d['data']??null)||count($d['data'])!==1||($d['hasMore']??true)!==false)return false;
 $p=$d['data'][0];$external=$p['id']??null;
 if(!is_string($external)||!preg_match('/^pay_[A-Za-z0-9_]{1,95}$/D',$external)||($p['externalReference']??null)!==$ref||($p['customer']??null)!==$r['cliente_externo']||($p['billingType']??null)!==$r['forma']||($p['dueDate']??null)!==$r['vencimento']||!is_numeric($p['value']??null)||round((float)$p['value']*100)!==round((float)$r['valor']*100)||!is_string($p['status']??null)||strlen($p['status'])>80||!empty($p['deleted']))return false;
 $q=$pdo->prepare("UPDATE saas_asaas_cobrancas SET cobranca_externa=?,status_externo=?,status='emitida',erro=NULL WHERE id=? AND cobranca_externa IS NULL AND status IN ('incerto','processando','falhou')");$q->execute([$external,$p['status'],$r['id']]);$ok=$q->rowCount()===1;return $ok;
 }finally{curl_close($ch);$pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,referencia) VALUES(?,'saida','asaas.cobranca.recuperar',?,?,?)")->execute([$integracao,$ok?'sucesso':'falha',$http?:null,$ref]);}
}
