<?php
require dirname(__DIR__).'/guard.php';
$u=usuario(); if($u['perfil']!=='saas'){http_response_code(403);exit;}
?><!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Painel SaaS</title><h1>Painel SaaS</h1><p>Bem-vindo, <?=e($u['nome'])?></p><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Sair</button></form></html>
