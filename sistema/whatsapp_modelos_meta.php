<?php
require_once __DIR__.'/whatsapp_config.php';
require_once __DIR__.'/whatsapp_modelos.php';
function whatsapp_validar_modelo(PDO $pdo,int $empresa,int $integracao,array $modelo):string{
 if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'||!extension_loaded('curl'))throw new RuntimeException('Teste indisponível.');
 $q=$pdo->prepare("SELECT i.id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND e.id=? AND e.ativo=1 AND i.provedor='whatsapp' AND i.ambiente='teste'");$q->execute([$integracao,$empresa]);if(!$q->fetchColumn())throw new RuntimeException('Integração indisponível.');
 $token=ler_credencial($pdo,$empresa,$integracao,'access_token');$waba=ler_credencial($pdo,$empresa,$integracao,'waba_id');$version=getenv('SAAS_META_GRAPH_VERSION')?:'';
 $campos=whatsapp_modelos_eventos()[$modelo['codigo']]??null;
 if(!$campos||!preg_match('/^v[0-9]{1,3}\.0$/D',$version)||!preg_match('/^\d{5,30}$/D',$waba)||!$token||preg_match('/[\x00-\x20\x7f]/',$token))throw new RuntimeException('Configuração inválida.');
 $after='';$matches=[];
 for($i=0;$i<10;$i++){
 $params=['fields'=>'name,language,status,components,parameter_format','name'=>$modelo['nome_meta'],'limit'=>100];if($after!=='')$params['after']=$after;
 $body='';$ch=curl_init('https://graph.facebook.com/'.$version.'/'.$waba.'/message_templates?'.http_build_query($params));$start=microtime(true);
 curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]);
 $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);$data=json_decode($body,true);$success=$ok!==false&&$http===200&&is_array($data['data']??null)&&!isset($data['error']);
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES (?,'saida','whatsapp.validar_modelo',?,?,?)")->execute([$integracao,$success?'sucesso':'falha',$http?:null,(int)round((microtime(true)-$start)*1000)]);
 if(!$success)throw new RuntimeException('Consulta indisponível.');
 foreach($data['data'] as $m)if(($m['name']??null)===$modelo['nome_meta']&&($m['language']??null)===$modelo['idioma'])$matches[]=$m;
 if(empty($data['paging']['next']))break;
 $after=(string)($data['paging']['cursors']['after']??'');if($after===''||$i===9)throw new RuntimeException('Consulta incompleta.');
 }
 if(count($matches)!==1)throw new RuntimeException('Modelo não identificado de forma única.');
 $m=$matches[0];if(($m['status']??null)!=='APPROVED'||($m['parameter_format']??'POSITIONAL')!=='POSITIONAL')throw new RuntimeException('Modelo não aprovado ou incompatível.');
 $texto=null;foreach($m['components']??[] as $c){$tipo=$c['type']??'';if($tipo==='BODY'&&$texto===null&&is_string($c['text']??null))$texto=$c['text'];elseif($tipo==='FOOTER'&&is_string($c['text']??null)&&!str_contains($c['text'],'{{'))continue;else throw new RuntimeException('Componente não suportado.');}
 if($texto===null)throw new RuntimeException('Corpo ausente.');
 preg_match_all('/\{\{([1-9][0-9]*)\}\}/',$texto,$vars);$resto=preg_replace('/\{\{[1-9][0-9]*\}\}/','',$texto);
 if(str_contains($resto,'{{')||str_contains($resto,'}}')||array_values(array_unique(array_map('intval',$vars[1])))!==range(1,count($campos)))throw new RuntimeException('Parâmetros incompatíveis.');
 return $texto;
}
