<?php
require_once __DIR__.'/integracao_status.php';
function api_resposta(int $status,array $dados):never{
 http_response_code($status);
 header('Content-Type: application/json; charset=utf-8');
 header('Cache-Control: no-store');
 header('X-Content-Type-Options: nosniff');
 echo json_encode($dados,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
 exit;
}
function api_autenticar(PDO $pdo,string $escopo,string $ambiente):array{
 if(!in_array($ambiente,['teste','producao'],true))api_resposta(503,['erro'=>'Ambiente indisponível.']);
 $header=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
 if(!is_string($header)||!preg_match('/^Bearer (auto_[a-f0-9]{64})$/iD',$header,$m)){
 header('WWW-Authenticate: Bearer');api_resposta(401,['erro'=>'Token obrigatório ou inválido.']);
 }
 try{
 $q=$pdo->prepare("SELECT t.id token_id,t.empresa_id,t.escopos,i.id integracao_id FROM saas_api_tokens t JOIN empresas e ON e.id=t.empresa_id AND e.ativo=1 JOIN saas_integracoes i ON i.empresa_id=t.empresa_id AND i.provedor='api' AND i.ambiente=? AND i.ativo=1 WHERE t.ambiente=i.ambiente AND t.token_hash=? AND t.revogado_em IS NULL AND t.expira_em>NOW()");
 $q->execute([$ambiente,hash('sha256',$m[1])]);$r=$q->fetch(PDO::FETCH_ASSOC);
 if(!$r){header('WWW-Authenticate: Bearer');api_resposta(401,['erro'=>'Acesso inválido ou indisponível.']);}
 if(!provedor_disponivel('api',$ambiente))api_resposta(503,['erro'=>'API indisponível.']);
 $s=json_decode($r['escopos'],true);
 if(!is_array($s)||!in_array($escopo,$s,true))api_resposta(403,['erro'=>'Permissão insuficiente.']);
 $q=$pdo->prepare('UPDATE saas_api_tokens SET ultimo_uso=NOW() WHERE id=? AND revogado_em IS NULL AND expira_em>NOW()');$q->execute([$r['token_id']]);
 return ['empresa_id'=>(int)$r['empresa_id'],'token_id'=>(int)$r['token_id'],'integracao_id'=>(int)$r['integracao_id'],'ambiente'=>$ambiente];
 }catch(Throwable $ex){api_resposta(503,['erro'=>'Serviço temporariamente indisponível.']);}
}
