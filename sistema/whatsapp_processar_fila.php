<?php
require_once __DIR__.'/whatsapp_transporte.php';
function whatsapp_processar_fila(PDO $pdo,int $limite=10):int{
 if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'||getenv('SAAS_WHATSAPP_SEND_TEST_ENABLED')!=='1')return 0;
 $limite=max(1,min(10,$limite));$total=0;
 $pdo->exec("UPDATE saas_whatsapp_envios v JOIN saas_integracoes i ON i.id=v.integracao_id SET v.status='incerto',v.erro='Processamento interrompido' WHERE i.provedor='whatsapp' AND i.ambiente='teste' AND v.status='processando' AND v.atualizado_em<DATE_SUB(NOW(),INTERVAL 15 MINUTE)");
 $ids=$pdo->query("SELECT v.id FROM saas_whatsapp_envios v JOIN saas_integracoes i ON i.id=v.integracao_id WHERE i.provedor='whatsapp' AND i.ambiente='teste' AND v.status='pendente' AND v.tentativas=0 AND (v.proxima_tentativa IS NULL OR v.proxima_tentativa<=NOW()) ORDER BY v.id LIMIT ".$limite)->fetchAll(PDO::FETCH_COLUMN);
 foreach($ids as $id){
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("SELECT v.*,i.empresa_id,e.nome empresa,c.telefone,c.usuario_id,c.consentimento,c.revogado_em,c.financeiro_autorizado,m.codigo,m.nome_meta,m.idioma,m.ativo modelo_ativo,e.ativo empresa_ativa,u.perfil,u.ativo usuario_ativo FROM saas_whatsapp_envios v JOIN saas_integracoes i ON i.id=v.integracao_id JOIN empresas e ON e.id=i.empresa_id JOIN saas_whatsapp_contatos c ON c.id=v.contato_id AND c.integracao_id=i.id JOIN saas_whatsapp_modelos m ON m.id=v.modelo_id AND m.integracao_id=i.id LEFT JOIN usuarios u ON u.id=c.usuario_id AND u.empresa_id=e.id WHERE v.id=? AND i.provedor='whatsapp' AND i.ambiente='teste' AND v.status='pendente' AND v.tentativas=0 FOR UPDATE");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r){$pdo->rollBack();continue;}
 $valid=$r['consentimento']&&!$r['revogado_em']&&$r['modelo_ativo']&&$r['empresa_ativa']&&$r['usuario_ativo']&&in_array($r['telefone'],array_map('trim',explode(',',getenv('SAAS_WHATSAPP_TEST_RECIPIENTS')?:'')),true);
 $dados=[];$key=$r['chave_evento'];$codigo=$r['codigo'];
 if($codigo==='chamado_resposta'){
 $valid=$valid&&getenv('SAAS_WHATSAPP_SUPORTE_TEST_ENABLED')==='1'&&preg_match('/^chamado_resposta:([0-9]+):([0-9]+)$/D',$key,$p)&&$p[2]===(string)$r['contato_id'];
 if($valid){$q=$pdo->prepare("SELECT h.id FROM saas_whatsapp_respostas_eventos z JOIN saas_chamado_interacoes x ON x.id=z.interacao_id JOIN saas_chamados h ON h.id=x.chamado_id WHERE x.id=? AND h.empresa_id=? AND h.solicitante_id=? AND z.criado_em>=DATE_SUB(NOW(),INTERVAL 1 DAY) FOR UPDATE");$q->execute([$p[1],$r['empresa_id'],$r['usuario_id']]);$h=$q->fetchColumn();$valid=(bool)$h;$dados=['empresa'=>$r['empresa'],'chamado'=>(string)$h];}
 }else{
 $regras=['mensalidade_gerada'=>['mensalidade_gerada','m.vencimento>=CURDATE()'],'lembrete_vencimento:antecedencia'=>['lembrete_vencimento','m.vencimento=DATE_ADD(CURDATE(),INTERVAL 3 DAY)'],'lembrete_vencimento:vencimento'=>['lembrete_vencimento','m.vencimento=CURDATE()'],'mensalidade_vencida:atraso'=>['mensalidade_vencida','m.vencimento=DATE_SUB(CURDATE(),INTERVAL 1 DAY)'],'pagamento_confirmado:pagamento'=>['pagamento_confirmado','m.pagamento=CURDATE()']];
 $valid=$valid&&getenv('SAAS_WHATSAPP_FINANCEIRO_TEST_ENABLED')==='1'&&$r['financeiro_autorizado']&&in_array($r['perfil'],['administrador','financeiro'],true)&&preg_match('/^(.+):([0-9]+):([0-9]+)$/D',$key,$p)&&$p[3]===(string)$r['contato_id']&&isset($regras[$p[1]])&&$regras[$p[1]][0]===$codigo;
 if($valid){$cond=$regras[$p[1]][1];$estado=$codigo==='pagamento_confirmado'?'paga':'pendente';$q=$pdo->prepare("SELECT m.valor,m.vencimento FROM saas_mensalidades m JOIN saas_assinaturas a ON a.id=m.assinatura_id WHERE m.id=? AND a.empresa_id=? AND a.status='ativa' AND m.status=? AND ".$cond." FOR UPDATE");$q->execute([$p[2],$r['empresa_id'],$estado]);$m=$q->fetch(PDO::FETCH_ASSOC);$valid=(bool)$m;if($m)$dados=['empresa'=>$r['empresa'],'valor'=>number_format((float)$m['valor'],2,',','.'),'vencimento'=>date('d/m/Y',strtotime($m['vencimento']))];}
 }
 if(!$valid){$pdo->prepare("UPDATE saas_whatsapp_envios SET status='cancelado',erro='Revalidação de envio não aprovada' WHERE id=?")->execute([$id]);$pdo->commit();continue;}
 $params=whatsapp_parametros($codigo,$dados);
 $pdo->prepare("UPDATE saas_whatsapp_envios SET status='processando',tentativas=tentativas+1,parametros=? WHERE id=?")->execute([json_encode($params,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$id]);$pdo->commit();
 try{$mid=whatsapp_enviar_teste($pdo,(int)$r['empresa_id'],(int)$r['integracao_id'],$r['telefone'],$r,$params);$pdo->prepare("UPDATE saas_whatsapp_envios SET status='enviado',mensagem_externa=?,erro=NULL WHERE id=? AND status='processando'")->execute([$mid,$id]);$total++;}
 catch(Throwable $ex){$pdo->prepare("UPDATE saas_whatsapp_envios SET status='incerto',erro='Envio não confirmado; verificar antes de repetir' WHERE id=? AND status='processando'")->execute([$id]);}
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 }return $total;
}
