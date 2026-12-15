import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

const formatRupiah = (value) => `Rp${new Intl.NumberFormat('id-ID').format(Number(value) || 0)}`;

/*
 * Grafik batang 7 hari terakhir (gaya Donezo emerald pill bars).
 */
Alpine.data('dashboardRevenueChart', (data) => ({
    chart: null,

    init() {
        this.$nextTick(() => {
            if (!this.$refs.canvas) {
                return;
            }

            const maxVal = Math.max(...data.values);

            this.chart = new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Omzet Harian',
                            data: data.values,
                            backgroundColor: data.values.map((v, i) => {
                                if (v === maxVal) {
                                    return '#0f5130';
                                }

                                return i >= 4 ? '#1b7a4b' : '#52b788';
                            }),
                            borderRadius: 999,
                            borderSkipped: false,
                            maxBarThickness: 28,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#111827',
                            padding: 10,
                            cornerRadius: 12,
                            callbacks: {
                                label: (context) => formatRupiah(context.parsed.y),
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: 11, weight: '600' }, color: '#78716c' },
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: '#f3f4f6' },
                            ticks: {
                                font: { size: 10 },
                                color: '#a8a29e',
                                callback: (value) => (value >= 1000000 ? `${(value / 1000000).toFixed(1)} jt` : `${value / 1000} rb`),
                            },
                        },
                    },
                },
            });
        });
    },

    destroy() {
        this.chart?.destroy();
    },
}));

const createMintStripePattern = () => {
    const patternCanvas = document.createElement('canvas');
    const size = 14;
    patternCanvas.width = size;
    patternCanvas.height = size;
    const pctx = patternCanvas.getContext('2d');

    if (!pctx) {
        return '#f1f5f3';
    }

    pctx.fillStyle = '#f5f8f6';
    pctx.fillRect(0, 0, size, size);
    pctx.strokeStyle = '#e7efea';
    pctx.lineWidth = 2;
    pctx.beginPath();
    pctx.moveTo(-2, size + 2);
    pctx.lineTo(size + 2, -2);
    pctx.moveTo(-2, 2);
    pctx.lineTo(2, -2);
    pctx.moveTo(size - 2, size + 2);
    pctx.lineTo(size + 2, size - 2);
    pctx.stroke();

    return pctx.createPattern(patternCanvas, 'repeat');
};

/*
 * Grafik perbandingan omzet mingguan (Chart.js dengan pilihan tipe diagram) untuk halaman Laporan.
 */
Alpine.data('weeklyChart', (data) => ({
    chart: null,
    chartType: 'stacked',
    activeIndex: 5,

    init() {
        this.$nextTick(() => {
            this.renderChart();
        });
    },

    setType(type) {
        if (this.chartType === type) {
            return;
        }

        this.chartType = type;
        this.renderChart();
    },

    renderChart() {
        if (!this.$refs.canvas) {
            return;
        }

        this.chart?.destroy();

        const component = this;
        const stripePattern = createMintStripePattern();

        const moneyFlowHighlight = {
            id: 'moneyFlowHighlight',
            afterDatasetsDraw(chart) {
                if (component.chartType !== 'stacked') {
                    return;
                }

                const meta = chart.getDatasetMeta(1);
                const bar = meta?.data?.[component.activeIndex];

                if (!bar) {
                    return;
                }

                const { ctx, chartArea } = chart;
                const value = data.current[component.activeIndex] ?? 0;
                const y = bar.y;
                const x = bar.x;

                ctx.save();

                ctx.beginPath();
                ctx.setLineDash([3, 4]);
                ctx.strokeStyle = '#89b39f';
                ctx.lineWidth = 1.4;
                ctx.moveTo(chartArea.left, y);
                ctx.lineTo(chartArea.right, y);
                ctx.stroke();
                ctx.setLineDash([]);

                ctx.beginPath();
                ctx.arc(x, y, 6.5, 0, Math.PI * 2);
                ctx.fillStyle = '#ffffff';
                ctx.fill();

                ctx.beginPath();
                ctx.arc(x, y, 4.5, 0, Math.PI * 2);
                ctx.fillStyle = '#1f5b46';
                ctx.fill();

                const boxW = 148;
                const boxH = 58;
                const gap = 14;
                const boxX = x - boxW - gap >= chartArea.left ? x - boxW - gap : x + gap;
                const boxY = Math.max(chartArea.top + 4, Math.min(y - boxH / 2, chartArea.bottom - boxH - 4));

                ctx.shadowColor = 'rgba(7, 30, 19, 0.25)';
                ctx.shadowBlur = 16;
                ctx.shadowOffsetY = 6;
                ctx.fillStyle = '#071d13';
                ctx.beginPath();
                ctx.roundRect(boxX, boxY, boxW, boxH, 12);
                ctx.fill();

                ctx.shadowColor = 'transparent';
                ctx.fillStyle = '#38725c';
                ctx.beginPath();
                ctx.roundRect(boxX + 12, boxY + 12, 10, 10, 3);
                ctx.fill();

                ctx.fillStyle = '#a7c4b5';
                ctx.font = '500 11px "Plus Jakarta Sans", sans-serif';
                ctx.fillText('Minggu ini', boxX + 28, boxY + 21);

                ctx.fillStyle = '#ffffff';
                ctx.font = '700 16px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(formatRupiah(value), boxX + 12, boxY + 45);

                ctx.restore();
            },
        };

        const configs = {
            stacked: {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Minggu lalu',
                            data: data.previous,
                            backgroundColor: '#a7e82a',
                            borderRadius: 12,
                            borderSkipped: false,
                            barPercentage: 0.92,
                            categoryPercentage: 0.92,
                            order: 1,
                        },
                        {
                            label: 'Minggu ini',
                            data: data.current,
                            backgroundColor: '#36725c',
                            borderColor: '#1d4c3b',
                            borderWidth: 1.5,
                            borderRadius: 12,
                            borderSkipped: false,
                            barPercentage: 0.92,
                            categoryPercentage: 0.92,
                            order: 2,
                        },
                        {
                            label: 'Target',
                            data: data.target,
                            backgroundColor: stripePattern,
                            borderRadius: 12,
                            borderSkipped: false,
                            barPercentage: 0.92,
                            categoryPercentage: 0.92,
                            order: 3,
                        },
                    ],
                },
                plugins: [moneyFlowHighlight],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    onHover: (_event, elements) => {
                        if (elements.length > 0 && elements[0].index !== component.activeIndex) {
                            component.activeIndex = elements[0].index;
                            component.chart.draw();
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: false },
                    },
                    scales: {
                        x: {
                            stacked: true,
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: 12, weight: '500' }, color: '#78716c', padding: 6 },
                        },
                        y: {
                            stacked: false,
                            beginAtZero: true,
                            suggestedMax: 3000000,
                            display: false,
                        },
                    },
                },
            },

            grouped: {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Minggu ini',
                            data: data.current,
                            backgroundColor: '#156d42',
                            borderRadius: 10,
                            borderSkipped: false,
                            maxBarThickness: 28,
                        },
                        {
                            label: 'Minggu lalu',
                            data: data.previous,
                            backgroundColor: '#a7e82a',
                            borderRadius: 10,
                            borderSkipped: false,
                            maxBarThickness: 28,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#071d13',
                            padding: 12,
                            cornerRadius: 12,
                            callbacks: {
                                label: (context) => `${context.dataset.label}: ${formatRupiah(context.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: 12, weight: '500' }, color: '#78716c' },
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: '#f3f4f6' },
                            ticks: {
                                font: { size: 11 },
                                color: '#a8a29e',
                                callback: (value) => (value >= 1000000 ? `${(value / 1000000).toFixed(1)} jt` : `${value / 1000} rb`),
                            },
                        },
                    },
                },
            },

            line: {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Minggu ini',
                            data: data.current,
                            borderColor: '#156d42',
                            backgroundColor: 'rgba(21, 109, 66, 0.14)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 3,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBackgroundColor: '#156d42',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                        },
                        {
                            label: 'Minggu lalu',
                            data: data.previous,
                            borderColor: '#84cc16',
                            backgroundColor: 'rgba(167, 232, 42, 0.08)',
                            borderDash: [6, 4],
                            fill: false,
                            tension: 0.35,
                            borderWidth: 2.5,
                            pointRadius: 4,
                            pointBackgroundColor: '#a7e82a',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#071d13',
                            padding: 12,
                            cornerRadius: 12,
                            callbacks: {
                                label: (context) => `${context.dataset.label}: ${formatRupiah(context.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: 12, weight: '500' }, color: '#78716c' },
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: '#f3f4f6' },
                            ticks: {
                                font: { size: 11 },
                                color: '#a8a29e',
                                callback: (value) => (value >= 1000000 ? `${(value / 1000000).toFixed(1)} jt` : `${value / 1000} rb`),
                            },
                        },
                    },
                },
            },

            doughnut: {
                type: 'doughnut',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Omzet Minggu Ini',
                            data: data.current,
                            backgroundColor: ['#a7e82a', '#65d18c', '#36725c', '#156d42', '#1d8a55', '#0f472b', '#4eb882'],
                            borderColor: '#ffffff',
                            borderWidth: 3,
                            hoverOffset: 8,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 10,
                                padding: 14,
                                font: { size: 12, weight: '600' },
                            },
                        },
                        tooltip: {
                            backgroundColor: '#071d13',
                            padding: 12,
                            cornerRadius: 12,
                            callbacks: {
                                label: (context) => `${context.label}: ${formatRupiah(context.parsed)}`,
                            },
                        },
                    },
                },
            },
        };

        this.chart = new Chart(this.$refs.canvas, configs[this.chartType] ?? configs.stacked);
    },

    destroy() {
        this.chart?.destroy();
    },
}));

/*
 * Grafik Prediksi vs Aktual (Chart.js) untuk halaman Prediksi.
 */
Alpine.data('predictionChart', (data) => ({
    chart: null,

    init() {
        this.$nextTick(() => {
            if (!this.$refs.canvas) {
                return;
            }

            this.chart = new Chart(this.$refs.canvas, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Aktual Terjual (ekor)',
                            data: data.actual,
                            borderColor: '#156d42',
                            backgroundColor: 'rgba(21, 109, 66, 0.12)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2.5,
                            pointRadius: 4,
                            pointBackgroundColor: '#156d42',
                        },
                        {
                            label: 'Prediksi Awal (ekor)',
                            data: data.predicted,
                            borderColor: '#d97706',
                            borderDash: [6, 4],
                            fill: false,
                            tension: 0.35,
                            borderWidth: 2,
                            pointRadius: 3.5,
                            pointBackgroundColor: '#d97706',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            align: 'end',
                            labels: {
                                usePointStyle: true,
                                boxWidth: 8,
                                font: { size: 11, weight: '600' },
                            },
                        },
                        tooltip: {
                            backgroundColor: '#111827',
                            padding: 10,
                            cornerRadius: 12,
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label}: ${ctx.parsed.y} ekor`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: 11 }, color: '#78716c' },
                        },
                        y: {
                            beginAtZero: false,
                            suggestedMin: 25,
                            border: { display: false },
                            grid: { color: '#f3f4f6' },
                            ticks: {
                                font: { size: 10 },
                                color: '#a8a29e',
                                callback: (v) => `${v} ekor`,
                            },
                        },
                    },
                },
            });
        });
    },

    destroy() {
        this.chart?.destroy();
    },
}));

/*
 * Widget "Rekomendasi masak besok" dengan modal ubah angka & pilihan mode.
 */
Alpine.data('tomorrowCookCard', (initial) => ({
    target: initial.target,
    minRange: initial.minRange,
    maxRange: initial.maxRange,
    label: initial.label ?? 'Prediksi awal',
    reason: initial.reason,
    draftTarget: initial.target,

    openEdit() {
        this.draftTarget = this.target;
        this.$dispatch('open-modal', 'edit-prediction');
    },

    saveTarget() {
        const parsed = Math.max(10, Math.min(300, Number(this.draftTarget) || this.target));
        this.target = parsed;
        this.minRange = Math.max(5, parsed - 4);
        this.maxRange = parsed + 4;
        this.label = 'Diubah manual';
        this.$dispatch('close-modal');
        this.$dispatch('toast', { message: `Rekomendasi masak besok diubah menjadi ${parsed} ekor.` });
    },
}));

/*
 * State halaman Order: pencarian, filter tanggal & tipe, total dinamis, edit & hapus.
 */
Alpine.data('orderPage', (initialOrders, initialSearch = '') => ({
    orders: initialOrders,
    search: initialSearch,
    dateFilter: 'semua',
    typeFilter: 'semua',
    edit: { id: null, code: '', items: '', total: 0, type: '', payment: '', customer: '' },

    get filteredOrders() {
        const q = this.search.trim().toLowerCase();

        return this.orders.filter((item) => {
            const matchesSearch =
                !q ||
                item.code.toLowerCase().includes(q) ||
                item.items.toLowerCase().includes(q) ||
                item.customer.toLowerCase().includes(q);

            const matchesDate = this.dateFilter === 'semua' || item.dateGroup === this.dateFilter;
            const matchesType = this.typeFilter === 'semua' || item.type === this.typeFilter;

            return matchesSearch && matchesDate && matchesType;
        });
    },

    get total() {
        return this.filteredOrders.reduce((sum, item) => sum + Number(item.total), 0);
    },

    rupiah(value) {
        return formatRupiah(value);
    },

    startEdit(order) {
        this.edit = { ...order };
        this.$dispatch('open-modal', 'edit-order');
    },

    saveEdit() {
        const order = this.orders.find((item) => item.id === this.edit.id);

        if (!order) {
            return;
        }

        order.items = this.edit.items;
        order.total = Math.max(0, Number(this.edit.total) || 0);
        order.type = this.edit.type;
        order.payment = this.edit.payment;
        order.customer = this.edit.customer || 'Tanpa nama';

        this.$dispatch('close-modal');
        this.$dispatch('toast', { message: `Order ${order.code} diperbarui.` });
    },

    remove(order) {
        if (!window.confirm(`Hapus order ${order.code}?`)) {
            return;
        }

        this.orders = this.orders.filter((item) => item.id !== order.id);
        this.$dispatch('toast', { message: `Order ${order.code} dihapus.` });
    },

    addOrder(order) {
        this.orders.unshift(order);
    },

    resetFilters() {
        this.search = '';
        this.dateFilter = 'semua';
        this.typeFilter = 'semua';
    },
}));

/*
 * Form order server-side: item dinamis, total hanya untuk pratinjau.
 * Harga dan total final tetap dihitung ulang oleh OrderService.
 */
Alpine.data('orderItemsForm', (products, initialItems = [], initialPreorder = false) => ({
    products,
    items: (initialItems.length ? initialItems : [{ product_id: products[0]?.id ?? null, qty: 1 }])
        .map((item, index) => ({ ...item, key: `${Date.now()}-${index}` })),
    preorder: Boolean(initialPreorder),
    nextKey: Date.now(),

    get total() {
        return this.items.reduce((sum, item) => {
            const product = this.products.find((row) => Number(row.id) === Number(item.product_id));

            return sum + (Number(product?.harga) || 0) * (Number(item.qty) || 0);
        }, 0);
    },

    rupiah(value) {
        return formatRupiah(value);
    },

    addItem() {
        this.items.push({
            key: `baru-${this.nextKey++}`,
            product_id: this.products[0]?.id ?? null,
            qty: 1,
        });
    },

    removeItem(index) {
        this.items.splice(index, 1);

        if (this.items.length === 0) {
            this.addItem();
        }
    },
}));

/*
 * Form Tambah Order cepat (+ Tambah Order).
 */
Alpine.data('quickOrder', (products) => ({
    products,
    productId: products[0].id,
    qty: 1,
    type: 'Makan di tempat',
    payment: 'Tunai',
    customer: '',
    preorder: false,
    pickup: '',
    error: '',

    get product() {
        return this.products.find((item) => item.id === this.productId) ?? this.products[0];
    },

    get total() {
        return this.product.price * this.qty;
    },

    rupiah(value) {
        return formatRupiah(value);
    },

    pick(id) {
        this.productId = id;
    },

    increment() {
        this.qty = Math.min(99, this.qty + 1);
    },

    decrement() {
        this.qty = Math.max(1, this.qty - 1);
    },

    submit() {
        this.error = '';

        if (this.preorder && !this.pickup) {
            this.error = 'Tanggal pengambilan wajib diisi untuk pre-order.';

            return;
        }

        const randomNum = Math.floor(40 + Math.random() * 59);

        const order = {
            id: `baru-${Date.now()}`,
            code: `#BL-${String(randomNum).padStart(3, '0')}`,
            items: `${this.product.name} ×${this.qty}`,
            qty: this.qty,
            price: this.product.price,
            total: this.total,
            type: this.type,
            payment: this.payment,
            customer: this.customer || 'Pelanggan Umum',
            time: 'Baru saja',
            dateLabel: 'Hari ini',
            dateGroup: 'hari_ini',
            preorder: this.preorder,
            pickup: this.pickup,
        };

        this.$dispatch('order-added', order);
        this.$dispatch('close-modal');
        this.$dispatch('toast', { message: `Order ${order.code} berhasil ditambahkan.` });

        this.qty = 1;
        this.customer = '';
        this.preorder = false;
        this.pickup = '';
        this.error = '';
    },
}));

/*
 * Halaman Upload Nota (OCR): seret-lepas, pilih file (JPG/PNG/PDF), status proses, dan review.
 */
Alpine.data('notaUpload', (options) => ({
    stage: 'idle',
    progress: 0,
    fileName: '',
    fileType: '',
    dragging: false,
    timer: null,
    reviewUrl: options.reviewUrl ?? '',
    storeUrl: options.storeUrl,
    contohUrl: options.contohUrl,
    csrf: options.csrf,
    jumlahBaris: 0,
    pesan: '',
    gagal: false,

    simpanPreview(file) {
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = () => {
                try {
                    sessionStorage.setItem('bebek_ocr_preview', String(reader.result));
                    sessionStorage.setItem('bebek_ocr_filename', file.name);
                } catch {
                    // Abaikan jika file terlalu besar untuk sessionStorage
                }
            };
            reader.readAsDataURL(file);
        } else {
            sessionStorage.removeItem('bebek_ocr_preview');
            sessionStorage.setItem('bebek_ocr_filename', file.name);
        }
    },

    mulaiAnimasi(nama, tipe = 'image/jpeg') {
        this.fileName = nama;
        this.fileType = tipe;
        this.stage = 'uploading';
        this.progress = 18;
        this.pesan = '';
        this.gagal = false;
        this.jumlahBaris = 0;

        clearInterval(this.timer);
        this.timer = setInterval(() => {
            if (this.stage === 'done') {
                return;
            }

            this.progress = Math.min(90, this.progress + 7);

            if (this.progress >= 45 && this.progress < 80) {
                this.stage = 'reading';
            } else if (this.progress >= 80) {
                this.stage = 'matching';
            }
        }, 350);
    },

    async kirim(file) {
        this.simpanPreview(file);
        this.mulaiAnimasi(file.name, file.type);

        const form = new FormData();
        form.append('berkas', file);

        await this.kirimKe(this.storeUrl, form, file.name);
    },

    async kirimKe(url, body, nama) {
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': this.csrf,
                    Accept: 'application/json',
                },
                body,
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const pesanValidasi = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                throw new Error(pesanValidasi || data.message || 'Nota gagal diproses.');
            }

            clearInterval(this.timer);
            this.progress = 100;
            this.stage = 'done';
            this.reviewUrl = data.review_url;
            this.jumlahBaris = Number(data.jumlah_baris) || 0;
            this.pesan = data.status === 'failed' && data.error ? data.error : (data.pesan || '');
            this.gagal = data.status === 'failed';

            if (data.review_url) {
                const id = String(data.review_url).split('/').filter(Boolean).pop();

                if (id) {
                    sessionStorage.setItem('bebek_ocr_upload', id);
                }
            }
        } catch (error) {
            clearInterval(this.timer);
            this.stage = 'idle';
            this.progress = 0;
            this.fileName = nama;
            this.gagal = true;
            this.pesan = error.message;
        }
    },

    pick(event) {
        const file = event.target.files?.[0];
        event.target.value = '';

        if (!file) {
            return;
        }

        this.kirim(file);
    },

    handleDrop(event) {
        this.dragging = false;
        const file = event.dataTransfer?.files?.[0];

        if (!file) {
            return;
        }

        this.kirim(file);
    },

    async useSample() {
        sessionStorage.removeItem('bebek_ocr_preview');
        sessionStorage.setItem('bebek_ocr_filename', 'nota-contoh.jpg');
        this.mulaiAnimasi('nota-contoh.jpg', 'image/jpeg');
        await this.kirimKe(this.contohUrl, null, 'nota-contoh.jpg');
    },

    reset() {
        clearInterval(this.timer);
        this.stage = 'idle';
        this.progress = 0;
        this.fileName = '';
        this.pesan = '';
        this.gagal = false;
    },
}));

/*
 * Halaman Review Nota OCR (2 kolom: pratinjau di kiri, tabel edit hasil bacaan di kanan).
 */
Alpine.data('notaReview', (initialRows, ordersUrl, saveUrl, csrf, tanggal, orderTypes, products, previewUrl, pdf, defaultFileName, uploadId, defaultCustomer) => ({
    rows: initialRows,
    orderType: orderTypes.takeaway ? 'takeaway' : (Object.keys(orderTypes)[0] || 'takeaway'),
    payment: 'Tunai',
    customer: defaultCustomer || 'Nota Kertas #18',
    products,
    pdf,
    previewDataUrl: String(uploadId || '') === sessionStorage.getItem('bebek_ocr_upload')
        ? (sessionStorage.getItem('bebek_ocr_preview') || previewUrl || '')
        : (previewUrl || ''),
    fileName: String(uploadId || '') === sessionStorage.getItem('bebek_ocr_upload')
        ? (sessionStorage.getItem('bebek_ocr_filename') || defaultFileName || 'nota.jpg')
        : (defaultFileName || 'nota.jpg'),
    ordersUrl,

    get menuChoices() {
        return this.products.map((product) => product.nama);
    },

    get uncertainCount() {
        return this.rows.filter((row) => row.uncertain).length;
    },

    get total() {
        return this.rows.reduce((sum, row) => sum + (Number(row.qty) || 0) * (Number(row.price) || 0), 0);
    },

    rupiah(value) {
        return formatRupiah(value);
    },

    markVerified(row) {
        row.uncertain = false;
    },

    addRow() {
        const product = this.products[0];

        this.rows.push({
            id: Date.now(),
            name: product?.nama ?? '',
            ocr_name: '',
            qty: 1,
            price: Number(product?.harga) || 0,
            uncertain: false,
            note: 'Ditambahkan manual',
        });
    },

    removeRow(id) {
        this.rows = this.rows.filter((row) => row.id !== id);
    },

    saveAsOrder() {
        if (!saveUrl) {
            this.$dispatch('toast', { message: 'Unggah foto nota terlebih dahulu sebelum menyimpan order.' });

            return;
        }

        if (this.rows.length === 0) {
            this.$dispatch('toast', { message: 'Tambahkan minimal satu baris menu sebelum menyimpan.' });

            return;
        }

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = saveUrl;

        const tambah = (name, value) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        };

        tambah('_token', csrf);
        tambah('tanggal', tanggal);
        tambah('tipe', this.orderType);
        tambah('metode_bayar', this.payment);
        tambah('pelanggan', this.customer);

        this.rows.forEach((row, index) => {
            tambah(`items[${index}][name]`, row.name);
            tambah(`items[${index}][ocr_name]`, row.ocr_name || '');
            tambah(`items[${index}][qty]`, Number(row.qty) || 1);
        });

        document.body.appendChild(form);
        form.submit();
    },
}));

/*
 * Halaman Stok: pratinjau sisa real-time dari form server-side.
 * Angka final tetap dihitung ulang oleh StockService saat disimpan.
 */
Alpine.data('stockPage', (initial) => ({
    form: initial.form,
    rekap: initial.rekap,
    latest: initial.latest,

    get sold() {
        const row = this.rekap.find((item) => item.tanggal === this.form.tanggal);

        return Math.max(0, Number(row?.terjual) || 0);
    },

    get remaining() {
        const initialStock = Math.max(0, Number(this.form.stok_awal) || 0);
        const wasted = Math.max(0, Number(this.form.terbuang) || 0);

        return Math.max(0, initialStock - wasted - this.sold);
    },

    get remainingPct() {
        const init = Number(this.latest?.initial) || 1;

        return Math.round(((Number(this.latest?.remaining) || 0) / init) * 100);
    },

    get isLowStock() {
        return Number(this.latest?.initial) > 0 && this.remainingPct <= 20;
    },
}));

/*
 * Tombol "Perbarui lokasi" di dashboard. Geolocation hanya dipanggil setelah
 * admin menekan tombol, tidak pernah otomatis saat halaman dibuka.
 */
Alpine.data('locationPanel', () => ({
    memuat: false,
    gagal: false,
    pesan: '',

    update(form) {
        if (!navigator.geolocation) {
            this.gagal = true;
            this.pesan = 'Browser tidak mendukung pengambilan lokasi. Sistem memakai lokasi tersimpan atau bawaan.';

            return;
        }

        this.memuat = true;
        this.gagal = false;
        this.pesan = 'Meminta izin lokasi…';

        navigator.geolocation.getCurrentPosition(
            (position) => {
                form.elements.latitude.value = position.coords.latitude.toFixed(6);
                form.elements.longitude.value = position.coords.longitude.toFixed(6);
                form.submit();
            },
            (error) => {
                this.memuat = false;
                this.gagal = true;
                this.pesan = error.code === error.PERMISSION_DENIED
                    ? 'Izin lokasi ditolak. Sistem memakai lokasi tersimpan atau bawaan.'
                    : 'Lokasi gagal diambil. Sistem memakai lokasi tersimpan atau bawaan.';
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 },
        );
    },
}));

/*
 * Halaman Prediksi: pilih mode Hemat / Seimbang / Aman, ubah angka, dan faktor penyebab.
 */
Alpine.data('predictionPage', () => ({
    mode: 'seimbang',
    modes: {
        hemat: { label: 'Hemat', target: 40, min: 37, max: 43, buffer: 1, desc: 'Minim risiko sisa, cocok jika stok bahan terbatas.' },
        seimbang: { label: 'Seimbang', target: 44, min: 40, max: 48, buffer: 3, desc: 'Seimbang antara potensi habis dan risiko sisa.' },
        aman: { label: 'Aman', target: 48, min: 44, max: 52, buffer: 6, desc: 'Stok longgar agar tidak menolak order saat ramai.' },
    },
    manualOverride: null,
    draftTarget: 44,

    get current() {
        const base = this.modes[this.mode];

        if (this.manualOverride !== null) {
            return {
                ...base,
                target: this.manualOverride,
                min: Math.max(5, this.manualOverride - 4),
                max: this.manualOverride + 4,
                statusLabel: 'Diubah manual',
            };
        }

        return { ...base, statusLabel: 'Prediksi awal' };
    },

    selectMode(key) {
        this.mode = key;
        this.manualOverride = null;
        this.$dispatch('toast', { message: `Mode prediksi diubah ke ${this.modes[key].label}.` });
    },

    openEdit() {
        this.draftTarget = this.current.target;
        this.$dispatch('open-modal', 'edit-prediction-page');
    },

    saveTarget() {
        this.manualOverride = Math.max(10, Math.min(300, Number(this.draftTarget) || this.current.target));
        this.$dispatch('close-modal');
        this.$dispatch('toast', { message: `Angka masak besok disesuaikan ke ${this.manualOverride} ekor.` });
    },
}));

/*
 * Halaman Pengaturan: tab Usaha, Prediksi, dan Produk (CRUD produk).
 */
Alpine.data('settingsPage', (initialProducts, initialEvents) => ({
    tab: 'usaha',
    business: {
        name: 'Bebek Songkem Haji Ahmad',
        location: 'Jl. Kaliurang KM 7, Sleman, Yogyakarta',
        weekdayHours: '10.00 – 22.00',
        weekendHours: '09.00 – 23.00',
        whatsapp: '0812-3456-7890',
    },
    prediction: {
        riskMode: 'seimbang',
        lowStockThreshold: 20,
    },
    events: initialEvents,
    newEvent: { date: '', name: '', impact: '+15%' },
    products: initialProducts,
    productForm: { id: null, name: '', price: 35000, unit: 'porsi', portionsPerDuck: 4 },
    editingProduct: false,

    rupiah(value) {
        return formatRupiah(value);
    },

    saveBusiness() {
        this.$dispatch('toast', { message: 'Pengaturan usaha berhasil disimpan.' });
    },

    savePredictionSettings() {
        this.$dispatch('toast', { message: 'Preferensi mode prediksi disimpan.' });
    },

    addEvent() {
        if (!this.newEvent.date || !this.newEvent.name) {
            return;
        }

        this.events.push({ id: Date.now(), ...this.newEvent });
        this.newEvent = { date: '', name: '', impact: '+15%' };
        this.$dispatch('toast', { message: 'Hari libur/event ditambahkan.' });
    },

    removeEvent(id) {
        this.events = this.events.filter((item) => item.id !== id);
    },

    openNewProduct() {
        this.editingProduct = false;
        this.productForm = { id: null, name: '', price: 35000, unit: 'porsi', portionsPerDuck: 4 };
        this.$dispatch('open-modal', 'product-modal');
    },

    editProduct(product) {
        this.editingProduct = true;
        this.productForm = { ...product };
        this.$dispatch('open-modal', 'product-modal');
    },

    saveProduct() {
        if (!this.productForm.name.trim()) {
            return;
        }

        if (this.editingProduct) {
            const idx = this.products.findIndex((p) => p.id === this.productForm.id);
            if (idx !== -1) {
                this.products[idx] = { ...this.productForm };
            }
            this.$dispatch('toast', { message: `Produk "${this.productForm.name}" diperbarui.` });
        } else {
            this.products.push({ ...this.productForm, id: Date.now() });
            this.$dispatch('toast', { message: `Produk "${this.productForm.name}" ditambahkan.` });
        }

        this.$dispatch('close-modal');
    },

    removeProduct(product) {
        if (!window.confirm(`Hapus produk "${product.name}"?`)) {
            return;
        }

        this.products = this.products.filter((p) => p.id !== product.id);
        this.$dispatch('toast', { message: `Produk "${product.name}" dihapus.` });
    },
}));

Alpine.start();
