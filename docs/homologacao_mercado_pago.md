# Homologação Mercado Pago — Sandbox

Todos os testes abaixo estão pendentes. Usar empresa fictícia, credenciais de teste e banco com backup. Confirmar migrações 019, 020 e 021. Configurar chave de criptografia e SAAS_MP_TEST_ENABLED, SAAS_MP_WEBHOOK_ENABLED, SAAS_MP_BAIXA_SANDBOX_ENABLED, SAAS_MP_ESTORNOS_SANDBOX_ENABLED somente no ambiente de teste. Configurar worker conforme cron_mp_eventos.md.

| Teste | Critério de aprovação | Resultado |
|---|---|---|
| Credenciais | Segredos não exibidos; produção bloqueada | Pendente |
| Conexão | API responde com credenciais de teste | Pendente |
| PIX | QR válido; valor correto; live_mode falso | Pendente |
| Cartão | SDK tokeniza; nenhum dado bruto armazenado | Pendente |
| Checkout | URL sandbox; retorno não confirma pagamento | Pendente |
| Webhook | Assinatura válida; rejeita adulteração e replay | Pendente |
| Isolamento | Empresa A não acessa dados de B | Pendente |
| Baixa | Uma baixa por mensalidade; valores conferem | Pendente |
| Conciliação | Divergências não são aprovadas | Pendente |
| Cancelamento | Apenas pagamento elegível | Pendente |
| Estorno | Total/parcial, limite de saldo e idempotência | Pendente |
| Falha de rede | Operação incerta não é reenviada | Pendente |
| Histórico | Filtros, indicadores e CSV conferem | Pendente |
| Financeiro real | Caixa e mensalidades reais inalterados | Pendente |

## Revisão obrigatória antes da liberação
- Executar lint PHP e testes de integração em todos os arquivos MP.
- Conferir campos reais da API, prefixos das credenciais, assinatura webhook e compatibilidade do SDK.
- Validar live_mode em todos os fluxos PIX, inclusive recuperação.
- Verificar concorrência, estornos externos, parciais e eventos fora de ordem; impedir regressão de status e baixa indevida.
- Estorno incerto sem identificador externo exige investigação manual; não repetir automaticamente.
- Logs cobrem somente operações instrumentadas; revisar cobertura.
- CSV consolidado contém indicadores, não extrato de liquidação.
- Não liberar produção sem revisão e homologação completas.
