<?php
require dirname(__DIR__,2).'/sistema/conexao.php';
require_once dirname(__DIR__,2).'/sistema/integracao_crypto.php';
function respostaAsaas(int $status,array $data):never{
 http_response_code($status);header('Content-Type: application/json');header('Cache-Control: no-store');echo json_encode($data);exit;
}
if($_SERVER['REQUEST_METHOD']!=='POST')respostaAsaas(405,['erro'=>'Método inválido']);
if(getenv('SAAS_ASAAS_TEST_ENABLED')!=='1'||getenv('SAAS_ASAAS_WEBHOOK_ENABLED')!=='1')respostaAsaas(503,['erro'=>'Indisponível']);
$id=filter_var($_GET['integracao']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)respostaAsaas(404,['erro'=>'Indisponível']);
$token=$_SERVER['HTTP_ASAAS_ACCESS_TOKEN']??'';
if(!is_string($token)||strlen($token)<32||strlen($token)>512)respostaAsaas(401,['erro'=>'Não autorizado']);
$pdo=null;
try{
 $pdo=db();$q=$pdo->prepare("SELECT i.empresa_id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1");$q->execute([$id]);$empresa=$q->fetchColumn();if(!$empresa)respostaAsaas(404,['erro'=>'Indisponível']);
 $secret=ler_credencial($pdo,(int)$empresa,(int)$id,'webhook_token');if(strlen($secret)<32||!hash_equals($secret,$token))respostaAsaas(401,['erro'=>'Não autorizado']);
 if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')respostaAsaas(415,['erro'=>'Formato inválido']);
 $body=file_get_contents('php://input',false,null,0,1048577);if($body===false||strlen($body)>1048576)respostaAsaas(413,['erro'=>'Limite excedido']);
 $d=json_decode($body,true,32);$event=$d['id']??null;$tipo=$d['event']??null;
 if(!is_string($event)||!preg_match('/^[A-Za-z0-9_.:-]{1,190}$/D',$event)||!is_string($tipo)||!preg_match('/^PAYMENT_[A-Z_]{1,100}$/D',$tipo))respostaAsaas(400,['erro'=>'Evento inválido']);
 $allowed=['PAYMENT_CREATED','PAYMENT_UPDATED','PAYMENT_CONFIRMED','PAYMENT_RECEIVED','PAYMENT_OVERDUE','PAYMENT_DELETED','PAYMENT_RESTORED','PAYMENT_REFUNDED','PAYMENT_PARTIALLY_REFUNDED','PAYMENT_REFUND_IN_PROGRESS','PAYMENT_CHARGEBACK_REQUESTED','PAYMENT_CHARGEBACK_DISPUTE','PAYMENT_AWAITING_CHARGEBACK_REVERSAL'];
 if(!in_array($tipo,$allowed,true))respostaAsaas(200,['status'=>'ignorado']);
 $payment=$d['payment']['id']??null;if(!is_string($payment)||!preg_match('/^pay_[A-Za-z0-9_]{1,95}$/D',$payment))respostaAsaas(400,['erro'=>'Pagamento inválido']);
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT i.id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.empresa_id=? AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1 FOR UPDATE");$q->execute([$id,$empresa]);if(!$q->fetchColumn())throw new RuntimeException();
 $current=ler_credencial($pdo,(int)$empresa,(int)$id,'webhook_token');if(!hash_equals($current,$token)){$pdo->rollBack();respostaAsaas(401,['erro'=>'Não autorizado']);}
 $q=$pdo->prepare("SELECT id FROM saas_webhook_entradas WHERE integracao_id=? AND evento_externo=?");$q->execute([$id,$event]);if($q->fetchColumn()){$pdo->commit();respostaAsaas(200,['status'=>'duplicado']);}
 // Keep only fields required for later verification; never trust payload for settlement.
 $payload=json_encode(['id'=>$event,'event'=>$tipo,'payment'=>['id'=>$payment]],JSON_THROW_ON_ERROR);
 $pdo->prepare("INSERT INTO saas_webhook_entradas(integracao_id,evento_externo,tipo,payload,status) VALUES(?,?,?,?,'pendente')")->execute([$id,$event,$tipo,$payload]);
 $pdo->commit();respostaAsaas(200,['status'=>'recebido']);
}catch(Throwable $ex){if($pdo&&$pdo->inTransaction())$pdo->rollBack();respostaAsaas(503,['erro'=>'Indisponível']);}
