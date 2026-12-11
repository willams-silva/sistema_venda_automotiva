<?php
require_once __DIR__.'/sessao.php';
require_once __DIR__.'/conexao.php';
function usuario(): array {
    if (empty($_SESSION['uid'])) { header('Location: /sistema/'); exit; }
    $q=db()->prepare("SELECT u.id,u.nome,u.perfil,u.empresa_id FROM usuarios u LEFT JOIN empresas e ON e.id=u.empresa_id WHERE u.id=? AND u.ativo=1 AND ((u.perfil='saas' AND u.empresa_id IS NULL) OR (u.perfil<>'saas' AND e.ativo=1))");
    $q->execute([$_SESSION['uid']]); $u=$q->fetch();
    if (!$u) { $_SESSION=[]; header('Location: /sistema/'); exit; }
    return $u;
}
