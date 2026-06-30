(() => {
    'use strict';

    const config = window.stuntingDashboard ?? {};
    const DATA = config.data ?? {};

    const YEARS = Object.keys(DATA)
        .map(Number)
        .sort((a, b) => a - b);

    const DEFAULT_YEAR = Number(
        config.defaultYear ?? YEARS.at(-1)
    );

    const formatNumber = new Intl.NumberFormat('id-ID');

    const getElement = (id) => document.getElementById(id);

    const elements = {
        theme: getElement('themeBtn'),
        mode: getElement('chartMode'),
        year: getElement('globalTahun'),
        yearLabel: getElement('globalTahunLabel'),
        trendTitle: getElement('trendChartTitle'),
        trendSub: getElement('trendChartSub'),
        trendBadge: getElement('trendChartBadge'),
        rankingBody: getElement('rankingBody'),
    };

    const charts = {
        trend: null,
        problem: null,
        bbu: null,
        tbu: null,
        bbtb: null,
    };

    function rowsOf(year) {
        return DATA[String(year)] ?? [];
    }

    function total(rows, key) {
        return rows.reduce(
            (sum, row) => sum + Number(row[key] ?? 0),
            0
        );
    }

    function prevalence(rows) {
        const totalBalita = total(rows, 'balita');
        const totalStunting = total(rows, 'stunting');

        if (totalBalita <= 0) {
            return 0;
        }

        return Number(
            ((totalStunting / totalBalita) * 100).toFixed(2)
        );
    }

    function previousYear(year) {
        return YEARS
            .filter((availableYear) => availableYear < year)
            .at(-1);
    }

    function isDark() {
        return document.documentElement.classList.contains('dark');
    }

    function textColor() {
        return isDark() ? '#94a3b8' : '#64748b';
    }

    function gridColor() {
        return isDark()
            ? 'rgba(255, 255, 255, 0.08)'
            : 'rgba(15, 23, 42, 0.08)';
    }

    function cardColor() {
        return isDark() ? '#161b27' : '#ffffff';
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function destroyChart(name) {
        if (charts[name]) {
            charts[name].destroy();
            charts[name] = null;
        }
    }

    function initializeTheme() {
        const savedTheme = localStorage.getItem('theme');

        const systemDark = window.matchMedia(
            '(prefers-color-scheme: dark)'
        ).matches;

        const useDark = savedTheme
            ? savedTheme === 'dark'
            : systemDark;

        document.documentElement.classList.toggle(
            'dark',
            useDark
        );

        elements.theme.textContent = useDark ? '☀️' : '🌙';
    }

    function axisOptions(usePercentage = false) {
        return {
            x: {
                ticks: {
                    color: textColor(),
                },

                grid: {
                    color: gridColor(),
                },
            },

            y: {
                beginAtZero: true,

                ticks: {
                    color: textColor(),

                    callback(value) {
                        if (usePercentage) {
                            return `${value}%`;
                        }

                        return formatNumber.format(value);
                    },
                },

                grid: {
                    color: gridColor(),
                },
            },
        };
    }

    /**
     * Grafik untuk satu tahun.
     * Menampilkan prevalensi setiap Puskesmas.
     */
    function buildOneYearChart(year) {
        const rows = [...rowsOf(year)]
            .sort((first, second) => {
                return second.prev - first.prev;
            });

        elements.trendTitle.textContent =
            `Prevalensi Stunting Tahun ${year}`;

        elements.trendSub.textContent =
            'Perbandingan prevalensi antar-Puskesmas';

        elements.trendBadge.textContent =
            '1 Tahun';

        charts.trend = new Chart(
            getElement('chartTren'),
            {
                type: 'bar',

                data: {
                    labels: rows.map((row) => row.nama),

                    datasets: [
                        {
                            label: 'Prevalensi',

                            data: rows.map((row) => {
                                return Number(row.prev);
                            }),

                            backgroundColor: rows.map((row) => {
                                const value = Number(row.prev);

                                if (value > 10) {
                                    return 'rgba(239, 68, 68, 0.82)';
                                }

                                if (value >= 5) {
                                    return 'rgba(245, 158, 11, 0.82)';
                                }

                                return 'rgba(34, 197, 94, 0.82)';
                            }),

                            borderRadius: 5,
                            borderSkipped: false,
                        },
                    ],
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    plugins: {
                        legend: {
                            display: false,
                        },

                        tooltip: {
                            callbacks: {
                                label(context) {
                                    const row =
                                        rows[context.dataIndex];

                                    return [
                                        `Prevalensi: ${Number(row.prev).toFixed(2)}%`,
                                        `Stunting: ${formatNumber.format(row.stunting)}`,
                                        `Balita: ${formatNumber.format(row.balita)}`,
                                    ];
                                },
                            },
                        },
                    },

                    scales: {
                        x: {
                            ticks: {
                                color: textColor(),

                                font: {
                                    size: 9,
                                },

                                maxRotation: 55,
                                minRotation: 35,
                                autoSkip: false,
                            },

                            grid: {
                                display: false,
                            },
                        },

                        y: axisOptions(true).y,
                    },
                },
            }
        );
    }

    /**
     * Grafik lima tahun.
     * Tahun yang dipilih menjadi tahun terakhir.
     *
     * Contoh:
     * Pilih 2025 = periode 2021 sampai 2025.
     */
    function buildFiveYearChart(year) {
        const startYear = year - 4;

        const requestedYears = Array.from(
            { length: 5 },
            (_, index) => startYear + index
        );

        const summaries = requestedYears.map((itemYear) => {
            const rows = rowsOf(itemYear);

            return {
                year: itemYear,
                available: rows.length > 0,

                value: rows.length > 0
                    ? prevalence(rows)
                    : null,

                stunting: total(rows, 'stunting'),
                balita: total(rows, 'balita'),
            };
        });

        const availableCount = summaries.filter((item) => {
            return item.available;
        }).length;

        elements.trendTitle.textContent =
            `Tren Prevalensi Stunting ${startYear}–${year}`;

        elements.trendSub.textContent =
            availableCount === 5
                ? 'Prevalensi Kabupaten selama lima tahun terakhir'
                : `Data tersedia ${availableCount} dari 5 tahun`;

        elements.trendBadge.textContent =
            availableCount === 5
                ? '5 Tahun'
                : `${availableCount}/5 Tahun`;

        charts.trend = new Chart(
            getElement('chartTren'),
            {
                type: 'line',

                data: {
                    labels: summaries.map((item) => item.year),

                    datasets: [
                        {
                            label: 'Prevalensi Kabupaten',

                            data: summaries.map((item) => {
                                return item.value;
                            }),

                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.14)',
                            pointBackgroundColor: '#ef4444',
                            pointBorderColor: cardColor(),
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            borderWidth: 3,
                            tension: 0.3,
                            fill: true,
                            spanGaps: false,
                        },
                    ],
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },

                    plugins: {
                        legend: {
                            labels: {
                                color: textColor(),
                            },
                        },

                        tooltip: {
                            callbacks: {
                                label(context) {
                                    const item =
                                        summaries[context.dataIndex];

                                    if (!item.available) {
                                        return 'Data belum tersedia';
                                    }

                                    return [
                                        `Prevalensi: ${item.value.toFixed(2)}%`,
                                        `Stunting: ${formatNumber.format(item.stunting)}`,
                                        `Balita: ${formatNumber.format(item.balita)}`,
                                    ];
                                },
                            },
                        },
                    },

                    scales: axisOptions(true),
                },
            }
        );
    }

    function buildMainChart() {
        const year = Number(elements.year.value);
        const mode = elements.mode.value;

        destroyChart('trend');

        elements.yearLabel.textContent =
            mode === 'one-year'
                ? 'Tahun'
                : 'Tahun Akhir';

        if (mode === 'one-year') {
            buildOneYearChart(year);
            return;
        }

        buildFiveYearChart(year);
    }

    /**
     * Grafik jumlah masalah gizi Kabupaten.
     */
    function buildProblemChart(year) {
        const rows = rowsOf(year);

        destroyChart('problem');

        charts.problem = new Chart(
            getElement('chartMasalah'),
            {
                type: 'bar',

                data: {
                    labels: [
                        'Stunting',
                        'Wasting',
                        'Underweight',
                    ],

                    datasets: [
                        {
                            label: 'Jumlah Balita',

                            data: [
                                total(rows, 'stunting'),
                                total(rows, 'wasting'),
                                total(rows, 'uw'),
                            ],

                            backgroundColor: [
                                'rgba(239, 68, 68, 0.82)',
                                'rgba(245, 158, 11, 0.82)',
                                'rgba(59, 130, 246, 0.82)',
                            ],

                            borderRadius: 7,
                            borderSkipped: false,
                        },
                    ],
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    plugins: {
                        legend: {
                            display: false,
                        },

                        tooltip: {
                            callbacks: {
                                label(context) {
                                    return `${formatNumber.format(context.parsed.y)} balita`;
                                },
                            },
                        },
                    },

                    scales: axisOptions(false),
                },
            }
        );

        getElement('masalahGiziSub').textContent =
            `Total Kabupaten · Tahun ${year}`;
    }

    function doughnutConfig(labels, values, colors) {
        return {
            type: 'doughnut',

            data: {
                labels,

                datasets: [
                    {
                        data: values,
                        backgroundColor: colors,
                        borderColor: cardColor(),
                        borderWidth: 2,
                    },
                ],
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',

                plugins: {
                    legend: {
                        position: 'bottom',

                        labels: {
                            color: textColor(),
                            boxWidth: 11,
                            padding: 10,

                            font: {
                                size: 10,
                            },
                        },
                    },

                    tooltip: {
                        callbacks: {
                            label(context) {
                                return ` ${context.label}: ${formatNumber.format(context.parsed)} balita`;
                            },
                        },
                    },
                },
            },
        };
    }

    /**
     * Diagram BB/U, TB/U, dan BB/TB.
     */
    function buildPieCharts(year) {
        const rows = rowsOf(year);

        destroyChart('bbu');
        destroyChart('tbu');
        destroyChart('bbtb');

        charts.bbu = new Chart(
            getElement('chartBBU'),

            doughnutConfig(
                [
                    'Sangat Kurang',
                    'Kurang',
                    'Normal',
                    'Risiko Lebih',
                ],

                [
                    total(rows, 'bbu_sk'),
                    total(rows, 'bbu_k'),
                    total(rows, 'bbu_n'),
                    total(rows, 'bbu_rl'),
                ],

                [
                    '#ef4444',
                    '#f59e0b',
                    '#22c55e',
                    '#94a3b8',
                ]
            )
        );

        charts.tbu = new Chart(
            getElement('chartTBU'),

            doughnutConfig(
                [
                    'Sangat Pendek',
                    'Pendek',
                    'Normal',
                    'Tinggi',
                ],

                [
                    total(rows, 'tbu_sp'),
                    total(rows, 'tbu_p'),
                    total(rows, 'tbu_n'),
                    total(rows, 'tbu_t'),
                ],

                [
                    '#ef4444',
                    '#f59e0b',
                    '#22c55e',
                    '#94a3b8',
                ]
            )
        );

        charts.bbtb = new Chart(
            getElement('chartBBTB'),

            doughnutConfig(
                [
                    'Gizi Buruk',
                    'Gizi Kurang',
                    'Normal',
                    'Gizi Lebih',
                    'Obesitas',
                ],

                [
                    total(rows, 'bbtb_gb'),
                    total(rows, 'bbtb_gk'),
                    total(rows, 'bbtb_n'),
                    total(rows, 'bbtb_gl'),
                    total(rows, 'bbtb_ob'),
                ],

                [
                    '#ef4444',
                    '#f59e0b',
                    '#22c55e',
                    '#94a3b8',
                    '#6366f1',
                ]
            )
        );

        getElement('bbuSub').textContent =
            `Distribusi status gizi · ${year}`;

        getElement('tbuSub').textContent =
            `Distribusi status gizi · ${year}`;

        getElement('bbtbSub').textContent =
            `Distribusi status gizi · ${year}`;
    }

    /**
     * Memperbarui kartu KPI.
     */
    function updateKpi(year) {
        const rows = rowsOf(year);

        if (!rows.length) {
            return;
        }

        const red = rows.filter((row) => {
            return Number(row.prev) > 10;
        }).length;

        const yellow = rows.filter((row) => {
            const value = Number(row.prev);

            return value >= 5 && value <= 10;
        }).length;

        const green = rows.filter((row) => {
            return Number(row.prev) < 5;
        }).length;

        const currentPrevalence = prevalence(rows);

        getElement('kpiZonaMerah').textContent = red;
        getElement('kpiZonaKuning').textContent = yellow;
        getElement('kpiZonaHijau').textContent = green;

        getElement('kpiPrev').textContent =
            `${currentPrevalence.toFixed(2)}%`;

        getElement('kpiZonaMerahSub').textContent =
            `${((red / rows.length) * 100).toFixed(0)}% dari total Puskesmas`;

        getElement('kpiZonaKuningPct').textContent =
            `${yellow} Puskesmas`;

        getElement('kpiZonaHijauPct').textContent =
            `${green} Puskesmas`;

        const comparisonElement =
            getElement('kpiPrevSub');

        const previous = previousYear(year);

        if (!previous) {
            comparisonElement.textContent =
                `Tahun ${year}`;

            comparisonElement.className =
                'kpi-sub neutral';

            return;
        }

        const previousPrevalence =
            prevalence(rowsOf(previous));

        const difference =
            currentPrevalence - previousPrevalence;

        const arrow = difference > 0
            ? '↑'
            : difference < 0
                ? '↓'
                : '→';

        comparisonElement.textContent =
            `${arrow} ${Math.abs(difference).toFixed(2)} poin vs ${previous}`;

        comparisonElement.className =
            difference > 0
                ? 'kpi-sub up'
                : difference < 0
                    ? 'kpi-sub down'
                    : 'kpi-sub neutral';
    }

    /**
     * Memperbarui tabel ranking Puskesmas.
     */
    function updateRanking(year) {
        const rows = [...rowsOf(year)]
            .sort((first, second) => {
                return second.prev - first.prev;
            });

        getElement('rankingSub').textContent =
            `Diurutkan dari tertinggi · ${year}`;

        if (!rows.length) {
            elements.rankingBody.innerHTML = `
                <tr>
                    <td
                        colspan="${10 + YEARS.length}"
                        class="c"
                    >
                        Data tahun ${year} belum tersedia.
                    </td>
                </tr>
            `;

            return;
        }

        elements.rankingBody.innerHTML = rows
            .map((row, index) => {
                const prevalenceCells = YEARS
                    .map((itemYear) => {
                        const matchingRow =
                            rowsOf(itemYear).find((item) => {
                                return item.nama === row.nama;
                            });

                        const value = matchingRow?.prev;

                        return `
                            <td class="c">
                                ${
                                    value === undefined
                                        ? '—'
                                        : `${Number(value).toFixed(2)}%`
                                }
                            </td>
                        `;
                    })
                    .join('');

                const previous = previousYear(year);

                const previousValue = previous
                    ? rowsOf(previous).find((item) => {
                        return item.nama === row.nama;
                    })?.prev
                    : undefined;

                let trendHtml = `
                    <span class="trend flat">
                        —
                    </span>
                `;

                if (previousValue !== undefined) {
                    const difference =
                        Number(row.prev) -
                        Number(previousValue);

                    const trendClass =
                        difference > 0.5
                            ? 'up'
                            : difference < -0.5
                                ? 'down'
                                : 'flat';

                    const arrow =
                        difference > 0
                            ? '↑'
                            : difference < 0
                                ? '↓'
                                : '→';

                    trendHtml = `
                        <span class="trend ${trendClass}">
                            ${arrow}
                            ${Math.abs(difference).toFixed(2)}%
                        </span>
                    `;
                }

                const value = Number(row.prev);

                const statusClass =
                    value > 10
                        ? 'red'
                        : value >= 5
                            ? 'yellow'
                            : 'green';

                const statusText =
                    value > 10
                        ? '🔴 Tinggi'
                        : value >= 5
                            ? '🟡 Sedang'
                            : '🟢 Rendah';

                return `
                    <tr>
                        <td>
                            <strong>${index + 1}</strong>
                        </td>

                        <td>
                            <strong>
                                ${escapeHtml(row.nama)}
                            </strong>
                        </td>

                        <td>
                            ${escapeHtml(row.kecamatan)}
                        </td>

                        <td class="c">
                            ${formatNumber.format(row.balita)}
                        </td>

                        <td class="c stunting-value">
                            ${formatNumber.format(row.stunting)}
                        </td>

                        <td class="c wasting-value">
                            ${formatNumber.format(row.wasting)}
                        </td>

                        <td class="c underweight-value">
                            ${formatNumber.format(row.uw)}
                        </td>

                        ${prevalenceCells}

                        <td class="c">
                            ${trendHtml}
                        </td>

                        <td class="c">
                            <span class="badge ${statusClass}">
                                ${statusText}
                            </span>
                        </td>
                    </tr>
                `;
            })
            .join('');
    }

    function updateYearSections() {
        const year = Number(elements.year.value);

        updateKpi(year);
        buildProblemChart(year);
        buildPieCharts(year);
        updateRanking(year);
    }

    function refreshDashboard() {
        buildMainChart();
        updateYearSections();
    }

    document.addEventListener(
        'DOMContentLoaded',
        () => {
            if (!YEARS.length) {
                return;
            }

            initializeTheme();

            elements.year.value = String(
                YEARS.includes(DEFAULT_YEAR)
                    ? DEFAULT_YEAR
                    : YEARS.at(-1)
            );

            elements.mode.value =
                localStorage.getItem(
                    'stunting-chart-mode'
                ) ?? 'five-years';

            refreshDashboard();

            elements.year.addEventListener(
                'change',
                refreshDashboard
            );

            elements.mode.addEventListener(
                'change',
                () => {
                    localStorage.setItem(
                        'stunting-chart-mode',
                        elements.mode.value
                    );

                    buildMainChart();
                }
            );

            elements.theme.addEventListener(
                'click',
                () => {
                    const useDark =
                        document.documentElement.classList.toggle(
                            'dark'
                        );

                    localStorage.setItem(
                        'theme',
                        useDark ? 'dark' : 'light'
                    );

                    elements.theme.textContent =
                        useDark ? '☀️' : '🌙';

                    refreshDashboard();
                }
            );
        }
    );
})();