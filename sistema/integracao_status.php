<?php
require_once __DIR__.'/integracao_crypto.php';
function requisitos_integracao(string $provedor): array {
 return match($provedor){
 'api'=>[], 'asaas'=>['api_key','webhook_token'], 'mercado_pago'=>['access_token','webhook_secret'],
 'whatsapp'=>['access_token','app_secret','phone_number_id','waba_id','verify_token'], 'webhook'=>['signing_secret'],
 default=>throw new InvalidArgumentException('Provedor inválido.')
 };
}
function provedor_disponivel(string $provedor,string $ambiente):bool {
 // Enable providers here only after their runtime and environment isolation are implemented.
 return $ambiente==='teste' && (($provedor==='api' && getenv('SAAS_API_TEST_ENABLED')==='1') || ($provedor==='webhook' && getenv('SAAS_WEBHOOK_TEST_ENABLED')==='1' && extension_loaded('curl')));
}
function motivo_integracao(PDO $pdo,array $r):string {
 if(!(int)$r['empresa_ativa'])return 'Empresa inativa.';
 if(!provedor_disponivel($r['provedor'],$r['ambiente']))return 'Provedor ainda não liberado.';
 foreach(requisitos_integracao($r['provedor']) as $nome){
 try{if(strlen(ler_credencial($pdo,(int)$r['empresa_id'],(int)$r['id'],$nome))<($nome==='signing_secret'?32:1))return 'Credencial obrigatória ausente.';}
 catch(Throwable $ex){return 'Credenciais obrigatórias indisponíveis ou inválidas.';}
 }
 return '';
}
function ativar_integracao(PDO $pdo,int $id,int $autor):void{
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare('SELECT i.*,e.ativo empresa_ativa FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch();
 if(!$r||motivo_integracao($pdo,$r)!=='')throw new RuntimeException('Requisitos de ativação não atendidos.');
 $pdo->prepare('UPDATE saas_integracoes SET ativo=1,atualizado_por=?,atualizado_em=NOW() WHERE id=?')->execute([$autor,$id]);$pdo->commit();
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
