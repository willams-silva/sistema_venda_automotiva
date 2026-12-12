<?php
require_once __DIR__.'/integracao_crypto.php';
function whatsapp_testar(PDO $pdo,int $empresa,int $integracao):array{
 if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'||!extension_loaded('curl'))throw new RuntimeException('Teste indisponível.');
 $q=$pdo->prepare("SELECT i.id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND e.id=? AND e.ativo=1 AND i.provedor='whatsapp' AND i.ambiente='teste'");$q->execute([$integracao,$empresa]);if(!$q->fetchColumn())throw new RuntimeException('Integração indisponível.');
 $token=ler_credencial($pdo,$empresa,$integracao,'access_token');$phone=ler_credencial($pdo,$empresa,$integracao,'phone_number_id');$waba=ler_credencial($pdo,$empresa,$integracao,'waba_id');
 $version=getenv('SAAS_META_GRAPH_VERSION')?:'';
 if(!preg_match('/^v[0-9]{1,3}\.0$/D',$version)||!preg_match('/^\d{5,30}$/D',$phone)||!preg_match('/^\d{5,30}$/D',$waba)||!$token||preg_match('/[\x00-\x20\x7f]/',$token))throw new RuntimeException('Configuração inválida.');
 $get=static function(string $path)use($token,$version,$pdo,$integracao):array{
 $start=microtime(true);$body='';$ch=curl_init('https://graph.facebook.com/'.$version.'/'.$path);
 curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]);
 $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);$data=json_decode($body,true);$success=$ok!==false&&$http===200&&is_array($data)&&!isset($data['error']);
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES (?,'saida','whatsapp.teste_conexao',?,?,?)")->execute([$integracao,$success?'sucesso':'falha',$http?:null,(int)round((microtime(true)-$start)*1000)]);
 if(!$success)throw new RuntimeException('Consulta à Meta não concluída.');return $data;
 };
 $number=$get($phone.'?fields=id,display_phone_number,verified_name');if((string)($number['id']??'')!==$phone)throw new RuntimeException('Número divergente.');
 $after='';$found=false;
 for($i=0;$i<10;$i++){
 $list=$get($waba.'/phone_numbers?fields=id&limit=100'.($after!==''?'&after='.rawurlencode($after):''));
 foreach($list['data']??[] as $item)if((string)($item['id']??'')===$phone){$found=true;break 2;}
 if(empty($list['paging']['next']))break;
 $after=(string)($list['paging']['cursors']['after']??'');if($after==='')break;
 }
 if(!$found)throw new RuntimeException('Vínculo com a conta Business não confirmado.');
 return ['numero'=>(string)($number['display_phone_number']??''),'nome'=>(string)($number['verified_name']??''),'waba'=>$waba];
}
