<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/conexao.php';
require_once __DIR__.'/whatsapp_financeiro.php';
require_once __DIR__.'/whatsapp_chamados.php';
require_once __DIR__.'/whatsapp_processar_fila.php';
require_once __DIR__.'/whatsapp_reconciliar.php';
if(getenv('SAAS_WHATSAPP_TEST_ENABLED')!=='1'){exit(0);}
$pdo=db();$lock='wa_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
$q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)exit(0);
$exit=0;
try{
 $eventos=whatsapp_reconciliar_eventos($pdo);
}catch(Throwable $ex){error_log('WhatsApp worker: falha na reconciliacao');$exit=1;$eventos=0;}
try{
 $total=whatsapp_notificar_pagamentos($pdo)+whatsapp_notificar_mensalidades($pdo)+whatsapp_notificar_lembretes($pdo)+whatsapp_notificar_chamados($pdo);
 $pdo->exec("UPDATE saas_whatsapp_envios v JOIN saas_integracoes i ON i.id=v.integracao_id LEFT JOIN saas_whatsapp_contatos c ON c.id=v.contato_id AND c.integracao_id=i.id LEFT JOIN saas_whatsapp_modelos m ON m.id=v.modelo_id AND m.integracao_id=i.id JOIN empresas e ON e.id=i.empresa_id SET v.status='cancelado',v.erro='Autorização ou modelo indisponível' WHERE i.provedor='whatsapp' AND i.ambiente='teste' AND v.status='pendente' AND (c.id IS NULL OR c.consentimento=0 OR c.revogado_em IS NOT NULL OR m.id IS NULL OR m.ativo=0 OR e.ativo=0)");
 $enviados=whatsapp_processar_fila($pdo);
 $eventos+=whatsapp_reconciliar_eventos($pdo);
 echo date('c').' WhatsApp: '.$total." novos registros; ".$enviados." envios confirmados; ".$eventos." eventos reconciliados.\n";
}catch(Throwable $ex){error_log('WhatsApp worker: falha no processamento');$exit=1;}
finally{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
exit($exit);
