<?php
require dirname(__DIR__).'/guard.php';
require_once dirname(__DIR__).'/mp_estornos_execucao.php';
require_once dirname(__DIR__).'/mp_estornos_reconciliar.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
$pdo=db();$pagina='integracoes';header('Cache-Control: no-store');
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 if(($_POST['confirmar']??'')!=='1')throw new RuntimeException();
 if(time()-(int)($_SESSION['mp_estorno_acao']??0)<10)throw new RuntimeException();
 $_SESSION['mp_estorno_acao']=time();
 $acao=$_POST['acao']??'';
 if($acao==='solicitar'){
 $q=$pdo->prepare("SELECT p.id,p.integracao_id,i.empresa_id FROM saas_mp_pagamentos p JOIN saas_integracoes i ON i.id=p.integracao_id WHERE p.id=? AND i.provedor='mercado_pago' AND i.ambiente='teste'");$q->execute([(int)($_POST['pagamento']??0)]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException();
 $id=mp_solicitar_estorno($pdo,(int)$r['empresa_id'],(int)$r['integracao_id'],(int)$r['id'],(int)$u['id'],(string)($_POST['tipo']??''),str_replace(',','.',(string)($_POST['valor']??'0')),(string)($_POST['motivo']??''));
 $msg='Solicitação registrada: '.$id.'. Nenhum envio realizado.';
 }elseif(in_array($acao,['executar','verificar'],true)){
 $q=$pdo->prepare("SELECT s.id,p.integracao_id,i.empresa_id FROM saas_mp_estornos_sandbox s JOIN saas_mp_pagamentos p ON p.id=s.pagamento_id JOIN saas_integracoes i ON i.id=p.integracao_id WHERE s.id=? AND i.provedor='mercado_pago' AND i.ambiente='teste'");$q->execute([(int)($_POST['operacao']??0)]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException();
 $args=[$pdo,(int)$r['empresa_id'],(int)$r['integracao_id'],(int)$r['id']];
 $resultado=$acao==='executar'?mp_executar_estorno(...$args):mp_reconciliar_estorno(...$args);
 $msg='Resultado: '.$resultado.'. Use Verificar para atualizar a conciliação.';
 }else throw new RuntimeException();
 }catch(Throwable $ex){$msg='Operação não concluída. Confira os dados, configuração e histórico antes de tentar novamente.';}
 $_SESSION['mp_estorno_msg']=$msg;header('Location: mp_estornos.php');exit;
}
$msg=$_SESSION['mp_estorno_msg']??'';unset($_SESSION['mp_estorno_msg']);
$empresa=max(0,(int)($_GET['empresa']??0));$status=$_GET['status']??'';if(!in_array($status,['pendente','processando','confirmado','falhou','incerto'],true))$status='';
function mp_est_data($v,$d){return is_string($v)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)&&checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4))?$v:$d;}
$inicio=mp_est_data($_GET['inicio']??null,date('Y-m-01'));$fim=mp_est_data($_GET['fim']??null,date('Y-m-d'));if($inicio>$fim){http_response_code(400);exit('Período inválido.');}
$base=" FROM saas_mp_pagamentos p JOIN saas_integracoes i ON i.id=p.integracao_id JOIN empresas e ON e.id=i.empresa_id JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id AND a.empresa_id=e.id ";
$where=" WHERE i.provedor='mercado_pago' AND i.ambiente='teste'";$args=[];if($empresa){$where.=' AND e.id=?';$args[]=$empresa;}
$q=$pdo->prepare("SELECT p.id,p.valor,p.status,e.nome".$base.$where." AND e.ativo=1 AND p.pagamento_externo IS NOT NULL AND p.status IN ('emitido','aprovado') ORDER BY p.id DESC LIMIT 200");$q->execute($args);$pagamentos=$q->fetchAll(PDO::FETCH_ASSOC);
$qargs=array_merge($args,[$inicio,$fim]);$w=$where." AND s.criado_em>=? AND s.criado_em<DATE_ADD(?,INTERVAL 1 DAY)";if($status!==''){$w.=' AND s.status=?';$qargs[]=$status;}
$q=$pdo->prepare("SELECT s.*,e.nome empresa,u.nome autor".$base." JOIN saas_mp_estornos_sandbox s ON s.pagamento_id=p.id JOIN usuarios u ON u.id=s.solicitado_por".$w." ORDER BY s.id DESC LIMIT 200");$q->execute($qargs);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
$empresas=$pdo->query('SELECT id,nome FROM empresas ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);
$habilitado=getenv('SAAS_MP_TEST_ENABLED')==='1'&&getenv('SAAS_MP_ESTORNOS_SANDBOX_ENABLED')==='1';
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Estornos Mercado Pago</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Sair</button></form></header><section><h1>Estornos e cancelamentos — Sandbox</h1><p>Operações de teste. Financeiro real não é alterado. Solicitar não executa a operação.</p><?php if(!$habilitado):?><p>Operações desabilitadas na configuração do ambiente.</p><?php endif;?><?php if($msg):?><p><?=e($msg)?></p><?php endif;?>
<div class="card"><form method="get"><label>Empresa<select name="empresa"><option value="0">Todas</option><?php foreach($empresas as $em):?><option value="<?=(int)$em['id']?>" <?=$empresa===(int)$em['id']?'selected':''?>><?=e($em['nome'])?></option><?php endforeach;?></select></label><label>Início<input type="date" name="inicio" value="<?=e($inicio)?>"></label><label>Fim<input type="date" name="fim" value="<?=e($fim)?>"></label><label>Status<select name="status"><option value="">Todos</option><?php foreach(['pendente','processando','confirmado','falhou','incerto'] as $s):?><option <?=$status===$s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select></label><button>Filtrar</button></form></div>
<?php if($habilitado):?><div class="card"><h2>Nova solicitação</h2><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="acao" value="solicitar"><label>Pagamento<select name="pagamento" required><option value="">Selecione</option><?php foreach($pagamentos as $p):?><option value="<?=(int)$p['id']?>"><?=e($p['nome'].' #'.$p['id'].' R$ '.$p['valor'].' — '.$p['status'])?></option><?php endforeach;?></select></label><label>Operação<select name="tipo"><option value="cancelamento">Cancelamento</option><option value="estorno_total">Estorno total do saldo restante</option><option value="estorno_parcial">Estorno parcial</option></select></label><label>Valor parcial (zero para total/cancelamento)<input name="valor" type="number" min="0" step="0.01" value="0" required></label><label>Motivo<textarea name="motivo" maxlength="255" required></textarea></label><label><input type="checkbox" name="confirmar" value="1" required> Confirmo a solicitação de teste</label><button>Registrar solicitação</button></form></div><?php endif;?>
<div class="card scroll"><h2>Histórico</h2><table><thead><tr><th>ID</th><th>Empresa</th><th>Pagamento</th><th>Tipo</th><th>Valor</th><th>Motivo</th><th>Solicitante</th><th>Status</th><th>Data</th><th>Retorno</th><th>Ações</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=(int)$r['id']?></td><td><?=e($r['empresa'])?></td><td><?=(int)$r['pagamento_id']?></td><td><?=e($r['tipo'])?></td><td><?=e($r['valor'])?></td><td><?=e($r['motivo'])?></td><td><?=e($r['autor'])?></td><td><?=e($r['status'])?></td><td><?=e($r['criado_em'])?></td><td><?=e($r['erro']??$r['operacao_externa']??'')?></td><td><?php if($habilitado&&in_array($r['status'],['pendente','incerto','processando','confirmado'],true)):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="operacao" value="<?=(int)$r['id']?>"><label><input type="checkbox" name="confirmar" value="1" required> Confirmo</label><button name="acao" value="<?=$r['status']==='pendente'?'executar':'verificar'?>"><?=$r['status']==='pendente'?'Executar na API de teste':'Verificar pela API'?></button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table><p>Até 200 registros por filtro. Estornos incertos não são reenviados.</p></div></section></main></body></html>
