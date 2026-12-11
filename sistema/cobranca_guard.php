<?php
function verificar_cobranca(array $u): void {
 if($u['perfil']==='saas')return;
 $q=db()->prepare("SELECT 1 FROM saas_politica_cobranca p JOIN saas_configuracoes c ON c.id=1 JOIN saas_assinaturas a ON a.empresa_id=? JOIN saas_mensalidades m ON m.assinatura_id=a.id WHERE p.id=1 AND p.bloqueio_automatico=1 AND m.status='pendente' AND DATEDIFF(CURDATE(),m.vencimento)>c.tolerancia_atraso AND NOT EXISTS(SELECT 1 FROM saas_cobranca_excecoes x WHERE x.empresa_id=a.empresa_id AND x.revogado_em IS NULL AND x.valido_ate>=CURDATE()) LIMIT 1");
 $q->execute([$u['empresa_id']]);if(!$q->fetchColumn())return;
 http_response_code(403);header('Cache-Control: no-store');header('Content-Type: text/html; charset=UTF-8');
 echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Acesso temporariamente suspenso</title><h1>Acesso temporariamente suspenso</h1><p>Existem mensalidades pendentes além do prazo de tolerância. Entre em contato com a administração para regularizar o acesso.</p><a href="/sistema/">Voltar ao login</a></html>';exit;
}
