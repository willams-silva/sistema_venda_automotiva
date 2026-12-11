<?php
require dirname(__DIR__).'/guard.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$erro='';
$groups=[
'Dados institucionais'=>['razao_social'=>['Razão social',200],'nome_fantasia'=>['Nome fantasia',150],'cnpj'=>['CNPJ',18],'endereco'=>['Endereço',255]],
'Identidade visual'=>['nome_sistema'=>['Nome do sistema',150],'logo_url'=>['URL HTTPS da logomarca',2048],'cor_primaria'=>['Cor primária',7,'color'],'cor_secundaria'=>['Cor secundária',7,'color'],'mensagem_login'=>['Mensagem de login',255]],
'Contato e suporte'=>['telefone'=>['Telefone',30],'whatsapp'=>['WhatsApp',30],'email_suporte'=>['E-mail de suporte',254,'email']],
'Cobrança'=>['dia_vencimento'=>['Dia de vencimento (1 a 28)',2,'number',1,28],'tolerancia_atraso'=>['Tolerância em dias',3,'number',0,365]],
'Sistema'=>['fuso_horario'=>['Fuso horário',64],'manutencao'=>['Modo de manutenção',1,'checkbox'],'mensagem_manutencao'=>['Mensagem de manutenção',255]],
'SMTP'=>['smtp_host'=>['Servidor SMTP',255],'smtp_porta'=>['Porta',5,'number',1,65535],'smtp_usuario'=>['Usuário SMTP',254],'smtp_seguranca'=>['Segurança',8,'select'],'smtp_remetente'=>['E-mail remetente',254,'email'],'smtp_nome_remetente'=>['Nome remetente',150]]
];
if($_SERVER['REQUEST_METHOD']==='POST'){
if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
try{
$sets=[];$values=[];
foreach($groups as $fields)foreach($fields as $k=>$f){
$type=$f[2]??'text';$v=trim((string)($_POST[$k]??''));
if($type==='checkbox')$v=isset($_POST[$k])?1:0;
elseif($type==='number'){if(!ctype_digit($v)||(int)$v<$f[3]||(int)$v>$f[4])throw new Exception();$v=(int)$v;}
elseif(strlen($v)>$f[1])throw new Exception();
if($type==='email'&&$v!==''&&!filter_var($v,FILTER_VALIDATE_EMAIL))throw new Exception();
if($type==='color'&&!preg_match('/^#[0-9a-fA-F]{6}$/D',$v))throw new Exception();
if($k==='nome_sistema'&&$v==='')throw new Exception();
if($k==='logo_url'&&$v!==''&&(!filter_var($v,FILTER_VALIDATE_URL)||strtolower(parse_url($v,PHP_URL_SCHEME))!=='https'||parse_url($v,PHP_URL_USER)!==null))throw new Exception();
if($k==='fuso_horario'&&!in_array($v,DateTimeZone::listIdentifiers(),true))throw new Exception();
if($k==='smtp_seguranca'&&!in_array($v,['starttls','tls'],true))throw new Exception();
$sets[]=$k.'=?';$values[]=$v===''?null:$v;
}
$values[]=$u['id'];$pdo->prepare('UPDATE saas_configuracoes SET '.implode(',',$sets).',atualizado_por=? WHERE id=1')->execute($values);
header('Location: configuracoes.php?salvo=1');exit;
}catch(Throwable $ex){$erro='Não foi possível salvar. Confira os campos e limites informados.';}
}
$c=$pdo->query('SELECT * FROM saas_configuracoes WHERE id=1')->fetch();if(!$c){http_response_code(503);exit('Execute a migração 009.');}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Configurações gerais</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='configuracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Sair</button></form></header><section><h1>Configurações gerais</h1><p><a href="email_teste.php">Testar envio SMTP</a></p><?php if($erro):?><p role="alert"><?=e($erro)?></p><?php elseif(isset($_GET['salvo'])):?><p role="status">Configurações salvas.</p><?php endif;?><p>Parâmetros globais. Identidade visual e manutenção já integradas. Cobrança e envio SMTP serão integrados posteriormente. A manutenção bloqueia o acesso das empresas, mas preserva o acesso SaaS.</p><form method="post" onsubmit="return !this.elements.manutencao.checked || confirm('Ativar ou manter a manutenção? As empresas ficarão sem acesso.');"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php foreach($groups as $title=>$fields):?><div class="card"><h2><?=e($title)?></h2><?php foreach($fields as $k=>$f):$type=$f[2]??'text';?><label><?=e($f[0])?> <?php if($type==='checkbox'):?><input type="checkbox" name="<?=e($k)?>" value="1" <?=$c[$k]?'checked':''?>><?php elseif($type==='select'):?><select name="<?=e($k)?>"><?php foreach(['starttls','tls'] as $opt):?><option value="<?=$opt?>" <?=$c[$k]===$opt?'selected':''?>><?=$opt?></option><?php endforeach;?></select><?php else:?><input name="<?=e($k)?>" type="<?=e($type)?>" value="<?=e($c[$k]??'')?>" maxlength="<?=$f[1]?>" <?php if($type==='number'):?>min="<?=$f[3]?>" max="<?=$f[4]?>" required<?php endif;?> <?=$k==='nome_sistema'||$k==='fuso_horario'?'required':''?>><?php endif;?></label><?php endforeach;?></div><?php endforeach;?><button>Salvar configurações</button></form><p>Última atualização: <?=e($c['atualizado_em'])?></p></section></main></body></html>