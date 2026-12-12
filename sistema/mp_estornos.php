<?php
require_once __DIR__.'/mp_processar_eventos.php';
require_once __DIR__.'/mp_pagamentos.php';
function mp_solicitar_estorno(PDO $pdo,int $empresa,int $integracao,int $pagamento,int $autor,string $tipo,string $valor,string $motivo):int{
 if(getenv('SAAS_MP_TEST_ENABLED')!=='1'||getenv('SAAS_MP_ESTORNOS_SANDBOX_ENABLED')!=='1')throw new RuntimeException('Operações de teste desabilitadas.');
 $motivo=trim($motivo);
 if(!in_array($tipo,['cancelamento','estorno_total','estorno_parcial'],true)||$motivo===''||strlen($motivo)>255||!preg_match('/^\d{1,10}(\.\d{1,2})?$/D',$valor))throw new InvalidArgumentException('Dados inválidos.');
 $sql="SELECT p.* FROM saas_mp_pagamentos p JOIN saas_integracoes i ON i.id=p.integracao_id JOIN empresas e ON e.id=i.empresa_id JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id AND a.empresa_id=e.id WHERE p.id=? AND i.id=? AND e.id=? AND e.ativo=1 AND i.provedor='mercado_pago' AND i.ambiente='teste'";
 $args=[$pagamento,$integracao,$empresa];$q=$pdo->prepare($sql);$q->execute($args);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r||!$r['pagamento_externo'])throw new RuntimeException('Pagamento indisponível.');
 $p=mp_consultar_pagamento($pdo,$empresa,$integracao,(string)$r['pagamento_externo']);
 $cent=static fn($v)=>is_numeric($v)?(int)round((float)$v*100):null;
 $total=$cent($p['transaction_amount']??null);$refund=$cent($p['transaction_amount_refunded']??null);
 if(($p['live_mode']??null)!==false||($p['external_reference']??null)!==$r['referencia']||($p['currency_id']??null)!=='BRL'||$total===null||$total<=0||$total!==$cent($r['valor'])||$refund===null||$refund<0||$refund>$total)throw new RuntimeException('Dados externos divergentes.');
 $saldo=$total-$refund;
 if($tipo==='cancelamento'){if(!in_array($p['status']??null,['pending','in_process'],true)||$refund!==0)throw new RuntimeException('Cancelamento indisponível.');$v=0;}
 else{if(($p['status']??null)!=='approved'||$saldo<=0)throw new RuntimeException('Estorno indisponível.');$v=$tipo==='estorno_total'?$saldo:$cent($valor);if($v===null||$v<=0||$v>$saldo||($tipo==='estorno_parcial'&&$v===$saldo))throw new RuntimeException('Valor inválido.');}
 $pdo->beginTransaction();try{
 $q=$pdo->prepare($sql.' FOR UPDATE');$q->execute($args);if($q->fetch(PDO::FETCH_ASSOC)!==$r)throw new RuntimeException('Pagamento alterado.');
 $q=$pdo->prepare("SELECT id FROM usuarios WHERE id=? AND perfil='saas' AND ativo=1");$q->execute([$autor]);if(!$q->fetchColumn())throw new RuntimeException('Usuário inválido.');
 $q=$pdo->prepare("SELECT id FROM saas_mp_estornos_sandbox WHERE pagamento_id=? AND status IN ('pendente','processando','incerto') FOR UPDATE");$q->execute([$pagamento]);if($q->fetchColumn())throw new RuntimeException('Existe operação em aberto.');
 $pdo->prepare("INSERT INTO saas_mp_estornos_sandbox(pagamento_id,solicitado_por,tipo,valor,motivo,chave_idempotencia) VALUES(?,?,?,?,?,?)")->execute([$pagamento,$autor,$tipo,number_format($v/100,2,'.',''),$motivo,mp_uuid()]);
 $id=(int)$pdo->lastInsertId();$pdo->commit();return $id;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
