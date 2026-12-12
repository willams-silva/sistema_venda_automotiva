<?php
require dirname(__DIR__,2).'/sistema/conexao.php';
require_once dirname(__DIR__,2).'/sistema/integracao_crypto.php';
header('Cache-Control: no-store');
function wa_responder(int $status,string $body=''):never{http_response_code($status);header('Content-Type: text/plain; charset=utf-8');echo $body;exit;}
if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'||getenv('SAAS_WHATSAPP_WEBHOOK_TEST_ENABLED')!=='1')wa_responder(404);
$id=filter_var($_GET['integracao']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)wa_responder(404);
try{
 $pdo=db();$q=$pdo->prepare("SELECT i.id,i.empresa_id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='whatsapp' AND i.ambiente='teste' AND e.ativo=1");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)wa_responder(404);
 $empresa=(int)$r['empresa_id'];$phone=ler_credencial($pdo,$empresa,$id,'phone_number_id');$waba=ler_credencial($pdo,$empresa,$id,'waba_id');
 if($phone!==getenv('SAAS_WHATSAPP_TEST_PHONE_NUMBER_ID'))wa_responder(403);
 if($_SERVER['REQUEST_METHOD']==='GET'){
 $token=ler_credencial($pdo,$empresa,$id,'verify_token');$challenge=$_GET['hub_challenge']??'';
 if(($_GET['hub_mode']??'')!=='subscribe'||!is_string($_GET['hub_verify_token']??null)||!hash_equals($token,$_GET['hub_verify_token'])||!is_string($challenge)||!preg_match('/^\d{1,100}$/D',$challenge))wa_responder(403);
 wa_responder(200,$challenge);
 }
 if($_SERVER['REQUEST_METHOD']!=='POST'){header('Allow: GET, POST');wa_responder(405);}
 $body=file_get_contents('php://input',false,null,0,1048577);if($body===false||strlen($body)>1048576)wa_responder(413);
 $secret=ler_credencial($pdo,$empresa,$id,'app_secret');$sig=$_SERVER['HTTP_X_HUB_SIGNATURE_256']??'';
 if(!hash_equals('sha256='.hash_hmac('sha256',$body,$secret),$sig))wa_responder(403);
 $data=json_decode($body,true,32,JSON_THROW_ON_ERROR);if(($data['object']??null)!=='whatsapp_business_account')wa_responder(200,'OK');
 $pdo->beginTransaction();
 foreach($data['entry']??[] as $entry){
 if((string)($entry['id']??'')!==$waba)continue;
 foreach($entry['changes']??[] as $change){
 $v=$change['value']??[];if(($change['field']??'')!=='messages'||(string)($v['metadata']['phone_number_id']??'')!==$phone)continue;
 foreach($v['statuses']??[] as $s){
 $mid=$s['id']??'';$status=$s['status']??'';$recipient=$s['recipient_id']??'';
 if(!is_string($mid)||strlen($mid)>255||!is_string($recipient)||!preg_match('/^[1-9][0-9]{7,14}$/D',$recipient)||!in_array($status,['sent','delivered','read','failed'],true))continue;
 $map=['sent'=>'enviado','delivered'=>'entregue','read'=>'lido','failed'=>'falhou'];$next=$map[$status];
 $q=$pdo->prepare("SELECT v.id,v.status FROM saas_whatsapp_envios v JOIN saas_whatsapp_contatos c ON c.id=v.contato_id AND c.integracao_id=v.integracao_id WHERE v.integracao_id=? AND v.mensagem_externa=? AND c.telefone=? FOR UPDATE");$q->execute([$id,$mid,'+'.$recipient]);$msg=$q->fetch(PDO::FETCH_ASSOC);if(!$msg)continue;
 $allowed=['enviado'=>['entregue','lido','falhou'],'entregue'=>['lido'],'incerto'=>['enviado','entregue','lido','falhou'],'falhou'=>['entregue','lido']];
 if(!in_array($next,$allowed[$msg['status']]??[],true))continue;
 $pdo->prepare("UPDATE saas_whatsapp_envios SET status=?,erro=? WHERE id=?")->execute([$next,$next==='falhou'?'Falha informada pela Meta':null,$msg['id']]);
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,referencia) VALUES (?,'entrada',?,'sucesso',200,?)")->execute([$id,'whatsapp.status.'.$status,(string)$msg['id']]);
 }
 }
 }
 $pdo->commit();wa_responder(200,'OK');
}catch(JsonException $ex){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();wa_responder(400);}
catch(Throwable $ex){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();error_log('WhatsApp webhook: falha de processamento');wa_responder(503);}
