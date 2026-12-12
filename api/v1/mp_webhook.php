<?php
require dirname(__DIR__,2).'/sistema/conexao.php';
require dirname(__DIR__,2).'/sistema/integracao_crypto.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
function mp_hook_reply(int $code):never{http_response_code($code);echo json_encode(['ok'=>$code===200]);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')mp_hook_reply(405);
if(getenv('SAAS_MP_TEST_ENABLED')!=='1'||getenv('SAAS_MP_WEBHOOK_ENABLED')!=='1')mp_hook_reply(503);
$id=filter_var($_GET['integracao']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)mp_hook_reply(400);
$payment=$_GET['data_id']??'';if(!is_string($payment)||!preg_match('/^[0-9]{1,100}$/D',$payment))mp_hook_reply(400);
$request=$_SERVER['HTTP_X_REQUEST_ID']??'';$sig=$_SERVER['HTTP_X_SIGNATURE']??'';
if(!preg_match('/^[A-Za-z0-9_-]{1,190}$/D',$request)||strlen($sig)>512)mp_hook_reply(401);
$parts=[];foreach(explode(',',$sig) as $part){$kv=explode('=',trim($part),2);if(count($kv)!==2||isset($parts[$kv[0]]))mp_hook_reply(401);$parts[$kv[0]]=$kv[1];}
$ts=$parts['ts']??'';$v1=$parts['v1']??'';
if(!preg_match('/^[0-9]{10,13}$/D',$ts)||!preg_match('/^[a-f0-9]{64}$/D',$v1))mp_hook_reply(401);
$seconds=strlen($ts)===13?intdiv((int)$ts,1000):(int)$ts;if(abs(time()-$seconds)>300)mp_hook_reply(401);
$body=file_get_contents('php://input',false,null,0,1048577);if($body===false||strlen($body)>1048576)mp_hook_reply(413);
try{
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("SELECT i.empresa_id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 FOR UPDATE");$q->execute([$id]);$empresa=$q->fetchColumn();if(!$empresa){$pdo->rollBack();mp_hook_reply(404);}
 $secret=ler_credencial($pdo,(int)$empresa,$id,'webhook_secret');
 $manifest='id:'.$payment.';request-id:'.$request.';ts:'.$ts.';';
 if(strlen($secret)<32||!hash_equals(hash_hmac('sha256',$manifest,$secret),$v1)){$pdo->rollBack();mp_hook_reply(401);}
 $d=json_decode($body,true,32,JSON_THROW_ON_ERROR);
 if(!is_array($d)||($d['type']??null)!=='payment'||(string)($d['data']['id']??'')!==$payment||($d['live_mode']??null)!==false){$pdo->rollBack();mp_hook_reply(400);}
 // Deduplicate the authenticated manifest rather than trusting unsigned body event identifiers.
 $evento=hash('sha256',$manifest);
 $payload=json_encode(['payment_id'=>$payment],JSON_THROW_ON_ERROR);
 $pdo->prepare("INSERT INTO saas_webhook_entradas(integracao_id,evento_externo,tipo,payload) VALUES(?,?,'mp.payment',?) ON DUPLICATE KEY UPDATE id=id")->execute([$id,$evento,$payload]);
 $pdo->commit();mp_hook_reply(200);
}catch(Throwable $ex){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();mp_hook_reply(503);}
