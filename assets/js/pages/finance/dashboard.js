// Script for app/Views/finance/dashboard.twig

document.addEventListener("DOMContentLoaded", function () {
    const ctx = document.getElementById('cashflowChart').getContext('2d');
    const chartData = {
        labels: pageData.monthlyCashflow.map(c => c.month_label),
        datasets: [
            {
                label: 'Cash Inflow ($)',
                data: pageData.monthlyCashflow.map(c => Number(c.inflow)),
                backgroundColor: 'rgba(2, 170, 176, 0.2)',
                borderColor: '#02aab0',
                borderWidth: 3,
                tension: 0.4,
                fill: true
            },
            {
                label: 'Cash Outflow ($)',
                data: pageData.monthlyCashflow.map(c => Number(c.outflow)),
                backgroundColor: 'rgba(248, 87, 166, 0.2)',
                borderColor: '#f857a6',
                borderWidth: 3,
                tension: 0.4,
                fill: true
            }
        ]
    };

    new Chart(ctx, {
        type: 'line',
        data: chartData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginForZero: true }
            }
        }
    });
});
