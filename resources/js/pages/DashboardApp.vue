<template>
  <div>
    <!-- re-use the Blade filters; Vue will control them via element mounting -->
  </div>
</template>

<script>
import Chart from 'chart.js/auto';

export default {
data() {
  return {
    properties: [], // will be filled in mounted()
    filters: {
      start: new Date(new Date().setMonth(new Date().getMonth() - 3)).toISOString().slice(0, 10),
      end: new Date().toISOString().slice(0, 10),
      properties: []
    },
    charts: {},
    summary: {},
    lead: {}
  };
},
mounted() {
  if (window.LaravelProperties && Array.isArray(window.LaravelProperties)) {
    this.properties = window.LaravelProperties;
  } else {
    console.warn('LaravelProperties not found or malformed');
  }

  // Debug output
  console.log('Loaded properties:', this.properties);

  this.apply();
},

  methods: {
    initDefaults() {
      // read options from DOM select if present (keeps compatibility with Blade-rendered select)
      const props = document.querySelectorAll('select[multiple] option');
      if (props && props.length) {
        this.properties = Array.from(props).map(o => ({ property_id: o.value, property_name: o.textContent.trim() }));
      }
    },

    async apply() {
      // read filter DOM values
      const dateInputs = document.querySelectorAll('input[type="date"]');
      const start = dateInputs && dateInputs[0] ? dateInputs[0].value : this.filters.start;
      const end = dateInputs && dateInputs[1] ? dateInputs[1].value : this.filters.end;
      const sel = document.querySelector('select[multiple]');
      const selectedProps = sel ? Array.from(sel.selectedOptions).map(o => o.value) : [];

      this.filters.start = start || this.filters.start;
      this.filters.end = end || this.filters.end;
      this.filters.properties = selectedProps;

      try {
        await this.loadOverview();
        await this.loadRevenueByProperty();
        await this.loadLostIncome();
        await this.loadReviews();
        await this.loadLead();
      } catch (e) {
        // minimal error handling: show console error and keep UI usable
        // real app: show user-facing toast or inline error state
        // eslint-disable-next-line no-console
        console.error('Dashboard load error', e);
      }
    },

    async loadOverview() {
      const { data } = await axios.get('/api/dashboard/overview', {
        params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }
      });

      this.summary = {
        revenue_total: data.revenue_by_property.reduce((s, p) => s + (p.revenue || 0), 0),
        stays_count: data.revenue_by_property.reduce((s, p) => s + (p.stays || 0), 0),
        avg_nightly: (data.revenue_by_property.reduce((s, p) => s + (p.revenue || 0), 0) /
          (data.revenue_by_property.reduce((s, p) => s + (p.stays || 0), 0) || 1)) || 0
      };

      // revenue_series might be empty; guard rendering
      const series = (data.revenue_series || []).map(r => r.date);
      const revenue = (data.revenue_series || []).map(r => r.revenue || 0);
      this.renderLine(document.getElementById('revenueLine'), series, revenue, 'Revenue');
    },

    async loadRevenueByProperty() {
      const { data } = await axios.get('/api/dashboard/revenue-by-property', {
        params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }
      });

      const list = data.by_property || [];
      const labels = list.map(p => p.property_name || `#${p.property_id}`);
      const values = list.map(p => p.revenue || 0);
      this.renderBar(document.getElementById('revenueBar'), labels, values, 'Revenue by property');
    },

    async loadLostIncome() {
      const { data } = await axios.get('/api/dashboard/lost-income', {
        params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }
      });

      const list = data.by_property || [];
      const labels = list.map(p => p.property_name || `#${p.property_id}`);
      const values = list.map(p => p.lost_income || 0);
      this.renderBar(document.getElementById('lostBar'), labels, values, 'Lost income');
    },

    async loadReviews() {
      const { data } = await axios.get('/api/dashboard/reviews-over-time', {
        params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }
      });

      const labels = (data.series || []).map(s => s.month);
      const ratings = (data.series || []).map(s => s.avg_rating || 0);
      this.renderLine(document.getElementById('reviews'), labels, ratings, 'Avg rating');
    },

    async loadLead() {
      const { data } = await axios.get('/api/dashboard/lead-time', {
        params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }
      });
      this.lead = data || {};
      const median = (data.overall && data.overall.median) || 0;
      const p90 = (data.overall && data.overall.p90) || 0;
      this.renderBar(document.getElementById('leadHist'), ['median', 'p90'], [median, p90], 'Days');
    },

    renderLine(canvas, labels, dataPoints, label = 'Revenue') {
      if (!canvas) return;
      if (this.charts[canvas.id]) this.charts[canvas.id].destroy();
      this.charts[canvas.id] = new Chart(canvas, {
        type: 'line',
        data: { labels, datasets: [{ label, data: dataPoints, borderColor: '#0369a1', backgroundColor: 'rgba(3,105,161,0.08)', fill: true }] },
        options: {
          responsive: true,
          plugins: { legend: { display: false } },
          scales: {
            y: {
              title: { display: true, text: `${label} (${document.querySelector('meta[name="currency"]')?.content || 'currency'})` }
            }
          }
        }
      });
    },

    renderBar(canvas, labels, dataPoints, label = 'Value') {
      if (!canvas) return;
      if (this.charts[canvas.id]) this.charts[canvas.id].destroy();
      this.charts[canvas.id] = new Chart(canvas, {
        type: 'bar',
        data: { labels, datasets: [{ label, data: dataPoints, backgroundColor: '#065f46' }] },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
      });
    },

    formatCurrency(v) {
      try {
        return new Intl.NumberFormat(undefined, { style: 'currency', currency: document.querySelector('meta[name="currency"]')?.content || 'EUR' }).format(v);
      } catch (e) {
        return v;
      }
    }
  }
};
</script>