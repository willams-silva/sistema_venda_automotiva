<?php
function login_chaves(string $email):array{
    $ip=$_SERVER['REMOTE_ADDR']??'desconhecido';
    $packed=@inet_pton($ip);
    $ip=$packed===false?'desconhecido':bin2hex(strlen($packed)===16?substr($packed,0,8):$packed);
    $conta=hash('sha256','conta:'.strtolower(trim($email)));
    $origem=hash('sha256','origem:'.$ip);
    return [$origem,$conta];
}
function login_reservar(PDO $pdo,array $keys):bool{
    [$origem,$conta]=$keys;
    $limites=[$origem=>50,hash('sha256',$origem.':'.$conta)=>5,$conta=>30];
    ksort($limites);
    $janela=intdiv(time(),900);
    $pdo->beginTransaction();
    try{
        $ok=true;
        foreach($limites as $chave=>$limite){
            $q=$pdo->prepare('INSERT INTO saas_login_limites(chave,janela,tentativas) VALUES(?,?,0) ON DUPLICATE KEY UPDATE chave=chave');
            $q->execute([$chave,$janela]);
            $q=$pdo->prepare('SELECT janela,tentativas FROM saas_login_limites WHERE chave=? FOR UPDATE');
            $q->execute([$chave]);$r=$q->fetch(PDO::FETCH_ASSOC);
            $n=(int)$r['janela']===$janela?(int)$r['tentativas']:0;
            if($n>=$limite)$ok=false;
            $q=$pdo->prepare('UPDATE saas_login_limites SET janela=?,tentativas=? WHERE chave=?');
            $q->execute([$janela,min($limite,$n+1),$chave]);
        }
        $pdo->commit();return $ok;
    }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
function login_evento(PDO $pdo,array $keys,string $resultado):void{
    $q=$pdo->prepare('INSERT INTO saas_login_eventos(origem,conta,resultado) VALUES(?,?,?)');
    $q->execute([$keys[0],$keys[1],$resultado]);
}
