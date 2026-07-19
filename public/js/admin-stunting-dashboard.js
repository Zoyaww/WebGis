(() => {
    'use strict';

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi data
    |--------------------------------------------------------------------------
    */

    const config =
        window.stuntingDashboard ?? {};

    const DATA =
        config.data ?? {};

    const YEARS = (
        config.years
        ?? Object.keys(DATA)
    )
        .map(Number)
        .filter(Number.isFinite)
        .sort((a, b) => b - a);

    const DEFAULT_YEAR = Number(
        config.defaultYear
        ?? YEARS[0]
        ?? new Date().getFullYear()
    );

    const formatNumber =
        new Intl.NumberFormat('id-ID');

    const getElement = (id) =>
        document.getElementById(id);

    /*
    |--------------------------------------------------------------------------
    | Element halaman
    |--------------------------------------------------------------------------
    */

    const elements = {
        theme:
            getElement('themeBtn'),

        year:
            getElement('globalTahun'),

        prevalenceTitle:
            getElement('prevalenceChartTitle'),

        prevalenceSub:
            getElement('prevalenceChartSub'),

        prevalenceBadge:
            getElement('prevalenceChartBadge'),

        rankingBody:
            getElement('rankingBody'),
    };

    /*
    |--------------------------------------------------------------------------
    | Instance grafik
    |--------------------------------------------------------------------------
    */

    const charts = {
    trend: null,
    prevalence: null,
    problem: null,
    bbu: null,
    tbu: null,
    bbtb: null,
};

    /*
    |--------------------------------------------------------------------------
    | Helper data
    |--------------------------------------------------------------------------
    */

    function rowsOf(year) {
        return DATA[String(year)] ?? [];
    }

    function total(rows, key) {
        return rows.reduce(
            (sum, row) => {
                return sum
                    + Number(row[key] ?? 0);
            },
            0
        );
    }

    /*
     * Prevalensi Kabupaten dihitung secara tertimbang:
     *
     * total stunting ÷ total balita × 100
     *
     * Bukan rata-rata persentase setiap Puskesmas.
     */
    function districtPrevalence(rows) {
        const totalBalita =
            total(rows, 'balita');

        const totalStunting =
            total(rows, 'stunting');

        if (totalBalita <= 0) {
            return 0;
        }

        return Number(
            (
                (totalStunting / totalBalita)
                * 100
            ).toFixed(2)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Tema
    |--------------------------------------------------------------------------
    */

    function isDark() {
        return document.documentElement
            .classList
            .contains('dark');
    }

    function textColor() {
        return isDark()
            ? '#94a3b8'
            : '#64748b';
    }

    function gridColor() {
        return isDark()
            ? 'rgba(255, 255, 255, 0.08)'
            : 'rgba(15, 23, 42, 0.08)';
    }

    function initializeTheme() {
        const savedTheme =
            localStorage.getItem('theme');

        const systemDark =
            window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches;

        const useDark = savedTheme
            ? savedTheme === 'dark'
            : systemDark;

        document.documentElement
            .classList
            .toggle(
                'dark',
                useDark
            );

        if (elements.theme) {
            elements.theme.textContent =
                useDark
                    ? '☀️'
                    : '🌙';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Helper tampilan
    |--------------------------------------------------------------------------
    */

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function destroyChart(name) {
        if (! charts[name]) {
            return;
        }

        charts[name].destroy();
        charts[name] = null;
    }

    function axisOptions(
        usePercentage = false
    ) {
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

                        return formatNumber.format(
                            value
                        );
                    },
                },

                grid: {
                    color: gridColor(),
                },
            },
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Status berdasarkan prevalensi
    |--------------------------------------------------------------------------
    */

    function statusMeta(prevalence) {
        const value =
            Number(prevalence) || 0;

        if (value >= 30) {
            return {
                className: 'red',
                text: '🔴 Sangat Tinggi',
                color: 'rgba(239, 68, 68, 0.82)',
            };
        }

        if (value >= 20) {
            return {
                className: 'orange',
                text: '🟠 Tinggi',
                color: 'rgba(234, 88, 12, 0.82)',
            };
        }

        if (value >= 10) {
            return {
                className: 'yellow',
                text: '🟡 Sedang',
                color: 'rgba(245, 158, 11, 0.82)',
            };
        }

        if (value >= 2.5) {
            return {
                className: 'green',
                text: '🟢 Rendah',
                color: 'rgba(34, 197, 94, 0.82)',
            };
        }

        return {
            className: 'blue',
            text: '🔵 Sangat Rendah',
            color: 'rgba(37, 99, 235, 0.82)',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Grafik prevalensi per Puskesmas
    |--------------------------------------------------------------------------
    |
    | Grafik ini hanya menampilkan satu tahun yang dipilih.
    | Tidak ada lagi grafik lima tahun.
    |
    */
    /*
|--------------------------------------------------------------------------
| Tren prevalensi tahunan
|--------------------------------------------------------------------------
|
| Grafik menampilkan seluruh tahun yang benar-benar memiliki data.
|
| Rumus prevalensi Kabupaten:
| total stunting ÷ total balita × 100
|
*/

function buildAnnualTrendChart() {
    destroyChart('trend');

    const availableYears = Object.keys(DATA)
        .map(Number)
        .filter((year) => {
            return Number.isFinite(year)
                && rowsOf(year).length > 0;
        })
        .sort((first, second) => {
            return first - second;
        });

    const prevalenceValues = availableYears.map(
        (year) => {
            return districtPrevalence(
                rowsOf(year)
            );
        }
    );

    const titleElement =
        getElement('trendChartTitle');

    const subtitleElement =
        getElement('trendChartSub');

    const badgeElement =
        getElement('trendChartBadge');

    if (availableYears.length === 0) {
        subtitleElement.textContent =
            'Belum ada data tahunan yang tersedia.';

        badgeElement.textContent =
            'Tidak ada data';
    } else {
        const firstYear =
            availableYears[0];

        const lastYear =
            availableYears[
                availableYears.length - 1
            ];

        subtitleElement.textContent =
            `Perkembangan prevalensi Kabupaten dari ${firstYear} sampai ${lastYear}`;

        badgeElement.textContent =
            `${firstYear}–${lastYear}`;
    }

    titleElement.textContent =
        'Tren Prevalensi Stunting Tahunan';

    charts.trend = new Chart(
        getElement('chartTrendTahunan'),
        {
            type: 'line',

            data: {
                labels: availableYears.map(
                    (year) => String(year)
                ),

                datasets: [
                    {
                        label:
                            'Prevalensi Kabupaten',

                        data:
                            prevalenceValues,

                        borderColor:
                            'rgba(37, 99, 235, 1)',

                        backgroundColor:
                            'rgba(37, 99, 235, 0.15)',

                        borderWidth: 3,

                        pointRadius: 5,

                        pointHoverRadius: 7,

                        pointBackgroundColor:
                            'rgba(37, 99, 235, 1)',

                        pointBorderColor:
                            '#ffffff',

                        pointBorderWidth: 2,

                        tension: 0.3,

                        fill: true,
                    },
                ],
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                interaction: {
                    intersect: false,
                    mode: 'index',
                },

                plugins: {
                    legend: {
                        display: true,

                        labels: {
                            color: textColor(),
                            usePointStyle: true,
                            pointStyle: 'circle',
                        },
                    },

                    tooltip: {
                        callbacks: {
                            label(context) {
                                const value =
                                    Number(
                                        context.raw ?? 0
                                    );

                                return `Prevalensi Kabupaten: ${value.toFixed(2)}%`;
                            },

                            afterLabel(context) {
                                const index =
                                    context.dataIndex;

                                if (index === 0) {
                                    return 'Tahun awal data';
                                }

                                const current =
                                    Number(
                                        prevalenceValues[index]
                                        ?? 0
                                    );

                                const previous =
                                    Number(
                                        prevalenceValues[
                                            index - 1
                                        ] ?? 0
                                    );

                                const difference =
                                    current - previous;

                                if (difference > 0) {
                                    return `Naik ${difference.toFixed(2)} poin persentase dari tahun sebelumnya`;
                                }

                                if (difference < 0) {
                                    return `Turun ${Math.abs(difference).toFixed(2)} poin persentase dari tahun sebelumnya`;
                                }

                                return 'Tidak berubah dari tahun sebelumnya';
                            },
                        },
                    },
                },

                scales: {
                    x: {
                        ticks: {
                            color: textColor(),
                        },

                        grid: {
                            color: gridColor(),
                        },

                        title: {
                            display: true,
                            text: 'Tahun',
                            color: textColor(),
                        },
                    },

                    y: {
                        beginAtZero: true,

                        ticks: {
                            color: textColor(),

                            callback(value) {
                                return `${value}%`;
                            },
                        },

                        grid: {
                            color: gridColor(),
                        },

                        title: {
                            display: true,
                            text: 'Prevalensi (%)',
                            color: textColor(),
                        },
                    },
                },
            },
        }
    );
}
    function buildPrevalenceChart(year) {
        destroyChart('prevalence');

        const rows = [
            ...rowsOf(year),
        ].sort(
            (first, second) => {
                return Number(second.prev)
                    - Number(first.prev);
            }
        );

        elements.prevalenceTitle.textContent =
            'Prevalensi Stunting per Puskesmas';

        elements.prevalenceSub.textContent =
            rows.length
                ? `Perbandingan ${rows.length} Puskesmas pada tahun ${year}`
                : `Data tahun ${year} belum tersedia`;

        elements.prevalenceBadge.textContent =
            String(year);

        charts.prevalence = new Chart(
            getElement('chartPrevalensi'),
            {
                type: 'bar',

                data: {
                    labels: rows.map(
                        (row) => row.nama
                    ),

                    datasets: [
                        {
                            label:
                                'Prevalensi',

                            data: rows.map(
                                (row) => {
                                    return Number(
                                        row.prev
                                    );
                                }
                            ),

                            backgroundColor:
                                rows.map(
                                    (row) => {
                                        return statusMeta(
                                            row.prev
                                        ).color;
                                    }
                                ),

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
                                        rows[
                                            context.dataIndex
                                        ];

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
                                color:
                                    textColor(),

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

                        y:
                            axisOptions(true).y,
                    },
                },
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Grafik masalah gizi
    |--------------------------------------------------------------------------
    */

    function buildProblemChart(year) {
        destroyChart('problem');

        const rows =
            rowsOf(year);

        getElement(
            'masalahGiziSub'
        ).textContent =
            `Total kasus tahun ${year}`;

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
                            label:
                                'Jumlah Kasus',

                            data: [
                                total(
                                    rows,
                                    'stunting'
                                ),

                                total(
                                    rows,
                                    'wasting'
                                ),

                                total(
                                    rows,
                                    'uw'
                                ),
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
                    },

                    scales:
                        axisOptions(false),
                },
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi doughnut chart
    |--------------------------------------------------------------------------
    */

    function doughnutConfig(
        labels,
        values,
        colors
    ) {
        return {
            type: 'doughnut',

            data: {
                labels,

                datasets: [
                    {
                        data: values,

                        backgroundColor:
                            colors,

                        borderWidth: 2,

                        borderColor:
                            isDark()
                                ? '#161b27'
                                : '#ffffff',

                        hoverOffset: 5,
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
                            color:
                                textColor(),

                            boxWidth: 11,
                            usePointStyle: true,
                            pointStyle: 'circle',
                        },
                    },

                    tooltip: {
                        callbacks: {
                            label(context) {
                                const value =
                                    Number(
                                        context.raw
                                        ?? 0
                                    );

                                const totalValue =
                                    context
                                        .dataset
                                        .data
                                        .reduce(
                                            (
                                                sum,
                                                item
                                            ) => {
                                                return sum
                                                    + Number(
                                                        item
                                                        ?? 0
                                                    );
                                            },
                                            0
                                        );

                                const percentage =
                                    totalValue > 0
                                        ? (
                                            (
                                                value
                                                / totalValue
                                            )
                                            * 100
                                        ).toFixed(1)
                                        : '0.0';

                                return `${context.label}: ${formatNumber.format(value)} (${percentage}%)`;
                            },
                        },
                    },
                },
            },
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Grafik status gizi
    |--------------------------------------------------------------------------
    */

    function buildPieCharts(year) {
        destroyChart('bbu');
        destroyChart('tbu');
        destroyChart('bbtb');

        const rows =
            rowsOf(year);

        /*
         * BB/U
         */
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
                    total(
                        rows,
                        'bbu_sk'
                    ),

                    total(
                        rows,
                        'bbu_k'
                    ),

                    total(
                        rows,
                        'bbu_n'
                    ),

                    total(
                        rows,
                        'bbu_rl'
                    ),
                ],

                [
                    '#ef4444',
                    '#f59e0b',
                    '#22c55e',
                    '#6366f1',
                ]
            )
        );

        /*
         * TB/U
         */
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
                    total(
                        rows,
                        'tbu_sp'
                    ),

                    total(
                        rows,
                        'tbu_p'
                    ),

                    total(
                        rows,
                        'tbu_n'
                    ),

                    total(
                        rows,
                        'tbu_t'
                    ),
                ],

                [
                    '#ef4444',
                    '#f59e0b',
                    '#22c55e',
                    '#6366f1',
                ]
            )
        );

        /*
         * BB/TB
         */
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
                    total(
                        rows,
                        'bbtb_gb'
                    ),

                    total(
                        rows,
                        'bbtb_gk'
                    ),

                    total(
                        rows,
                        'bbtb_n'
                    ),

                    total(
                        rows,
                        'bbtb_gl'
                    ),

                    total(
                        rows,
                        'bbtb_ob'
                    ),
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

        getElement(
            'bbuSub'
        ).textContent =
            `Distribusi status gizi · ${year}`;

        getElement(
            'tbuSub'
        ).textContent =
            `Distribusi status gizi · ${year}`;

        getElement(
            'bbtbSub'
        ).textContent =
            `Distribusi status gizi · ${year}`;
    }

    /*
    |--------------------------------------------------------------------------
    | Reset KPI jika data kosong
    |--------------------------------------------------------------------------
    */

    function resetKpi(year) {
        [
            'kpiSangatTinggi',
            'kpiTinggi',
            'kpiSedang',
            'kpiRendah',
            'kpiSangatRendah',
        ].forEach((id) => {
            getElement(id).textContent = '0';
        });

        getElement('kpiPrev').textContent = '0.00%';

        getElement('kpiSangatTinggiSub').textContent =
            `Tidak ada data tahun ${year}`;
        getElement('kpiTinggiSub').textContent = '0 Puskesmas';
        getElement('kpiSedangSub').textContent = '0 Puskesmas';
        getElement('kpiRendahSub').textContent = '0 Puskesmas';
        getElement('kpiSangatRendahSub').textContent = '0 Puskesmas';
        getElement('kpiPrevSub').textContent =
            '0 kasus dari 0 balita';
    }

    /*
    |--------------------------------------------------------------------------
    | Kartu KPI
    |--------------------------------------------------------------------------
    */

    function updateKpi(year) {
        const rows =
            rowsOf(year);

        if (! rows.length) {
            resetKpi(year);
            return;
        }

        const sangatTinggi = rows.filter(
            (row) => Number(row.prev) >= 30
        ).length;

        const tinggi = rows.filter(
            (row) => {
                const value = Number(row.prev);
                return value >= 20 && value < 30;
            }
        ).length;

        const sedang = rows.filter(
            (row) => {
                const value = Number(row.prev);
                return value >= 10 && value < 20;
            }
        ).length;

        const rendah = rows.filter(
            (row) => {
                const value = Number(row.prev);
                return value >= 2.5 && value < 10;
            }
        ).length;

        const sangatRendah = rows.filter(
            (row) => Number(row.prev) < 2.5
        ).length;

        const totalBalita =
            total(rows, 'balita');

        const totalStunting =
            total(rows, 'stunting');

        const prevalence =
            districtPrevalence(rows);

        getElement('kpiSangatTinggi').textContent = sangatTinggi;
        getElement('kpiTinggi').textContent = tinggi;
        getElement('kpiSedang').textContent = sedang;
        getElement('kpiRendah').textContent = rendah;
        getElement('kpiSangatRendah').textContent = sangatRendah;

        getElement('kpiPrev').textContent =
            `${prevalence.toFixed(2)}%`;

        getElement('kpiSangatTinggiSub').textContent =
            `${sangatTinggi} dari ${rows.length} Puskesmas`;
        getElement('kpiTinggiSub').textContent =
            `${tinggi} dari ${rows.length} Puskesmas`;
        getElement('kpiSedangSub').textContent =
            `${sedang} dari ${rows.length} Puskesmas`;
        getElement('kpiRendahSub').textContent =
            `${rendah} dari ${rows.length} Puskesmas`;
        getElement('kpiSangatRendahSub').textContent =
            `${sangatRendah} dari ${rows.length} Puskesmas`;

        getElement('kpiPrevSub').textContent =
            `${formatNumber.format(totalStunting)} kasus dari ${formatNumber.format(totalBalita)} balita`;
    }

    /*
    |--------------------------------------------------------------------------
    | Ranking Puskesmas satu tahun
    |--------------------------------------------------------------------------
    */

    function updateRanking(year) {
        const rows = [
            ...rowsOf(year),
        ].sort(
            (first, second) => {
                return Number(second.prev)
                    - Number(first.prev);
            }
        );

        getElement(
            'rankingSub'
        ).textContent =
            `Diurutkan dari prevalensi tertinggi · ${year}`;

        if (! rows.length) {
            elements.rankingBody.innerHTML = `
                <tr>
                    <td
                        colspan="9"
                        class="c"
                    >
                        Data tahun ${year} belum tersedia.
                    </td>
                </tr>
            `;

            return;
        }

        elements.rankingBody.innerHTML =
            rows
                .map(
                    (row, index) => {
                        const status =
                            statusMeta(
                                row.prev
                            );

                        return `
                            <tr>
                                <td>
                                    <strong>
                                        ${index + 1}
                                    </strong>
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

                                <td class="c">
                                    <strong>
                                        ${Number(row.prev).toFixed(2)}%
                                    </strong>
                                </td>

                                <td class="c">
                                    <span class="badge ${status.className}">
                                        ${status.text}
                                    </span>
                                </td>
                            </tr>
                        `;
                    }
                )
                .join('');
    }

    /*
    |--------------------------------------------------------------------------
    | Perbarui URL tanpa reload
    |--------------------------------------------------------------------------
    */

    function updateUrl(year) {
        const url =
            new URL(
                window.location.href
            );

        url.searchParams.set(
            'tahun',
            String(year)
        );

        window.history.replaceState(
            {},
            '',
            url
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Refresh seluruh dashboard
    |--------------------------------------------------------------------------
    */

   function refreshDashboard() {
    const year = Number(
        elements.year.value
        || DEFAULT_YEAR
    );

    updateUrl(year);

    updateKpi(year);

    /*
     * Grafik ini selalu menampilkan seluruh tahun,
     * tidak hanya tahun yang sedang dipilih.
     */
    buildAnnualTrendChart();

    buildPrevalenceChart(year);

    buildProblemChart(year);

    buildPieCharts(year);

    updateRanking(year);
}

    /*
    |--------------------------------------------------------------------------
    | Inisialisasi
    |--------------------------------------------------------------------------
    */

    document.addEventListener(
        'DOMContentLoaded',
        () => {
            initializeTheme();

            /*
             * Tentukan tahun awal dashboard.
             */
            if (elements.year) {
                const initialYear =
                    YEARS.includes(
                        DEFAULT_YEAR
                    )
                        ? DEFAULT_YEAR
                        : YEARS[0]
                            ?? DEFAULT_YEAR;

                elements.year.value =
                    String(initialYear);

                elements.year.addEventListener(
                    'change',
                    refreshDashboard
                );
            }

            /*
             * Dark mode.
             */
            if (elements.theme) {
                elements.theme.addEventListener(
                    'click',
                    () => {
                        const useDark =
                            document
                                .documentElement
                                .classList
                                .toggle('dark');

                        localStorage.setItem(
                            'theme',
                            useDark
                                ? 'dark'
                                : 'light'
                        );

                        elements.theme.textContent =
                            useDark
                                ? '☀️'
                                : '🌙';

                        /*
                         * Grafik dibuat ulang agar warna
                         * tulisan mengikuti tema.
                         */
                        refreshDashboard();
                    }
                );
            }

            refreshDashboard();
        }
    );
})();