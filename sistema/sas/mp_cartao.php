<?php
require dirname(__DIR__).'/guard.php';
require dirname(__DIR__).'/mp_cartao.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');$pdo=db();$id=(int)($_GET['id']??0);$mid=(int)($_GET['mensalidade']??0);
$q=$pdo->prepare("SELECT i.empresa_id,m.valor FROM saas_integracoes i JOIN empresas e ON e.id=i.empresa_id JOIN saas_assinaturas a ON a.empresa_id=e.id JOIN saas_mensalidades m ON m.assinatura_id=a.id WHERE i.id=? AND m.id=? AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 AND a.status='ativa' AND m.status='pendente' AND m.valor>0");$q->execute([$id,$mid]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r){http_response_code(404);exit;}
try{mp_config($pdo,(int)$r['empresa_id'],$id);$pk=ler_credencial($pdo,(int)$r['empresa_id'],$id,'public_key');if(!preg_match('/^TEST-[A-Za-z0-9-]{8,200}$/D',$pk))throw new RuntimeException();}catch(Throwable $ex){http_response_code(503);exit('Configure as credenciais de teste.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 header('Content-Type: application/json; charset=UTF-8');
 if(!hash_equals(csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))){http_response_code(403);exit('{}');}
 if(time()-(int)($_SESSION['mp_cartao_ultimo']??0)<10){http_response_code(429);exit('{}');}
 $_SESSION['mp_cartao_ultimo']=time();
 try{$raw=file_get_contents('php://input',false,null,0,16385);if(strlen($raw)>16384)throw new RuntimeException();$d=json_decode($raw,true,16,JSON_THROW_ON_ERROR);$s=mp_emitir_cartao($pdo,(int)$r['empresa_id'],$id,$mid,(string)($d['email']??''),(string)($d['token']??''),(string)($d['metodo']??''),(int)($d['parcelas']??0));echo json_encode(['status'=>$s]);}catch(Throwable $ex){http_response_code(400);echo json_encode(['erro'=>'Operação não confirmada. Consulte o histórico.']);}exit;
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Cartão de teste</title><link rel="stylesheet" href="tema.css?v=2"><script src="https://sdk.mercadopago.com/js/v2"></script></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><section><a href="mp_pagamentos.php?id=<?=$id?>">Voltar</a><h1>Cartão Mercado Pago — Teste</h1><p>Use exclusivamente cartões e dados fictícios de teste. Valor: R$ <?=e($r['valor'])?></p><div id="cardPaymentBrick_container"></div><p id="resultado" role="status"></p></section></main><script>
const mp=new MercadoPago(<?=json_encode($pk,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>,{locale:'pt-BR'});
const resultado=document.getElementById('resultado');
mp.bricks().create('cardPayment','cardPaymentBrick_container',{
 initialization:{amount:<?=json_encode((float)$r['valor'])?>},
 customization:{paymentMethods:{maxInstallments:12}},
 callbacks:{onReady:()=>{},onError:()=>{resultado.textContent='Formulário indisponível.';},onSubmit:(d)=>fetch(location.href,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':<?=json_encode(csrf(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>},body:JSON.stringify({token:d.token,metodo:d.payment_method_id,parcelas:d.installments,email:d.payer?.email})}).then(async r=>{const j=await r.json();resultado.textContent=r.ok?'Registro: '+j.status+' — consulte o histórico para confirmar o pagamento.':'Operação não confirmada.';if(!r.ok)throw new Error('Falha');}).catch(()=>{resultado.textContent='Operação não confirmada. Consulte o histórico antes de repetir.';throw new Error('Falha');})}
}).catch(()=>{resultado.textContent='Não foi possível carregar o formulário.';});
</script></body></html>
