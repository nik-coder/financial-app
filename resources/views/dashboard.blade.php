<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Financial Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; margin: 0; padding: 1rem; background:#f7fafc; color:#111827; }
        .container { max-width:1200px; margin:0 auto; }
        .grid { display:grid; gap:1rem; grid-template-columns: 1fr 360px; }
        .chart-card { background:white; padding:1rem; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.06); }
        .filters { display:flex; gap:0.5rem; align-items:center; margin-bottom:1rem; }
    </style>
</head>
<body>
<div id="app" class="container">
<script>
  // expose properties coming from controller
  window.LaravelProperties = @json($properties ?? []);
  // ensure currency meta exists
  if (!document.querySelector('meta[name="currency"]')) {
    const m = document.createElement('meta'); m.name = 'currency'; m.content = '{{ env("CURRENCY","EUR") }}'; document.head.appendChild(m);
  }

  // Helper: populate select[multiple] if Blade didn't
  document.addEventListener('DOMContentLoaded', function () {
    const sel = document.querySelector('select[multiple]');
    if (sel && (!sel.options || sel.options.length === 0) && window.LaravelProperties && window.LaravelProperties.length) {
      sel.innerHTML = window.LaravelProperties.map(p => `<option value="${p.property_id}">${p.property_name}</option>`).join('');
    }

    // debug: print what Vue will read
    console.info('LaravelProperties', window.LaravelProperties);
  });
</script>
    <h2>Financial Dashboard - Short-Term Rentals</h2>

    <div class="filters chart-card">
        <div>
            <label>Start</label>
            <input type="date" v-model="filters.start" />
        </div>
        <div>
            <label>End</label>
            <input type="date" v-model="filters.end" />
        </div>
        <div style="min-width:220px;">
            <label>Properties</label>
            <select v-model="filters.properties" multiple style="width:100%; min-height: 84px;">
                <option v-for="p in properties" :value="p.property_id" :key="p.property_id">
                    @{{ p.property_name }}
                </option>
            </select>
        </div>
        <div>
            <button @click="apply">Apply</button>
        </div>
    </div>

    <div class="grid">
        <div>
            <div class="chart-card" style="margin-bottom:1rem;">
                <h3>Revenue over time</h3>
                <canvas id="revenueLine" height="120"></canvas>
            </div>

            <div class="chart-card" style="margin-bottom:1rem;">
                <h3>Revenue by property</h3>
                <canvas id="revenueBar" height="220"></canvas>
            </div>

            <div class="chart-card" style="margin-bottom:1rem;">
                <h3>Lost income due to maintenance</h3>
                <canvas id="lostBar" height="200"></canvas>
            </div>

            <div class="chart-card" style="margin-bottom:1rem;">
                <h3>Reviews over time</h3>
                <canvas id="reviews" height="140"></canvas>
            </div>

            <div class="chart-card">
                <h3>Lead time</h3>
                <div>
                    <canvas id="leadHist" height="140"></canvas>
                </div>
                <div style="margin-top:8px;">
                    <strong>Median:</strong> @{{ lead.overall.median }} days
                    &nbsp; &nbsp;
                    <strong>P90:</strong> @{{ lead.overall.p90 }} days
                </div>
            </div>
        </div>

        <div>
            <div class="chart-card">
                <h4>Summary</h4>
                <div><strong>Range:</strong> @{{ filters.start }} → @{{ filters.end }}</div>
                <div style="margin-top:8px;">
                    <strong>Total Revenue:</strong> <span v-text="formatCurrency(summary.revenue_total || 0)"></span>
                </div>
                <div><strong>Total Stays:</strong> @{{ summary.stays_count || 0 }}</div>
                <div><strong>Avg nightly:</strong> <span v-text="formatCurrency(summary.avg_nightly || 0)"></span></div>
            </div>

            <div class="chart-card" style="margin-top:1rem;">
                <h4>Notes & assumptions</h4>
                <ul>
                    <li>Revenue allocated by nightly prorate (reservation_revenue / nights).</li>
                    <li>Lost income = expected_rev_per_day × blocked_days (expected from prior 365 days).</li>
                    <li>Timezone: uses APP_TIMEZONE.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div id="debug-properties">
  <pre id="props-json">@json($properties)</pre>
</div>

<script>
    window.LaravelProperties = @json($properties ?? []);
    // expose currency for Chart formatting
    document.head.insertAdjacentHTML('beforeend','<meta name="currency" content="{{ env("CURRENCY","EUR") }}">');
</script>
<script>
  window.LaravelProperties = @json($properties ?? []);
</script>

</body>
</html>