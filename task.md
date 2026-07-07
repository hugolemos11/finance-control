# Plano de Trabalho: Fluxo de Aprovação e Gráfico de Portfólio

Acompanhamento do progresso das alterações solicitadas pelo utilizador.

- [x] **Fase 1: Fluxo de Aprovação de Transações Bancárias**
  - [x] Criar rotas de aprovação em `web.php` (`transactions.approve` e `transactions.approve-all`)
  - [x] Implementar métodos de aprovação no `TransactionController.php`
  - [x] Atualizar a view `transactions/index.blade.php` com o filtro de aprovação, badges de estado e os botões "Aprovar" e "Aprovar Tudo"
  - [x] Atualizar o `DashboardController.php` para contar transações pendentes
  - [x] Adicionar o banner de alerta de transações pendentes na `dashboard.blade.php`

- [x] **Fase 2: Gráfico de Monitorização de Investimentos (XTB, Degiro, etc.)**
  - [x] Atualizar `InvestmentController.php` para preparar dados de alocação de portfólio (por Ativo e por Tipo de Ativo)
  - [x] Atualizar a view `investments/index.blade.php` para integrar o Chart.js com dois gráficos interativos:
    - Alocação do Portfólio por Ativo (Gráfico Doughnut/Rosca)
    - Comparação Custo vs Valor Atual por Ativo (Gráfico de Barras)
  - [x] Corrigir HTML malformado no modal de Novo Ativo na view de investimentos
  - [x] Criar testes de integração/funcionalidade em `InvestmentControllerTest.php`
  - [x] Polir o design dos gráficos para usar a paleta premium do Finance Monitor

- [x] **Fase 3: Integração do Enable Banking (Open Banking)**
  - [x] Criar `EnableBankingService.php` para assinar JWTs RS256 nativamente com OpenSSL e fazer chamadas à API
  - [x] Configurar credenciais dinâmicas em `config/services.php`
  - [x] Refatorar `NordigenController.php` para usar `EnableBankingService` nos fluxos de ligação e callback
  - [x] Robustecer a resolução do IBAN no callback para suportar a estrutura do Enable Banking
  - [x] Atualizar `SyncBankAccountJob.php` com mapeamento robusto para snake_case/camelCase e suporte ao Enable Banking
  - [x] Atualizar `SyncBankAccountJobTest.php` para simular o comportamento do `EnableBankingService`
  - [x] Criar `EnableBankingServiceTest.php` para verificar a geração do JWT com assinatura RS256 e chamadas HTTP

- [x] **Fase 4: Importador de CSV para DEGIRO e XTB**
  - [x] Criar `InvestmentImportService.php` para analisar extratos CSV da DEGIRO e XTB
  - [x] Implementar a lógica de deteção de cabeçalhos e correspondência de ativos/transações
  - [x] Adicionar método `importCsv` ao `InvestmentController.php`
  - [x] Integrar rota de importação no `web.php`
  - [x] Atualizar view `investments/index.blade.php` com o botão e modal de upload do CSV
  - [x] Criar testes automatizados em `InvestmentImportServiceTest.php`

- [x] **Fase 5: Integração da Coinbase**
  - [x] Criar `CoinbaseService.php` para ligar à API oficial e obter saldos/preços
  - [x] Criar o job `SyncCoinbaseJob.php` para sincronizar os saldos cripto e cotações em background
  - [x] Adicionar botão de sincronização manual da Coinbase na view de Investimentos
  - [x] Criar testes de integração/mock em `CoinbaseServiceTest.php`
  - [x] Criar testes de integração/mock em `SyncCoinbaseJobTest.php`

- [ ] **Fase 6: Verificação & Testes Finais**
  - [ ] Validar fluxos de ligação de teste em ambiente real/sandbox
  - [ ] Confirmar o processamento correto das filas de sincronização em segundo plano (background worker)
  - [ ] Verificar renderização correta dos gráficos com dados reais/fictícios
  - [ ] Validar comportamento responsivo em ecrãs móveis
