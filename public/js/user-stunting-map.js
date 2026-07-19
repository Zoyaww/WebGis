(() => {
    'use strict';

    const config =
        window.userStuntingMap ?? {};

    const DATA =
        config.data ?? {};

    const YEARS = (
        config.years
        ?? Object.keys(DATA)
    )
        .map(Number)
        .sort((a, b) => a - b);

    const DEFAULT_YEAR = Number(
        config.defaultYear
        ?? YEARS.at(-1)
        ?? new Date().getFullYear()
    );

    const GEOJSON_URL =
        config.geojsonUrl
        ?? '/geojson/tanah_laut.geojson';

    const numberFormatter =
        new Intl.NumberFormat('id-ID');

    const state = {
        currentYear: DEFAULT_YEAR,
        selectedName: null,
        map: null,
        markerLayer: null,
        markers: new Map(),
        userLocationMarker: null,
    };

    const elements = {
        themeButton:
            document.getElementById(
                'themeButton'
            ),

        yearFilter:
            document.getElementById(
                'yearFilter'
            ),

        zoneFilter:
            document.getElementById(
                'zoneFilter'
            ),

        searchInput:
            document.getElementById(
                'searchInput'
            ),

        myLocationButton:
            document.getElementById(
                'myLocationButton'
            ),

        resetMapButton:
            document.getElementById(
                'resetMapButton'
            ),

        showAllButton:
            document.getElementById(
                'showAllButton'
            ),

        selectionCard:
            document.getElementById(
                'selectionCard'
            ),

        selectedLocationTitle:
            document.getElementById(
                'selectedLocationTitle'
            ),

        selectedLocationDescription:
            document.getElementById(
                'selectedLocationDescription'
            ),

        tableTitle:
            document.getElementById(
                'tableTitle'
            ),

        tableDescription:
            document.getElementById(
                'tableDescription'
            ),

        dataTableBody:
            document.getElementById(
                'dataTableBody'
            ),

        nutritionDetail:
            document.getElementById(
                'nutritionDetail'
            ),

        nutritionTitle:
            document.getElementById(
                'nutritionTitle'
            ),

        nutritionDescription:
            document.getElementById(
                'nutritionDescription'
            ),

        mapStatus:
            document.getElementById(
                'mapStatus'
            ),

        summaryPuskesmas:
            document.getElementById(
                'summaryPuskesmas'
            ),

        summaryPuskesmasCaption:
            document.getElementById(
                'summaryPuskesmasCaption'
            ),

        summaryBalita:
            document.getElementById(
                'summaryBalita'
            ),

        summaryPrevalence:
            document.getElementById(
                'summaryPrevalence'
            ),

        summaryPriority:
            document.getElementById(
                'summaryPriority'
            ),
    };

    const detailElements = {
        bbuSk:
            document.getElementById(
                'detailBbuSk'
            ),

        bbuK:
            document.getElementById(
                'detailBbuK'
            ),

        bbuN:
            document.getElementById(
                'detailBbuN'
            ),

        bbuRl:
            document.getElementById(
                'detailBbuRl'
            ),

        tbuSp:
            document.getElementById(
                'detailTbuSp'
            ),

        tbuP:
            document.getElementById(
                'detailTbuP'
            ),

        tbuN:
            document.getElementById(
                'detailTbuN'
            ),

        tbuT:
            document.getElementById(
                'detailTbuT'
            ),

        bbtbGb:
            document.getElementById(
                'detailBbtbGb'
            ),

        bbtbGk:
            document.getElementById(
                'detailBbtbGk'
            ),

        bbtbN:
            document.getElementById(
                'detailBbtbN'
            ),

        bbtbGl:
            document.getElementById(
                'detailBbtbGl'
            ),

        bbtbOb:
            document.getElementById(
                'detailBbtbOb'
            ),
    };

    function rowsForYear(
        year = state.currentYear
    ) {
        return DATA[String(year)]
            ?? DATA[year]
            ?? [];
    }

    function sum(rows, key) {
        return rows.reduce(
            (result, row) => {
                return result
                    + Number(row[key] ?? 0);
            },
            0
        );
    }

    function districtPrevalence(rows) {
        const totalBalita =
            sum(rows, 'balita');

        const totalStunting =
            sum(rows, 'stunting');

        if (totalBalita <= 0) {
            return 0;
        }

        return (
            totalStunting
            / totalBalita
        ) * 100;
    }

    function statusInfo(prevalence) {
        const value =
            Number(prevalence ?? 0);

        if (value >= 30) {
            return {
                key: 'very-high',
                label: 'Sangat Tinggi',
                icon: '🔴',
                className: 'status-very-high',
                color: '#ef4444',
            };
        }

        if (value >= 20) {
            return {
                key: 'high',
                label: 'Tinggi',
                icon: '🟠',
                className: 'status-high',
                color: '#ea580c',
            };
        }

        if (value >= 10) {
            return {
                key: 'medium',
                label: 'Sedang',
                icon: '🟡',
                className: 'status-medium',
                color: '#f59e0b',
            };
        }

        if (value >= 2.5) {
            return {
                key: 'low',
                label: 'Rendah',
                icon: '🟢',
                className: 'status-low',
                color: '#22c55e',
            };
        }

        return {
            key: 'very-low',
            label: 'Sangat Rendah',
            icon: '🔵',
            className: 'status-very-low',
            color: '#2563eb',
        };
    }

    function markerIconUrl(prevalence) {
        const status =
            statusInfo(prevalence);

        const fileName = {
            'very-high': 'marker-icon-red.png',
            high: 'marker-icon-orange.png',
            medium: 'marker-icon-gold.png',
            low: 'marker-icon-green.png',
            'very-low': 'marker-icon-blue.png',
        }[status.key];

        return (
            'https://raw.githubusercontent.com/'
            + 'pointhi/leaflet-color-markers/'
            + 'master/img/'
            + fileName
        );
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function normalized(value) {
        return String(value ?? '')
            .trim()
            .toLocaleLowerCase('id-ID');
    }

    function validCoordinate(value) {
        return value !== null
            && value !== undefined
            && Number.isFinite(Number(value));
    }

    function findRow(
        name,
        year = state.currentYear
    ) {
        return rowsForYear(year)
            .find((row) => {
                return row.nama === name;
            }) ?? null;
    }

    function initializeTheme() {
        const storedTheme =
            localStorage.getItem('theme');

        const systemDark =
            window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches;

        const useDark = storedTheme
            ? storedTheme === 'dark'
            : systemDark;

        document.documentElement
            .classList
            .toggle('dark', useDark);

        elements.themeButton.textContent =
            useDark ? '☀️' : '🌙';
    }

    function toggleTheme() {
        const useDark =
            document.documentElement
                .classList
                .toggle('dark');

        localStorage.setItem(
            'theme',
            useDark ? 'dark' : 'light'
        );

        elements.themeButton.textContent =
            useDark ? '☀️' : '🌙';
    }

    function updateSummary() {
        const rows =
            rowsForYear();

        const prevalence =
            districtPrevalence(rows);

        const priorityCount =
            rows.filter((row) => {
                return Number(
                    row.prevalence
                ) >= 20;
            }).length;

        elements.summaryPuskesmas
            .textContent =
                numberFormatter.format(
                    rows.length
                );

        elements.summaryPuskesmasCaption
            .textContent =
                `Tahun ${state.currentYear}`;

        elements.summaryBalita
            .textContent =
                numberFormatter.format(
                    sum(rows, 'balita')
                );

        elements.summaryPrevalence
            .textContent =
                `${prevalence.toFixed(2)}%`;

        elements.summaryPriority
            .textContent =
                numberFormatter.format(
                    priorityCount
                );
    }

    function buildPopup(row) {
        const status =
            statusInfo(row.prevalence);

        return `
            <div class="map-popup">
                <h3>
                    📍 ${escapeHtml(row.nama)}
                </h3>

                <div class="map-popup-subtitle">
                    Kecamatan
                    ${escapeHtml(row.kecamatan)}
                    · Tahun ${row.tahun}
                </div>

                <div
                    class="map-popup-status"
                    style="
                        color: ${status.color};
                        font-weight: 800;
                    "
                >
                    ${status.icon}
                    Status ${status.label}
                    (${Number(
                        row.prevalence
                    ).toFixed(2)}%)
                </div>

                <div class="map-popup-grid">
                    <div class="map-popup-metric">
                        <span>Balita</span>

                        <strong>
                            ${numberFormatter.format(
                                row.balita
                            )}
                        </strong>
                    </div>

                    <div class="map-popup-metric">
                        <span>Stunting</span>

                        <strong>
                            ${numberFormatter.format(
                                row.stunting
                            )}
                        </strong>
                    </div>

                    <div class="map-popup-metric">
                        <span>Wasting</span>

                        <strong>
                            ${numberFormatter.format(
                                row.wasting
                            )}
                        </strong>
                    </div>

                    <div class="map-popup-metric">
                        <span>Underweight</span>

                        <strong>
                            ${numberFormatter.format(
                                row.underweight
                            )}
                        </strong>
                    </div>
                </div>

                <button
                    type="button"
                    class="map-popup-button"
                    onclick="
                        window
                            .openSelectedLocationDetails()
                    "
                >
                    Lihat data lengkap di bawah
                </button>
            </div>
        `;
    }

    function initializeMap() {
        state.map = L.map(
            'map',
            {
                zoomControl: true,
            }
        ).setView(
            [-3.8565, 114.985],
            10
        );

        L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                attribution:
                    '© OpenStreetMap contributors',

                maxZoom: 19,
            }
        ).addTo(state.map);

        state.markerLayer =
            L.layerGroup()
                .addTo(state.map);

        fetch(GEOJSON_URL)
            .then((response) => {
                if (!response.ok) {
                    throw new Error(
                        'GeoJSON gagal dimuat.'
                    );
                }

                return response.json();
            })
            .then((geoJson) => {
                L.geoJSON(
                    geoJson,
                    {
                        style: {
                            color: '#16a34a',
                            weight: 2,
                            fillColor: '#86efac',
                            fillOpacity: .18,
                        },
                    }
                ).addTo(state.map);
            })
            .catch(() => {
                /*
                 * Peta tetap dapat dipakai meskipun
                 * batas wilayah gagal dimuat.
                 */
            });

        renderMarkers();
    }

    function renderMarkers() {
        state.markerLayer
            .clearLayers();

        state.markers.clear();

        const rows =
            rowsForYear();

        let markerCount = 0;

        rows.forEach((row) => {
            if (
                !validCoordinate(
                    row.latitude
                )
                || !validCoordinate(
                    row.longitude
                )
            ) {
                return;
            }

            const icon = L.icon({
                iconUrl:
                    markerIconUrl(
                        row.prevalence
                    ),

                shadowUrl:
                    'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',

                iconSize: [25, 41],
                iconAnchor: [12, 41],
                popupAnchor: [1, -34],
                shadowSize: [41, 41],
            });

            const marker = L.marker(
                [
                    Number(row.latitude),
                    Number(row.longitude),
                ],
                {
                    icon,
                }
            )
                .bindPopup(
                    buildPopup(row),
                    {
                        minWidth: 260,
                        maxWidth: 280,
                    }
                )
                .on(
                    'click',
                    () => {
                        selectLocation(
                            row.nama,
                            {
                                focusMarker: false,
                                openPopup: false,
                            }
                        );
                    }
                );

            marker.addTo(
                state.markerLayer
            );

            state.markers.set(
                row.nama,
                marker
            );

            markerCount++;
        });

        elements.mapStatus.textContent =
            markerCount > 0
                ? `${markerCount} lokasi ditampilkan untuk tahun ${state.currentYear}`
                : `Belum ada lokasi dengan koordinat untuk tahun ${state.currentYear}`;
    }

    function updateSelectionCard(row) {
        const status =
            statusInfo(row.prevalence);

        elements.selectionCard
            .classList
            .add('is-active');

        elements.selectedLocationTitle
            .textContent =
                `Puskesmas ${row.nama}`;

        elements.selectedLocationDescription
            .textContent = [
                `Kecamatan ${row.kecamatan}`,
                `Tahun ${row.tahun}`,
                `Status ${status.label}`,
                `Prevalensi ${Number(
                    row.prevalence
                ).toFixed(2)}%`,
            ].join(' · ');

        elements.showAllButton.hidden =
            false;
    }

    function resetSelectionCard() {
        elements.selectionCard
            .classList
            .remove('is-active');

        elements.selectedLocationTitle
            .textContent =
                'Belum ada Puskesmas yang dipilih';

        elements.selectedLocationDescription
            .textContent =
                'Klik marker pada peta. Tabel di bawah akan langsung menampilkan data lokasi tersebut.';

        elements.showAllButton.hidden =
            true;
    }

    function renderNutritionDetail(row) {
        if (!row) {
            elements.nutritionDetail.hidden =
                true;

            return;
        }

        elements.nutritionDetail.hidden =
            false;

        elements.nutritionTitle.textContent =
            `Detail Status Gizi Puskesmas ${row.nama}`;

        elements.nutritionDescription
            .textContent =
                `Rincian indikator tahun ${row.tahun} · Kecamatan ${row.kecamatan}`;

        detailElements.bbuSk.textContent =
            numberFormatter.format(
                row.bbu_sk
            );

        detailElements.bbuK.textContent =
            numberFormatter.format(
                row.bbu_k
            );

        detailElements.bbuN.textContent =
            numberFormatter.format(
                row.bbu_n
            );

        detailElements.bbuRl.textContent =
            numberFormatter.format(
                row.bbu_rl
            );

        detailElements.tbuSp.textContent =
            numberFormatter.format(
                row.tbu_sp
            );

        detailElements.tbuP.textContent =
            numberFormatter.format(
                row.tbu_p
            );

        detailElements.tbuN.textContent =
            numberFormatter.format(
                row.tbu_n
            );

        detailElements.tbuT.textContent =
            numberFormatter.format(
                row.tbu_t
            );

        detailElements.bbtbGb.textContent =
            numberFormatter.format(
                row.bbtb_gb
            );

        detailElements.bbtbGk.textContent =
            numberFormatter.format(
                row.bbtb_gk
            );

        detailElements.bbtbN.textContent =
            numberFormatter.format(
                row.bbtb_n
            );

        detailElements.bbtbGl.textContent =
            numberFormatter.format(
                row.bbtb_gl
            );

        detailElements.bbtbOb.textContent =
            numberFormatter.format(
                row.bbtb_ob
            );
    }

    function filteredRows() {
        let rows = [
            ...rowsForYear(),
        ];

        /*
         * Saat marker dipilih, hanya satu lokasi ditampilkan.
         */
        if (state.selectedName) {
            return rows.filter((row) => {
                return (
                    row.nama
                    === state.selectedName
                );
            });
        }

        const zone =
            elements.zoneFilter.value;

        const keyword =
            normalized(
                elements.searchInput.value
            );

        rows = rows.filter((row) => {
            const status =
                statusInfo(
                    row.prevalence
                );

            const zoneMatches =
                zone === 'all'
                || status.key === zone;

            const searchableText =
                normalized(
                    `${row.nama} ${row.kecamatan} ${row.desa ?? ''}`
                );

            const keywordMatches =
                !keyword
                || searchableText.includes(
                    keyword
                );

            return (
                zoneMatches
                && keywordMatches
            );
        });

        return rows.sort(
            (a, b) => {
                return (
                    Number(b.prevalence)
                    - Number(a.prevalence)
                );
            }
        );
    }

    function renderTable() {
        const rows =
            filteredRows();

        if (state.selectedName) {
            elements.tableTitle.textContent =
                `Data Puskesmas ${state.selectedName}`;

            elements.tableDescription
                .textContent =
                    `Menampilkan lokasi yang dipilih pada peta untuk tahun ${state.currentYear}.`;
        } else {
            elements.tableTitle.textContent =
                'Data Stunting per Puskesmas';

            elements.tableDescription
                .textContent =
                    `Menampilkan ${rows.length} lokasi pada tahun ${state.currentYear}. Klik baris untuk melihat detail.`;
        }

        if (!rows.length) {
            elements.dataTableBody
                .innerHTML = `
                    <tr>
                        <td
                            colspan="9"
                            class="empty-cell"
                        >
                            Data tidak ditemukan
                            untuk pilihan saat ini.
                        </td>
                    </tr>
                `;

            return;
        }

        elements.dataTableBody.innerHTML =
            rows
                .map((row) => {
                    const status =
                        statusInfo(
                            row.prevalence
                        );

                    const selectedClass =
                        row.nama
                        === state.selectedName
                            ? 'is-selected'
                            : '';

                    return `
                        <tr
                            class="${selectedClass}"
                            data-location-name="${escapeHtml(row.nama)}"
                        >
                            <td>
                                <strong>
                                    ${escapeHtml(row.nama)}
                                </strong>
                            </td>

                            <td>
                                ${escapeHtml(row.kecamatan)}
                            </td>

                            <td class="text-center">
                                ${row.tahun}
                            </td>

                            <td class="text-center">
                                ${numberFormatter.format(
                                    row.balita
                                )}
                            </td>

                            <td class="text-center">
                                <strong>
                                    ${numberFormatter.format(
                                        row.stunting
                                    )}
                                </strong>
                            </td>

                            <td class="text-center">
                                ${numberFormatter.format(
                                    row.wasting
                                )}
                            </td>

                            <td class="text-center">
                                ${numberFormatter.format(
                                    row.underweight
                                )}
                            </td>

                            <td class="text-center">
                                <strong>
                                    ${Number(
                                        row.prevalence
                                    ).toFixed(2)}%
                                </strong>
                            </td>

                            <td class="text-center">
                                <span
                                    class="
                                        status-badge
                                        ${status.className}
                                    "
                                >
                                    ${status.icon}
                                    ${status.label}
                                </span>
                            </td>
                        </tr>
                    `;
                })
                .join('');

        elements.dataTableBody
            .querySelectorAll(
                'tr[data-location-name]'
            )
            .forEach((rowElement) => {
                rowElement.addEventListener(
                    'click',
                    () => {
                        selectLocation(
                            rowElement.dataset
                                .locationName,
                            {
                                focusMarker: true,
                                openPopup: true,
                            }
                        );
                    }
                );
            });
    }

    function selectLocation(
        name,
        options = {}
    ) {
        const row =
            findRow(name);

        if (!row) {
            clearSelection();
            return;
        }

        state.selectedName =
            name;

        updateSelectionCard(row);
        renderTable();
        renderNutritionDetail(row);

        const marker =
            state.markers.get(name);

        if (
            marker
            && options.focusMarker
        ) {
            state.map.flyTo(
                marker.getLatLng(),
                13,
                {
                    duration: .7,
                }
            );
        }

        if (
            marker
            && options.openPopup
        ) {
            marker.openPopup();
        }
    }

    function clearSelection(
        shouldRender = true
    ) {
        state.selectedName = null;

        resetSelectionCard();
        renderNutritionDetail(null);

        if (shouldRender) {
            renderTable();
        }
    }

    function changeYear(year) {
        state.currentYear =
            Number(year);

        elements.yearFilter.value =
            String(state.currentYear);

        updateSummary();
        renderMarkers();

        if (
            state.selectedName
            && findRow(state.selectedName)
        ) {
            const selectedRow =
                findRow(
                    state.selectedName
                );

            updateSelectionCard(
                selectedRow
            );

            renderNutritionDetail(
                selectedRow
            );
        } else {
            clearSelection(false);
        }

        renderTable();
    }

    function showMyLocation() {
        if (!navigator.geolocation) {
            alert(
                'Browser tidak mendukung akses lokasi.'
            );

            return;
        }

        elements.myLocationButton.disabled =
            true;

        elements.myLocationButton.textContent =
            'Mencari lokasi...';

        navigator.geolocation
            .getCurrentPosition(
                (position) => {
                    const latitude =
                        position.coords.latitude;

                    const longitude =
                        position.coords.longitude;

                    if (
                        state.userLocationMarker
                    ) {
                        state.map.removeLayer(
                            state.userLocationMarker
                        );
                    }

                    state.userLocationMarker =
                        L.marker([
                            latitude,
                            longitude,
                        ])
                            .bindPopup(
                                '📍 Lokasi Anda saat ini'
                            )
                            .addTo(state.map)
                            .openPopup();

                    state.map.flyTo(
                        [
                            latitude,
                            longitude,
                        ],
                        15,
                        {
                            duration: .8,
                        }
                    );

                    elements
                        .myLocationButton
                        .disabled = false;

                    elements
                        .myLocationButton
                        .textContent =
                            '📍 Lokasi Saya';
                },

                () => {
                    alert(
                        'Lokasi tidak dapat diakses. Pastikan izin lokasi sudah diberikan.'
                    );

                    elements
                        .myLocationButton
                        .disabled = false;

                    elements
                        .myLocationButton
                        .textContent =
                            '📍 Lokasi Saya';
                },

                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                }
            );
    }

    function resetMap() {
        state.map.flyTo(
            [-3.8565, 114.985],
            10,
            {
                duration: .7,
            }
        );
    }

    window.openSelectedLocationDetails =
        function () {
            document
                .getElementById(
                    'dataSection'
                )
                .scrollIntoView({
                    behavior: 'smooth',
                    block: 'start',
                });
        };

    function bindEvents() {
        elements.themeButton
            .addEventListener(
                'click',
                toggleTheme
            );

        elements.yearFilter
            .addEventListener(
                'change',
                (event) => {
                    changeYear(
                        Number(
                            event.target.value
                        )
                    );
                }
            );

        elements.zoneFilter
            .addEventListener(
                'change',
                () => {
                    if (
                        state.selectedName
                    ) {
                        clearSelection(false);
                    }

                    renderTable();
                }
            );

        elements.searchInput
            .addEventListener(
                'input',
                () => {
                    if (
                        state.selectedName
                    ) {
                        clearSelection(false);
                    }

                    renderTable();
                }
            );

        elements.showAllButton
            .addEventListener(
                'click',
                () => {
                    clearSelection();
                }
            );

        elements.myLocationButton
            .addEventListener(
                'click',
                showMyLocation
            );

        elements.resetMapButton
            .addEventListener(
                'click',
                resetMap
            );
    }

    function boot() {
        initializeTheme();

        if (
            YEARS.includes(DEFAULT_YEAR)
        ) {
            state.currentYear =
                DEFAULT_YEAR;
        } else if (YEARS.length) {
            state.currentYear =
                YEARS.at(-1);
        }

        elements.yearFilter.value =
            String(state.currentYear);

        updateSummary();
        resetSelectionCard();
        renderTable();
        initializeMap();
        bindEvents();
    }

    document.addEventListener(
        'DOMContentLoaded',
        boot
    );
})();