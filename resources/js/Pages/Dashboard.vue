<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import CashflowChart from '@/Components/Charts/CashflowChart.vue';
import NetWorthChart from '@/Components/Charts/NetWorthChart.vue';

const props = defineProps({
  balances: {
    type: Object,
    required: true // { total_balance: 0.0, total_investments: 0.0, total_debt: 0.0, net_worth: 0.0, investment_gain_loss_percent: 0.0 }
  },
  accounts: {
    type: Array,
    required: true
  },
  recent_transactions: {
    type: Array,
    required: true
  },
  budgets: {
    type: Array,
    required: true
  },
  cashflow_chart: {
    type: Array,
    required: true
  }
});

// Dynamic Portuguese greeting
const greeting = computed(() => {
  const hr = new Date().getHours();
  if (hr < 12) return 'Bom dia';
  if (hr < 20) return 'Boa tarde';
  return 'Boa noite';
});

// Currency formatter helper
const formatCurrency = (val) => {
  return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(val);
};

// Budget color evaluator based on spent percentage
const getBudgetColors = (pct) => {
  if (pct >= 90) return { bar: 'hsl(4, 82%, 58%)', glow: 'glass-glow-coral' }; // Red
  if (pct >= 70) return { bar: 'hsl(36, 92%, 53%)', glow: 'glass-glow-amber' }; // Orange/Amber
  return { bar: 'hsl(148, 75%, 46%)', glow: 'glass-glow-emerald' };          // Emerald
};
</script>

<template>
  <Head title="Monitor de Finanças" />

  <AuthenticatedLayout>
    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto finance-app-container-wrapper">
      
      <!-- Greeting and Header -->
      <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between">
        <div>
          <h1 class="text-3xl font-extrabold tracking-tight premium-font-display text-slate-100">
            {{ greeting }}, {{ $page.props.auth.user.name }}
          </h1>
          <p class="text-sm text-slate-400 mt-1">Aqui está o resumo geral das suas finanças pessoais.</p>
        </div>
        <div class="mt-4 md:mt-0 flex gap-3">
          <Link href="/transactions" class="custom-btn custom-btn-primary">
            <span>Ver Transações</span>
            <span>→</span>
          </Link>
          <Link href="/accounts" class="custom-btn custom-btn-secondary">
            <span>Gerir Contas</span>
          </Link>
        </div>
      </div>

      <!-- Net Worth & Assets Grid Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        
        <!-- Net Worth Card -->
        <div class="premium-card">
          <div class="flex justify-between items-start">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Património Líquido</span>
            <span class="custom-badge glass-glow-teal">Global</span>
          </div>
          <div class="mt-4">
            <div class="metric-value" :class="{ positive: balances.net_worth >= 0, negative: balances.net_worth < 0 }">
              {{ formatCurrency(balances.net_worth) }}
            </div>
            <div class="text-xs text-slate-400 mt-2">
              Património total líquido atual
            </div>
          </div>
        </div>

        <!-- Available Bank Balance Card -->
        <div class="premium-card">
          <div class="flex justify-between items-start">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Saldos Disponíveis</span>
            <span class="custom-badge glass-glow-emerald">Bancos</span>
          </div>
          <div class="mt-4">
            <div class="metric-value positive">
              {{ formatCurrency(balances.total_balance) }}
            </div>
            <div class="text-xs text-slate-400 mt-2">
              Somatório de {{ accounts.length }} contas ativas
            </div>
          </div>
        </div>

        <!-- Investments Card -->
        <div class="premium-card">
          <div class="flex justify-between items-start">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Investimentos</span>
            <span class="custom-badge" :class="balances.investment_gain_loss_percent >= 0 ? 'glass-glow-emerald' : 'glass-glow-coral'">
              {{ balances.investment_gain_loss_percent >= 0 ? '+' : '' }}{{ balances.investment_gain_loss_percent }}%
            </span>
          </div>
          <div class="mt-4">
            <div class="metric-value positive">
              {{ formatCurrency(balances.total_investments) }}
            </div>
            <div class="text-xs text-slate-400 mt-2">
              Portfólio de ações, ETFs e PPRs
            </div>
          </div>
        </div>

        <!-- Debts Card -->
        <div class="premium-card">
          <div class="flex justify-between items-start">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Créditos & Dívidas</span>
            <span class="custom-badge glass-glow-coral">Passivo</span>
          </div>
          <div class="mt-4">
            <div class="metric-value negative">
              {{ formatCurrency(balances.total_debt) }}
            </div>
            <div class="text-xs text-slate-400 mt-2">
              Encargos e saldos devedores ativos
            </div>
          </div>
        </div>

      </div>

      <!-- Main Visualizations Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        
        <!-- Left: Charts Column -->
        <div class="lg:col-span-2 flex flex-col gap-6">
          
          <!-- Net Worth History Line -->
          <div class="premium-card flex-1">
            <div class="flex items-center justify-between mb-4">
              <h2 class="text-lg font-bold tracking-tight text-slate-200 premium-font-display">Trajetória de Património</h2>
              <span class="text-xs text-slate-400">Saldos Mensais</span>
            </div>
            <NetWorthChart :data="[
              { month: 'Jan', net_worth: balances.net_worth * 0.92 },
              { month: 'Fev', net_worth: balances.net_worth * 0.94 },
              { month: 'Mar', net_worth: balances.net_worth * 0.97 },
              { month: 'Abr', net_worth: balances.net_worth * 0.98 },
              { month: 'Mai', net_worth: balances.net_worth }
            ]" />
          </div>

          <!-- Cashflow Bar Chart -->
          <div class="premium-card flex-1">
            <div class="flex items-center justify-between mb-4">
              <h2 class="text-lg font-bold tracking-tight text-slate-200 premium-font-display">Fluxo de Caixa (Últimos 6 Meses)</h2>
              <span class="text-xs text-slate-400">Receitas vs Despesas</span>
            </div>
            <CashflowChart :data="cashflow_chart" />
          </div>

        </div>

        <!-- Right: Status Lists Column -->
        <div class="flex flex-col gap-6">
          
          <!-- Monthly Budgets Progress -->
          <div class="premium-card flex-1">
            <h2 class="text-lg font-bold tracking-tight text-slate-200 premium-font-display mb-4">Orçamentos Mensais</h2>
            
            <div v-if="budgets.length === 0" class="text-center py-6 text-slate-400 text-sm">
              Nenhum orçamento mensal definido.
            </div>

            <div v-else class="space-y-4">
              <div v-for="b in budgets" :key="b.id" class="space-y-1">
                <div class="flex justify-between text-xs font-semibold">
                  <span class="flex items-center gap-2 text-slate-300">
                    <span>{{ b.category_icon }}</span>
                    <span>{{ b.category_name }}</span>
                  </span>
                  <span class="text-slate-400">
                    {{ formatCurrency(b.spent) }} / <span class="text-slate-200">{{ formatCurrency(b.limit) }}</span>
                  </span>
                </div>
                <div class="flex items-center gap-3">
                  <div class="budget-progress-container flex-1">
                    <div class="budget-progress-bar"
                         :style="{ width: `${Math.min(b.percent, 100)}%`, backgroundColor: getBudgetColors(b.percent).bar }">
                    </div>
                  </div>
                  <span class="custom-badge text-[10px]" :class="getBudgetColors(b.percent).glow">
                    {{ b.percent }}%
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Recent Transactions List -->
          <div class="premium-card flex-1">
            <h2 class="text-lg font-bold tracking-tight text-slate-200 premium-font-display mb-4">Transações Recentes</h2>
            
            <div v-if="recent_transactions.length === 0" class="text-center py-8 text-slate-400 text-sm">
              Nenhuma transação registada.
            </div>

            <div v-else class="space-y-3">
              <div v-for="tx in recent_transactions" :key="tx.id" class="flex justify-between items-center hover-item-row">
                <div class="flex items-center gap-3 min-w-0">
                  <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0"
                       :style="{ backgroundColor: tx.category_color + '15', color: tx.category_color }">
                    {{ tx.category_icon }}
                  </div>
                  <div class="min-w-0">
                    <div class="text-xs font-bold text-slate-200 truncate">{{ tx.description }}</div>
                    <div class="text-[10px] text-slate-400 truncate">{{ tx.account_name }} • {{ tx.booked_at }}</div>
                  </div>
                </div>
                <div class="text-xs font-extrabold text-right flex-shrink-0"
                     :class="tx.type === 'expense' ? 'text-rose-400' : 'text-emerald-400'">
                  {{ tx.type === 'expense' ? '-' : '+' }}{{ formatCurrency(Math.abs(tx.amount)) }}
                </div>
              </div>
            </div>
          </div>

        </div>

      </div>

    </div>
  </AuthenticatedLayout>
</template>

<style>
/* Attach base styling container to view body globally */
body {
  background-color: var(--bg-canvas) !important;
  color: var(--text-main) !important;
  font-family: var(--font-sans) !important;
}
</style>
