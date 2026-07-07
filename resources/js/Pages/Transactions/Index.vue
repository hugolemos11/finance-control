<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
  transactions: {
    type: Object,
    required: true // paginated object
  },
  filters: {
    type: Object,
    default: () => ({})
  },
  accounts: {
    type: Array,
    required: true
  },
  categories: {
    type: Array,
    required: true
  }
});

// Search and filter reactive values
const search = ref(props.filters.search || '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const accountId = ref(props.filters.bank_account_id || '');
const categoryId = ref(props.filters.category_id || '');
const type = ref(props.filters.type || '');

// Apply filters function
const applyFilters = () => {
  router.get('/transactions', {
    search: search.value,
    date_from: dateFrom.value,
    date_to: dateTo.value,
    bank_account_id: accountId.value,
    category_id: categoryId.value,
    type: type.value
  }, {
    preserveState: true,
    replace: true
  });
};

// Reset filters
const clearFilters = () => {
  search.value = '';
  dateFrom.value = '';
  dateTo.value = '';
  accountId.value = '';
  categoryId.value = '';
  type.value = '';
  applyFilters();
};

// Inline categorise handler
const updateCategory = (txId, catId) => {
  router.post(`/transactions/${txId}/categorise`, {
    category_id: catId
  }, {
    preserveScroll: true
  });
};

// CSV Import Modal reactive values
const isImportModalOpen = ref(false);
const importAccount = ref('');
const importFile = ref(null);
const importError = ref('');

const openImportModal = () => {
  if (props.accounts.length > 0) {
    importAccount.value = props.accounts[0].id;
  }
  isImportModalOpen.value = true;
};

const handleFileChange = (e) => {
  importFile.value = e.target.files[0];
};

const submitCsvImport = () => {
  if (!importAccount.value) {
    importError.value = 'Selecione uma conta bancária.';
    return;
  }
  if (!importFile.value) {
    importError.value = 'Selecione um ficheiro CSV.';
    return;
  }

  const formData = new FormData();
  formData.append('file', importFile.value);

  router.post(`/accounts/${importAccount.value}/import`, formData, {
    forceFormData: true,
    onSuccess: () => {
      isImportModalOpen.value = false;
      importFile.value = null;
      importError.value = '';
    },
    onError: (errors) => {
      importError.value = errors.file || 'Erro ao importar ficheiro.';
    }
  });
};

// Currency formatter
const formatCurrency = (val) => {
  return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(val);
};
</script>

<template>
  <Head title="Transações" />

  <AuthenticatedLayout>
    <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto finance-app-container-wrapper">
      
      <!-- Page Header -->
      <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between">
        <div>
          <h1 class="text-3xl font-extrabold tracking-tight premium-font-display text-slate-100">Transações</h1>
          <p class="text-sm text-slate-400 mt-1">Consulte, filtre e categorize os seus movimentos bancários.</p>
        </div>
        <div class="mt-4 md:mt-0">
          <button @click="openImportModal" class="custom-btn custom-btn-primary">
            <span>📥 Importar CSV</span>
          </button>
        </div>
      </div>

      <!-- Filters Panel -->
      <div class="premium-card mb-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
          
          <!-- Search Text -->
          <div class="flex flex-col gap-1">
            <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pesquisar</label>
            <input type="text" v-model="search" @input="applyFilters" placeholder="Descrição ou comerciante..." class="custom-input w-full" />
          </div>

          <!-- Account Filter -->
          <div class="flex flex-col gap-1">
            <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Conta</label>
            <select v-model="accountId" @change="applyFilters" class="custom-input custom-select w-full">
              <option value="">Todas as Contas</option>
              <option v-for="acc in accounts" :key="acc.id" :value="acc.id">{{ acc.name }}</option>
            </select>
          </div>

          <!-- Category Filter -->
          <div class="flex flex-col gap-1">
            <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Categoria</label>
            <select v-model="categoryId" @change="applyFilters" class="custom-input custom-select w-full">
              <option value="">Todas as Categorias</option>
              <option value="null">Sem Categoria</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.icon }} {{ cat.name }}</option>
            </select>
          </div>

          <!-- Type Filter -->
          <div class="flex flex-col gap-1">
            <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Tipo</label>
            <select v-model="type" @change="applyFilters" class="custom-input custom-select w-full">
              <option value="">Todos</option>
              <option value="income">Receita</option>
              <option value="expense">Despesa</option>
              <option value="transfer">Transferência</option>
            </select>
          </div>

          <!-- Date From Filter -->
          <div class="flex flex-col gap-1">
            <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Desde</label>
            <input type="date" v-model="dateFrom" @change="applyFilters" class="custom-input w-full" />
          </div>

          <!-- Date To Filter -->
          <div class="flex flex-col gap-1">
            <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Até</label>
            <input type="date" v-model="dateTo" @change="applyFilters" class="custom-input w-full" />
          </div>

        </div>

        <div class="mt-4 flex justify-end gap-3">
          <button @click="clearFilters" class="custom-btn custom-btn-secondary text-xs py-2">
            Limpar Filtros
          </button>
        </div>
      </div>

      <!-- Transactions Table -->
      <div class="premium-card">
        <div v-if="transactions.data.length === 0" class="text-center py-12 text-slate-400 text-sm">
          Nenhuma transação encontrada com os filtros selecionados.
        </div>

        <div v-else class="premium-table-container">
          <table class="premium-table">
            <thead>
              <tr>
                <th>Data</th>
                <th>Descrição / Comerciante</th>
                <th>Conta</th>
                <th>Categoria</th>
                <th class="text-right">Montante</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="tx in transactions.data" :key="tx.id" class="hover:bg-slate-800/10">
                <!-- Date -->
                <td class="whitespace-nowrap text-slate-300">
                  {{ tx.booked_at }}
                </td>

                <!-- Description -->
                <td>
                  <div class="font-semibold text-slate-200">{{ tx.description }}</div>
                  <div class="text-[10px] text-slate-400" v-if="tx.merchant_name && tx.merchant_name !== tx.description">
                    {{ tx.merchant_name }}
                  </div>
                </td>

                <!-- Account -->
                <td class="text-slate-300">
                  {{ tx.bank_account?.name || 'Manual' }}
                </td>

                <!-- Category Inline Selection Dropdown -->
                <td>
                  <div class="flex items-center">
                    <select :value="tx.category_id || ''"
                            @change="e => updateCategory(tx.id, e.target.value || null)"
                            class="custom-input custom-select text-xs py-1 px-2 pr-6 max-w-[150px] border-none bg-slate-800/30">
                      <option value="">Sem Categoria</option>
                      <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                        {{ cat.icon }} {{ cat.name }}
                      </option>
                    </select>
                  </div>
                </td>

                <!-- Amount -->
                <td class="text-right font-extrabold whitespace-nowrap"
                    :class="tx.type === 'expense' ? 'text-rose-400' : 'text-emerald-400'">
                  {{ tx.type === 'expense' ? '-' : '+' }}{{ formatCurrency(Math.abs(tx.amount)) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination Controls -->
        <div v-if="transactions.links.length > 3" class="mt-6 flex justify-between items-center text-xs">
          <span class="text-slate-400">
            A mostrar {{ transactions.from }} a {{ transactions.to }} de {{ transactions.total }} movimentos
          </span>
          <div class="flex gap-2">
            <template v-for="(link, key) in transactions.links" :key="key">
              <Link v-if="link.url"
                    :href="link.url"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg border border-glass transition-all hover:bg-slate-800/60"
                    :class="{ 'bg-teal-500/20 text-teal-400 border-teal-500/40': link.active, 'text-slate-300': !link.active }">
              </Link>
              <span v-else v-html="link.label" class="px-3 py-1.5 text-slate-600 cursor-not-allowed"></span>
            </template>
          </div>
        </div>
      </div>

      <!-- CSV Import Modal (Glassmorphic popup) -->
      <div v-if="isImportModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-sm">
        <div class="premium-card max-w-md w-full mx-4 shadow-2xl relative">
          
          <h3 class="text-lg font-bold tracking-tight text-slate-100 premium-font-display mb-4">📥 Importar Extrato Bancário (CSV)</h3>
          
          <div class="space-y-4">
            <!-- Target Account Selection -->
            <div class="flex flex-col gap-1">
              <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Conta Bancária de Destino</label>
              <select v-model="importAccount" class="custom-input custom-select w-full">
                <option v-for="acc in accounts" :key="acc.id" :value="acc.id">{{ acc.name }}</option>
              </select>
            </div>

            <!-- CSV File Selector -->
            <div class="flex flex-col gap-1">
              <label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Ficheiro CSV do Banco</label>
              <input type="file" @change="handleFileChange" accept=".csv,.txt" class="custom-input w-full text-xs" />
              <p class="text-[10px] text-slate-400 mt-1">Formatos portugueses suportados: CGD, BPI e Millennium BCP.</p>
            </div>

            <!-- Error banner -->
            <div v-if="importError" class="p-3 rounded-lg bg-rose-500/10 border border-rose-500/20 text-xs text-rose-400">
              {{ importError }}
            </div>
          </div>

          <!-- Actions -->
          <div class="mt-6 flex justify-end gap-3">
            <button @click="isImportModalOpen = false" class="custom-btn custom-btn-secondary">
              Cancelar
            </button>
            <button @click="submitCsvImport" class="custom-btn custom-btn-primary">
              Iniciar Importação
            </button>
          </div>
        </div>
      </div>

    </div>
  </AuthenticatedLayout>
</template>

<style>
body {
  background-color: var(--bg-canvas) !important;
  color: var(--text-main) !important;
  font-family: var(--font-sans) !important;
}
</style>
