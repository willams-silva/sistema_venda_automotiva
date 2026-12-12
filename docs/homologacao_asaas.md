# Homologação Asaas — Sandbox
Não habilitar produção. Usar empresa fictícia, pois recorrência gera mensalidades e recebíveis locais.
- [ ] Credenciais criptografadas e conexão Sandbox.
- [ ] Cadastro e recuperação de cliente sem duplicidade.
- [ ] Emissão PIX e boleto e recuperação após timeout.
- [ ] Recorrência opt-in, cron e prevenção de duplicidade.
- [ ] Webhook válido, token inválido e evento repetido.
- [ ] Confirmar que worker genérico não consome eventos Asaas.
- [ ] Worker Asaas, quatro tentativas e reprocessamento de falha de consulta.
- [ ] Ativar SAAS_ASAAS_BAIXA_SANDBOX_ENABLED=1 somente para testes.
- [ ] Conferir bruto, líquido, taxa e ausência de alteração no caixa e mensalidades reais.
- [ ] Estorno total excluído dos totais; parcial e contestação sinalizados.
- [ ] Conferir filtros, CSV, histórico, isolamento e autorização SaaS.
- [ ] Verificar logs sem credenciais, cron, PHP e extensões na Hostinger.
Registrar evidência e resultado de cada teste. Reprocessamento manual não possui trilha de auditoria própria. Histórico limitado a 200 registros por tabela. Produção, liquidação real e resolução automática de divergências não fazem parte desta homologação.
