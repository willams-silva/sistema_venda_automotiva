<?php
require_once __DIR__.'/mp_pagamentos.php';
function mp_recuperar_pix(PDO $pdo,int $empresa,int $integracao,string $ref):bool{
 $q=$pdo->prepare("SELECT p.* FROM saas_mp_pagamentos p JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id WHERE p.integracao_id=? AND a.empresa_id=? AND p.referencia=? AND p.forma='PIX' AND p.status IN ('incerto','processando') AND p.pagamento_externo IS NULL AND p.atualizado_em<DATE_SUB(NOW(),INTERVAL 2 MINUTE)");
 $q->execute([$integracao,$empresa,$ref]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)return false;
 $d=mp_consultar_referencia($pdo,$empresa,$integracao,$ref);
 if(count($d['results'])!==1||(int)($d['paging']['total']??0)!==1)return false;
 $p=$d['results'][0];$id=(string)($p['id']??'');
 if(!preg_match('/^[0-9]{1,100}$/D',$id)||($p['external_reference']??null)!==$ref||($p['payment_method_id']??null)!=='pix'||($p['currency_id']??null)!=='BRL'||!is_numeric($p['transaction_amount']??null)||round((float)$p['transaction_amount']*100)!==round((float)$r['valor']*100)||!is_string($p['status']??null)||strlen($p['status'])>80)return false;
 $q=$pdo->prepare("UPDATE saas_mp_pagamentos SET pagamento_externo=?,status_externo=?,status='emitido',erro=NULL WHERE id=? AND status IN ('incerto','processando') AND pagamento_externo IS NULL");$q->execute([$id,$p['status'],$r['id']]);return $q->rowCount()===1;
}

function mp_recuperar_cartao(PDO $pdo,int $empresa,int $integracao,string $ref):bool{
 $q=$pdo->prepare("SELECT p.* FROM saas_mp_pagamentos p JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id WHERE p.integracao_id=? AND a.empresa_id=? AND p.referencia=? AND p.forma='CARTAO' AND p.status IN ('incerto','processando') AND p.pagamento_externo IS NULL AND p.atualizado_em<DATE_SUB(NOW(),INTERVAL 2 MINUTE)");
 $q->execute([$integracao,$empresa,$ref]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)return false;
 $d=mp_consultar_referencia($pdo,$empresa,$integracao,$ref);
 if(count($d['results'])!==1||(int)($d['paging']['total']??0)!==1)return false;
 $p=$d['results'][0];$id=(string)($p['id']??'');
 if(!preg_match('/^[0-9]{1,100}$/D',$id)||($p['external_reference']??null)!==$ref||($p['payment_type_id']??null)!=='credit_card'||($p['live_mode']??null)!==false||($p['currency_id']??null)!=='BRL'||!is_numeric($p['transaction_amount']??null)||round((float)$p['transaction_amount']*100)!==round((float)$r['valor']*100)||!is_string($p['status']??null)||strlen($p['status'])>80)return false;
 $q=$pdo->prepare("UPDATE saas_mp_pagamentos SET pagamento_externo=?,status_externo=?,status='emitido',erro=NULL WHERE id=? AND status IN ('incerto','processando') AND pagamento_externo IS NULL");$q->execute([$id,$p['status'],$r['id']]);return $q->rowCount()===1;
}
