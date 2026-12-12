<?php
function asaas_baixar_sandbox(PDO $pdo,int $conciliacao):bool{
 if(getenv('SAAS_ASAAS_TEST_ENABLED')!=='1'||getenv('SAAS_ASAAS_BAIXA_SANDBOX_ENABLED')!=='1')return false;
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("SELECT x.id,x.valor_recebido,x.valor_liquido,x.recebido_em,w.mensalidade_id,w.valor,m.valor valor_mensalidade FROM saas_asaas_conciliacoes x JOIN saas_asaas_cobrancas w ON w.id=x.cobranca_id JOIN saas_asaas_clientes c ON c.id=w.cliente_id JOIN saas_integracoes i ON i.id=c.integracao_id JOIN empresas e ON e.id=i.empresa_id JOIN saas_mensalidades m ON m.id=w.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id AND a.empresa_id=i.empresa_id WHERE x.id=? AND x.status='pendente' AND w.status='recebida' AND w.status_externo='RECEIVED' AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1 FOR UPDATE");
 $q->execute([$conciliacao]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r){$pdo->commit();return false;}
 $bruto=(int)round((float)$r['valor_recebido']*100);$liquido=$r['valor_liquido']===null?null:(int)round((float)$r['valor_liquido']*100);
 if($bruto<=0||$liquido===null||$liquido<0||$liquido>$bruto||$bruto!==(int)round((float)$r['valor']*100)||$bruto!==(int)round((float)$r['valor_mensalidade']*100)){
 $pdo->prepare("UPDATE saas_asaas_conciliacoes SET status='divergente' WHERE id=?")->execute([$conciliacao]);$pdo->commit();return false;}
 $q=$pdo->prepare("SELECT id FROM saas_asaas_baixas_sandbox WHERE mensalidade_id=? OR conciliacao_id=? FOR UPDATE");$q->execute([$r['mensalidade_id'],$conciliacao]);if($q->fetchColumn()){$pdo->commit();return false;}
 $pdo->prepare("INSERT INTO saas_asaas_baixas_sandbox(conciliacao_id,mensalidade_id,valor_bruto,valor_liquido,taxa,recebido_em) VALUES(?,?,?,?,?,?)")->execute([$conciliacao,$r['mensalidade_id'],number_format($bruto/100,2,'.',''),number_format($liquido/100,2,'.',''),number_format(($bruto-$liquido)/100,2,'.',''),$r['recebido_em']]);
 $pdo->prepare("UPDATE saas_asaas_conciliacoes SET status='conciliado',conciliado_em=NOW() WHERE id=?")->execute([$conciliacao]);
 $pdo->commit();return true;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
function asaas_processar_baixas_sandbox(PDO $pdo):int{
 if(getenv('SAAS_ASAAS_TEST_ENABLED')!=='1'||getenv('SAAS_ASAAS_BAIXA_SANDBOX_ENABLED')!=='1')return 0;
 $ids=$pdo->query("SELECT x.id FROM saas_asaas_conciliacoes x JOIN saas_asaas_cobrancas w ON w.id=x.cobranca_id JOIN saas_asaas_clientes c ON c.id=w.cliente_id JOIN saas_integracoes i ON i.id=c.integracao_id JOIN empresas e ON e.id=i.empresa_id LEFT JOIN saas_asaas_baixas_sandbox b ON b.mensalidade_id=w.mensalidade_id WHERE x.status='pendente' AND w.status='recebida' AND w.status_externo='RECEIVED' AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1 AND b.id IS NULL ORDER BY x.id LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
 $n=0;foreach($ids as $id){if(asaas_baixar_sandbox($pdo,(int)$id))$n++;}return $n;
}
