<?php
function criar_transporte_smtp() {
 $autoload=dirname(__DIR__).'/vendor/autoload.php';
 if(!is_file($autoload))throw new RuntimeException('Dependência SMTP não instalada.');
 require_once $autoload;
 $c=db()->query('SELECT smtp_host,smtp_porta,smtp_usuario,smtp_seguranca,smtp_remetente,smtp_nome_remetente FROM saas_configuracoes WHERE id=1')->fetch();
 $senha=getenv('SAAS_SMTP_PASSWORD');
 if(!$c||!$c['smtp_host']||!$c['smtp_usuario']||!$senha||!filter_var($c['smtp_remetente'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Configuração SMTP incompleta.');
 $m=new \PHPMailer\PHPMailer\PHPMailer(true);
 $m->isSMTP();$m->Host=$c['smtp_host'];$m->Port=(int)$c['smtp_porta'];$m->SMTPAuth=true;$m->Username=$c['smtp_usuario'];$m->Password=$senha;
 $m->SMTPSecure=$c['smtp_seguranca']==='tls'?\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS:\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
 $m->Timeout=15;$m->SMTPDebug=0;$m->CharSet='UTF-8';
 $m->setFrom($c['smtp_remetente'],$c['smtp_nome_remetente']??'');
 return $m;
}
function testar_conexao_smtp(): void {
 $m=criar_transporte_smtp();try{if(!$m->smtpConnect())throw new RuntimeException();}catch(Throwable $ex){throw new RuntimeException('Falha na conexão ou autenticação SMTP.');}finally{$m->smtpClose();}
}
function enviar_email_smtp(string $destinatario,string $assunto,string $corpo): void {
 if(!filter_var($destinatario,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$assunto))throw new RuntimeException('Dados de envio inválidos.');
 $m=criar_transporte_smtp();$m->addAddress($destinatario);$m->isHTML(false);$m->Subject=$assunto;$m->Body=$corpo;
 try{$m->send();}catch(Throwable $ex){throw new RuntimeException('Falha no envio SMTP. Confira servidor, porta, TLS e credenciais.');}
}
