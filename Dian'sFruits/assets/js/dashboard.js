document.addEventListener('DOMContentLoaded', function() {
    // --- Sidebar Toggle Logic (Mobile) ---
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (sidebarToggle && sidebar) {
        // Create overlay if not exists
        let overlay = document.querySelector('.sidebar-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay';
            document.body.appendChild(overlay);
        }
        
        function toggleSidebar() {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
        
        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });
        
        overlay.addEventListener('click', function() {
            toggleSidebar();
        });
        
        // Close sidebar when clicking links on mobile
        const navLinks = sidebar.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                }
            });
        });
    }

    // Initialize Charts if Canvas Exists
    const ctx = document.getElementById('mainChart');
    if (ctx) {
        // Verify Chart.js library is loaded
        if (typeof Chart === 'undefined') {
            console.error('Chart.js library not loaded!');
            ctx.parentNode.innerHTML = '<div class="alert alert-danger">Error: Chart library missing.</div>';
            return;
        }

        // Prevent Re-initialization (Destroy existing chart if any)
        if (window.myDashboardChart instanceof Chart) {
            window.myDashboardChart.destroy();
        }

        try {
            // Safe Data Parsing
            const chartType = ctx.getAttribute('data-type') || 'line';
            const rawLabels = ctx.getAttribute('data-labels');
            const rawValues = ctx.getAttribute('data-values');
            const label = ctx.getAttribute('data-label') || 'Data';

            let labels = [];
            let data = [];

            // Helper for currency format
            const formatRupiah = (number) => {
                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(number);
            };

            try {
                labels = rawLabels ? JSON.parse(rawLabels) : [];
            } catch (e) {
                console.error('Invalid JSON for labels:', e);
                labels = [];
            }

            try {
                data = rawValues ? JSON.parse(rawValues) : [];
            } catch (e) {
                console.error('Invalid JSON for values:', e);
                data = [];
            }

            // Fallback for empty data or zero values only
            const hasData = data.length > 0 && data.some(val => val > 0);
            
            if (!hasData) {
                // Render empty state
                ctx.parentNode.innerHTML = `
                    <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; color:#888;">
                        <i class="fas fa-chart-bar" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.3;"></i>
                        <p>Belum ada data statistik untuk ditampilkan</p>
                    </div>
                `;
                return;
            }

            // Create Chart
            window.myDashboardChart = new Chart(ctx, {
                type: chartType,
                data: {
                    labels: labels,
                    datasets: [{
                        label: label,
                        data: data,
                        borderColor: '#4CAF50',
                        backgroundColor: chartType === 'line' ? 'rgba(76, 175, 80, 0.1)' : '#4CAF50',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false, // Critical: Allows chart to fill container
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.parsed.y !== null) {
                                        label += formatRupiah(context.parsed.y);
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return formatRupiah(value).replace(',00', ''); // Simplify Y-axis labels
                                }
                            },
                            grid: {
                                color: 'rgba(0,0,0,0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    interaction: {
                        mode: 'nearest',
                        axis: 'x',
                        intersect: false
                    }
                }
            });

        } catch (err) {
            console.error('Error initializing chart:', err);
            ctx.parentNode.innerHTML = '<div class="alert alert-danger">Gagal memuat grafik. Silakan refresh halaman.</div>';
        }
    }

    // Init Sparkline for Earnings Trend
    const sparkCtx = document.getElementById('earningsTrendSparkline');
    if (sparkCtx) {
        try {
            new Chart(sparkCtx, {
                type: 'line',
                data: {
                    labels: JSON.parse(sparkCtx.getAttribute('data-labels')),
                    datasets: [{
                        data: JSON.parse(sparkCtx.getAttribute('data-values')),
                        borderColor: '#4CAF50',
                        borderWidth: 2,
                        pointRadius: 0,
                        fill: false,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { enabled: false } },
                    scales: { x: { display: false }, y: { display: false } },
                    layout: { padding: 0 }
                }
            });
        } catch (e) {
            console.error('Sparkline Init Error:', e);
        }
    }
});
