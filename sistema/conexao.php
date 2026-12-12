<?php
declare(strict_types=1);
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $privado=getenv('SAAS_DB_CONFIG');
    $path=is_string($privado)&&$privado!==''?$privado:dirname(__DIR__).'/config/local.php';
    if(is_string($privado)&&$privado!==''){
        $real=realpath($path);$root=realpath(dirname(__DIR__));
        if($real===false||$root===false||strpos($real,$root.DIRECTORY_SEPARATOR)===0||preg_match('~/(public_html|htdocs|www)/~i',$real)||!is_file($real)||(fileperms($real)&0077)!==0)throw new RuntimeException('Configuração privada inválida.');
        $path=$real;
    }
    if (!is_file($path)) throw new RuntimeException('Configuração local ausente.');
    $cfg = require $path;
    if(!is_array($cfg))throw new RuntimeException('Configuração inválida.');
    foreach(['host','database','user','password'] as $k){if(!isset($cfg[$k])||!is_string($cfg[$k])||$cfg[$k]==='')throw new RuntimeException('Configuração inválida.');}
    $pdo = new PDO('mysql:host=' . $cfg['host'] . ';dbname=' . $cfg['database'] . ';charset=utf8mb4', $cfg['user'], $cfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
