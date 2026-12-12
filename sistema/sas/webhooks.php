<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
require_once dirname(__DIR__).'/webhook_transporte.php';
$pdo=db();$erro='';
$eventos=['teste.ping'=>'Teste de conectividade'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 $acao=$_POST['acao']??'';
 if($acao==='cadastrar'){
 $id=(int)($_POST['integracao']??0);$nome=trim((string)($_POST['nome']??''));$url=trim((string)($_POST['url']??''));$ev=$_POST['eventos']??[];
 $p=parse_url($url);
 if(!$nome||strlen($nome)>120||strlen($url)>2048||!filter_var($url,FILTER_VALIDATE_URL)||!is_array($p)||strtolower($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||isset($p['query'])||(isset($p['port'])&&$p['port']!==443)||!is_array($ev)||!$ev)throw new RuntimeException();
 foreach($ev as $v)if(!is_string($v)||!isset($eventos[$v]))throw new RuntimeException();
 $q=$pdo->prepare("INSERT INTO saas_webhook_destinos(integracao_id,nome,url,eventos,criado_por) SELECT i.id,?,?,?,? FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND i.provedor='webhook' AND e.ativo=1");
 $q->execute([$nome,$url,json_encode(array_values(array_unique($ev)),JSON_THROW_ON_ERROR),$u['id'],$id]);if(!$q->rowCount())throw new RuntimeException();
 }elseif($acao==='testar'){
 webhook_enfileirar_teste($pdo,(int)($_POST['id']??0));
 }elseif($acao==='ativar'){
 if(getenv('SAAS_WEBHOOK_TEST_ENABLED')!=='1'||!extension_loaded('curl'))throw new RuntimeException();
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("SELECT d.url,i.id integracao_id,i.empresa_id FROM saas_webhook_destinos d JOIN saas_integracoes i ON i.id=d.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE d.id=? AND i.ativo=1 AND i.provedor='webhook' AND i.ambiente='teste' AND e.ativo=1 FOR UPDATE");
 $id=(int)($_POST['id']??0);$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException();
 webhook_segredo($pdo,(int)$r['empresa_id'],(int)$r['integracao_id']);webhook_destino_validar($r['url']);
 $pdo->prepare('UPDATE saas_webhook_destinos SET ativo=1 WHERE id=?')->execute([$id]);$pdo->commit();
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 }elseif($acao==='desativar'){
 $pdo->prepare('UPDATE saas_webhook_destinos SET ativo=0 WHERE id=?')->execute([(int)($_POST['id']??0)]);
 }else throw new RuntimeException();
 header('Location: webhooks.php');exit;
 }catch(Throwable $ex){$erro='Não foi possível concluir. Confira a integração, o nome, a URL HTTPS e os eventos.';}
}
$integracoes=$pdo->query("SELECT i.id,i.ambiente,e.nome empresa FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id WHERE i.provedor='webhook' AND e.ativo=1 ORDER BY e.nome,i.ambiente")->fetchAll();
$filtro=(int)($_GET['integracao']??0);
$q=$pdo->prepare("SELECT d.id,d.nome,d.url,d.eventos,d.ativo,i.ambiente,e.nome empresa FROM saas_webhook_destinos d JOIN saas_integracoes i ON i.id=d.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE (?=0 OR i.id=?) ORDER BY d.id DESC LIMIT 200");$q->execute([$filtro,$filtro]);$rows=$q->fetchAll();
$contagens=$pdo->query("SELECT 'Entrada' fluxo,status,COUNT(*) total FROM saas_webhook_entradas GROUP BY status UNION ALL SELECT 'Saída',status,COUNT(*) FROM saas_webhook_entregas GROUP BY status")->fetchAll();
function csrfWebhook(){?><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php }
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Webhooks</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="integracoes.php">Voltar</a><h1>Webhooks</h1><p><a href="webhook_historico.php">Histórico de eventos e entregas</a></p><p>Ativação e teste disponíveis somente no ambiente de testes configurado.</p><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><div class="card"><h2>Novo destino</h2><?php if(!$integracoes):?><p>Cadastre primeiro uma integração Webhook em Integrações.</p><?php else:?><form method="post"><?php csrfWebhook();?><label>Empresa e ambiente<select name="integracao" required><?php foreach($integracoes as $r):?><option value="<?=(int)$r['id']?>"><?=e($r['empresa'].' — '.$r['ambiente'])?></option><?php endforeach;?></select></label><label>Nome<input name="nome" maxlength="120" required></label><label>URL HTTPS<input type="url" name="url" maxlength="2048" required></label><?php foreach($eventos as $k=>$v):?><label><input type="checkbox" name="eventos[]" value="<?=e($k)?>"><?=e($v)?></label><?php endforeach;?><button name="acao" value="cadastrar">Cadastrar</button></form><?php endif;?></div><div class="card"><form method="get"><label>Integração<select name="integracao"><option value="0">Todas</option><?php foreach($integracoes as $r):?><option value="<?=(int)$r['id']?>" <?=$filtro===(int)$r['id']?'selected':''?>><?=e($r['empresa'].' — '.$r['ambiente'])?></option><?php endforeach;?></select></label><button>Filtrar</button></form></div><div class="card scroll"><h2>Destinos</h2><table><thead><tr><th>Empresa</th><th>Ambiente</th><th>Nome</th><th>URL</th><th>Eventos</th><th>Status</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['empresa'])?></td><td><?=e($r['ambiente'])?></td><td><?=e($r['nome'])?></td><td><?=e($r['url'])?></td><td><?=e($r['eventos'])?></td><td><?=$r['ativo']?'Ativo':'Desativado'?></td><td><?php if($r['ativo']):?><form method="post"><?php csrfWebhook();?><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button name="acao" value="desativar">Desativar</button><button name="acao" value="testar">Enfileirar teste</button></form><?php elseif($r['ambiente']==='teste'):?><form method="post"><?php csrfWebhook();?><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button name="acao" value="ativar">Ativar</button></form><?php else:?>Produção bloqueada<?php endif;?></td></tr><?php endforeach;?></tbody></table><p>Até 200 destinos recentes.</p></div><div class="card scroll"><h2>Resumo global das filas</h2><table><thead><tr><th>Fluxo</th><th>Status</th><th>Total</th></tr></thead><tbody><?php foreach($contagens as $r):?><tr><td><?=e($r['fluxo'])?></td><td><?=e($r['status'])?></td><td><?=(int)$r['total']?></td></tr><?php endforeach;?></tbody></table><?php if(!$contagens):?><p>Nenhum evento registrado.</p><?php endif;?></div></section></main></body></html>
