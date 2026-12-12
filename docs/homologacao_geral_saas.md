# Homologação geral SaaS Automotivo

Ambiente: homologação com dados fictícios, HTTPS, integrações reais desabilitadas.
Não executar testes destrutivos em produção. Registrar data, versão, responsável, evidência e resultado (pendente/aprovado/reprovado/bloqueado). Repetir testes após correções.

## Pré-requisitos
- Confirmar migrações 001–029, especialmente 021 e 029 ainda sem confirmação.
- Confirmar deploy, PHP, extensões, dependências Composer e configuração privada.
- Usar duas empresas fictícias e contas de teste; manter acesso administrativo de recuperação.
- Não registrar senhas, tokens ou dados pessoais nas evidências.

## Blocos
| ID | Módulo | Critério de aceite | Estado |
|---|---|---|---|
| H01 | Autenticação | Login, logout, CSRF, expiração, bloqueio e auditoria | Pendente |
| H02 | Empresas e usuários | CRUD, ativação, perfis, vínculos; repetir testes anteriores | Pendente |
| H03 | Planos e recursos | CRUD, vínculo, exclusão protegida | Pendente |
| H04 | Assinaturas | Renovação, mensalidade, cobrança e exceções | Pendente |
| H05 | Permissões | Cargo, acesso concedido/negado, vínculo entre empresas negado | Pendente |
| H06 | Financeiro | Pagar, receber, caixa, liquidação, cancelamento, conciliação | Pendente |
| H07 | Suporte | Chamados, respostas, anexos, tutoriais | Pendente |
| H08 | Organização | Tarefas, alertas, leituras, anotações | Pendente |
| H09 | Configurações | Identidade, manutenção, cobrança, credenciais privadas | Pendente |
| H10 | E-mail | Fila, SMTP de teste, deduplicação e falhas | Pendente |
| H11 | API/webhooks | Escopo, revogação, limite, assinatura, repetição | Pendente |
| H12 | Asaas | Checklist homologacao_asaas.md | Pendente |
| H13 | Mercado Pago | Checklist homologacao_mercado_pago.md | Pendente |
| H14 | WhatsApp | Consentimento, destinatário de teste, fila e webhook | Pendente |
| H15 | Backup | Checklist homologacao_backup.md | Pendente |
| H16 | Dashboard/relatórios | Totais confrontados com dados de teste, filtros e CSV | Pendente |
| H17 | Segurança | Isolamento, autorização direta, XSS, SQLi, CSRF, arquivos privados | Pendente |
| H18 | Layout | Desktop, mobile, navegação, formulários | Pendente |

## H01 — Autenticação
- A01: login SaaS válido direciona ao SaaS.
- A02: login empresa válido direciona ao painel.
- A03: senha incorreta apresenta erro genérico.
- A04: conta inexistente apresenta erro genérico.
- A05: logout invalida sessão; URL protegida exige login.
- A06: sessão inativa por 30 minutos expira.
- A07: sessão com 12 horas expira.
- A08: POST sem token CSRF retorna 403.
- A09: em conta fictícia, cinco tentativas inválidas na mesma janela de 15 minutos; sexta retorna 429; após próxima janela login válido funciona.
- A10: auditoria mostra sucesso, falha e bloqueio.
- A11: conta desativada e empresa desativada não entram.
- A12: acesso direto ao SaaS por usuário de empresa retorna 403.

## Liberação
Todos os testes críticos aprovados, nenhuma falha crítica/alta aberta, restauração isolada comprovada, credenciais protegidas, configuração e migrações confirmadas. Integrações externas exigem aprovação separada antes de ativar produção. Este documento não comprova execução dos testes.
