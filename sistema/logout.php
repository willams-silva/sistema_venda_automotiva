<?php
require __DIR__.'/sessao.php';
if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
encerrar_sessao(); header('Location: /sistema/'); exit;
