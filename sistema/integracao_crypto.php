<?php
function chave_integracao(int $versao=1): string {
 $raw=getenv('SAAS_INTEGRATION_KEY_V'.$versao);
 $key=is_string($raw)?base64_decode($raw,true):false;
 if($key===false||strlen($key)!==32)throw new RuntimeException('Chave de integração indisponível.');
 return $key;
}
function aad_integracao(int $id,string $nome,int $versao):string{return 'saas:'.$id.':'.$nome.':'.$versao;}
function salvar_credencial(PDO $pdo,int $id,string $nome,string $valor,int $autor):void{
 if(!preg_match('/^[a-z_]{1,80}$/D',$nome)||$valor===''||strlen($valor)>8192)throw new InvalidArgumentException('Credencial inválida.');
 $v=1;$nonce=random_bytes(12);$tag='';
 $cipher=openssl_encrypt($valor,'aes-256-gcm',chave_integracao($v),OPENSSL_RAW_DATA,$nonce,$tag,aad_integracao($id,$nome,$v),16);
 if($cipher===false)throw new RuntimeException('Falha de criptografia.');
 $q=$pdo->prepare('INSERT INTO saas_integracao_credenciais(integracao_id,nome,ciphertext,nonce,tag,versao_chave,atualizado_por) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE ciphertext=VALUES(ciphertext),nonce=VALUES(nonce),tag=VALUES(tag),versao_chave=VALUES(versao_chave),atualizado_por=VALUES(atualizado_por)');
 $q->execute([$id,$nome,$cipher,$nonce,$tag,$v,$autor]);
}
function ler_credencial(PDO $pdo,int $empresa,int $id,string $nome):string{
 $q=$pdo->prepare('SELECT c.* FROM saas_integracao_credenciais c JOIN saas_integracoes i ON i.id=c.integracao_id WHERE i.empresa_id=? AND i.id=? AND c.nome=?');$q->execute([$empresa,$id,$nome]);$r=$q->fetch();
 if(!$r)throw new RuntimeException('Credencial indisponível.');
 $v=(int)$r['versao_chave'];
 $valor=openssl_decrypt($r['ciphertext'],'aes-256-gcm',chave_integracao($v),OPENSSL_RAW_DATA,$r['nonce'],$r['tag'],aad_integracao($id,$nome,$v));
 if($valor===false)throw new RuntimeException('Credencial inválida.');
 return $valor;
}
