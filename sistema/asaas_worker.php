<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(getenv('SAAS_ASAAS_TEST_ENABLED')!=='1'||getenv('SAAS_ASAAS_RECORRENCIA_ENABLED')!=='1'){echo "Recorrência desativada.\n";exit(0);}
require __DIR__.'/conexao.php';
require __DIR__.'/asaas_recorrencia.php';
$pdo=null;$lock=false;$exit=0;$inicio=microtime(true);
function logAsaasWorker(string $msg):void{echo date('c').' '.$msg.PHP_EOL;}
try{
 $pdo=db();$nome='saas_asaas_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
 $q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$nome]);$lock=(int)$q->fetchColumn()===1;
 if(!$lock){logAsaasWorker('Execução ignorada: bloqueio indisponível.');exit(0);}
 $ids=$pdo->query("SELECT r.integracao_id FROM saas_asaas_recorrencia r JOIN saas_integracoes i ON i.id=r.integracao_id JOIN empresas e ON e.id=i.empresa_id JOIN saas_assinaturas a ON a.empresa_id=e.id JOIN saas_planos p ON p.id=a.plano_id JOIN saas_asaas_clientes c ON c.integracao_id=i.id WHERE r.ativo=1 AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1 AND a.status='ativa' AND p.ativo=1 AND c.status='sincronizado' AND a.valor>0 AND a.inicio<=CURDATE() AND a.vencimento>=CURDATE() AND DATEDIFF(a.vencimento,CURDATE())<=LEAST(r.antecedencia_dias,30) ORDER BY a.vencimento,r.integracao_id LIMIT 50")->fetchAll(PDO::FETCH_COLUMN);
 $geradas=0;$falhas=0;
 foreach($ids as $id){try{if(recorrencia_gerar_mensalidade($pdo,(int)$id)!==null)$geradas++;}catch(Throwable $ex){$falhas++;}}
 logAsaasWorker('Ciclos processados: '.$geradas.'; falhas: '.$falhas);if($falhas)$exit=1;
 try{$r=recorrencia_emitir_pendentes($pdo,10);logAsaasWorker('Emissão: '.json_encode($r));if($r['falhas']||$r['incertas'])$exit=1;}catch(Throwable $ex){logAsaasWorker('Falha na etapa de emissão.');$exit=1;}
 // Recovery is deliberately read-only remotely and remains manual to avoid repeated polling.
 $n=(int)$pdo->query("SELECT COUNT(*) FROM saas_asaas_cobrancas w JOIN saas_asaas_clientes c ON c.id=w.cliente_id JOIN saas_integracoes i ON i.id=c.integracao_id WHERE i.provedor='asaas' AND i.ambiente='teste' AND w.status IN ('incerto','processando','falhou') AND w.atualizado_em<DATE_SUB(NOW(),INTERVAL 2 MINUTE)")->fetchColumn();
 logAsaasWorker('Cobranças aguardando recuperação manual: '.$n);
}catch(Throwable $ex){logAsaasWorker('Falha no processamento.');$exit=1;}
finally{if($lock&&$pdo){try{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$nome]);}catch(Throwable $ex){$exit=1;}}logAsaasWorker('Fim. Duração: '.round(microtime(true)-$inicio,2).'s. Código: '.$exit);}
exit($exit);
