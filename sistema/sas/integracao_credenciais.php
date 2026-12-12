<?php
require dirname(__DIR__).'/guard.php';
require dirname(__DIR__).'/integracao_crypto.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');
$pdo=db();$id=(int)($_GET['id']??0);$erro='';
$campos=['asaas'=>['api_key','webhook_token'],'mercado_pago'=>['access_token','webhook_secret'],'whatsapp'=>['access_token','app_secret'],'webhook'=>['signing_secret'],'api'=>[]];
$q=$pdo->prepare('SELECT i.*,e.nome empresa FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=?');$q->execute([$id]);$r=$q->fetch();if(!$r){http_response_code(404);exit;}
$nomes=$campos[$r['provedor']]??[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 $pdo->beginTransaction();$q=$pdo->prepare('SELECT ativo FROM saas_integracoes WHERE id=? FOR UPDATE');$q->execute([$id]);$ativo=$q->fetchColumn();if($ativo===false||(int)$ativo!==0)throw new RuntimeException();
 foreach($nomes as $nome){$valor=$_POST[$nome]??'';if(!is_string($valor))throw new RuntimeException();if($r['provedor']==='asaas'&&$valor!==''&&(preg_match('/[\\x00-\\x20\\x7f]/',$valor)||strlen($valor)>512||($nome==='webhook_token'&&strlen($valor)<32)))throw new RuntimeException();if($valor!=='')salvar_credencial($pdo,$id,$nome,$valor,(int)$u['id']);}
 $pdo->prepare('UPDATE saas_integracoes SET atualizado_por=?,atualizado_em=NOW() WHERE id=?')->execute([$u['id'],$id]);$pdo->commit();header('Location: integracao_credenciais.php?id='.$id);exit;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();$erro='Não foi possível salvar. Verifique a chave do servidor e desative a integração antes de alterar credenciais.';}
}
$q=$pdo->prepare('SELECT nome,atualizado_em FROM saas_integracao_credenciais WHERE integracao_id=?');$q->execute([$id]);$salvas=$q->fetchAll(PDO::FETCH_KEY_PAIR);
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Credenciais</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="integracoes.php">Voltar</a><h1>Credenciais</h1><?php if($r['provedor']==='asaas'&&$r['ambiente']==='teste'):?><p><a href="asaas_teste.php?id=<?=$id?>">Testar conexão Asaas</a></p><?php endif;?><p><?=e($r['empresa'])?> — <?=e($r['provedor'])?> — <?=e($r['ambiente'])?></p><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card"><?php if($r['provedor']==='asaas'):?><p>Use a chave da conta correspondente ao ambiente indicado. Configure um token de webhook aleatório com pelo menos 32 caracteres, distinto da chave API. Não compartilhe credenciais.</p><?php endif;?><p>Deixe em branco para preservar a credencial existente. A chave original nunca é exibida.</p><?php if($nomes&&!$r['ativo']):?><form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php foreach($nomes as $nome):?><label><?=e($nome)?> — <?=isset($salvas[$nome])?'Configurada (••••••••)':'Não configurada'?><input type="password" name="<?=e($nome)?>" autocomplete="new-password" maxlength="8192"></label><?php endforeach;?><button>Salvar credenciais</button></form><?php else:?><p>API utiliza tokens próprios. Integrações ativas devem ser desativadas antes de alterações.</p><?php endif;?></div></section></main></body></html>
