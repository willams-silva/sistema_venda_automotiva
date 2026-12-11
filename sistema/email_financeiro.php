<?php
require_once __DIR__.'/email_fila.php';
function notificar_mensalidades(int $limite=100): int {
 $pdo=db();$limite=max(1,min(500,$limite));$n=0;
 $sql="SELECT m.id,m.valor,m.vencimento,e.id empresa_id,e.nome empresa,u.id usuario_id,u.email,t.codigo FROM saas_mensalidades m JOIN saas_assinaturas a ON a.id=m.assinatura_id JOIN empresas e ON e.id=a.empresa_id AND e.ativo=1 JOIN usuarios u ON u.empresa_id=e.id AND u.ativo=1 AND u.perfil='administrador' JOIN saas_email_modelos t ON t.ativo=1 AND ((t.codigo='mensalidade_gerada' AND m.status='pendente' AND m.vencimento>=CURDATE()) OR (t.codigo='mensalidade_vencida' AND m.status='pendente' AND m.vencimento<CURDATE()) OR (t.codigo='pagamento_confirmado' AND m.status='paga' AND m.pagamento=CURDATE())) LEFT JOIN saas_email_envios x ON x.chave_evento=CONCAT(t.codigo,':',m.id,':',u.id) WHERE x.id IS NULL AND u.email LIKE '%@%' ORDER BY m.id,u.id,t.codigo LIMIT $limite";
 foreach($pdo->query($sql)->fetchAll() as $r){
 if(!filter_var($r['email'],FILTER_VALIDATE_EMAIL))continue;
 $vars=['empresa'=>$r['empresa'],'valor'=>'R$ '.number_format((float)$r['valor'],2,',','.'),'vencimento'=>date('d/m/Y',strtotime($r['vencimento']))];
 if(enfileirar_email($r['codigo'],(int)$r['empresa_id'],$r['email'],$vars,$r['codigo'].':'.$r['id'].':'.$r['usuario_id']))$n++;
 }
 return $n;
}
