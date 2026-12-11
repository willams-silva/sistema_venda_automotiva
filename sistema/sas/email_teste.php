<?php
require dirname(__DIR__).'/guard.php';
require dirname(__DIR__).'/email_smtp.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 if(time()-(int)($_SESSION['smtp_teste_em']??0)<60){$msg='Aguarde 60 segundos entre testes.';}
 else{
 $_SESSION['smtp_teste_em']=time();
 try{if(($_POST['acao']??'')==='conexao'){testar_conexao_smtp();$msg='Conexão e autenticação SMTP concluídas.';}else{enviar_email_smtp(trim((string)($_POST['destinatario']??'')),'Teste SMTP - Sistema Automotivo','Este é um teste de envio do sistema automotivo.');$msg='Mensagem aceita pelo servidor SMTP. Confira a caixa de entrada e spam.';}}catch(Throwable $ex){$msg=$ex instanceof RuntimeException?$ex->getMessage():'Falha no teste SMTP.';}
 }
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Teste SMTP</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='configuracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><h1>Teste SMTP</h1><div class="card"><p>Configure o servidor em Configurações gerais e a variável SAAS_SMTP_PASSWORD no ambiente PHP.</p><p>Biblioteca: <?=is_file(dirname(__DIR__,2).'/vendor/autoload.php')?'Autoload disponível':'Instalação pendente'?></p><p>Credencial: <?=getenv('SAAS_SMTP_PASSWORD')?'Configurada':'Não configurada'?></p><?php if($msg):?><p role="status"><?=e($msg)?></p><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label>Destinatário <input type="email" name="destinatario" maxlength="254"></label><button name="acao" value="envio">Enviar teste</button> <button name="acao" value="conexao">Testar conexão</button></form><a href="email_modelos.php">Modelos de mensagens</a> | <a href="configuracoes.php">Voltar às configurações</a></div></section></main></body></html>
