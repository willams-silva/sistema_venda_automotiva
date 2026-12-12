<?php
declare(strict_types=1);
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['path'=>'/sistema/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
ini_set('session.use_only_cookies','1');
ini_set('session.use_trans_sid','0');
session_start();
function encerrar_sessao(): void {
    $_SESSION=[];
    if(session_status()===PHP_SESSION_ACTIVE){
        $p=session_get_cookie_params();
        setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$p['path'],'domain'=>$p['domain'],'secure'=>$p['secure'],'httponly'=>$p['httponly'],'samesite'=>$p['samesite']??'Lax']);
        session_destroy();
    }
}
function sessao_valida(): bool {
    $now=time();
    return isset($_SESSION['uid'],$_SESSION['login_em'],$_SESSION['atividade_em'])
        && is_int($_SESSION['login_em']) && is_int($_SESSION['atividade_em'])
        && $now-$_SESSION['login_em']<43200 && $now-$_SESSION['atividade_em']<1800;
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
header("Content-Security-Policy: base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'");
if($_SERVER['REQUEST_METHOD']==='POST'){
    $token=$_POST['csrf']??null;
    if(!is_string($token)||!isset($_SESSION['csrf'])||!is_string($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],$token)){
        http_response_code(403);exit('Requisição inválida.');
    }
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
