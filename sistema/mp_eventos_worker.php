<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/conexao.php';require __DIR__.'/mp_processar_eventos.php';require_once __DIR__.'/mp_baixas_sandbox.php';require_once __DIR__.'/mp_conciliacao.php';
if(getenv('SAAS_MP_TEST_ENABLED')!=='1'||getenv('SAAS_MP_WEBHOOK_ENABLED')!=='1')exit;
$pdo=db();$lock='mp_evt_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,48);
$q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)exit;
$counts=['processado'=>0,'falhou'=>0,'ignorado'=>0,'retry'=>0];$exit=0;
try{
 $rows=$pdo->query("SELECT w.id,w.tentativas FROM saas_webhook_entradas w JOIN saas_integracoes i ON i.id=w.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE w.status='pendente' AND w.tipo='mp.payment' AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 AND (w.proxima_tentativa IS NULL OR w.proxima_tentativa<=NOW()) ORDER BY w.id LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
 foreach($rows as $r){$id=(int)$r['id'];$n=(int)$r['tentativas']+1;
 $pdo->prepare("UPDATE saas_webhook_entradas SET tentativas=tentativas+1,proxima_tentativa=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE id=? AND status='pendente'")->execute([$id]);
 try{$s=mp_processar_evento($pdo,$id);$counts[$s]++;}
 catch(Throwable $ex){$delay=[1=>5,2=>15,3=>60][$n]??null;$status=$delay===null?'falhou':'pendente';$pdo->prepare("UPDATE saas_webhook_entradas SET status=?,erro='Falha na verificação do pagamento.',proxima_tentativa=IF(? IS NULL,NULL,DATE_ADD(NOW(),INTERVAL ? MINUTE)) WHERE id=? AND status='pendente'")->execute([$status,$delay,$delay,$id]);$counts[$delay===null?'falhou':'retry']++;}
 }
 if(getenv('SAAS_MP_BAIXA_SANDBOX_ENABLED')==='1'){
 $baixas=$pdo->query("SELECT p.id,p.integracao_id,i.empresa_id FROM saas_mp_pagamentos p JOIN saas_integracoes i ON i.id=p.integracao_id JOIN empresas e ON e.id=i.empresa_id LEFT JOIN saas_mp_baixas_sandbox b ON b.mensalidade_id=p.mensalidade_id WHERE p.status='aprovado' AND p.erro IS NULL AND p.pagamento_externo IS NOT NULL AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 AND b.id IS NULL ORDER BY p.atualizado_em,p.id LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
 foreach($baixas as $b){try{if(mp_baixa_sandbox($pdo,(int)$b['empresa_id'],(int)$b['integracao_id'],(int)$b['id']))$counts['baixas']=($counts['baixas']??0)+1;}catch(Throwable $ex){$counts['baixa_falha']=($counts['baixa_falha']??0)+1;}}
 }
 if(getenv('SAAS_MP_BAIXA_SANDBOX_ENABLED')==='1'){
 $lista=$pdo->query("SELECT p.id,p.integracao_id,i.empresa_id FROM saas_mp_baixas_sandbox b JOIN saas_mp_pagamentos p ON p.id=b.pagamento_id JOIN saas_integracoes i ON i.id=p.integracao_id JOIN empresas e ON e.id=i.empresa_id LEFT JOIN saas_mp_conciliacoes c ON c.pagamento_id=p.id WHERE p.status='aprovado' AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 AND (c.id IS NULL OR c.status='pendente') ORDER BY b.id LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
 foreach($lista as $item){try{$s=mp_conciliar($pdo,(int)$item['empresa_id'],(int)$item['integracao_id'],(int)$item['id']);$counts['conciliacao_'.$s]=($counts['conciliacao_'.$s]??0)+1;}catch(Throwable $ex){$counts['conciliacao_falha']=($counts['conciliacao_falha']??0)+1;}}
 }
 echo date(DATE_ATOM).' '.json_encode($counts).PHP_EOL;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Falha no worker Mercado Pago.".PHP_EOL);$exit=1;}
finally{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}exit($exit);
