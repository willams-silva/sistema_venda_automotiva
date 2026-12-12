<?php
require_once __DIR__.'/mp_pagamentos.php';
function mp_checkout_verificar(PDO $pdo,int $empresa,int $integracao,string $ref):bool{
 $q=$pdo->prepare("SELECT p.* FROM saas_mp_pagamentos p JOIN saas_mp_checkout c ON c.pagamento_id=p.id JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id WHERE p.integracao_id=? AND a.empresa_id=? AND p.referencia=? AND p.forma='CHECKOUT' AND p.status='emitido'");$q->execute([$integracao,$empresa,$ref]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)return false;
 $d=mp_consultar_referencia($pdo,$empresa,$integracao,$ref);if((int)($d['paging']['total']??0)>1||count($d['results'])>1){$pdo->prepare("UPDATE saas_mp_pagamentos SET erro='Multiplos pagamentos encontrados; revisao manual obrigatoria.' WHERE id=?")->execute([$r['id']]);return false;}if(count($d['results'])!==1||(int)($d['paging']['total']??0)!==1)return false;
 $p=$d['results'][0];$id=(string)($p['id']??'');$s=$p['status']??null;
 if(!preg_match('/^[0-9]{1,100}$/D',$id)||($p['live_mode']??null)!==false||($p['external_reference']??null)!==$ref||($p['currency_id']??null)!=='BRL'||!is_numeric($p['transaction_amount']??null)||round((float)$p['transaction_amount']*100)!==round((float)$r['valor']*100)||!is_string($s)||strlen($s)>80)return false;
 $q=$pdo->prepare("UPDATE saas_mp_pagamentos SET pagamento_externo=?,status_externo=?,erro=NULL WHERE id=? AND status='emitido' AND (pagamento_externo IS NULL OR pagamento_externo=?)");$q->execute([$id,$s,$r['id'],$id]);return $q->rowCount()===1;
}
