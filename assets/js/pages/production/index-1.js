// Script for the Production Control Center dashboard (app/Views/production/index.twig):
// draws target vs output per line and the WIP split from the figures the
// page carries in #productionDashData.

document.addEventListener("DOMContentLoaded", function () {
    var source = document.getElementById('productionDashData');
    if (!source || typeof Chart === 'undefined') {
        return;
    }
    var data = JSON.parse(source.textContent);

    var lineChart = document.getElementById('targetVsAchChart');
    if (lineChart) {
        new Chart(lineChart, {
            type: 'bar',
            data: {
                labels: data.byLine.map(function (l) { return l.line_name; }),
                datasets: [
                    { label: 'Target', data: data.byLine.map(function (l) { return Number(l.target); }), backgroundColor: 'rgba(78, 115, 223, 0.2)', borderColor: '#4e73df', borderWidth: 1 },
                    { label: 'Output', data: data.byLine.map(function (l) { return Number(l.actual); }), backgroundColor: '#4e73df' }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    var wipChart = document.getElementById('wipDistributionChart');
    if (wipChart) {
        new Chart(wipChart, {
            type: 'doughnut',
            data: {
                labels: Object.keys(data.wip),
                datasets: [{ data: Object.values(data.wip).map(Number), backgroundColor: ['#4e73df', '#1cc88a', '#f6c23e'] }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
});
