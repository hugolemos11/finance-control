# Plano de Implementação: Importador de Investimentos (DEGIRO, XTB) e Sincronização Coinbase

Este plano detalha a implementação das funcionalidades de investimentos e criptoativos:
1. **Importação de CSV da DEGIRO e XTB** na secção de Investimentos para automatizar o registo de transações.
2. **Sincronização Automática com a Coinbase** via API REST oficial para importar saldos e cotações de criptoativos.

---

## Modificações Propostas

### 1. Importação de CSV para DEGIRO e XTB
Criaremos um serviço específico para processar os extratos de transações da DEGIRO e da XTB e convertê-los em ativos (`investments`) e transações de investimentos (`investment_transactions`).

#### Fluxo de Importação:
* O utilizador acede a `/investments` e clica em **Importar Transações (CSV)**.
* Escolhe a corretora (**DEGIRO** ou **XTB**) e faz o upload do ficheiro CSV correspondente.
* O importador processa o ficheiro, cria os ativos que ainda não existirem (usando o ticker/ISIN do CSV) e regista as transações de compra/venda, ordenadas cronologicamente para recalcular com exatidão as unidades acumuladas e o preço médio de compra (`avg_buy_price`).

---

### 2. Sincronização Automática com a Coinbase
Criaremos uma integração direta com a API da Coinbase para importar os saldos de criptoativos.

#### Configuração do Ambiente:
Adicionar no ficheiro `.env`:
```env
COINBASE_API_KEY="a_sua_api_key_aqui"
COINBASE_API_SECRET="o_seu_api_secret_aqui"
```

#### Fluxo de Sincronização:
* Criar um serviço `CoinbaseService.php` para ligar à API da Coinbase.
* Obter as carteiras ativas (`GET /v2/accounts`).
* Para cada carteira com saldo superior a zero, criar/atualizar um ativo em `investments` (tipo `crypto`, ticker correspondente como `BTC` ou `ETH`) e atualizar a quantidade de `units`.
* Obter a cotação atual em Euros (`GET /v2/prices/{ticker}-EUR/spot`) para atualizar o `current_price` do ativo em tempo real.
* Criar um comando/job `SyncCoinbaseJob.php` que corre a sincronização.

---

## Proposta de Ficheiros a Alterar/Criar

### [Component: Investimentos & Importadores]

#### [NEW] [InvestmentImportService.php](file:///C:/dev/finance-control/app/Services/InvestmentImportService.php)
* Serviço responsável por ler e interpretar o CSV de transações da DEGIRO e da XTB.
* Deteção automática do delimitador e cabeçalhos em português/inglês.
* Processamento e criação sequencial de `Investment` e `InvestmentTransaction`.

#### [MODIFY] [InvestmentController.php](file:///C:/dev/finance-control/app/Http/Controllers/InvestmentController.php)
* Adicionar método `importCsv(Request $request)` para receber o upload do CSV e a corretora.
* Registar feedback de sucesso ao utilizador com o número de transações importadas.

#### [MODIFY] [web.php](file:///C:/dev/finance-control/routes/web.php)
* Registar a rota de importação: `POST /investments/import` -> `investments.import`.

#### [MODIFY] [investments/index.blade.php](file:///C:/dev/finance-control/resources/views/investments/index.blade.php)
* Adicionar o botão "Importar CSV" no topo da página.
* Criar um modal premium e intuitivo contendo o formulário de upload e a seleção de corretora (DEGIRO/XTB).

---

### [Component: Sincronização Coinbase]

#### [NEW] [CoinbaseService.php](file:///C:/dev/finance-control/app/Services/CoinbaseService.php)
* Serviço que efetua os pedidos assinados à API da Coinbase (obtenção de saldos e preços atuais).

#### [NEW] [SyncCoinbaseJob.php](file:///C:/dev/finance-control/app/Jobs/SyncCoinbaseJob.php)
* Job em background para sincronizar os ativos crypto da Coinbase de forma periódica ou manual.

#### [MODIFY] [BankAccountController.php](file:///C:/dev/finance-control/app/Http/Controllers/BankAccountController.php) ou [InvestmentController.php](file:///C:/dev/finance-control/app/Http/Controllers/InvestmentController.php)
* Disponibilizar botão "Sincronizar Coinbase" para acionar o job manualmente.

---

## Plano de Verificação

### Testes Automatizados
* **[NEW] [InvestmentImportServiceTest.php](file:///C:/dev/finance-control/tests/Feature/Services/InvestmentImportServiceTest.php)**: Validar a importação de ficheiros de teste estruturados para a DEGIRO e XTB.
* **[NEW] [CoinbaseServiceTest.php](file:///C:/dev/finance-control/tests/Feature/Services/CoinbaseServiceTest.php)**: Mockar as chamadas HTTP à API da Coinbase para testar o mapeamento de saldos e preços.

### Testes Manuais
1. Efetuar o upload de ficheiros CSV simulados para DEGIRO e XTB e verificar se as posições e o custo médio são recalculados corretamente nos gráficos.
2. Inserir credenciais válidas ou fictícias da Coinbase no `.env` e disparar a sincronização.
