<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$erro='';
$vars=['mensalidade_gerada'=>['empresa','valor','vencimento'],'mensalidade_vencida'=>['empresa','vencimento'],'pagamento_confirmado'=>['empresa','valor'],'chamado_resposta'=>['empresa','chamado']];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 $id=(int)($_POST['id']??0);$q=$pdo->prepare('SELECT codigo FROM saas_email_modelos WHERE id=?');$q->execute([$id]);$codigo=$q->fetchColumn();
 $assunto=trim((string)($_POST['assunto']??''));$corpo=trim((string)($_POST['corpo']??''));
 if(!isset($vars[$codigo])||!$assunto||!$corpo||strlen($assunto)>200||strlen($corpo)>16000||preg_match('/[\r\n]/',$assunto))throw new Exception();
 preg_match_all('/\{\{([^{}]+)\}\}/',$assunto.' '.$corpo,$m);
 if(array_diff($m[1],$vars[$codigo]))throw new Exception();
 $pdo->prepare('UPDATE saas_email_modelos SET assunto=?,corpo=?,ativo=? WHERE id=?')->execute([$assunto,$corpo,isset($_POST['ativo'])?1:0,$id]);
 header('Location: email_modelos.php');exit;
 }catch(Throwable $ex){$erro='Confira os campos e as variáveis permitidas.';}
}
$rows=$pdo->query('SELECT * FROM saas_email_modelos ORDER BY id')->fetchAll();
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Modelos de mensagens</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='configuracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><h1>Modelos de mensagens</h1><p><a href="email_envios.php">Central de notificações</a> | <a href="email_teste.php">Teste SMTP</a> | <a href="configuracoes.php">Configurações gerais</a></p><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php endif;?><?php foreach($rows as $r):if(!isset($vars[$r['codigo']]))continue;?><div class="card"><h2><?=e(str_replace('_',' ',$r['codigo']))?></h2><p>Variáveis: <?=e(implode(', ',array_map(fn($v)=>'{{'.$v.'}}',$vars[$r['codigo']])))?></p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><label>Assunto <input name="assunto" required maxlength="200" value="<?=e($r['assunto'])?>"></label><label>Mensagem <textarea name="corpo" required rows="5" maxlength="16000"><?=e($r['corpo'])?></textarea></label><label><input type="checkbox" name="ativo" <?=$r['ativo']?'checked':''?>> Ativar notificação</label><button>Salvar modelo</button></form></div><?php endforeach;?></section></main></body></html>
