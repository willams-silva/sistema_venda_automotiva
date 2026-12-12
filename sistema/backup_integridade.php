<?php
require_once __DIR__.'/backup_crypto.php';
require_once __DIR__.'/backup_retencao.php';
function backup_integridade(PDO $pdo,int $id):string{
 if(PHP_SAPI!=='cli')throw new RuntimeException('Somente CLI.');
 $lock='backup_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
 $q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)return 'ocupado';
 try{
 $q=$pdo->prepare("SELECT arquivo,tamanho,sha256 FROM saas_backups WHERE id=? AND status='concluido'");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)return 'indisponivel';
 $resultado='sucesso';$motivo='verificacao_integridade';
 try{
 $dir=backup_diretorio();backup_chave();
 if(!backup_retencao_nome($r['arquivo'])){$motivo='integridade_formato';throw new RuntimeException();}
 $p=$dir.'/'.$r['arquivo'];
 if(is_link($p)||!is_file($p)){$motivo='integridade_ausente';throw new RuntimeException();}
 if(filesize($p)!==(int)$r['tamanho']){$motivo='integridade_tamanho';throw new RuntimeException();}
 $h=hash_file('sha256',$p);if(!$h||!hash_equals((string)$r['sha256'],$h)){$motivo='integridade_hash';throw new RuntimeException();}
 $motivo='integridade_autenticacao';backup_verificar_criptografia($p);$motivo='verificacao_integridade';
 }catch(Throwable $ex){$resultado='falha';if($motivo==='verificacao_integridade')$motivo='integridade_configuracao';}
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,?,?)")->execute([$id,$motivo,$resultado]);
 return $resultado==='sucesso'?'sucesso':$motivo;
 }finally{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
}
function backup_integridade_periodica(PDO $pdo):int{
 if(PHP_SAPI!=='cli'||getenv('SAAS_BACKUP_ENABLED')!=='1'||getenv('SAAS_BACKUP_VERIFY_AUTO_ENABLED')!=='1')return 0;
 $ids=$pdo->query("SELECT b.id FROM saas_backups b WHERE b.status='concluido' AND NOT EXISTS (SELECT 1 FROM saas_backup_auditoria a WHERE a.backup_id=b.id AND (a.acao='verificacao_integridade' OR a.acao LIKE 'integridade_%') AND a.criado_em>=DATE_SUB(NOW(),INTERVAL 7 DAY)) ORDER BY b.id DESC LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);
 $n=0;foreach($ids as $id){$r=backup_integridade($pdo,(int)$id);if(!in_array($r,['ocupado','indisponivel'],true))$n++;}return $n;
}
