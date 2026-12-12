<?php
require_once __DIR__.'/asaas_config.php';
function asaas_documento(string $s):string{
 $s=preg_replace('/[.\/\- ]/','',$s);
 if(!preg_match('/^(?:[0-9]{11}|[0-9]{14})$/D',$s)||count(array_unique(str_split($s)))===1)throw new RuntimeException('Documento inválido.');
 $n=strlen($s);for($i=$n-2;$i<$n;$i++){
 $sum=0;$weight=$n===11?$i+1:($i===12?5:6);
 for($j=0;$j<$i;$j++){ $sum+=(int)$s[$j]*$weight; $weight--;if($n===14&&$weight<2)$weight=9;}
 $d=$sum%11;$d=$d<2?0:11-$d;if($d!==(int)$s[$i])throw new RuntimeException('Documento inválido.');
 }return $s;
}
function asaas_cadastrar_cliente(PDO $pdo,int $empresa,int $integracao,string $nome,string $doc,string $email):string{
 $cfg=asaas_config($pdo,$empresa,$integracao);$doc=asaas_documento($doc);
 if(trim($nome)===''||strlen($nome)>200||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)))throw new RuntimeException('Dados inválidos.');
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("SELECT id FROM saas_integracoes WHERE id=? AND empresa_id=? AND provedor='asaas' AND ambiente='teste' FOR UPDATE");$q->execute([$integracao,$empresa]);if(!$q->fetchColumn())throw new RuntimeException();
 $q=$pdo->prepare("SELECT id FROM saas_asaas_clientes WHERE integracao_id=?");$q->execute([$integracao]);if($q->fetchColumn())throw new RuntimeException('Vínculo já existente.');
 $pdo->prepare("INSERT INTO saas_asaas_clientes(integracao_id,nome,documento,email,status) VALUES(?,?,?,?,'processando')")->execute([$integracao,$nome,$doc,$email?:null]);$id=(int)$pdo->lastInsertId();$pdo->commit();
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 $ch=null;$body='';$http=0;$external=null;
 try{
 $ch=curl_init($cfg['base_url'].'/customers');
 if(!$ch||!curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['name'=>$nome,'cpfCnpj'=>$doc,'email'=>$email?:null,'externalReference'=>'automotivo-cliente-'.$id],JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['access_token: '.$cfg['api_key'],'Content-Type: application/json','User-Agent: SistemaAutomotivo/1.0'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$data=json_decode($body,true);
 if($ok!==false&&$http>=200&&$http<300&&is_string($data['id']??null)&&preg_match('/^cus_[A-Za-z0-9_]{1,95}$/D',$data['id']))$external=$data['id'];
 }catch(Throwable $ex){}finally{if($ch)curl_close($ch);}
 $status=$external?'sincronizado':'incerto';
 $pdo->prepare("UPDATE saas_asaas_clientes SET cliente_externo=?,status=? WHERE id=? AND status='processando'")->execute([$external,$status,$id]);
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status) VALUES(?,'saida','asaas.cliente.criar',?,?)")->execute([$integracao,$external?'sucesso':'falha',$http?:null]);
 return $status;
}
