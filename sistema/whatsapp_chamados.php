<?php
require_once __DIR__.'/whatsapp_modelos.php';
function whatsapp_notificar_chamados(PDO $pdo,int $limite=100):int{
 if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'||getenv('SAAS_WHATSAPP_SUPORTE_TEST_ENABLED')!=='1')return 0;
 $limite=max(1,min(100,$limite));
 $base=" FROM saas_chamado_interacoes x JOIN saas_chamados h ON h.id=x.chamado_id JOIN usuarios autor ON autor.id=x.usuario_id AND autor.perfil='saas' AND autor.empresa_id IS NULL JOIN empresas e ON e.id=h.empresa_id JOIN usuarios u ON u.id=h.solicitante_id AND u.empresa_id=e.id AND u.ativo=1 JOIN saas_integracoes i ON i.empresa_id=e.id AND i.provedor='whatsapp' AND i.ambiente='teste' JOIN saas_whatsapp_contatos c ON c.integracao_id=i.id AND c.usuario_id=u.id AND c.consentimento=1 AND c.revogado_em IS NULL JOIN saas_whatsapp_modelos t ON t.integracao_id=i.id AND t.codigo='chamado_resposta' AND t.ativo=1 ";
 // Only explicit support replies recorded by the attendance handler; never infer from audit text.
 $sql="SELECT x.id interacao,h.id chamado,e.nome,i.id integracao,c.id contato,t.id modelo".$base." JOIN saas_whatsapp_respostas_eventos z ON z.interacao_id=x.id LEFT JOIN saas_whatsapp_envios v ON v.integracao_id=i.id AND v.chave_evento=CONCAT('chamado_resposta:',x.id,':',c.id) WHERE e.ativo=1 AND v.id IS NULL AND z.criado_em>=DATE_SUB(NOW(),INTERVAL 1 DAY) ORDER BY x.id,c.id LIMIT ".$limite;
 $rows=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);$n=0;
 foreach($rows as $r){
 $pdo->beginTransaction();try{
 $q=$pdo->prepare("SELECT x.id,e.nome,h.id chamado".$base." JOIN saas_whatsapp_respostas_eventos z ON z.interacao_id=x.id WHERE x.id=? AND i.id=? AND c.id=? AND t.id=? AND e.ativo=1 AND z.criado_em>=DATE_SUB(NOW(),INTERVAL 1 DAY) FOR UPDATE");$q->execute([$r['interacao'],$r['integracao'],$r['contato'],$r['modelo']]);$a=$q->fetch(PDO::FETCH_ASSOC);if(!$a){$pdo->rollBack();continue;}
 $params=whatsapp_parametros('chamado_resposta',['empresa'=>$a['nome'],'chamado'=>(string)$a['chamado']]);
 $q=$pdo->prepare("INSERT INTO saas_whatsapp_envios(integracao_id,contato_id,modelo_id,chave_evento,parametros) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id");$q->execute([$r['integracao'],$r['contato'],$r['modelo'],'chamado_resposta:'.$r['interacao'].':'.$r['contato'],json_encode($params,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);$added=$q->rowCount()===1;$pdo->commit();if($added)$n++;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 }return $n;
}
