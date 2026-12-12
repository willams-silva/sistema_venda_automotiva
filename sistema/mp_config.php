<?php
require_once __DIR__.'/integracao_crypto.php';
function mp_config(PDO $pdo,int $empresa,int $integracao):array{
 if(getenv('SAAS_MP_TEST_ENABLED')!=='1')throw new RuntimeException('Mercado Pago teste desativado.');
 $q=$pdo->prepare("SELECT i.id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.empresa_id=? AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1");
 $q->execute([$integracao,$empresa]);if(!$q->fetchColumn())throw new RuntimeException('Integração indisponível.');
 $token=ler_credencial($pdo,$empresa,$integracao,'access_token');
 if(!str_starts_with($token,'TEST-')||strlen($token)>512||preg_match('/[\x00-\x20\x7f]/',$token))throw new RuntimeException('Credencial de teste inválida.');
 return ['base_url'=>'https://api.mercadopago.com','access_token'=>$token];
}
