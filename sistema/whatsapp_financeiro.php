<?php
require_once __DIR__.'/whatsapp_modelos.php';
function whatsapp_notificar_mensalidades(PDO $pdo,int $limite=100,string $codigo='mensalidade_gerada',string $momento='geracao'):int{
 if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'||getenv('SAAS_WHATSAPP_FINANCEIRO_TEST_ENABLED')!=='1')return 0;
 $regras=['geracao'=>['mensalidade_gerada','m.vencimento>=CURDATE()'],'antecedencia'=>['lembrete_vencimento','m.vencimento=DATE_ADD(CURDATE(),INTERVAL 3 DAY)'],'vencimento'=>['lembrete_vencimento','m.vencimento=CURDATE()'],'atraso'=>['mensalidade_vencida','m.vencimento=DATE_SUB(CURDATE(),INTERVAL 1 DAY)'],'pagamento'=>['pagamento_confirmado','m.pagamento=CURDATE()']];
 if(!isset($regras[$momento])||$regras[$momento][0]!==$codigo)throw new InvalidArgumentException('Evento inválido.');
 $condicao=$regras[$momento][1];$prefixo=$momento==='geracao'?'mensalidade_gerada:':$codigo.':'.$momento.':';
 $estado=$momento==='pagamento'?'paga':'pendente';
 $limite=max(1,min(100,$limite));
 $sql="SELECT i.id integracao_id,c.id contato_id,t.id modelo_id,m.id mensalidade_id,e.nome,m.valor,m.vencimento FROM saas_mensalidades m JOIN saas_assinaturas a ON a.id=m.assinatura_id JOIN empresas e ON e.id=a.empresa_id JOIN saas_integracoes i ON i.empresa_id=e.id AND i.provedor='whatsapp' AND i.ambiente='teste' JOIN saas_whatsapp_contatos c ON c.integracao_id=i.id AND c.consentimento=1 AND c.revogado_em IS NULL AND c.financeiro_autorizado=1 AND EXISTS (SELECT 1 FROM usuarios uf WHERE uf.id=c.usuario_id AND uf.empresa_id=i.empresa_id AND uf.ativo=1 AND uf.perfil IN ('administrador','financeiro')) JOIN saas_whatsapp_modelos t ON t.integracao_id=i.id AND t.codigo='$codigo' AND t.ativo=1 LEFT JOIN saas_whatsapp_envios v ON v.integracao_id=i.id AND v.chave_evento=CONCAT('$prefixo',m.id,':',c.id) WHERE e.ativo=1 AND a.status='ativa' AND m.status='$estado' AND $condicao AND v.id IS NULL ORDER BY m.id,c.id LIMIT ".$limite;
 $rows=$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);$total=0;
 foreach($rows as $r){
 try{
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT i.id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='whatsapp' AND i.ambiente='teste' AND e.ativo=1 FOR UPDATE");$q->execute([$r['integracao_id']]);if(!$q->fetchColumn()){$pdo->rollBack();continue;}
 $q=$pdo->prepare("SELECT e.nome,m.valor,m.vencimento FROM saas_mensalidades m JOIN saas_assinaturas a ON a.id=m.assinatura_id JOIN empresas e ON e.id=a.empresa_id JOIN saas_integracoes i ON i.empresa_id=e.id JOIN saas_whatsapp_contatos c ON c.integracao_id=i.id JOIN saas_whatsapp_modelos t ON t.integracao_id=i.id WHERE i.id=? AND c.id=? AND t.id=? AND m.id=? AND i.provedor='whatsapp' AND i.ambiente='teste' AND e.ativo=1 AND a.status='ativa' AND m.status='$estado' AND $condicao AND c.consentimento=1 AND c.revogado_em IS NULL AND c.financeiro_autorizado=1 AND EXISTS (SELECT 1 FROM usuarios uf WHERE uf.id=c.usuario_id AND uf.empresa_id=i.empresa_id AND uf.ativo=1 AND uf.perfil IN ('administrador','financeiro')) AND t.ativo=1 AND t.codigo='$codigo' FOR UPDATE");
 $q->execute([$r['integracao_id'],$r['contato_id'],$r['modelo_id'],$r['mensalidade_id']]);$atual=$q->fetch(PDO::FETCH_ASSOC);if(!$atual){$pdo->rollBack();continue;}
 $params=whatsapp_parametros($codigo,['empresa'=>$atual['nome'],'valor'=>number_format((float)$atual['valor'],2,',','.'),'vencimento'=>date('d/m/Y',strtotime($atual['vencimento']))]);
 $evento=$prefixo.$r['mensalidade_id'].':'.$r['contato_id'];
 $q=$pdo->prepare("INSERT INTO saas_whatsapp_envios(integracao_id,contato_id,modelo_id,chave_evento,parametros) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id");$q->execute([$r['integracao_id'],$r['contato_id'],$r['modelo_id'],$evento,json_encode($params,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);$inserido=$q->rowCount()===1;$pdo->commit();if($inserido)$total++;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 }
 return $total;
}

function whatsapp_notificar_lembretes(PDO $pdo,int $limite=100):int{
 return whatsapp_notificar_mensalidades($pdo,$limite,'lembrete_vencimento','antecedencia')
 +whatsapp_notificar_mensalidades($pdo,$limite,'lembrete_vencimento','vencimento')
 +whatsapp_notificar_mensalidades($pdo,$limite,'mensalidade_vencida','atraso');
}

function whatsapp_notificar_pagamentos(PDO $pdo,int $limite=100):int{
 if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'||getenv('SAAS_WHATSAPP_FINANCEIRO_TEST_ENABLED')!=='1')return 0;
 // Cancel only known billing event keys belonging to the same tenant and contact.
 $pdo->exec("UPDATE saas_whatsapp_envios v JOIN saas_integracoes i ON i.id=v.integracao_id JOIN saas_whatsapp_contatos c ON c.id=v.contato_id AND c.integracao_id=i.id JOIN saas_assinaturas a ON a.empresa_id=i.empresa_id JOIN saas_mensalidades m ON m.assinatura_id=a.id JOIN saas_whatsapp_modelos t ON t.id=v.modelo_id AND t.integracao_id=i.id SET v.status='cancelado',v.erro='Mensalidade paga ou cancelada' WHERE i.provedor='whatsapp' AND i.ambiente='teste' AND v.status='pendente' AND m.status IN ('paga','cancelada') AND ((t.codigo='mensalidade_gerada' AND v.chave_evento=CONCAT('mensalidade_gerada:',m.id,':',c.id)) OR (t.codigo='lembrete_vencimento' AND v.chave_evento IN (CONCAT('lembrete_vencimento:antecedencia:',m.id,':',c.id),CONCAT('lembrete_vencimento:vencimento:',m.id,':',c.id))) OR (t.codigo='mensalidade_vencida' AND v.chave_evento=CONCAT('mensalidade_vencida:atraso:',m.id,':',c.id)))");
 return whatsapp_notificar_mensalidades($pdo,$limite,'pagamento_confirmado','pagamento');
}
