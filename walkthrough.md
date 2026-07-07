# Walkthrough: Sincronização Bancária (Enable Banking, Coinbase) e Importador de Investimentos

Este documento detalha o que foi implementado, como configurar o ambiente e como validar todas as integrações de contas bancárias e de investimento.

## Alterações Realizadas

### 1. Migração para o Enable Banking (Open Banking)
* **Novo Serviço**: Criado o [EnableBankingService.php](file:///C:/dev/finance-control/app/Services/EnableBankingService.php) que assina chaves JWT via algoritmo `RS256` de forma nativa recorrendo a extensões OpenSSL do PHP.
* **Refatoração do Controlador**: Atualizado o [NordigenController.php](file:///C:/dev/finance-control/app/Http/Controllers/NordigenController.php) para usar o `EnableBankingService` para iniciar a autorização bancária e callback. Lê o IBAN a partir da estrutura do Enable Banking (`account_id.iban`).
* **Sincronização em Background**: O [SyncBankAccountJob.php](file:///C:/dev/finance-control/app/Jobs/SyncBankAccountJob.php) foi atualizado para efetuar pedidos ao Enable Banking e suportar o mapeamento flexível de respostas (camelCase / snake_case).
* **Testes**:
  * [EnableBankingServiceTest.php](file:///C:/dev/finance-control/tests/Feature/Services/EnableBankingServiceTest.php) para verificar o fluxo de JWT e APIs.
  * [SyncBankAccountJobTest.php](file:///C:/dev/finance-control/tests/Feature/Jobs/SyncBankAccountJobTest.php) adaptado para Enable Banking.

### 2. Fluxo de Aprovação de Transações Bancárias
* **Interface**: Modificada a view [transactions/index.blade.php](file:///C:/dev/finance-control/resources/views/transactions/index.blade.php) com estado (Badge Pendente/Aprovada), botões de aprovação individual e em lote ("Aprovar Tudo").
* **Dashboard Alert**: Alerta destacado em [dashboard.blade.php](file:///C:/dev/finance-control/resources/views/dashboard.blade.php) via [DashboardController.php](file:///C:/dev/finance-control/app/Http/Controllers/DashboardController.php) sempre que existirem transações por reconciliar/aprovar.
* **Controlador**: Novos métodos `approve` e `approveAll` em [TransactionController.php](file:///C:/dev/finance-control/app/Http/Controllers/TransactionController.php).

### 3. Monitorização de Investimentos (XTB, DEGIRO, Coinbase)
* **Importador de CSV (DEGIRO e XTB)**:
  * Criado o [InvestmentImportService.php](file:///C:/dev/finance-control/app/Services/InvestmentImportService.php) que detecta automaticamente os cabeçalhos (em inglês/português) e delimitadores dos extratos oficiais.
  * Ordena as transações de forma cronológica antes de as importar para garantir o recálculo exato de `units` e custo médio ponderado (`avg_buy_price`).
  * Implementa proteção contra duplicados (ignora transações com a mesma data, tipo, unidades e valor caso o utilizador submeta o mesmo ficheiro duas vezes).
  * Adicionado o botão **Importar CSV** e o modal correspondente em [investments/index.blade.php](file:///C:/dev/finance-control/resources/views/investments/index.blade.php).
* **Integração Coinbase (Crypto)**:
  * Criado o [CoinbaseService.php](file:///C:/dev/finance-control/app/Services/CoinbaseService.php) para comunicar com a API oficial v2, assinando digitalmente cada pedido com HMAC-SHA256 e codificação Base64.
  * Criado o [SyncCoinbaseJob.php](file:///C:/dev/finance-control/app/Jobs/SyncCoinbaseJob.php) para atualizar os saldos das carteiras em segundo plano. Deteta diferenças no saldo (`units`) e gera automaticamente transações de compra/venda de correspondência para manter o histórico e o preço médio corretos.
  * Adicionado o botão **Sincronizar Coinbase** no topo da view de investimentos.
* **Visualização de Gráficos**:
  * Gráfico de Distribuição do Portfólio (Doughnut) e Comparação Custo vs Valor Atual (Barra) integrados em [investments/index.blade.php](file:///C:/dev/finance-control/resources/views/investments/index.blade.php) usando a paleta premium do Finance Monitor.
* **Testes**:
  * [InvestmentControllerTest.php](file:///C:/dev/finance-control/tests/Feature/InvestmentControllerTest.php) para validar operações básicas.
  * [InvestmentImportServiceTest.php](file:///C:/dev/finance-control/tests/Feature/Services/InvestmentImportServiceTest.php) para assegurar a correta importação e ordenação de CSVs.
  * [CoinbaseServiceTest.php](file:///C:/dev/finance-control/tests/Feature/Services/CoinbaseServiceTest.php) para simular chamadas de API de carteiras e preços da Coinbase.
  * [SyncCoinbaseJobTest.php](file:///C:/dev/finance-control/tests/Feature/Jobs/SyncCoinbaseJobTest.php) para cobrir a criação de ativos crypto, detecção de diferenças de saldo e geração de transações automáticas de correspondência.

---

## Como Configurar as Credenciais no Ambiente

Adicione estas chaves ao ficheiro `.env` da aplicação:

### Enable Banking
```env
ENABLEBANKING_APPLICATION_ID="o_seu_application_id_aqui"
# Especifique uma das duas opções abaixo:
# Opção 1: ENABLEBANKING_PRIVATE_KEY_BASE64="conteudo_pem_em_base64"
# Opção 2: Guardar o ficheiro pem no caminho storage/app/enablebanking-private-key.pem
```

### Coinbase
1. Crie uma API Key nas definições da sua conta Coinbase com a permissão `wallet:accounts:read`.
2. Adicione as chaves no seu `.env`:
   ```env
   COINBASE_API_KEY="a_sua_api_key_aqui"
   COINBASE_API_SECRET="o_seu_api_secret_aqui"
   ```

---

## Como Verificar e Correr Testes

Execute todos os testes no terminal local ou no container:

No container (Docker Compose):
```bash
docker-compose exec app php artisan test
```

No terminal local:
```bash
php artisan test
```

### Validações Manuais Recomendadas:
1. **Importação de CSV**: Aceda a **Investimentos** (`/investments`), clique em **Importar CSV**, selecione o extrato e valide que as posições e o custo médio são mostrados e recalculados corretamente nos gráficos.
2. **Coinbase**: Introduza as chaves Coinbase no `.env` e clique em **Sincronizar Coinbase**. Valide que as suas moedas com saldo surgem listadas nos Investimentos com o preço atualizado em tempo real.
3. **Aprovação**: Ligar uma conta bancária e validar se as transações novas requerem aprovação no Dashboard e se podem ser aprovadas em lote.
