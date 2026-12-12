<?php
function whatsapp_reconciliar_eventos(PDO $pdo,int $limite=100):int{
 if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'||getenv('SAAS_WHATSAPP_WEBHOOK_TEST_ENABLED')!=='1')return 0;
 $limite=max(1,min(200,$limite));$total=0;
 $ids=$pdo->query("SELECT z.id FROM saas_whatsapp_eventos z JOIN saas_integracoes i ON i.id=z.integracao_id JOIN saas_whatsapp_envios v ON v.integracao_id=z.integracao_id AND v.mensagem_externa=z.mensagem_externa JOIN saas_whatsapp_contatos c ON c.id=v.contato_id AND c.integracao_id=i.id AND c.telefone=z.destinatario WHERE z.processado_em IS NULL AND i.provedor='whatsapp' AND i.ambiente='teste' ORDER BY z.ocorrido_em,z.id LIMIT ".$limite)->fetchAll(PDO::FETCH_COLUMN);
 foreach($ids as $id){
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("SELECT z.*,v.id envio_id,v.status status_atual FROM saas_whatsapp_eventos z JOIN saas_integracoes i ON i.id=z.integracao_id JOIN saas_whatsapp_envios v ON v.integracao_id=z.integracao_id AND v.mensagem_externa=z.mensagem_externa JOIN saas_whatsapp_contatos c ON c.id=v.contato_id AND c.integracao_id=i.id AND c.telefone=z.destinatario WHERE z.id=? AND z.processado_em IS NULL AND i.provedor='whatsapp' AND i.ambiente='teste' FOR UPDATE");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);
 if(!$r){$pdo->rollBack();continue;}
 $map=['sent'=>['enviado','enviado_em'],'delivered'=>['entregue','entregue_em'],'read'=>['lido','lido_em'],'failed'=>['falhou','falhou_em']];
 [$next,$col]=$map[$r['evento']];
 $allowed=['enviado'=>['entregue','lido','falhou'],'entregue'=>['lido'],'incerto'=>['enviado','entregue','lido','falhou'],'falhou'=>['entregue','lido']];
 $atual=$r['status_atual'];
 if(!in_array($atual,['enviado','entregue','lido','incerto','falhou'],true)){$pdo->rollBack();continue;}
 $status=in_array($next,$allowed[$atual]??[],true)?$next:$atual;
 $q=$pdo->prepare("UPDATE saas_whatsapp_envios SET ".$col."=LEAST(COALESCE(".$col.",?),?),status=?,erro=CASE WHEN ?='falhou' THEN 'Falha informada pela Meta' WHEN ? IN ('enviado','entregue','lido') THEN NULL ELSE erro END WHERE id=?");
 $q->execute([$r['ocorrido_em'],$r['ocorrido_em'],$status,$status,$status,$r['envio_id']]);
 $pdo->prepare("UPDATE saas_whatsapp_eventos SET processado_em=UTC_TIMESTAMP() WHERE id=?")->execute([$id]);
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,referencia) VALUES (?,'entrada',?,'sucesso',?)")->execute([$r['integracao_id'],'whatsapp.status.'.$r['evento'],(string)$r['envio_id']]);
 $pdo->commit();$total++;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 }return $total;
}
