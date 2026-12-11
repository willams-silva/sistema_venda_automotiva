<?php
require_once __DIR__.'/email_smtp.php';
function enfileirar_email(string $codigo, ?int $empresa, string $destino, array $vars, string $evento): bool {
 if(!filter_var($destino,FILTER_VALIDATE_EMAIL)||strlen($evento)>190||$evento==='')throw new InvalidArgumentException('Evento ou destinatário inválido.');
 $pdo=db();$q=$pdo->prepare('SELECT assunto,corpo FROM saas_email_modelos WHERE codigo=? AND ativo=1');$q->execute([$codigo]);$m=$q->fetch();if(!$m)return false;
 $map=[];foreach($vars as $k=>$v)$map['{{'.$k.'}}']=(string)$v;
 $assunto=strtr($m['assunto'],$map);$corpo=strtr($m['corpo'],$map);
 if(preg_match('/\{\{[^{}]+\}\}/',$assunto.$corpo)||preg_match('/[\r\n]/',$assunto)||strlen($assunto)>200)throw new RuntimeException('Modelo inválido.');
 $q=$pdo->prepare("INSERT INTO saas_email_envios(empresa_id,destinatario,assunto,corpo,chave_evento) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id");
 $q->execute([$empresa,$destino,$assunto,$corpo,$evento]);return $q->rowCount()===1;
}
function processar_fila_email(int $limite=10): int {
 $pdo=db();$limite=max(1,min(50,$limite));$n=0;
 // Interrupted sends are not automatically retried: SMTP acceptance may be unknown.
 $pdo->exec("UPDATE saas_email_envios SET status='falhou',erro='Resultado incerto; revisar antes de reenviar.',proxima_tentativa=NULL WHERE status='processando' AND iniciado_em < DATE_SUB(NOW(),INTERVAL 1 HOUR)");
 for($i=0;$i<$limite;$i++){
 $pdo->beginTransaction();
 try{
 $r=$pdo->query("SELECT * FROM saas_email_envios WHERE status='pendente' AND tentativas<3 AND (proxima_tentativa IS NULL OR proxima_tentativa<=NOW()) ORDER BY id LIMIT 1 FOR UPDATE")->fetch();
 if(!$r){$pdo->commit();break;}
 $pdo->prepare("UPDATE saas_email_envios SET status='processando',tentativas=tentativas+1,iniciado_em=NOW() WHERE id=?")->execute([$r['id']]);$pdo->commit();
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 $tent=(int)$r['tentativas']+1;
 // Retry connection failures before submitting a message.
 try{testar_conexao_smtp();}catch(Throwable $ex){
 $min=$tent===1?5:15;
 $pdo->prepare("UPDATE saas_email_envios SET status=?,erro='Falha na conexão SMTP.',proxima_tentativa=IF(?<3,DATE_ADD(NOW(),INTERVAL $min MINUTE),NULL) WHERE id=? AND status='processando'")->execute([$tent<3?'pendente':'falhou',$tent,$r['id']]);$n++;continue;
 }
 try{enviar_email_smtp($r['destinatario'],$r['assunto'],$r['corpo']);}
 catch(Throwable $ex){$pdo->prepare("UPDATE saas_email_envios SET status='falhou',erro='Envio não confirmado; revisar antes de reenviar.',proxima_tentativa=NULL WHERE id=? AND status='processando'")->execute([$r['id']]);$n++;continue;}
 $pdo->prepare("UPDATE saas_email_envios SET status='enviado',enviado_em=NOW(),erro=NULL,proxima_tentativa=NULL WHERE id=? AND status='processando'")->execute([$r['id']]);$n++;
 }
 return $n;
}
