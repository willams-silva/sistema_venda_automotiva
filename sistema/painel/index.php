<?php
require dirname(__DIR__).'/guard.php';
$u=usuario(); if($u['perfil']==='saas'||!$u['empresa_id']){http_response_code(403);exit;}
?><!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Painel da revenda</title><h1>Painel da revenda</h1><p>Bem-vindo, <?=e($u['nome'])?></p><p><a href="suporte.php">Portal de suporte</a> | <a href="tutoriais.php">Central de ajuda</a></p><p><a href="alertas.php">Alertas e comunicados</a></p><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Sair</button></form></html>
