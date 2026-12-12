<?php
require_once __DIR__.'/whatsapp_modelos_meta.php';
function whatsapp_enviar_teste(PDO $pdo,int $empresa,int $integracao,string $telefone,array $modelo,array $parametros):string{
 if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'||getenv('SAAS_WHATSAPP_SEND_TEST_ENABLED')!=='1')throw new RuntimeException('Envio desabilitado.');
 $permitidos=array_map('trim',explode(',',getenv('SAAS_WHATSAPP_TEST_RECIPIENTS')?:''));
 if(!preg_match('/^\+[1-9][0-9]{7,14}$/D',$telefone)||!in_array($telefone,$permitidos,true))throw new RuntimeException('Destinatário não permitido.');
 $phone=ler_credencial($pdo,$empresa,$integracao,'phone_number_id');
 if(!preg_match('/^\d{5,30}$/D',$phone)||$phone!==getenv('SAAS_WHATSAPP_TEST_PHONE_NUMBER_ID'))throw new RuntimeException('Remetente não permitido.');
 whatsapp_validar_modelo($pdo,$empresa,$integracao,$modelo);
 $token=ler_credencial($pdo,$empresa,$integracao,'access_token');$version=getenv('SAAS_META_GRAPH_VERSION')?:'';
 if(!preg_match('/^v[0-9]{1,3}\.0$/D',$version)||!$token||preg_match('/[\x00-\x20\x7f]/',$token))throw new RuntimeException('Configuração inválida.');
 $campos=whatsapp_modelos_eventos()[$modelo['codigo']]??[];
 if(!$campos||count($parametros)!==count($campos))throw new RuntimeException('Parâmetros inválidos.');
 foreach($parametros as $p)if(($p['type']??null)!=='text'||!is_string($p['text']??null)||strlen($p['text'])>256||trim($p['text'])===''||preg_match('/[\x00-\x1f\x7f]/',$p['text']))throw new RuntimeException('Parâmetro inválido.');
 $payload=json_encode(['messaging_product'=>'whatsapp','to'=>substr($telefone,1),'type'=>'template','template'=>['name'=>$modelo['nome_meta'],'language'=>['code'=>$modelo['idioma']],'components'=>[['type'=>'body','parameters'=>array_values($parametros)]]]],JSON_THROW_ON_ERROR);
 $body='';$ch=curl_init('https://graph.facebook.com/'.$version.'/'.$phone.'/messages');$start=microtime(true);
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Content-Type: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]);
 $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);$data=json_decode($body,true);$mid=$data['messages'][0]['id']??null;
 $success=$ok!==false&&$http>=200&&$http<300&&is_string($mid)&&preg_match('/^wamid\.[A-Za-z0-9_+=\/-]{1,249}$/D',$mid);
 try{$pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES (?,'saida','whatsapp.envio_teste',?,?,?)")->execute([$integracao,$success?'sucesso':'falha',$http?:null,(int)round((microtime(true)-$start)*1000)]);}catch(Throwable $ex){error_log('Falha no log WhatsApp');}
 if(!$success)throw new RuntimeException('Resultado de envio não confirmado.');
 return $mid;
}
