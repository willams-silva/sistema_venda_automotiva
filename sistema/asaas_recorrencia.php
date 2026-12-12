<?php
function recorrencia_proximo_vencimento(string $data,string $periodicidade,int $dia):string{
 $meses=['mensal'=>1,'trimestral'=>3,'semestral'=>6,'anual'=>12][$periodicidade]??0;
 if(!$meses)throw new RuntimeException('Periodicidade inválida.');
 $d=new DateTimeImmutable($data);
 $base=$d->modify('first day of this month')->modify('+'.$meses.' months');
 return $base->setDate((int)$base->format('Y'),(int)$base->format('m'),min(max(1,$dia),(int)$base->format('t')))->format('Y-m-d');
}
function recorrencia_gerar_mensalidade(PDO $pdo,int $integracao):?int{
 if(getenv('SAAS_ASAAS_TEST_ENABLED')!=='1')return null;
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("SELECT a.id,a.empresa_id,a.valor,a.vencimento,a.inicio,p.periodicidade,r.antecedencia_dias FROM saas_asaas_recorrencia r JOIN saas_integracoes i ON i.id=r.integracao_id JOIN empresas e ON e.id=i.empresa_id JOIN saas_asaas_clientes c ON c.integracao_id=i.id JOIN saas_assinaturas a ON a.empresa_id=e.id JOIN saas_planos p ON p.id=a.plano_id WHERE r.integracao_id=? AND r.ativo=1 AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1 AND c.status='sincronizado' AND a.status='ativa' AND p.ativo=1 AND a.valor>0 AND a.inicio<=CURDATE() FOR UPDATE");
 $q->execute([$integracao]);$a=$q->fetch(PDO::FETCH_ASSOC);
 if(!$a){$pdo->commit();return null;}
 $hoje=(string)$pdo->query('SELECT CURDATE()')->fetchColumn();
 $limite=(new DateTimeImmutable($hoje))->modify('+'.min(30,(int)$a['antecedencia_dias']).' days')->format('Y-m-d');
 $venc=$a['vencimento'];
 // Do not silently create historical debt or skip overdue cycles.
 if($venc<$hoje||$venc>$limite){$pdo->commit();return null;}
 $q=$pdo->prepare("SELECT id,valor,status FROM saas_mensalidades WHERE assinatura_id=? AND vencimento=? FOR UPDATE");$q->execute([$a['id'],$venc]);$m=$q->fetch(PDO::FETCH_ASSOC);
 if(!$m){
 $pdo->prepare("INSERT INTO saas_mensalidades(assinatura_id,vencimento,valor) VALUES(?,?,?)")->execute([$a['id'],$venc,$a['valor']]);$mid=(int)$pdo->lastInsertId();
 $pdo->prepare("INSERT INTO saas_financeiro(tipo,descricao,empresa_id,mensalidade_id,valor,vencimento) VALUES('receber',?,?,?,?,?)")->execute(['Mensalidade #'.$mid,$a['empresa_id'],$mid,$a['valor'],$venc]);
 }else{
 $mid=(int)$m['id'];
 if($m['status']==='cancelada'||(string)$m['valor']!==(string)$a['valor']){$pdo->commit();return null;}
 $q=$pdo->prepare("SELECT id FROM saas_financeiro WHERE mensalidade_id=? AND tipo='receber'");$q->execute([$mid]);if(!$q->fetchColumn())throw new RuntimeException('Recebível ausente.');
 }
 $next=recorrencia_proximo_vencimento($venc,$a['periodicidade'],(int)substr($venc,8,2));
 $pdo->prepare("UPDATE saas_assinaturas SET vencimento=? WHERE id=? AND vencimento=?")->execute([$next,$a['id'],$venc]);
 $pdo->commit();return $mid;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}

require_once __DIR__.'/asaas_cobrancas.php';
function recorrencia_emitir_pendentes(PDO $pdo,int $limite=10):array{
 $resultado=['emitidas'=>0,'incertas'=>0,'falhas'=>0];
 if(getenv('SAAS_ASAAS_TEST_ENABLED')!=='1'||getenv('SAAS_ASAAS_RECORRENCIA_ENABLED')!=='1')return $resultado;
 $limite=max(1,min(50,$limite));
 $rows=$pdo->query("SELECT i.id integracao_id,i.empresa_id,m.id mensalidade_id,r.forma FROM saas_asaas_recorrencia r JOIN saas_integracoes i ON i.id=r.integracao_id JOIN empresas e ON e.id=i.empresa_id JOIN saas_asaas_clientes c ON c.integracao_id=i.id JOIN saas_assinaturas a ON a.empresa_id=e.id JOIN saas_planos p ON p.id=a.plano_id JOIN saas_mensalidades m ON m.assinatura_id=a.id JOIN saas_financeiro f ON f.mensalidade_id=m.id AND f.tipo='receber' AND f.status='pendente' AND f.valor=m.valor LEFT JOIN saas_asaas_cobrancas w ON w.cliente_id=c.id AND w.mensalidade_id=m.id WHERE r.ativo=1 AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1 AND c.status='sincronizado' AND a.status='ativa' AND p.ativo=1 AND m.status='pendente' AND m.valor>0 AND m.vencimento>=CURDATE() AND DATEDIFF(m.vencimento,CURDATE())<=LEAST(r.antecedencia_dias,30) AND w.id IS NULL ORDER BY m.vencimento,m.id LIMIT ".$limite)->fetchAll(PDO::FETCH_ASSOC);
 foreach($rows as $r){
 try{$status=asaas_emitir($pdo,(int)$r['empresa_id'],(int)$r['integracao_id'],(int)$r['mensalidade_id'],$r['forma'],true);$resultado[$status==='emitida'?'emitidas':'incertas']++;}
 catch(Throwable $ex){$resultado['falhas']++;error_log('Asaas recorrencia: falha na mensalidade '.(int)$r['mensalidade_id']);}
 }return $resultado;
}
