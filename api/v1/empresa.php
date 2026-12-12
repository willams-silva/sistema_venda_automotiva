<?php
require dirname(__DIR__,2).'/sistema/conexao.php';
require dirname(__DIR__,2).'/sistema/api_auth.php';
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){header('Allow: GET');api_resposta(405,['erro'=>'Método não permitido.']);}
try{
 $pdo=db();$ctx=api_autenticar($pdo,'empresa:ler','teste');
 $janela=(int)floor(time()/60);
 $pdo->beginTransaction();
 $q=$pdo->prepare('INSERT INTO saas_api_limites(token_id,janela,total) VALUES(?,?,1) ON DUPLICATE KEY UPDATE total=LEAST(total+1,61)');$q->execute([$ctx['token_id'],$janela]);
 $q=$pdo->prepare('SELECT total FROM saas_api_limites WHERE token_id=? AND janela=?');$q->execute([$ctx['token_id'],$janela]);$total=(int)$q->fetchColumn();$pdo->commit();
 if($total>60){header('Retry-After: '.(60-time()%60));api_resposta(429,['erro'=>'Limite de requisições excedido.']);}
 $q=$pdo->prepare('SELECT id,nome FROM empresas WHERE id=? AND ativo=1');$q->execute([$ctx['empresa_id']]);$empresa=$q->fetch(PDO::FETCH_ASSOC);
 if(!$empresa)api_resposta(403,['erro'=>'Empresa indisponível.']);
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status) VALUES(?,'entrada','empresa:ler','sucesso',200)")->execute([$ctx['integracao_id']]);
 api_resposta(200,['dados'=>['id'=>(int)$empresa['id'],'nome'=>$empresa['nome']],'ambiente'=>'teste']);
}catch(Throwable $ex){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();api_resposta(503,['erro'=>'Serviço indisponível.']);}
