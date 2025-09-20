<template>
  <div>
    <!-- re-use the Blade filters; Vue will control them via element mounting -->
  </div>
</template>

<script>
import Chart from 'chart.js/auto';
export default {
  mounted() {
    // Read DOM inputs for filters (simple integration with Blade)
    const startInput = document.querySelector('input[type="date"][v-model="filters.start"]') || null;
    // Instead of two-way binding between Blade and Vue we query values directly in apply()
    this.initDefaults();
    this.apply();
  },
  data() {
    return {
      properties: window.LaravelProperties || [],
      filters: {
        start: new Date(new Date().setMonth(new Date().getMonth()-3)).toISOString().slice(0,10),
        end: new Date().toISOString().slice(0,10),
        properties: []
      },
      charts: {}
    }
  },
  methods: {
    initDefaults() {
      const props = document.querySelectorAll('select[multiple] option');
      this.properties = Array.from(props).map(o => ({ property_id: o.value, property_name: o.textContent.trim() }));
    },
    async apply() {
      // read filter DOM values
      const start = document.querySelector('input[type="date"]').value;
      const end = document.querySelectorAll('input[type="date"]')[1].value;
      const sel = Array.from(document.querySelector('select[multiple]').selectedOptions).map(o => o.value);
      this.filters.start = start || this.filters.start;
      this.filters.end = end || this.filters.end;
      this.filters.properties = sel;

      await this.loadOverview();
      await this.loadRevenueByProperty();
      await this.loadLostIncome();
      await this.loadReviews();
      await this.loadLead();
    },
    async loadOverview() {
      const { data } = await axios.get('/api/dashboard/overview', { params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }});
      // revenue_series -> plot line
      this.summary = {
        revenue_total: data.revenue_by_property.reduce((s, p) => s + p.revenue, 0),
        stays_count: data.revenue_by_property.reduce((s, p) => s + p.stays, 0),
        avg_nightly: data.revenue_by_property.length ? (data.revenue_by_property.reduce((s,p)=>s+p.revenue,0) / data.revenue_by_property.reduce((s,p)=>s+p.stays,0) || 0) : 0
      };
      this.renderLine(document.getElementById('revenueLine'), data.revenue_series.map(r=>r.date), data.revenue_series.map(r=>r.revenue));
    },
    async loadRevenueByProperty() {
      const { data } = await axios.get('/api/dashboard/revenue-by-property', { params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }});
      const labels = data.by_property.map(p => p.property_name);
      const values = data.by_property.map(p => p.revenue);
      this.renderBar(document.getElementById('revenueBar'), labels, values);
    },
    async loadLostIncome() {
      const { data } = await axios.get('/api/dashboard/lost-income', { params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }});
      const labels = data.by_property.map(p => p.property_name);
      const values = data.by_property.map(p => p.lost_income);
      this.renderBar(document.getElementById('lostBar'), labels, values, 'Lost income');
    },
    async loadReviews() {
      const { data } = await axios.get('/api/dashboard/reviews-over-time', { params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }});
      const labels = data.series.map(s => s.month);
      const ratings = data.series.map(s => s.avg_rating);
      this.renderLine(document.getElementById('reviews'), labels, ratings, 'Avg rating');
    },
    async loadLead() {
      const { data } = await axios.get('/api/dashboard/lead-time', { params: { start_date: this.filters.start, end_date: this.filters.end, properties: this.filters.properties }});
      this.lead = data;
      // simple histogram by grouping medians (for demo)
      const bins = [0,7,14,30,90,365];
      const counts = [0,0,0,0,0];
      // generate from reservations by pulling lead time endpoint does not return histogram; simplified approach is to show summary only
      this.renderBar(document.getElementById('leadHist'), ['median','p90'], [data.overall.median || 0, data.overall.p90 || 0], 'Days');
    },
    renderLine(canvas, labels, dataPoints, label='Revenue') {
      if (!canvas) return;
      if (this.charts[canvas.id]) this.charts[canvas.id].destroy();
      this.charts[canvas.id] = new Chart(canvas, {
        type: 'line',
        data: { labels, datasets: [{ label, data: dataPoints, borderColor: '#0369a1', backgroundColor: 'rgba(3,105,161,0.08)', fill: true }]},
        options: { responsive:true, plugins: { legend:{ display:false }}, scales: { y:{ title:{ display:true, text: `${label} (${document.querySelector('meta[name="currency"]')?.content || 'currency'})` } } }
      });
    },
    renderBar(canvas, labels, dataPoints, label='Value') {
      if (!canvas) return;
      if (this.charts[canvas.id]) this.charts[canvas.id].destroy();
      this.charts[canvas.id] = new Chart(canvas, {
        type: 'bar',
        data: { labels, datasets: [{ label, data: dataPoints, backgroundColor: '#065f46' }]},
        options: { indexAxis: 'y', responsive:true, plugins:{ legend:{display:false}} }
      });
    },
    formatCurrency(v) {
      const c = (typeof Intl !== 'undefined' && Intl.NumberFormat) ? new Intl.NumberFormat(undefined, { style:'currency', currency: document.querySelector('meta[name="currency"]')?.content || 'EUR' }).format(v) : v;
      return c;
    }
  }
}
</script>