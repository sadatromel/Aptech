// Script for app/Views/inventory/dashboard.twig

document.addEventListener("DOMContentLoaded", function () {
    // 1. Top Stock Items Chart
    const ctxTop = document.getElementById('topStockChart').getContext('2d');
    const topStockData = {
        labels: pageData.topStockItems.map(item => String(item.item_name ?? '').slice(0, 15) + '...'),
        datasets: [{
            label: 'Stock Value ($)',
            data: pageData.topStockItems.map(item => Number(item.stock_val)),
            backgroundColor: [
                'rgba(102, 126, 234, 0.85)',
                'rgba(19, 241, 252, 0.85)',
                'rgba(255, 153, 102, 0.85)',
                'rgba(241, 39, 17, 0.85)',
                'rgba(76, 75, 162, 0.85)'
            ],
            borderColor: [
                '#667eea', '#13f1fc', '#ff9966', '#f12711', '#764ba2'
            ],
            borderWidth: 1
        }]
    };
    new Chart(ctxTop, {
        type: 'doughnut',
        data: topStockData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // 2. Monthly Trend Chart
    const ctxTrend = document.getElementById('monthlyTrendChart').getContext('2d');
    const trendData = {
        labels: pageData.monthlyTrends.map(trend => trend.month_label),
        datasets: [{
            label: 'Transaction Value',
            data: pageData.monthlyTrends.map(trend => Number(trend.total_val)),
            borderColor: '#3182ce',
            backgroundColor: 'rgba(49, 130, 206, 0.15)',
            borderWidth: 3,
            fill: true,
            tension: 0.4
        }]
    };
    new Chart(ctxTrend, {
        type: 'line',
        data: trendData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});
