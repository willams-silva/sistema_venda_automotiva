<?php
require_once __DIR__.'/integracao_crypto.php';
function asaas_config(PDO $pdo,int $empresa,int $integracao):array{
 if(getenv('SAAS_ASAAS_TEST_ENABLED')!=='1')throw new RuntimeException('Sandbox indisponível.');
 $q=$pdo->prepare("SELECT i.id FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.empresa_id=? AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1");
 $q->execute([$integracao,$empresa]);if(!$q->fetchColumn())throw new RuntimeException('Integração indisponível.');
 $key=ler_credencial($pdo,$empresa,$integracao,'api_key');
 if($key===''||strlen($key)>512||preg_match('/[\x00-\x20\x7f]/',$key))throw new RuntimeException('Credencial inválida.');
 return ['base_url'=>'https://api-sandbox.asaas.com/v3','api_key'=>$key];
}
