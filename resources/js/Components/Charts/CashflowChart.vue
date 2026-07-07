<template>
  <div class="chart-wrapper">
    <canvas ref="canvas"></canvas>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, onBeforeUnmount } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps({
  data: {
    type: Array,
    required: true, // [{ label: 'Jan', income: 1200, expense: 900 }, ...]
  }
});

const canvas = ref(null);
let chartInstance = null;

const renderChart = () => {
  if (chartInstance) {
    chartInstance.destroy();
  }

  if (!canvas.value) return;

  const ctx = canvas.value.getContext('2d');
  
  const labels = props.data.map(item => item.label);
  const incomeData = props.data.map(item => item.income);
  const expenseData = props.data.map(item => item.expense);

  chartInstance = new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label: 'Receitas (Teal)',
          data: incomeData,
          backgroundColor: 'hsl(172, 85%, 45%)',
          borderColor: 'hsl(172, 85%, 40%)',
          borderWidth: 1,
          borderRadius: 6,
          barPercentage: 0.7,
          categoryPercentage: 0.6
        },
        {
          label: 'Despesas (Coral)',
          data: expenseData,
          backgroundColor: 'hsl(4, 82%, 58%)',
          borderColor: 'hsl(4, 82%, 50%)',
          borderWidth: 1,
          borderRadius: 6,
          barPercentage: 0.7,
          categoryPercentage: 0.6
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          position: 'bottom',
          labels: {
            color: '#9CA3AF',
            font: {
              family: 'Outfit, sans-serif',
              size: 12,
              weight: '500'
            },
            usePointStyle: true,
            boxWidth: 8
          }
        },
        tooltip: {
          backgroundColor: '#1E293B',
          titleColor: '#F8FAFC',
          bodyColor: '#E2E8F0',
          borderColor: 'rgba(255, 255, 255, 0.08)',
          borderWidth: 1,
          padding: 10,
          bodyFont: {
            family: 'Inter, sans-serif'
          },
          titleFont: {
            family: 'Outfit, sans-serif',
            weight: '600'
          },
          callbacks: {
            label: function(context) {
              let label = context.dataset.label.split(' ')[0] || '';
              if (label) {
                label += ': ';
              }
              if (context.parsed.y !== null) {
                label += new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(context.parsed.y);
              }
              return label;
            }
          }
        }
      },
      scales: {
        x: {
          grid: {
            display: false
          },
          ticks: {
            color: '#9CA3AF',
            font: {
              family: 'Inter, sans-serif',
              size: 11
            }
          }
        },
        y: {
          grid: {
            color: 'rgba(255, 255, 255, 0.04)'
          },
          ticks: {
            color: '#9CA3AF',
            font: {
              family: 'Inter, sans-serif',
              size: 11
            },
            callback: function(value) {
              return new Intl.NumberFormat('pt-PT', { notation: 'compact', compactDisplay: 'short' }).format(value) + ' €';
            }
          }
        }
      }
    }
  });
};

onMounted(() => {
  renderChart();
});

watch(() => props.data, () => {
  renderChart();
}, { deep: true });

onBeforeUnmount(() => {
  if (chartInstance) {
    chartInstance.destroy();
  }
});
</script>

<style scoped>
.chart-wrapper {
  position: relative;
  width: 100%;
  height: 300px;
}
</style>
