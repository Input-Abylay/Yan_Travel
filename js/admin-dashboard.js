/* =========================================================
   admin-dashboard.js — график на дашборде
   GET api/stats.php → JSON → столбчатая диаграмма из обычных DOM-элементов.
   Переключатель «Выручка / Брони» перерисовывает график без нового запроса.
   ========================================================= */

const chart = document.getElementById('chart');
const chartLoader = document.getElementById('chartLoader');
const chartError = document.getElementById('chartError');
const statusBars = document.getElementById('statusBars');
let stats = null;
let metric = 'revenue';

function shortMoney(value) {
  if (value >= 1e6) return `${(value / 1e6).toFixed(1).replace('.', ',')} млн`;
  if (value >= 1e3) return `${Math.round(value / 1e3)} тыс`;
  return String(value);
}

function renderChart() {
  const months = stats.by_month;
  const values = months.map(month => month[metric]);
  const max = Math.max(...values, 1);

  chart.innerHTML = months.map(month => {
    const value = month[metric];
    const label = metric === 'revenue' ? formatPrice(value) : `${value} ${pluralize(value, ['бронь', 'брони', 'броней'])}`;
    return `
      <div class="chart__col" title="${escapeHtml(month.label)}: ${label}">
        <span class="chart__value">${metric === 'revenue' ? shortMoney(value) : value}</span>
        <span class="chart__bar" style="height: ${Math.max((value / max) * 100, value ? 3 : 0)}%"></span>
        <span class="chart__label">${escapeHtml(month.label.split(' ')[0])}</span>
      </div>`;
  }).join('');
  chart.setAttribute('aria-label', `${metric === 'revenue' ? 'Выручка' : 'Бронирования'} по месяцам: ` +
    months.map(month => `${month.label} — ${month[metric]}`).join(', '));
}

function renderStatusBars() {
  statusBars.innerHTML = stats.by_status.map(row => `
    <div class="status-bar">
      <span class="badge badge--${escapeHtml(row.status)}">${escapeHtml(row.label)}</span>
      <span class="status-bar__track"><span class="status-bar__fill status-bar__fill--${escapeHtml(row.status)}" style="width: ${row.percent}%"></span></span>
      <span class="status-bar__value">${row.bookings} · ${String(row.percent).replace('.', ',')}%</span>
    </div>`).join('');
}

async function loadStats() {
  chartLoader.hidden = false;
  chartError.hidden = true;
  chart.hidden = true;
  try {
    stats = await apiFetch('api/stats.php');
    renderChart();
    renderStatusBars();
    chart.hidden = false;
  } catch (error) {
    chartError.textContent = `Не удалось загрузить статистику: ${error.message}`;
    chartError.hidden = false;
  } finally {
    chartLoader.hidden = true;
  }
}

document.querySelectorAll('[data-metric]').forEach(button => {
  button.addEventListener('click', () => {
    metric = button.dataset.metric;
    document.querySelectorAll('[data-metric]').forEach(other => {
      const active = other === button;
      other.classList.toggle('segmented__btn--active', active);
      other.setAttribute('aria-pressed', String(active));
    });
    document.getElementById('chartTitle').textContent = metric === 'revenue' ? 'Выручка по месяцам' : 'Бронирования по месяцам';
    if (stats) renderChart();
  });
});

document.getElementById('reloadStats').addEventListener('click', loadStats);
loadStats();
