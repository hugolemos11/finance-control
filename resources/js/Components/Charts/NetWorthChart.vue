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
    required: true, // [{ month: 'Jan', net_worth: 12000 }, ...]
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
  
  const labels = props.data.map(item => item.month);
  const netWorthData = props.data.map(item => item.net_worth);

  // Create subtle vertical area gradient
  const gradient = ctx.createLinearGradient(0, 0, 0, 300);
  gradient.addColorStop(0, 'rgba(59, 130, 246, 0.25)');   /* neon blue low opacity */
  gradient.addColorStop(1, 'rgba(59, 130, 246, 0.00)');

  chartInstance = new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'Património Líquido',
          data: netWorthData,
          fill: true,
          backgroundColor: gradient,
          borderColor: 'hsl(208, 90%, 55%)',
          borderWidth: 3,
          pointBackgroundColor: 'hsl(208, 90%, 55%)',
          pointBorderColor: '#1E293B',
          pointBorderWidth: 2,
          pointRadius: 4,
          pointHoverRadius: 6,
          tension: 0.35 // smooth curved lines
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false // only one dataset, clear from context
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
              return 'Património: ' + new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(context.parsed.y);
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
