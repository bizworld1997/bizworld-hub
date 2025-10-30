/**
 * Charts Module
 *
 * @package    BizWorld_Admin_Reports
 * @subpackage BizWorld_Admin_Reports/admin/js/modules
 */

/* global jQuery */

(function($) {
    'use strict';

    /**
     * Charts Module
     */
    const Charts = {
        /**
         * Initialize the module
         */
        init: function() {
            // Check if Chart.js is loaded
            if (typeof Chart === 'undefined') {
                this.loadChartJs();
            }
        },

        /**
         * Load Chart.js
         */
        loadChartJs: function() {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js';
            script.onload = () => {
                console.log('Chart.js loaded');
            };
            document.head.appendChild(script);
        },

        /**
         * Create profile types chart
         * 
         * @param {Array} profileTypes Profile types data
         */
        createProfileTypesChart: function(profileTypes) {
            if (typeof Chart === 'undefined') {
                console.warn('Chart.js not loaded');
                return;
            }
            
            // Destroy existing chart if exists
            if (this.profileTypesChart) {
                this.profileTypesChart.destroy();
            }
            
            const ctx = document.getElementById('bizworld-profile-types-chart').getContext('2d');
            
            const labels = profileTypes.map(type => type.name);
            const data = profileTypes.map(type => type.count);
            const backgroundColors = this.generateColors(profileTypes.length);
            
            this.profileTypesChart = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Profile Types',
                        data: data,
                        backgroundColor: backgroundColors,
                        borderColor: 'white',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                boxWidth: 15,
                                padding: 15,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const dataset = context.dataset;
                                    const total = dataset.data.reduce((acc, data) => acc + data, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
        },

        /**
         * Generate colors for chart
         * 
         * @param {number} count Number of colors to generate
         * @return {Array} Array of colors
         */
        generateColors: function(count) {
            const predefinedColors = [
                '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b',
                '#6f42c1', '#5a5c69', '#2c9faf', '#3d5a80', '#98c1d9'
            ];
            
            if (count <= predefinedColors.length) {
                return predefinedColors.slice(0, count);
            }
            
            const colors = [...predefinedColors];
            
            for (let i = predefinedColors.length; i < count; i++) {
                const hue = (i * 137) % 360; // Use golden angle approximation for good distribution
                colors.push(`hsl(${hue}, 70%, 60%)`);
            }
            
            return colors;
        }
    };

    // Export module
    window.BizWorldCharts = Charts;

})(jQuery);
