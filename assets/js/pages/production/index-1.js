// Script for app/Views/production/index.twig

document.addEventListener("DOMContentLoaded", function() {
    new Chart(document.getElementById('targetVsAchChart'), {
        type: 'bar',
        data: {
            labels: ['Line 1', 'Line 2', 'Line 3', 'Line 4', 'Line 5', 'Line 6', 'Line 7'],
            datasets: [
                { label: 'Target', data: [3000, 3000, 3000, 4000, 4000, 2500, 3500], backgroundColor: 'rgba(78, 115, 223, 0.2)', borderColor: '#4e73df', borderWidth: 1 },
                { label: 'Actual', data: [2850, 3100, 2900, 3800, 4200, 2400, 3100], backgroundColor: '#4e73df' }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('wipDistributionChart'), {
        type: 'doughnut',
        data: {
            labels: ['Cutting WIP', 'Sewing Input WIP', 'Sewing Output WIP', 'Finishing WIP'],
            datasets: [{
                data: [15000, 34000, 25000, 15450],
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
