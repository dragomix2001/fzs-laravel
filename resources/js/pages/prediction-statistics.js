import Chart from 'chart.js/auto';

const dataElement = document.getElementById('prediction-statistics-data');
if (dataElement) {
    const stats = JSON.parse(dataElement.textContent);
    const riskCanvas = document.getElementById('riskChart');
    const gradeCanvas = document.getElementById('gradeChart');

    if (riskCanvas && gradeCanvas) {
        new Chart(riskCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Висок ризик', 'Умерен ризик', 'Низак ризик'],
                datasets: [{
                    data: [stats.risk_distribution.high, stats.risk_distribution.medium, stats.risk_distribution.low],
                    backgroundColor: ['rgba(220, 38, 38, 0.8)', 'rgba(245, 158, 11, 0.8)', 'rgba(22, 163, 74, 0.8)'],
                    borderColor: ['rgba(220, 38, 38, 1)', 'rgba(245, 158, 11, 1)', 'rgba(22, 163, 74, 1)'],
                    borderWidth: 1,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { font: { size: 12 } } },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.label}: ${context.raw} студената`,
                        },
                    },
                },
            },
        });

        new Chart(gradeCanvas, {
            type: 'bar',
            data: {
                labels: ['10 (одличан)', '9 (врло добар)', '8 (добар)', '7 (довољан)'],
                datasets: [{
                    label: 'Број студената',
                    data: [
                        stats.exam_statistics.grade_distribution.excellent,
                        stats.exam_statistics.grade_distribution.very_good,
                        stats.exam_statistics.grade_distribution.good,
                        stats.exam_statistics.grade_distribution.sufficient,
                    ],
                    backgroundColor: ['rgba(22, 163, 74, 0.7)', 'rgba(37, 99, 235, 0.7)', 'rgba(8, 145, 178, 0.7)', 'rgba(245, 158, 11, 0.7)'],
                    borderColor: ['rgba(22, 163, 74, 1)', 'rgba(37, 99, 235, 1)', 'rgba(8, 145, 178, 1)', 'rgba(245, 158, 11, 1)'],
                    borderWidth: 1,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
            },
        });
    }
}
