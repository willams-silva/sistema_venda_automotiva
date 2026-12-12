<?php
require dirname(__DIR__,2).'/sistema/conexao.php';
require dirname(__DIR__,2).'/sistema/api_auth.php';
require dirname(__DIR__,2).'/sistema/webhook_seguranca.php';
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){header('Allow: POST');api_resposta(405,['erro'=>'Método não permitido.']);}
if(getenv('SAAS_WEBHOOK_TEST_ENABLED')!=='1')api_resposta(503,['erro'=>'Serviço indisponível.']);
$id=filter_var($_GET['integracao']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id)api_resposta(404,['erro'=>'Integração indisponível.']);
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json')api_resposta(415,['erro'=>'Formato não suportado.']);
$stream=fopen('php://input','rb');
$body=stream_get_contents($stream,1048577);fclose($stream);
if($body===false||strlen($body)>1048576)api_resposta(413,['erro'=>'Evento muito grande.']);
try{
 $pdo=db();
 $q=$pdo->prepare("SELECT i.id,i.empresa_id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='webhook' AND i.ambiente='teste' AND i.ativo=1 AND e.ativo=1");
 $q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);
 if(!$r)api_resposta(404,['erro'=>'Integração indisponível.']);
 $secret=webhook_segredo($pdo,(int)$r['empresa_id'],(int)$r['id']);
 if(!webhook_verificar($body,$secret,(string)($_SERVER['HTTP_X_WEBHOOK_TIMESTAMP']??''),(string)($_SERVER['HTTP_X_WEBHOOK_SIGNATURE']??'')))api_resposta(401,['erro'=>'Assinatura inválida.']);
 try{$data=json_decode($body,true,32,JSON_THROW_ON_ERROR);}catch(JsonException $ex){api_resposta(400,['erro'=>'JSON inválido.']);}
 if(!is_array($data)||!is_string($data['id']??null)||!preg_match('/^[A-Za-z0-9_.:-]{1,190}$/D',$data['id'])||($data['tipo']??null)!=='teste.ping')api_resposta(422,['erro'=>'Evento inválido ou não suportado.']);
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT i.id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.ativo=1 AND e.ativo=1 AND i.provedor='webhook' AND i.ambiente='teste' FOR UPDATE");$q->execute([$id]);
 if(!$q->fetchColumn()){$pdo->rollBack();api_resposta(404,['erro'=>'Integração indisponível.']);}
 $q=$pdo->prepare('SELECT id,payload FROM saas_webhook_entradas WHERE integracao_id=? AND evento_externo=?');$q->execute([$id,$data['id']]);$old=$q->fetch(PDO::FETCH_ASSOC);
 if($old){$pdo->commit();if(!hash_equals(hash('sha256',$old['payload']),hash('sha256',$body)))api_resposta(409,['erro'=>'Identificador já utilizado.']);api_resposta(200,['status'=>'duplicado']);}
 $q=$pdo->prepare("INSERT INTO saas_webhook_entradas(integracao_id,evento_externo,tipo,payload) VALUES(?,?,?,?)");$q->execute([$id,$data['id'],$data['tipo'],$body]);
 $pdo->commit();api_resposta(202,['status'=>'recebido']);
}catch(Throwable $ex){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();api_resposta(503,['erro'=>'Serviço indisponível.']);}
