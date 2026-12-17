document.addEventListener("DOMContentLoaded", function () {
  if (!window.dashboardData) return;
  const data = window.dashboardData;

  Chart.defaults.font.family = "system-ui, -apple-system, sans-serif";
  Chart.defaults.color = "#6c757d";

  const cutoffPlugin = {
    id: "cutoffLines",
    beforeDraw: (chart) => {
      if (!data.lifecycleCutoffs) return;
      const {
        ctx,
        chartArea: { top, bottom, left, right },
        scales: { x, y },
      } = chart;
      ctx.save();
      ctx.strokeStyle = "#dc3545";
      ctx.lineWidth = 1.5;
      ctx.setLineDash([5, 5]);
      const yPixel = y.getPixelForValue(data.lifecycleCutoffs.growth);
      if (yPixel >= top && yPixel <= bottom) {
        ctx.beginPath();
        ctx.moveTo(left, yPixel);
        ctx.lineTo(right, yPixel);
        ctx.stroke();
      }
      const xPixel = x.getPixelForValue(data.lifecycleCutoffs.share);
      if (xPixel >= left && xPixel <= right) {
        ctx.beginPath();
        ctx.moveTo(xPixel, top);
        ctx.lineTo(xPixel, bottom);
        ctx.stroke();
      }
      ctx.restore();
    },
  };

  // 1. Trend
  if (document.getElementById("trendChart")) {
    const trendLabels = data.trend.map((r) => `${r.year}`);
    const distinctLabels = trendLabels.map((y, i) =>
      i === 0 || y !== trendLabels[i - 1] ? y : "",
    );
    new Chart(document.getElementById("trendChart"), {
      type: "line",
      data: {
        labels: distinctLabels,
        datasets: [
          {
            data: data.trend.map((r) => r.arrivals),
            borderColor: "#192b25",
            backgroundColor: "rgba(25, 43, 37, 0.1)",
            fill: true,
            tension: 0.3,
            pointRadius: 0,
            pointHoverRadius: 4,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false }, ticks: { autoSkip: false } },
          y: { beginAtZero: true },
        },
      },
    });
  }

  // 2. Nationality (Dynamic)
  if (document.getElementById("nationalityChart")) {
    if (data.isNatTrend) {
      // Line Chart for specific country
      new Chart(document.getElementById("nationalityChart"), {
        type: "line",
        data: {
          labels: data.nationality.map((r) => r.year),
          datasets: [
            {
              label: "Arrivals",
              data: data.nationality.map((r) => r.total),
              borderColor: "#d5a45e",
              backgroundColor: "rgba(213, 164, 94, 0.1)",
              fill: true,
              tension: 0.3,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: { y: { beginAtZero: true } },
        },
      });
    } else {
      // Doughnut Chart for all
      new Chart(document.getElementById("nationalityChart"), {
        type: "doughnut",
        data: {
          labels: data.nationality.map((r) => r.name),
          datasets: [
            {
              data: data.nationality.map((r) => r.total),
              backgroundColor: [
                "#192b25",
                "#d5a45e",
                "#4a5d54",
                "#e5bd80",
                "#6c757d",
                "#8c9c93",
                "#f8d7da",
                "#0dcaf0",
              ],
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { position: "right", labels: { boxWidth: 12 } } },
        },
      });
    }
  }

  // 3. Purpose (Dynamic)
  if (document.getElementById("purposeChart")) {
    if (data.isPurpTrend) {
      // Line Chart for specific purpose
      new Chart(document.getElementById("purposeChart"), {
        type: "line",
        data: {
          labels: data.purpose.map((r) => r.year),
          datasets: [
            {
              label: "Arrivals",
              data: data.purpose.map((r) => r.total),
              borderColor: "#198754",
              backgroundColor: "rgba(25, 135, 84, 0.1)",
              fill: true,
              tension: 0.3,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: { y: { beginAtZero: true } },
        },
      });
    } else {
      // Bar Chart for all
      new Chart(document.getElementById("purposeChart"), {
        type: "bar",
        data: {
          labels: data.purpose.map((r) => r.purpose),
          datasets: [
            {
              data: data.purpose.map((r) => r.total),
              backgroundColor: "#d5a45e",
              borderRadius: 4,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: { y: { beginAtZero: true } },
        },
      });
    }
  }

  // 4. Lifecycle
  if (document.getElementById("lifecycleChart")) {
    const stages = { Star: [], "Question Mark": [], "Cash Cow": [], Dog: [] };
    data.lifecycle.forEach((d) => {
      if (stages[d.stage])
        stages[d.stage].push({ x: d.share, y: d.growth, name: d.name });
    });
    new Chart(document.getElementById("lifecycleChart"), {
      type: "scatter",
      data: {
        datasets: [
          { label: "Star", data: stages["Star"], backgroundColor: "#198754" },
          {
            label: "Question Mark",
            data: stages["Question Mark"],
            backgroundColor: "#0dcaf0",
          },
          {
            label: "Cash Cow",
            data: stages["Cash Cow"],
            backgroundColor: "#d5a45e",
          },
          { label: "Dog", data: stages["Dog"], backgroundColor: "#dc3545" },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          tooltip: {
            callbacks: {
              label: (ctx) =>
                `${ctx.raw.name}: Share ${ctx.raw.x.toFixed(1)}%, Growth ${ctx.raw.y.toFixed(1)}%`,
            },
          },
        },
        scales: {
          x: { title: { display: true, text: "Market Share (%)" } },
          y: { title: { display: true, text: "YoY Growth (%)" } },
        },
      },
      plugins: [cutoffPlugin],
    });
  }

  // 5. Forecast
  if (
    document.getElementById("forecastChart") &&
    data.forecast &&
    data.forecast.forecast
  ) {
    const targetMonthName = new Date(
      2000,
      data.forecast.target_month - 1,
    ).toLocaleString("default", { month: "long" });
    new Chart(document.getElementById("forecastChart"), {
      type: "bar",
      data: {
        labels: [`${targetMonthName} ${data.forecast.target_year}`],
        datasets: [
          {
            label: "Predicted Arrivals",
            data: [data.forecast.forecast],
            backgroundColor: "#198754",
            borderRadius: 6,
            barThickness: 80,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } },
      },
    });
  }
});
