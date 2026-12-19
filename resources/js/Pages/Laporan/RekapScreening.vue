<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatDateToLocalString } from '@/utils/date';
import Button from 'primevue/button';
import DatePicker from 'primevue/datepicker';
import Select from 'primevue/select';
import InputText from 'primevue/inputtext';
import InputGroup from 'primevue/inputgroup';
import InputGroupAddon from 'primevue/inputgroupaddon';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import Chart from 'primevue/chart';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import { useToast } from 'primevue/usetoast';
import Swal from 'sweetalert2';
import XLSX from 'xlsx-js-style';

interface MetricStat {
    value: number | null;
    min: number | null;
    max: number | null;
    count: number;
}

interface ImtStat extends MetricStat {
    category: string;
}

interface TekananDarahStat {
    sistolik: number | null;
    diastolik: number | null;
    formatted: string | null;
    min_sistolik: number | null;
    max_sistolik: number | null;
    min_diastolik: number | null;
    max_diastolik: number | null;
    count: number;
    category: string;
}

interface GulaDarahStat extends MetricStat {
    puasa_avg: number | null;
    puasa_count: number;
    sewaktu_avg: number | null;
    sewaktu_count: number;
}

interface AveragesData {
    imt: ImtStat;
    tinggi_badan: MetricStat;
    berat_badan: MetricStat;
    tekanan_darah: TekananDarahStat;
    lingkar_perut: MetricStat;
    gula_darah: GulaDarahStat;
    kolesterol: MetricStat;
    asam_urat: MetricStat;
    hemoglobin: MetricStat;
    nadi: MetricStat;
    suhu: MetricStat;
    respirasi: MetricStat;
}

interface TipePasienRow {
    tipe: string;
    label: string;
    total_screening: number;
    total_pasien: number;
    laki_laki: number;
    perempuan: number;
    persen_dari_total: number;
    persen_abnormal: number;
    averages: AveragesData;
}

interface TrendItem {
    key: string;
    label: string;
    total_screening: number;
    total_pasien: number;
    persen_abnormal: number;
    avg_imt: number | null;
    avg_sistolik: number | null;
    avg_diastolik: number | null;
    avg_lingkar_perut: number | null;
    avg_gula_darah: number | null;
    avg_kolesterol: number | null;
    avg_asam_urat: number | null;
    avg_hemoglobin: number | null;
}

interface PasienOption {
    id: number;
    nomor_rm: string;
    nama: string;
    nik: string | null;
    tipe_pasien: string;
    email: string | null;
    jenis_kelamin: string;
    umur: number | null;
    fakultas: string | null;
    prodi: string | null;
    screening_count: number;
    last_screening_at: string | null;
}

interface CompareStat {
    first: number | null;
    latest: number | null;
    delta: number | null;
    delta_label: string;
}

interface BpCompareStat {
    first: string | null;
    latest: string | null;
    delta_sys: number | null;
    delta_dia: number | null;
    delta_label: string;
}

interface PasienHistoryItem {
    id: number;
    nomor_kunjungan: string;
    tanggal_label: string;
    tinggi_badan: number | null;
    berat_badan: number | null;
    imt: number | null;
    imt_category: string;
    imt_critical: boolean;
    lingkar_perut: number | null;
    lp_status: string;
    lp_critical: boolean;
    tekanan_darah: string | null;
    sistolik: number | null;
    diastolik: number | null;
    td_category: string;
    td_critical: boolean;
    gula_darah: number | null;
    jenis_gula_darah: string | null;
    gd_category: string;
    gd_critical: boolean;
    kolesterol: number | null;
    kolesterol_category: string;
    kolesterol_critical: boolean;
    asam_urat: number | null;
    au_category: string;
    au_critical: boolean;
    hemoglobin: number | null;
    hb_category: string;
    hb_critical: boolean;
    nadi: number | null;
    suhu: number | null;
    respirasi: number | null;
    tindak_lanjut: string | null;
    tindak_lanjut_label: string;
    keterangan: string | null;
}

interface PasienTrendItem {
    label: string;
    imt: number | null;
    sistolik: number | null;
    diastolik: number | null;
    lingkar_perut: number | null;
    gula_darah: number | null;
    kolesterol: number | null;
    asam_urat: number | null;
    hemoglobin: number | null;
}

interface PasienRekapData {
    pasien: {
        id: number;
        nomor_rm: string;
        nama: string;
        nik: string | null;
        jenis_kelamin: string;
        umur: number | null;
        tipe_pasien: string;
        tipe_pasien_label: string;
        fakultas: string | null;
        prodi: string | null;
        email: string | null;
    };
    summary: {
        total_screening: number;
        total_pasien: number;
        total_terukur: number;
        laki_laki: number;
        perempuan: number;
        rata_rata_umur: number | null;
        total_abnormal: number;
        persen_abnormal: number;
    };
    averages: AveragesData;
    comparison: {
        imt: CompareStat;
        tekanan_darah: BpCompareStat;
        lingkar_perut: CompareStat;
        gula_darah: CompareStat;
        kolesterol: CompareStat;
        asam_urat: CompareStat;
        hemoglobin: CompareStat;
    };
    trends: PasienTrendItem[];
    history: PasienHistoryItem[];
    filters: {
        start_date: string;
        end_date: string;
    };
}

interface Props {
    mode: 'keseluruhan' | 'pasien';
    summary: {
        total_screening: number;
        total_pasien: number;
        total_terukur: number;
        laki_laki: number;
        perempuan: number;
        rata_rata_umur: number | null;
        total_abnormal: number;
        persen_abnormal: number;
    };
    averages: AveragesData;
    distributions: {
        imt: Record<string, number>;
        tekanan_darah: Record<string, number>;
        lingkar_perut: Record<string, number>;
        gula_darah: Record<string, number>;
        kolesterol: Record<string, number>;
        asam_urat: Record<string, number>;
        hemoglobin: Record<string, number>;
        tindak_lanjut: Record<string, number>;
    };
    byTipePasien: TipePasienRow[];
    trends: TrendItem[];
    granularity: 'harian' | 'mingguan' | 'bulanan';
    filters: {
        start_date: string;
        end_date: string;
        tipe_pasien: string;
        pasien_id: number | null;
    };
    tipePasienLabel: string;
    pasienOptions: PasienOption[];
    pasienRekap: PasienRekapData | null;
}

const props = defineProps<Props>();
const toast = useToast();

const parseLocalDate = (ymd: string): Date => {
    const parts = ymd.split('-').map(Number);
    if (parts.length === 3 && !parts.some(isNaN)) {
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }
    return new Date(ymd);
};

const activeMode = ref<'keseluruhan' | 'pasien'>(props.mode || 'keseluruhan');
const startDate = ref<Date>(parseLocalDate(props.filters.start_date));
const endDate = ref<Date>(parseLocalDate(props.filters.end_date));
const tipePasien = ref<string>(props.filters.tipe_pasien || 'semua');
const selectedPasienId = ref<number | null>(props.filters.pasien_id ?? null);

watch(
    () => [props.mode, props.filters] as const,
    ([newMode, newFilters]) => {
        activeMode.value = newMode || 'keseluruhan';
        startDate.value = parseLocalDate(newFilters.start_date);
        endDate.value = parseLocalDate(newFilters.end_date);
        tipePasien.value = newFilters.tipe_pasien || 'semua';
        selectedPasienId.value = newFilters.pasien_id ?? null;
    },
    { deep: true }
);

const tipePasienOptions = [
    { label: 'Semua Jenis Pasien', value: 'semua' },
    { label: 'Mahasiswa', value: 'mahasiswa' },
    { label: 'Dosen', value: 'dosen' },
    { label: 'Tendik', value: 'tendik' },
    { label: 'Umum', value: 'umum' },
];

const tipeLabelMap: Record<string, string> = {
    mahasiswa: 'Mahasiswa',
    dosen: 'Dosen',
    tendik: 'Tendik',
    umum: 'Umum',
};

const formattedPasienOptions = computed(() =>
    props.pasienOptions.map((p) => ({
        ...p,
        searchLabel: `${p.nama} - ${p.nomor_rm} (${tipeLabelMap[p.tipe_pasien] || p.tipe_pasien})${p.nik ? ' - ' + p.nik : ''}`,
        tipeLabel: tipeLabelMap[p.tipe_pasien] || p.tipe_pasien,
    }))
);

// State filter, search, dan sort untuk daftar pilih pasien
const pasienSearch = ref('');
const pasienFilterTipe = ref('semua');
const pasienFilterGender = ref('semua');
const pasienSort = ref('last_desc');

const pasienGenderOptions = [
    { label: 'Semua J.K', value: 'semua' },
    { label: 'Laki-laki', value: 'L' },
    { label: 'Perempuan', value: 'P' },
];

const pasienSortOptions = [
    { label: 'Screening Terbaru', value: 'last_desc' },
    { label: 'Screening Terbanyak', value: 'count_desc' },
    { label: 'Nama: A-Z', value: 'nama_asc' },
    { label: 'Nama: Z-A', value: 'nama_desc' },
    { label: 'No. RM: Terbaru', value: 'rm_desc' },
    { label: 'No. RM: Terlama', value: 'rm_asc' },
];

const filteredPasienDirectory = computed(() => {
    let list = [...formattedPasienOptions.value];

    if (pasienSearch.value.trim()) {
        const term = pasienSearch.value.trim().toLowerCase();
        list = list.filter(
            (p) =>
                p.nama.toLowerCase().includes(term) ||
                p.nomor_rm.toLowerCase().includes(term) ||
                (p.nik && p.nik.toLowerCase().includes(term)) ||
                (p.email && p.email.toLowerCase().includes(term)) ||
                (p.fakultas && p.fakultas.toLowerCase().includes(term))
        );
    }

    if (pasienFilterTipe.value !== 'semua') {
        list = list.filter((p) => p.tipe_pasien === pasienFilterTipe.value);
    }

    if (pasienFilterGender.value !== 'semua') {
        list = list.filter((p) => p.jenis_kelamin === pasienFilterGender.value);
    }

    list.sort((a, b) => {
        switch (pasienSort.value) {
            case 'nama_asc':
                return a.nama.localeCompare(b.nama, 'id');
            case 'nama_desc':
                return b.nama.localeCompare(a.nama, 'id');
            case 'count_desc':
                return b.screening_count - a.screening_count || a.nama.localeCompare(b.nama, 'id');
            case 'rm_asc':
                return a.nomor_rm.localeCompare(b.nomor_rm, 'id');
            case 'rm_desc':
                return b.nomor_rm.localeCompare(a.nomor_rm, 'id');
            case 'last_desc':
            default: {
                const ta = a.last_screening_at ? new Date(a.last_screening_at).getTime() : 0;
                const tb = b.last_screening_at ? new Date(b.last_screening_at).getTime() : 0;
                return tb - ta || a.nama.localeCompare(b.nama, 'id');
            }
        }
    });

    return list;
});

const selectPasienFromList = (pasienId: number) => {
    selectedPasienId.value = pasienId;
    visitWithParams({ mode: 'pasien', pasienId });
};

const clearSelectedPasien = () => {
    selectedPasienId.value = null;
    visitWithParams({ mode: 'pasien', pasienId: null });
};

const formatLastScreening = (dateStr: string | null) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

const getTipeSeverity = (tipe: string): 'info' | 'success' | 'warn' | 'secondary' => {
    const map: Record<string, 'info' | 'success' | 'warn' | 'secondary'> = {
        mahasiswa: 'info',
        dosen: 'success',
        tendik: 'warn',
        umum: 'secondary',
    };
    return map[tipe] || 'secondary';
};

const visitWithParams = (params: {
    mode?: 'keseluruhan' | 'pasien';
    tipe?: string;
    pasienId?: number | null;
}) => {
    const modeToUse = params.mode ?? activeMode.value;
    const query: Record<string, string | number | null> = {
        mode: modeToUse,
        start_date: formatDateToLocalString(startDate.value),
        end_date: formatDateToLocalString(endDate.value),
    };

    if (modeToUse === 'keseluruhan') {
        query.tipe_pasien = params.tipe !== undefined ? params.tipe : tipePasien.value;
    } else {
        const pid = params.pasienId !== undefined ? params.pasienId : selectedPasienId.value;
        if (pid) {
            query.pasien_id = pid;
        }
    }

    router.get(route('laporan.rekap-screening'), query, {
        preserveState: true,
        preserveScroll: true,
    });
};

const onModeChange = (val: string | number) => {
    const nextMode = val === 'pasien' ? 'pasien' : 'keseluruhan';
    activeMode.value = nextMode;
    visitWithParams({ mode: nextMode });
};

const applyFilter = (overrideTipe?: string) => {
    if (overrideTipe !== undefined) {
        tipePasien.value = overrideTipe;
    }
    visitWithParams({ mode: 'keseluruhan', tipe: tipePasien.value });
};

const applyPasienFilter = () => {
    visitWithParams({ mode: 'pasien', pasienId: selectedPasienId.value });
};

const resetFilter = () => {
    const now = new Date();
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
    startDate.value = firstDay;
    endDate.value = now;
    if (activeMode.value === 'keseluruhan') {
        tipePasien.value = 'semua';
        visitWithParams({ mode: 'keseluruhan', tipe: 'semua' });
    } else {
        visitWithParams({ mode: 'pasien', pasienId: selectedPasienId.value });
    }
};

const downloadPdf = () => {
    if (activeMode.value === 'pasien') {
        if (!props.pasienRekap) {
            toast.add({ severity: 'warn', summary: 'Pilih Pasien', detail: 'Silakan pilih pasien terlebih dahulu.', life: 3000 });
            return;
        }
        window.open(
            route('laporan.rekap-screening.pdf', {
                mode: 'pasien',
                pasien_id: props.pasienRekap.pasien.id,
                start_date: formatDateToLocalString(startDate.value),
                end_date: formatDateToLocalString(endDate.value),
            }),
            '_blank'
        );
        return;
    }

    window.open(
        route('laporan.rekap-screening.pdf', {
            mode: 'keseluruhan',
            start_date: formatDateToLocalString(startDate.value),
            end_date: formatDateToLocalString(endDate.value),
            tipe_pasien: tipePasien.value,
        }),
        '_blank'
    );
};

const sendEmailToPasien = () => {
    if (!props.pasienRekap) {
        toast.add({ severity: 'warn', summary: 'Pilih Pasien', detail: 'Silakan pilih pasien terlebih dahulu.', life: 3000 });
        return;
    }

    const pasien = props.pasienRekap.pasien;
    if (!pasien.email) {
        Swal.fire({
            title: 'Email Tidak Tersedia',
            text: `Pasien ${pasien.nama} belum memiliki alamat email yang terdaftar. Silakan lengkapi email di menu Data Pasien terlebih dahulu.`,
            icon: 'warning',
            confirmButtonText: 'Mengerti',
            confirmButtonColor: '#0f766e',
        });
        return;
    }

    if (props.pasienRekap.summary.total_screening === 0) {
        Swal.fire({
            title: 'Data Screening Kosong',
            text: 'Tidak ada data screening pada periode terpilih untuk dikirim ke pasien.',
            icon: 'info',
            confirmButtonText: 'Tutup',
            confirmButtonColor: '#0f766e',
        });
        return;
    }

    const startStr = formatDateToLocalString(startDate.value) || props.filters.start_date;
    const endStr = formatDateToLocalString(endDate.value) || props.filters.end_date;

    Swal.fire({
        title: 'Kirim Rekapitulasi ke Email?',
        html: `Rekapitulasi &amp; tren screening (${props.pasienRekap.summary.total_screening} kunjungan, periode <strong>${startStr}</strong> s/d <strong>${endStr}</strong>) akan dikirim dalam format PDF ke:<br><br><strong>${pasien.email}</strong>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0f766e',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Kirim Email',
        cancelButtonText: 'Batal',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            return new Promise((resolve) => {
                router.post(
                    route('laporan.rekap-screening.send-email'),
                    {
                        pasien_id: pasien.id,
                        start_date: startStr,
                        end_date: endStr,
                    },
                    {
                        preserveScroll: true,
                        onSuccess: (page) => {
                            const flash = (page.props.flash || {}) as { success?: string; error?: string };
                            if (flash.error) {
                                toast.add({ severity: 'error', summary: 'Gagal Mengirim Email', detail: flash.error, life: 7000 });
                                resolve(false);
                            } else if (flash.success) {
                                toast.add({
                                    severity: 'success',
                                    summary: 'Berhasil',
                                    detail: flash.success,
                                    life: 4000,
                                });
                                resolve(true);
                            } else {
                                toast.add({
                                    severity: 'warn',
                                    summary: 'Status Tidak Diketahui',
                                    detail: 'Server tidak mengembalikan konfirmasi pengiriman email.',
                                    life: 5000,
                                });
                                resolve(false);
                            }
                        },
                        onError: () => {
                            toast.add({
                                severity: 'error',
                                summary: 'Gagal',
                                detail: 'Terjadi kesalahan saat mengirim email rekapitulasi.',
                                life: 4000,
                            });
                            resolve(false);
                        },
                    }
                );
            });
        },
        allowOutsideClick: () => !Swal.isLoading(),
    });
};

const styleWorksheet = (ws: XLSX.WorkSheet, bgHex = '0F766E') => {
    const range = XLSX.utils.decode_range(ws['!ref'] || 'A1');
    for (let C = range.s.c; C <= range.e.c; ++C) {
        const addr = XLSX.utils.encode_cell({ r: 0, c: C });
        if (!ws[addr]) continue;
        ws[addr].s = {
            fill: { patternType: 'solid', fgColor: { rgb: bgHex } },
            font: { name: 'Calibri', sz: 11, bold: true, color: { rgb: 'FFFFFF' } },
            alignment: { vertical: 'center', horizontal: 'center', wrapText: true },
            border: {
                top: { style: 'thin', color: { rgb: 'D1D5DB' } },
                bottom: { style: 'medium', color: { rgb: '9CA3AF' } },
                left: { style: 'thin', color: { rgb: 'D1D5DB' } },
                right: { style: 'thin', color: { rgb: 'D1D5DB' } },
            },
        };
    }
    for (let R = 1; R <= range.e.r; ++R) {
        for (let C = range.s.c; C <= range.e.c; ++C) {
            const addr = XLSX.utils.encode_cell({ r: R, c: C });
            if (!ws[addr]) continue;
            ws[addr].s = {
                font: { name: 'Calibri', sz: 10 },
                alignment: { vertical: 'center', horizontal: C === 0 ? 'left' : 'center' },
                border: {
                    top: { style: 'thin', color: { rgb: 'E5E7EB' } },
                    bottom: { style: 'thin', color: { rgb: 'E5E7EB' } },
                    left: { style: 'thin', color: { rgb: 'E5E7EB' } },
                    right: { style: 'thin', color: { rgb: 'E5E7EB' } },
                },
            };
        }
    }
};

const exportExcel = () => {
    const startStr = formatDateToLocalString(startDate.value) || props.filters.start_date;
    const endStr = formatDateToLocalString(endDate.value) || props.filters.end_date;

    if (activeMode.value === 'pasien') {
        if (!props.pasienRekap) {
            toast.add({ severity: 'warn', summary: 'Pilih Pasien', detail: 'Silakan pilih pasien terlebih dahulu.', life: 3000 });
            return;
        }
        const pr = props.pasienRekap;
        const workbook = XLSX.utils.book_new();

        const summaryRows = [
            {
                Parameter: 'Indeks Massa Tubuh (IMT)',
                'Rata-rata': pr.averages.imt.value !== null ? `${pr.averages.imt.value} kg/m2` : '-',
                'Hasil Pertama': pr.comparison.imt.first ?? '-',
                'Hasil Terakhir': pr.comparison.imt.latest ?? '-',
                Perubahan: pr.comparison.imt.delta_label,
                Keterangan: pr.averages.imt.category,
            },
            {
                Parameter: 'Tekanan Darah (mmHg)',
                'Rata-rata': pr.averages.tekanan_darah.formatted ?? '-',
                'Hasil Pertama': pr.comparison.tekanan_darah.first ?? '-',
                'Hasil Terakhir': pr.comparison.tekanan_darah.latest ?? '-',
                Perubahan: pr.comparison.tekanan_darah.delta_label,
                Keterangan: pr.averages.tekanan_darah.category,
            },
            {
                Parameter: 'Lingkar Perut (cm)',
                'Rata-rata': pr.averages.lingkar_perut.value ?? '-',
                'Hasil Pertama': pr.comparison.lingkar_perut.first ?? '-',
                'Hasil Terakhir': pr.comparison.lingkar_perut.latest ?? '-',
                Perubahan: pr.comparison.lingkar_perut.delta_label,
                Keterangan: 'Normal L <= 90, P <= 80 cm',
            },
            {
                Parameter: 'Gula Darah (mg/dL)',
                'Rata-rata': pr.averages.gula_darah.value ?? '-',
                'Hasil Pertama': pr.comparison.gula_darah.first ?? '-',
                'Hasil Terakhir': pr.comparison.gula_darah.latest ?? '-',
                Perubahan: pr.comparison.gula_darah.delta_label,
                Keterangan: 'GDP <= 120, GDS <= 200',
            },
            {
                Parameter: 'Kolesterol (mg/dL)',
                'Rata-rata': pr.averages.kolesterol.value ?? '-',
                'Hasil Pertama': pr.comparison.kolesterol.first ?? '-',
                'Hasil Terakhir': pr.comparison.kolesterol.latest ?? '-',
                Perubahan: pr.comparison.kolesterol.delta_label,
                Keterangan: 'Normal <= 200 mg/dL',
            },
            {
                Parameter: 'Asam Urat (mg/dL)',
                'Rata-rata': pr.averages.asam_urat.value ?? '-',
                'Hasil Pertama': pr.comparison.asam_urat.first ?? '-',
                'Hasil Terakhir': pr.comparison.asam_urat.latest ?? '-',
                Perubahan: pr.comparison.asam_urat.delta_label,
                Keterangan: 'Normal L <= 7, P <= 6 mg/dL',
            },
            {
                Parameter: 'Hemoglobin (g/dL)',
                'Rata-rata': pr.averages.hemoglobin.value ?? '-',
                'Hasil Pertama': pr.comparison.hemoglobin.first ?? '-',
                'Hasil Terakhir': pr.comparison.hemoglobin.latest ?? '-',
                Perubahan: pr.comparison.hemoglobin.delta_label,
                Keterangan: 'Normal >= 12 g/dL',
            },
        ];
        const wsSummary = XLSX.utils.json_to_sheet(summaryRows);
        styleWorksheet(wsSummary, '0F766E');
        wsSummary['!cols'] = [{ wch: 28 }, { wch: 16 }, { wch: 16 }, { wch: 16 }, { wch: 16 }, { wch: 30 }];
        XLSX.utils.book_append_sheet(workbook, wsSummary, 'Ringkasan Pasien');

        if (pr.history.length > 0) {
            const historyRows = pr.history.map((h, i) => ({
                No: i + 1,
                Tanggal: h.tanggal_label,
                'No. Kunjungan': h.nomor_kunjungan,
                'TB (cm)': h.tinggi_badan ?? '-',
                'BB (kg)': h.berat_badan ?? '-',
                IMT: h.imt ?? '-',
                'Kategori IMT': h.imt_category,
                'Lingkar Perut (cm)': h.lingkar_perut ?? '-',
                'Status LP': h.lp_status,
                'Tekanan Darah': h.tekanan_darah ?? '-',
                'Kategori TD': h.td_category,
                'Gula Darah': h.gula_darah ?? '-',
                'Kategori GD': h.gd_category,
                Kolesterol: h.kolesterol ?? '-',
                'Kategori Kolesterol': h.kolesterol_category,
                'Asam Urat': h.asam_urat ?? '-',
                'Kategori Asam Urat': h.au_category,
                Hemoglobin: h.hemoglobin ?? '-',
                'Kategori Hb': h.hb_category,
                'Tindak Lanjut': h.tindak_lanjut_label,
                Keterangan: h.keterangan || '-',
            }));
            const wsHist = XLSX.utils.json_to_sheet(historyRows);
            styleWorksheet(wsHist, '0369A1');
            wsHist['!cols'] = Array(21).fill({ wch: 16 });
            XLSX.utils.book_append_sheet(workbook, wsHist, 'Riwayat Screening');
        }

        const safeName = pr.pasien.nama.replace(/[^A-Za-z0-9_-]/g, '_');
        XLSX.writeFile(workbook, `Rekapitulasi_Screening_${safeName}_${startStr}_sampai_${endStr}.xlsx`);
        return;
    }

    const workbook = XLSX.utils.book_new();

    const avgRows = [
        {
            Parameter: 'Indeks Massa Tubuh (IMT)',
            'Rata-rata': props.averages.imt.value !== null ? `${props.averages.imt.value} kg/m2` : '-',
            Minimum: props.averages.imt.min ?? '-',
            Maksimum: props.averages.imt.max ?? '-',
            'Jumlah Data': props.averages.imt.count,
            Keterangan: props.averages.imt.category,
        },
        {
            Parameter: 'Tinggi Badan',
            'Rata-rata': props.averages.tinggi_badan.value !== null ? `${props.averages.tinggi_badan.value} cm` : '-',
            Minimum: props.averages.tinggi_badan.min ?? '-',
            Maksimum: props.averages.tinggi_badan.max ?? '-',
            'Jumlah Data': props.averages.tinggi_badan.count,
            Keterangan: '-',
        },
        {
            Parameter: 'Berat Badan',
            'Rata-rata': props.averages.berat_badan.value !== null ? `${props.averages.berat_badan.value} kg` : '-',
            Minimum: props.averages.berat_badan.min ?? '-',
            Maksimum: props.averages.berat_badan.max ?? '-',
            'Jumlah Data': props.averages.berat_badan.count,
            Keterangan: '-',
        },
        {
            Parameter: 'Tekanan Darah (Sistolik/Diastolik)',
            'Rata-rata': props.averages.tekanan_darah.formatted ? `${props.averages.tekanan_darah.formatted} mmHg` : '-',
            Minimum: props.averages.tekanan_darah.count > 0 ? `${props.averages.tekanan_darah.min_sistolik}/${props.averages.tekanan_darah.min_diastolik}` : '-',
            Maksimum: props.averages.tekanan_darah.count > 0 ? `${props.averages.tekanan_darah.max_sistolik}/${props.averages.tekanan_darah.max_diastolik}` : '-',
            'Jumlah Data': props.averages.tekanan_darah.count,
            Keterangan: props.averages.tekanan_darah.category,
        },
        {
            Parameter: 'Lingkar Perut',
            'Rata-rata': props.averages.lingkar_perut.value !== null ? `${props.averages.lingkar_perut.value} cm` : '-',
            Minimum: props.averages.lingkar_perut.min ?? '-',
            Maksimum: props.averages.lingkar_perut.max ?? '-',
            'Jumlah Data': props.averages.lingkar_perut.count,
            Keterangan: 'Non-hamil (Normal L <= 90, P <= 80)',
        },
        {
            Parameter: 'Gula Darah',
            'Rata-rata': props.averages.gula_darah.value !== null ? `${props.averages.gula_darah.value} mg/dL` : '-',
            Minimum: props.averages.gula_darah.min ?? '-',
            Maksimum: props.averages.gula_darah.max ?? '-',
            'Jumlah Data': props.averages.gula_darah.count,
            Keterangan: `GDP: ${props.averages.gula_darah.puasa_avg ?? '-'} (${props.averages.gula_darah.puasa_count}), GDS: ${props.averages.gula_darah.sewaktu_avg ?? '-'} (${props.averages.gula_darah.sewaktu_count})`,
        },
        {
            Parameter: 'Kolesterol Total',
            'Rata-rata': props.averages.kolesterol.value !== null ? `${props.averages.kolesterol.value} mg/dL` : '-',
            Minimum: props.averages.kolesterol.min ?? '-',
            Maksimum: props.averages.kolesterol.max ?? '-',
            'Jumlah Data': props.averages.kolesterol.count,
            Keterangan: 'Normal <= 200 mg/dL',
        },
        {
            Parameter: 'Asam Urat',
            'Rata-rata': props.averages.asam_urat.value !== null ? `${props.averages.asam_urat.value} mg/dL` : '-',
            Minimum: props.averages.asam_urat.min ?? '-',
            Maksimum: props.averages.asam_urat.max ?? '-',
            'Jumlah Data': props.averages.asam_urat.count,
            Keterangan: 'Normal L <= 7, P <= 6 mg/dL',
        },
        {
            Parameter: 'Hemoglobin (Hb)',
            'Rata-rata': props.averages.hemoglobin.value !== null ? `${props.averages.hemoglobin.value} g/dL` : '-',
            Minimum: props.averages.hemoglobin.min ?? '-',
            Maksimum: props.averages.hemoglobin.max ?? '-',
            'Jumlah Data': props.averages.hemoglobin.count,
            Keterangan: 'Normal >= 12 g/dL',
        },
    ];
    const wsAvg = XLSX.utils.json_to_sheet(avgRows);
    styleWorksheet(wsAvg, '0F766E');
    wsAvg['!cols'] = [{ wch: 32 }, { wch: 18 }, { wch: 14 }, { wch: 14 }, { wch: 14 }, { wch: 38 }];
    XLSX.utils.book_append_sheet(workbook, wsAvg, 'Rata-rata Parameter');

    const tipeRows = props.byTipePasien.map((row) => ({
        'Jenis Pasien': row.label,
        'Total Screening': row.total_screening,
        'Pasien Unik': row.total_pasien,
        'Laki-laki': row.laki_laki,
        Perempuan: row.perempuan,
        'Proporsi (%)': row.persen_dari_total,
        'IMT Rata-rata': row.averages.imt.value ?? '-',
        'Tekanan Darah Rata-rata': row.averages.tekanan_darah.formatted ?? '-',
        'Lingkar Perut (cm)': row.averages.lingkar_perut.value ?? '-',
        'Gula Darah (mg/dL)': row.averages.gula_darah.value ?? '-',
        'Kolesterol (mg/dL)': row.averages.kolesterol.value ?? '-',
        'Asam Urat (mg/dL)': row.averages.asam_urat.value ?? '-',
        'Hemoglobin (g/dL)': row.averages.hemoglobin.value ?? '-',
        'Perlu Perhatian (%)': row.persen_abnormal,
    }));
    const wsTipe = XLSX.utils.json_to_sheet(tipeRows);
    styleWorksheet(wsTipe, '0369A1');
    wsTipe['!cols'] = Array(14).fill({ wch: 18 });
    XLSX.utils.book_append_sheet(workbook, wsTipe, 'Per Jenis Pasien');

    const trendRows = props.trends.map((t) => ({
        Periode: t.label,
        'Jumlah Screening': t.total_screening,
        'Pasien Unik': t.total_pasien,
        'IMT Rata-rata': t.avg_imt ?? '-',
        'Sistolik Rata-rata': t.avg_sistolik ?? '-',
        'Diastolik Rata-rata': t.avg_diastolik ?? '-',
        'Lingkar Perut (cm)': t.avg_lingkar_perut ?? '-',
        'Gula Darah (mg/dL)': t.avg_gula_darah ?? '-',
        'Kolesterol (mg/dL)': t.avg_kolesterol ?? '-',
        'Asam Urat (mg/dL)': t.avg_asam_urat ?? '-',
        'Hemoglobin (g/dL)': t.avg_hemoglobin ?? '-',
        'Perlu Perhatian (%)': t.persen_abnormal,
    }));
    if (trendRows.length > 0) {
        const wsTrend = XLSX.utils.json_to_sheet(trendRows);
        styleWorksheet(wsTrend, '4338CA');
        wsTrend['!cols'] = Array(12).fill({ wch: 18 });
        XLSX.utils.book_append_sheet(workbook, wsTrend, 'Tren Periode');
    }

    const tipeSuffix = tipePasien.value === 'semua' ? 'Semua_Pasien' : tipePasien.value;
    XLSX.writeFile(workbook, `Rekapitulasi_Screening_${tipeSuffix}_${startStr}_sampai_${endStr}.xlsx`);
};

// Helpers for visual status & distribution bars
const getImtSeverity = (category: string): 'success' | 'info' | 'warn' | 'danger' | 'secondary' => {
    if (category === 'Normal') return 'success';
    if (category === 'Underweight') return 'info';
    if (category === 'Overweight') return 'warn';
    if (category.startsWith('Obesitas')) return 'danger';
    return 'secondary';
};

const getTdSeverity = (category: string): 'success' | 'warn' | 'danger' | 'secondary' => {
    if (category === 'Normal') return 'success';
    if (category === 'Prehipertensi') return 'warn';
    if (category.startsWith('Hipertensi')) return 'danger';
    return 'secondary';
};

const getDistributionEntries = (dist: Record<string, number>) => {
    const entries = Object.entries(dist);
    const total = entries.reduce((sum, [, val]) => sum + val, 0);
    return entries.map(([label, count]) => ({
        label,
        count,
        percent: total > 0 ? Math.round((count / total) * 1000) / 10 : 0,
    }));
};

const isRiskLabel = (label: string): boolean => {
    const lower = label.toLowerCase();
    return (
        lower.includes('overweight') ||
        lower.includes('obesitas') ||
        lower.includes('hipertensi') ||
        lower.includes('hiperglikemia') ||
        lower.includes('hiperkolesterolemia') ||
        lower.includes('hiperurisemia') ||
        lower.includes('anemia') ||
        lower.includes('faskes 1')
    );
};

const granularityLabel = computed(() => {
    const map: Record<string, string> = {
        harian: 'Harian',
        mingguan: 'Mingguan',
        bulanan: 'Bulanan',
    };
    return map[props.granularity] || props.granularity;
});

// Overall Charts
const bpImtChartData = computed(() => ({
    labels: props.trends.map((t) => t.label),
    datasets: [
        {
            label: 'Sistolik (mmHg)',
            data: props.trends.map((t) => t.avg_sistolik),
            borderColor: '#f97316',
            backgroundColor: 'rgba(249, 115, 22, 0.12)',
            tension: 0.35,
            fill: false,
            spanGaps: true,
            yAxisID: 'y',
            pointRadius: 4,
            pointHoverRadius: 6,
        },
        {
            label: 'Diastolik (mmHg)',
            data: props.trends.map((t) => t.avg_diastolik),
            borderColor: '#f59e0b',
            backgroundColor: 'rgba(245, 158, 11, 0.12)',
            borderDash: [5, 5],
            tension: 0.35,
            fill: false,
            spanGaps: true,
            yAxisID: 'y',
            pointRadius: 4,
            pointHoverRadius: 6,
        },
        {
            label: 'IMT Rata-rata (kg/m2)',
            data: props.trends.map((t) => t.avg_imt),
            borderColor: '#0d9488',
            backgroundColor: 'rgba(13, 148, 136, 0.15)',
            tension: 0.35,
            fill: true,
            spanGaps: true,
            yAxisID: 'y1',
            pointRadius: 4,
            pointHoverRadius: 6,
        },
    ],
}));

const bpImtChartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } },
    },
    scales: {
        x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#64748b' } },
        y: {
            type: 'linear',
            display: true,
            position: 'left',
            title: { display: true, text: 'Tekanan Darah (mmHg)', font: { size: 10 }, color: '#ea580c' },
            ticks: { font: { size: 11 }, color: '#64748b' },
            grid: { color: '#f1f5f9' },
        },
        y1: {
            type: 'linear',
            display: true,
            position: 'right',
            title: { display: true, text: 'IMT (kg/m2)', font: { size: 10 }, color: '#0f766e' },
            ticks: { font: { size: 11 }, color: '#64748b' },
            grid: { drawOnChartArea: false },
        },
    },
}));

const labChartData = computed(() => ({
    labels: props.trends.map((t) => t.label),
    datasets: [
        {
            label: 'Gula Darah (mg/dL)',
            data: props.trends.map((t) => t.avg_gula_darah),
            borderColor: '#e11d48',
            backgroundColor: 'rgba(225, 29, 72, 0.1)',
            tension: 0.35,
            spanGaps: true,
            yAxisID: 'y',
            pointRadius: 4,
        },
        {
            label: 'Kolesterol (mg/dL)',
            data: props.trends.map((t) => t.avg_kolesterol),
            borderColor: '#7c3aed',
            backgroundColor: 'rgba(124, 58, 237, 0.1)',
            tension: 0.35,
            spanGaps: true,
            yAxisID: 'y',
            pointRadius: 4,
        },
        {
            label: 'Asam Urat (mg/dL)',
            data: props.trends.map((t) => t.avg_asam_urat),
            borderColor: '#65a30d',
            backgroundColor: 'rgba(101, 163, 13, 0.1)',
            tension: 0.35,
            spanGaps: true,
            yAxisID: 'y1',
            pointRadius: 4,
        },
        {
            label: 'Hemoglobin (g/dL)',
            data: props.trends.map((t) => t.avg_hemoglobin),
            borderColor: '#0284c7',
            backgroundColor: 'rgba(2, 132, 199, 0.1)',
            tension: 0.35,
            spanGaps: true,
            yAxisID: 'y1',
            pointRadius: 4,
        },
    ],
}));

const labChartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } },
    },
    scales: {
        x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#64748b' } },
        y: {
            type: 'linear',
            display: true,
            position: 'left',
            title: { display: true, text: 'Gula Darah / Kolesterol (mg/dL)', font: { size: 10 }, color: '#7c3aed' },
            ticks: { font: { size: 11 }, color: '#64748b' },
            grid: { color: '#f1f5f9' },
        },
        y1: {
            type: 'linear',
            display: true,
            position: 'right',
            title: { display: true, text: 'Asam Urat / Hb', font: { size: 10 }, color: '#0284c7' },
            ticks: { font: { size: 11 }, color: '#64748b' },
            grid: { drawOnChartArea: false },
        },
    },
}));

const volumeChartData = computed(() => ({
    labels: props.trends.map((t) => t.label),
    datasets: [
        {
            type: 'bar',
            label: 'Jumlah Screening',
            data: props.trends.map((t) => t.total_screening),
            backgroundColor: 'rgba(14, 165, 233, 0.75)',
            borderRadius: 6,
            maxBarThickness: 36,
            yAxisID: 'y',
        },
        {
            type: 'line',
            label: 'Perlu Perhatian (%)',
            data: props.trends.map((t) => t.persen_abnormal),
            borderColor: '#dc2626',
            backgroundColor: 'rgba(220, 38, 38, 0.12)',
            tension: 0.35,
            yAxisID: 'y1',
            pointRadius: 4,
        },
    ],
}));

const volumeChartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } },
    },
    scales: {
        x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#64748b' } },
        y: {
            type: 'linear',
            display: true,
            position: 'left',
            beginAtZero: true,
            title: { display: true, text: 'Jumlah Screening', font: { size: 10 }, color: '#0284c7' },
            ticks: { precision: 0, font: { size: 11 }, color: '#64748b' },
            grid: { color: '#f1f5f9' },
        },
        y1: {
            type: 'linear',
            display: true,
            position: 'right',
            min: 0,
            max: 100,
            title: { display: true, text: 'Perlu Perhatian (%)', font: { size: 10 }, color: '#dc2626' },
            ticks: { font: { size: 11 }, color: '#64748b' },
            grid: { drawOnChartArea: false },
        },
    },
}));

// Individual Patient Charts
const pasienBpImtChartData = computed(() => {
    const tList = props.pasienRekap?.trends || [];
    return {
        labels: tList.map((t) => t.label),
        datasets: [
            {
                label: 'Sistolik (mmHg)',
                data: tList.map((t) => t.sistolik),
                borderColor: '#f97316',
                backgroundColor: 'rgba(249, 115, 22, 0.12)',
                tension: 0.3,
                spanGaps: true,
                yAxisID: 'y',
                pointRadius: 5,
            },
            {
                label: 'Diastolik (mmHg)',
                data: tList.map((t) => t.diastolik),
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.12)',
                borderDash: [5, 5],
                tension: 0.3,
                spanGaps: true,
                yAxisID: 'y',
                pointRadius: 5,
            },
            {
                label: 'IMT (kg/m2)',
                data: tList.map((t) => t.imt),
                borderColor: '#0d9488',
                backgroundColor: 'rgba(13, 148, 136, 0.15)',
                tension: 0.3,
                fill: true,
                spanGaps: true,
                yAxisID: 'y1',
                pointRadius: 5,
            },
        ],
    };
});

const pasienLabChartData = computed(() => {
    const tList = props.pasienRekap?.trends || [];
    return {
        labels: tList.map((t) => t.label),
        datasets: [
            {
                label: 'Gula Darah (mg/dL)',
                data: tList.map((t) => t.gula_darah),
                borderColor: '#e11d48',
                backgroundColor: 'rgba(225, 29, 72, 0.1)',
                tension: 0.3,
                spanGaps: true,
                yAxisID: 'y',
                pointRadius: 5,
            },
            {
                label: 'Kolesterol (mg/dL)',
                data: tList.map((t) => t.kolesterol),
                borderColor: '#7c3aed',
                backgroundColor: 'rgba(124, 58, 237, 0.1)',
                tension: 0.3,
                spanGaps: true,
                yAxisID: 'y',
                pointRadius: 5,
            },
            {
                label: 'Asam Urat (mg/dL)',
                data: tList.map((t) => t.asam_urat),
                borderColor: '#65a30d',
                backgroundColor: 'rgba(101, 163, 13, 0.1)',
                tension: 0.3,
                spanGaps: true,
                yAxisID: 'y1',
                pointRadius: 5,
            },
            {
                label: 'Hemoglobin (g/dL)',
                data: tList.map((t) => t.hemoglobin),
                borderColor: '#0284c7',
                backgroundColor: 'rgba(2, 132, 199, 0.1)',
                tension: 0.3,
                spanGaps: true,
                yAxisID: 'y1',
                pointRadius: 5,
            },
        ],
    };
});

const pasienComparisonRows = computed(() => {
    if (!props.pasienRekap) return [];
    const pr = props.pasienRekap;
    return [
        {
            label: 'Indeks Massa Tubuh (IMT)',
            avg: pr.averages.imt.value !== null ? `${pr.averages.imt.value} kg/m2` : '-',
            first: pr.comparison.imt.first !== null ? `${pr.comparison.imt.first}` : '-',
            latest: pr.comparison.imt.latest !== null ? `${pr.comparison.imt.latest}` : '-',
            delta: pr.comparison.imt.delta_label,
            note: `${pr.averages.imt.category} (${pr.averages.imt.count} data)`,
        },
        {
            label: 'Tekanan Darah (mmHg)',
            avg: pr.averages.tekanan_darah.formatted ?? '-',
            first: pr.comparison.tekanan_darah.first ?? '-',
            latest: pr.comparison.tekanan_darah.latest ?? '-',
            delta: pr.comparison.tekanan_darah.delta_label,
            note: `${pr.averages.tekanan_darah.category} (${pr.averages.tekanan_darah.count} data)`,
        },
        {
            label: 'Lingkar Perut (cm)',
            avg: pr.averages.lingkar_perut.value !== null ? `${pr.averages.lingkar_perut.value} cm` : '-',
            first: pr.comparison.lingkar_perut.first !== null ? `${pr.comparison.lingkar_perut.first}` : '-',
            latest: pr.comparison.lingkar_perut.latest !== null ? `${pr.comparison.lingkar_perut.latest}` : '-',
            delta: pr.comparison.lingkar_perut.delta_label,
            note: `Normal: L <= 90, P <= 80 cm (${pr.averages.lingkar_perut.count} data)`,
        },
        {
            label: 'Gula Darah (mg/dL)',
            avg: pr.averages.gula_darah.value !== null ? `${pr.averages.gula_darah.value}` : '-',
            first: pr.comparison.gula_darah.first !== null ? `${pr.comparison.gula_darah.first}` : '-',
            latest: pr.comparison.gula_darah.latest !== null ? `${pr.comparison.gula_darah.latest}` : '-',
            delta: pr.comparison.gula_darah.delta_label,
            note: `GDP <= 120, GDS <= 200 (${pr.averages.gula_darah.count} data)`,
        },
        {
            label: 'Kolesterol Total (mg/dL)',
            avg: pr.averages.kolesterol.value !== null ? `${pr.averages.kolesterol.value}` : '-',
            first: pr.comparison.kolesterol.first !== null ? `${pr.comparison.kolesterol.first}` : '-',
            latest: pr.comparison.kolesterol.latest !== null ? `${pr.comparison.kolesterol.latest}` : '-',
            delta: pr.comparison.kolesterol.delta_label,
            note: `Normal <= 200 mg/dL (${pr.averages.kolesterol.count} data)`,
        },
        {
            label: 'Asam Urat (mg/dL)',
            avg: pr.averages.asam_urat.value !== null ? `${pr.averages.asam_urat.value}` : '-',
            first: pr.comparison.asam_urat.first !== null ? `${pr.comparison.asam_urat.first}` : '-',
            latest: pr.comparison.asam_urat.latest !== null ? `${pr.comparison.asam_urat.latest}` : '-',
            delta: pr.comparison.asam_urat.delta_label,
            note: `Normal L <= 7, P <= 6 (${pr.averages.asam_urat.count} data)`,
        },
        {
            label: 'Hemoglobin (g/dL)',
            avg: pr.averages.hemoglobin.value !== null ? `${pr.averages.hemoglobin.value}` : '-',
            first: pr.comparison.hemoglobin.first !== null ? `${pr.comparison.hemoglobin.first}` : '-',
            latest: pr.comparison.hemoglobin.latest !== null ? `${pr.comparison.hemoglobin.latest}` : '-',
            delta: pr.comparison.hemoglobin.delta_label,
            note: `Normal >= 12 g/dL (${pr.averages.hemoglobin.count} data)`,
        },
    ];
});
</script>

<template>
    <Head title="Rekapitulasi Screening Pasien" />
    <AppLayout>
        <template #header>
            <div class="font-sans flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Button
                        icon="pi pi-arrow-left"
                        text
                        rounded
                        severity="secondary"
                        @click="router.get(route('laporan.index'))"
                        class="!w-8 !h-8 hover:bg-gray-100 transition-colors"
                    />
                    <div>
                        <h2 class="text-lg font-bold text-gray-800 tracking-tight">
                            Rekapitulasi &amp; Tren Screening Pasien
                        </h2>
                        <p class="text-xs text-gray-500 font-medium mt-0.5">
                            Analisis rata-rata screening keseluruhan maupun tren individu per pasien beserta pengiriman email
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="activeMode === 'pasien' && pasienRekap"
                        @click="sendEmailToPasien"
                        class="flex items-center gap-2 px-3 py-1.5 text-sm bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-700 hover:to-cyan-700 text-white rounded-lg font-medium shadow-sm transition-all transform hover:-translate-y-0.5"
                    >
                        <i class="pi pi-envelope text-xs"></i>
                        <span>Kirim ke Email Pasien</span>
                    </button>
                    <button
                        v-if="activeMode === 'keseluruhan' || pasienRekap"
                        @click="downloadPdf"
                        class="flex items-center gap-2 px-3 py-1.5 text-sm bg-gradient-to-r from-rose-500 to-rose-600 hover:from-rose-600 hover:to-rose-700 text-white rounded-lg font-medium shadow-sm transition-all transform hover:-translate-y-0.5"
                    >
                        <i class="pi pi-file-pdf text-xs"></i>
                        <span>Export PDF</span>
                    </button>
                    <button
                        v-if="activeMode === 'keseluruhan' || pasienRekap"
                        @click="exportExcel"
                        class="flex items-center gap-2 px-3 py-1.5 text-sm bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-600 hover:to-emerald-700 text-white rounded-lg font-medium shadow-sm transition-all transform hover:-translate-y-0.5"
                    >
                        <i class="pi pi-file-excel text-xs"></i>
                        <span>Export Excel</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="font-sans space-y-6 pb-8">
            <!-- Mode Tabs Navigation -->
            <Tabs :value="activeMode" @update:value="onModeChange" class="bg-transparent">
                <TabList class="!bg-white/90 !backdrop-blur-md !border !border-gray-200 !rounded-2xl overflow-hidden shadow-sm">
                    <Tab value="keseluruhan" class="!px-6 !py-3.5 !transition-all !duration-200">
                        <div class="flex items-center gap-3">
                            <div
                                class="p-2 rounded-xl"
                                :class="activeMode === 'keseluruhan' ? 'bg-teal-100 text-teal-700' : 'bg-gray-100 text-gray-400'"
                            >
                                <i class="pi pi-chart-bar text-base"></i>
                            </div>
                            <div class="flex flex-col items-start">
                                <span class="font-bold text-sm" :class="activeMode === 'keseluruhan' ? 'text-teal-700' : 'text-gray-600'">
                                    Rekap Keseluruhan
                                </span>
                                <span class="text-[10px] uppercase tracking-wider font-semibold opacity-60">
                                    Rata-rata &amp; Tren Semua / Jenis Pasien
                                </span>
                            </div>
                        </div>
                    </Tab>
                    <Tab value="pasien" class="!px-6 !py-3.5 !transition-all !duration-200">
                        <div class="flex items-center gap-3">
                            <div
                                class="p-2 rounded-xl"
                                :class="activeMode === 'pasien' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-400'"
                            >
                                <i class="pi pi-user text-base"></i>
                            </div>
                            <div class="flex flex-col items-start">
                                <span class="font-bold text-sm" :class="activeMode === 'pasien' ? 'text-blue-700' : 'text-gray-600'">
                                    Rekap Per Pasien
                                </span>
                                <span class="text-[10px] uppercase tracking-wider font-semibold opacity-60">
                                    Tren Individu &amp; Kirim Email Pasien
                                </span>
                            </div>
                        </div>
                    </Tab>
                </TabList>
            </Tabs>

            <!-- =================================================== -->
            <!-- MODE 1: REKAP KESELURUHAN                           -->
            <!-- =================================================== -->
            <template v-if="activeMode === 'keseluruhan'">
                <!-- Filter Bar -->
                <div class="bg-gray-50/70 p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-col lg:flex-row justify-between items-start lg:items-end gap-4">
                    <div class="flex flex-wrap items-end gap-4">
                        <div class="flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest ml-1">Tanggal Mulai</span>
                            <DatePicker
                                v-model="startDate"
                                dateFormat="dd/mm/yy"
                                showIcon
                                iconDisplay="input"
                                class="w-44"
                                inputClass="!border-gray-200 !rounded-xl !text-xs !py-2 !pl-3 !pr-10 shadow-sm w-full"
                            />
                        </div>
                        <div class="hidden sm:flex items-center pb-2.5">
                            <i class="pi pi-arrow-right text-gray-400 text-xs"></i>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest ml-1">Tanggal Akhir</span>
                            <DatePicker
                                v-model="endDate"
                                dateFormat="dd/mm/yy"
                                showIcon
                                iconDisplay="input"
                                class="w-44"
                                inputClass="!border-gray-200 !rounded-xl !text-xs !py-2 !pl-3 !pr-10 shadow-sm w-full"
                            />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest ml-1">Jenis Pasien</span>
                            <Select
                                v-model="tipePasien"
                                :options="tipePasienOptions"
                                optionLabel="label"
                                optionValue="value"
                                placeholder="Semua Jenis Pasien"
                                class="w-52 !rounded-xl !border-gray-200 !text-xs shadow-sm"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <Button
                                label="Terapkan Filter"
                                icon="pi pi-filter"
                                @click="applyFilter()"
                                severity="success"
                                class="!rounded-xl !text-xs font-bold shadow-sm !px-4 !py-2"
                            />
                            <Button
                                label="Reset"
                                icon="pi pi-refresh"
                                @click="resetFilter"
                                severity="secondary"
                                outlined
                                class="!rounded-xl !text-xs font-semibold !px-3 !py-2"
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-xs text-gray-500 bg-white px-3 py-2 rounded-xl border border-gray-200/80">
                        <i class="pi pi-users text-teal-600"></i>
                        <span>Aktif: <strong class="text-gray-800">{{ tipePasienLabel }}</strong></span>
                    </div>
                </div>

                <!-- KPI Ringkasan Pasien -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Screening</span>
                            <div class="w-9 h-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                                <i class="pi pi-heart-fill text-sm"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-black text-gray-900 mt-3">{{ summary.total_screening }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ summary.total_terukur }} pemeriksaan memiliki data anamnesis</p>
                    </div>

                    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Pasien Unik</span>
                            <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                                <i class="pi pi-users text-sm"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-black text-blue-600 mt-3">{{ summary.total_pasien }}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Laki-laki: <strong class="text-gray-700">{{ summary.laki_laki }}</strong> |
                            Perempuan: <strong class="text-gray-700">{{ summary.perempuan }}</strong>
                        </p>
                    </div>

                    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Rata-rata Usia</span>
                            <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <i class="pi pi-calendar text-sm"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-black text-indigo-600 mt-3">
                            {{ summary.rata_rata_umur !== null ? summary.rata_rata_umur : '-' }}
                            <span v-if="summary.rata_rata_umur !== null" class="text-sm font-semibold text-gray-400">Thn</span>
                        </p>
                        <p class="text-xs text-gray-500 mt-1">Rata-rata usia pasien pada periode terpilih</p>
                    </div>

                    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Perlu Perhatian</span>
                            <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                                <i class="pi pi-exclamation-triangle text-sm"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-black text-rose-600 mt-3">{{ summary.persen_abnormal }}%</p>
                        <p class="text-xs text-gray-500 mt-1">
                            {{ summary.total_abnormal }} dari {{ summary.total_terukur }} screening memiliki parameter di luar normal
                        </p>
                    </div>
                </div>

                <!-- Rata-rata Parameter Screening -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                    <div class="bg-gray-50/70 px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-teal-600 rounded-full"></span>
                            <h3 class="font-bold text-sm text-gray-800">Rata-rata Parameter Hasil Screening</h3>
                        </div>
                        <span class="text-xs text-gray-500">
                            Dihitung dari data terukur pada filter <strong class="text-gray-700">{{ tipePasienLabel }}</strong>
                        </span>
                    </div>

                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="p-4 rounded-xl border border-emerald-100 bg-emerald-50/30 flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-emerald-900">IMT Rata-rata</span>
                                <Tag
                                    v-if="averages.imt.value !== null"
                                    :value="averages.imt.category"
                                    :severity="getImtSeverity(averages.imt.category)"
                                    class="!text-[10px] !px-2 !py-0.5"
                                />
                            </div>
                            <div class="my-3">
                                <span class="text-2xl font-black text-gray-900">{{ averages.imt.value ?? '-' }}</span>
                                <span v-if="averages.imt.value !== null" class="text-xs text-gray-500 ml-1">kg/m2</span>
                            </div>
                            <div class="text-[11px] text-gray-500 space-y-0.5 border-t border-emerald-100/80 pt-2">
                                <p>Dari <strong class="text-gray-700">{{ averages.imt.count }}</strong> pemeriksaan</p>
                                <p v-if="averages.imt.count > 0">Rentang: {{ averages.imt.min }} - {{ averages.imt.max }}</p>
                                <p>TB: {{ averages.tinggi_badan.value ?? '-' }} cm | BB: {{ averages.berat_badan.value ?? '-' }} kg</p>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-amber-100 bg-amber-50/30 flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-amber-900">Tekanan Darah Rata-rata</span>
                                <Tag
                                    v-if="averages.tekanan_darah.formatted"
                                    :value="averages.tekanan_darah.category"
                                    :severity="getTdSeverity(averages.tekanan_darah.category)"
                                    class="!text-[10px] !px-2 !py-0.5"
                                />
                            </div>
                            <div class="my-3">
                                <span class="text-2xl font-black text-gray-900">{{ averages.tekanan_darah.formatted ?? '-' }}</span>
                                <span v-if="averages.tekanan_darah.formatted" class="text-xs text-gray-500 ml-1">mmHg</span>
                            </div>
                            <div class="text-[11px] text-gray-500 space-y-0.5 border-t border-amber-100/80 pt-2">
                                <p>Dari <strong class="text-gray-700">{{ averages.tekanan_darah.count }}</strong> pemeriksaan</p>
                                <p v-if="averages.tekanan_darah.count > 0">
                                    Sys: {{ averages.tekanan_darah.min_sistolik }}-{{ averages.tekanan_darah.max_sistolik }} |
                                    Dia: {{ averages.tekanan_darah.min_diastolik }}-{{ averages.tekanan_darah.max_diastolik }}
                                </p>
                                <p v-else>Belum ada data tensi</p>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-sky-100 bg-sky-50/30 flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-sky-900">Lingkar Perut Rata-rata</span>
                                <i class="pi pi-sliders-h text-sky-500 text-xs"></i>
                            </div>
                            <div class="my-3">
                                <span class="text-2xl font-black text-gray-900">{{ averages.lingkar_perut.value ?? '-' }}</span>
                                <span v-if="averages.lingkar_perut.value !== null" class="text-xs text-gray-500 ml-1">cm</span>
                            </div>
                            <div class="text-[11px] text-gray-500 space-y-0.5 border-t border-sky-100/80 pt-2">
                                <p>Dari <strong class="text-gray-700">{{ averages.lingkar_perut.count }}</strong> pemeriksaan (non-hamil)</p>
                                <p v-if="averages.lingkar_perut.count > 0">Rentang: {{ averages.lingkar_perut.min }} - {{ averages.lingkar_perut.max }} cm</p>
                                <p>Normal: L &lt;= 90 cm, P &lt;= 80 cm</p>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-rose-100 bg-rose-50/30 flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-rose-900">Gula Darah Rata-rata</span>
                                <i class="pi pi-chart-line text-rose-500 text-xs"></i>
                            </div>
                            <div class="my-3">
                                <span class="text-2xl font-black text-gray-900">{{ averages.gula_darah.value ?? '-' }}</span>
                                <span v-if="averages.gula_darah.value !== null" class="text-xs text-gray-500 ml-1">mg/dL</span>
                            </div>
                            <div class="text-[11px] text-gray-500 space-y-0.5 border-t border-rose-100/80 pt-2">
                                <p>Dari <strong class="text-gray-700">{{ averages.gula_darah.count }}</strong> pemeriksaan</p>
                                <p>GDP: {{ averages.gula_darah.puasa_avg ?? '-' }} ({{ averages.gula_darah.puasa_count }}) | GDS: {{ averages.gula_darah.sewaktu_avg ?? '-' }} ({{ averages.gula_darah.sewaktu_count }})</p>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-purple-100 bg-purple-50/30 flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-purple-900">Kolesterol Rata-rata</span>
                                <Tag
                                    v-if="averages.kolesterol.value !== null"
                                    :value="averages.kolesterol.value > 200 ? 'Tinggi' : 'Normal'"
                                    :severity="averages.kolesterol.value > 200 ? 'danger' : 'success'"
                                    class="!text-[10px] !px-2 !py-0.5"
                                />
                            </div>
                            <div class="my-3">
                                <span class="text-2xl font-black text-gray-900">{{ averages.kolesterol.value ?? '-' }}</span>
                                <span v-if="averages.kolesterol.value !== null" class="text-xs text-gray-500 ml-1">mg/dL</span>
                            </div>
                            <div class="text-[11px] text-gray-500 space-y-0.5 border-t border-purple-100/80 pt-2">
                                <p>Dari <strong class="text-gray-700">{{ averages.kolesterol.count }}</strong> pemeriksaan</p>
                                <p v-if="averages.kolesterol.count > 0">Rentang: {{ averages.kolesterol.min }} - {{ averages.kolesterol.max }} mg/dL</p>
                                <p>Batas normal: &lt;= 200 mg/dL</p>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-lime-200/70 bg-lime-50/40 flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-lime-900">Asam Urat Rata-rata</span>
                                <i class="pi pi-filter text-lime-700 text-xs"></i>
                            </div>
                            <div class="my-3">
                                <span class="text-2xl font-black text-gray-900">{{ averages.asam_urat.value ?? '-' }}</span>
                                <span v-if="averages.asam_urat.value !== null" class="text-xs text-gray-500 ml-1">mg/dL</span>
                            </div>
                            <div class="text-[11px] text-gray-500 space-y-0.5 border-t border-lime-200/70 pt-2">
                                <p>Dari <strong class="text-gray-700">{{ averages.asam_urat.count }}</strong> pemeriksaan</p>
                                <p v-if="averages.asam_urat.count > 0">Rentang: {{ averages.asam_urat.min }} - {{ averages.asam_urat.max }} mg/dL</p>
                                <p>Normal: L &lt;= 7, P &lt;= 6 mg/dL</p>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-red-100 bg-red-50/30 flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-red-900">Hemoglobin (Hb) Rata-rata</span>
                                <Tag
                                    v-if="averages.hemoglobin.value !== null"
                                    :value="averages.hemoglobin.value < 12 ? 'Rendah' : 'Normal'"
                                    :severity="averages.hemoglobin.value < 12 ? 'danger' : 'success'"
                                    class="!text-[10px] !px-2 !py-0.5"
                                />
                            </div>
                            <div class="my-3">
                                <span class="text-2xl font-black text-gray-900">{{ averages.hemoglobin.value ?? '-' }}</span>
                                <span v-if="averages.hemoglobin.value !== null" class="text-xs text-gray-500 ml-1">g/dL</span>
                            </div>
                            <div class="text-[11px] text-gray-500 space-y-0.5 border-t border-red-100/80 pt-2">
                                <p>Dari <strong class="text-gray-700">{{ averages.hemoglobin.count }}</strong> pemeriksaan</p>
                                <p v-if="averages.hemoglobin.count > 0">Rentang: {{ averages.hemoglobin.min }} - {{ averages.hemoglobin.max }} g/dL</p>
                                <p>Batas normal: &gt;= 12 g/dL</p>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800">Tanda Vital Lainnya</span>
                                <i class="pi pi-wave-pulse text-slate-500 text-xs"></i>
                            </div>
                            <div class="my-2 space-y-1.5 text-xs">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Nadi</span>
                                    <span class="font-bold text-gray-800">
                                        {{ averages.nadi.value !== null ? `${averages.nadi.value} x/m` : '-' }}
                                        <span class="text-[10px] font-normal text-gray-400">({{ averages.nadi.count }})</span>
                                    </span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Suhu Tubuh</span>
                                    <span class="font-bold text-gray-800">
                                        {{ averages.suhu.value !== null ? `${averages.suhu.value} C` : '-' }}
                                        <span class="text-[10px] font-normal text-gray-400">({{ averages.suhu.count }})</span>
                                    </span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Respirasi (RR)</span>
                                    <span class="font-bold text-gray-800">
                                        {{ averages.respirasi.value !== null ? `${averages.respirasi.value} x/m` : '-' }}
                                        <span class="text-[10px] font-normal text-gray-400">({{ averages.respirasi.count }})</span>
                                    </span>
                                </div>
                            </div>
                            <div class="text-[11px] text-gray-500 border-t border-slate-200/80 pt-2">
                                Rata-rata tanda vital pendukung
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rekapitulasi Per Jenis Pasien -->
                <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="bg-gray-50/70 px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-blue-600 rounded-full"></span>
                            <h3 class="font-bold text-sm text-gray-800">Rekapitulasi Rata-rata Berdasarkan Jenis Pasien</h3>
                        </div>
                        <span class="text-xs text-gray-500">Klik nama jenis pasien untuk menyaring ke kelompok tersebut</span>
                    </div>

                    <DataTable
                        :value="byTipePasien"
                        dataKey="tipe"
                        responsiveLayout="scroll"
                        class="p-datatable-sm text-xs"
                        stripedRows
                        emptyMessage="Tidak ada data screening pada periode ini."
                    >
                        <Column header="Jenis Pasien" style="min-width: 150px">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="applyFilter(data.tipe)"
                                        class="font-bold text-gray-800 hover:text-teal-700 transition-colors text-left"
                                    >
                                        {{ data.label }}
                                    </button>
                                    <span class="text-[10px] font-semibold text-gray-500 bg-gray-100 px-1.5 py-0.5 rounded">
                                        {{ data.persen_dari_total }}%
                                    </span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Screening / Pasien" style="min-width: 145px">
                            <template #body="{ data }">
                                <div class="font-bold text-gray-800">
                                    {{ data.total_screening }}x <span class="font-normal text-gray-500">({{ data.total_pasien }} org)</span>
                                </div>
                                <div class="text-[10px] text-gray-400">L: {{ data.laki_laki }} | P: {{ data.perempuan }}</div>
                            </template>
                        </Column>
                        <Column header="IMT Rata-rata" style="min-width: 120px">
                            <template #body="{ data }">
                                <div v-if="data.averages.imt.value !== null">
                                    <span class="font-bold text-gray-800">{{ data.averages.imt.value }}</span>
                                    <div class="text-[10px] text-gray-400">{{ data.averages.imt.category }} ({{ data.averages.imt.count }})</div>
                                </div>
                                <span v-else class="text-gray-400">-</span>
                            </template>
                        </Column>
                        <Column header="Tekanan Darah" style="min-width: 130px">
                            <template #body="{ data }">
                                <div v-if="data.averages.tekanan_darah.formatted">
                                    <span class="font-bold text-gray-800">{{ data.averages.tekanan_darah.formatted }} mmHg</span>
                                    <div class="text-[10px] text-gray-400">{{ data.averages.tekanan_darah.category }} ({{ data.averages.tekanan_darah.count }})</div>
                                </div>
                                <span v-else class="text-gray-400">-</span>
                            </template>
                        </Column>
                        <Column header="Lingkar Perut" style="min-width: 105px">
                            <template #body="{ data }">
                                <span v-if="data.averages.lingkar_perut.value !== null" class="font-semibold text-gray-700">
                                    {{ data.averages.lingkar_perut.value }} cm
                                </span>
                                <span v-else class="text-gray-400">-</span>
                            </template>
                        </Column>
                        <Column header="Gula Darah" style="min-width: 105px">
                            <template #body="{ data }">
                                <span v-if="data.averages.gula_darah.value !== null" class="font-semibold text-gray-700">
                                    {{ data.averages.gula_darah.value }} mg/dL
                                </span>
                                <span v-else class="text-gray-400">-</span>
                            </template>
                        </Column>
                        <Column header="Kolesterol" style="min-width: 105px">
                            <template #body="{ data }">
                                <span v-if="data.averages.kolesterol.value !== null" class="font-semibold text-gray-700">
                                    {{ data.averages.kolesterol.value }} mg/dL
                                </span>
                                <span v-else class="text-gray-400">-</span>
                            </template>
                        </Column>
                        <Column header="Asam Urat" style="min-width: 100px">
                            <template #body="{ data }">
                                <span v-if="data.averages.asam_urat.value !== null" class="font-semibold text-gray-700">
                                    {{ data.averages.asam_urat.value }} mg/dL
                                </span>
                                <span v-else class="text-gray-400">-</span>
                            </template>
                        </Column>
                        <Column header="Hemoglobin" style="min-width: 95px">
                            <template #body="{ data }">
                                <span v-if="data.averages.hemoglobin.value !== null" class="font-semibold text-gray-700">
                                    {{ data.averages.hemoglobin.value }} g/dL
                                </span>
                                <span v-else class="text-gray-400">-</span>
                            </template>
                        </Column>
                        <Column header="Perlu Perhatian" style="min-width: 115px">
                            <template #body="{ data }">
                                <Tag
                                    :value="`${data.persen_abnormal}%`"
                                    :severity="data.persen_abnormal >= 50 ? 'danger' : (data.persen_abnormal >= 25 ? 'warn' : 'success')"
                                    class="!text-[11px]"
                                />
                            </template>
                        </Column>
                    </DataTable>
                </div>

                <!-- Tren Hasil Screening (Charts) -->
                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-1.5 h-5 bg-indigo-600 rounded-full"></span>
                            <h3 class="font-bold text-base text-gray-800">Tren Hasil Screening ({{ granularityLabel }})</h3>
                        </div>
                        <span class="text-xs text-gray-500">
                            Menampilkan perkembangan rata-rata hasil screening pada {{ trends.length }} titik periode
                        </span>
                    </div>

                    <div v-if="trends.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                            <div class="mb-4">
                                <h4 class="font-bold text-sm text-gray-800">Tren Rata-rata IMT &amp; Tekanan Darah</h4>
                                <p class="text-xs text-gray-500 mt-0.5">Perbandingan sistolik, diastolik (mmHg), dan indeks massa tubuh (kg/m2)</p>
                            </div>
                            <div class="h-72">
                                <Chart type="line" :data="bpImtChartData" :options="bpImtChartOptions" class="h-full w-full" />
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                            <div class="mb-4">
                                <h4 class="font-bold text-sm text-gray-800">Tren Rata-rata Laboratorium Darah</h4>
                                <p class="text-xs text-gray-500 mt-0.5">Gula darah, kolesterol (mg/dL), asam urat, dan hemoglobin (g/dL)</p>
                            </div>
                            <div class="h-72">
                                <Chart type="line" :data="labChartData" :options="labChartOptions" class="h-full w-full" />
                            </div>
                        </div>

                        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                            <div class="mb-4">
                                <h4 class="font-bold text-sm text-gray-800">Tren Jumlah Screening &amp; Persentase Perlu Perhatian</h4>
                                <p class="text-xs text-gray-500 mt-0.5">Jumlah kunjungan screening dibandingkan dengan persentase hasil yang memerlukan perhatian medis</p>
                            </div>
                            <div class="h-64">
                                <Chart type="bar" :data="volumeChartData" :options="volumeChartOptions" class="h-full w-full" />
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="bg-white rounded-2xl border border-gray-100 border-dashed p-12 flex flex-col items-center justify-center text-gray-400"
                    >
                        <i class="pi pi-chart-line text-3xl mb-2 text-gray-300"></i>
                        <p class="text-sm font-semibold text-gray-500">Belum ada data tren screening pada periode dan filter ini</p>
                        <p class="text-xs text-gray-400 mt-1">Ubah rentang tanggal atau pilih Semua Jenis Pasien untuk melihat data</p>
                    </div>
                </div>

                <!-- Distribusi Kategori Hasil Screening -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                        <div class="bg-gray-50/70 px-5 py-3.5 border-b border-gray-100 font-bold text-sm text-gray-800 flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-emerald-600 rounded-full"></span>
                            Distribusi Kategori IMT
                        </div>
                        <div class="p-5 space-y-3.5">
                            <div v-for="item in getDistributionEntries(distributions.imt)" :key="item.label" class="space-y-1">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="font-medium text-gray-700">{{ item.label }}</span>
                                    <span class="font-bold" :class="isRiskLabel(item.label) ? 'text-rose-600' : 'text-emerald-700'">
                                        {{ item.count }} <span class="font-normal text-gray-400">({{ item.percent }}%)</span>
                                    </span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                    <div
                                        :class="['h-full rounded-full transition-all duration-500', isRiskLabel(item.label) ? 'bg-rose-500' : 'bg-emerald-500']"
                                        :style="{ width: item.percent + '%' }"
                                    ></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                        <div class="bg-gray-50/70 px-5 py-3.5 border-b border-gray-100 font-bold text-sm text-gray-800 flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-amber-500 rounded-full"></span>
                            Distribusi Kategori Tekanan Darah
                        </div>
                        <div class="p-5 space-y-3.5">
                            <div v-for="item in getDistributionEntries(distributions.tekanan_darah)" :key="item.label" class="space-y-1">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="font-medium text-gray-700">{{ item.label }}</span>
                                    <span class="font-bold" :class="isRiskLabel(item.label) ? 'text-amber-700' : 'text-emerald-700'">
                                        {{ item.count }} <span class="font-normal text-gray-400">({{ item.percent }}%)</span>
                                    </span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                    <div
                                        :class="['h-full rounded-full transition-all duration-500', isRiskLabel(item.label) ? 'bg-amber-500' : 'bg-emerald-500']"
                                        :style="{ width: item.percent + '%' }"
                                    ></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                        <div class="bg-gray-50/70 px-5 py-3.5 border-b border-gray-100 font-bold text-sm text-gray-800 flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-rose-600 rounded-full"></span>
                            Distribusi Hasil Laboratorium Darah
                        </div>
                        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-3.5 rounded-xl bg-gray-50/80 border border-gray-100 space-y-2">
                                <p class="text-xs font-bold text-gray-700">Gula Darah</p>
                                <div v-for="item in getDistributionEntries(distributions.gula_darah)" :key="item.label" class="flex justify-between text-xs">
                                    <span class="text-gray-600">{{ item.label }}</span>
                                    <span class="font-bold" :class="isRiskLabel(item.label) ? 'text-rose-600' : 'text-emerald-700'">
                                        {{ item.count }} ({{ item.percent }}%)
                                    </span>
                                </div>
                            </div>
                            <div class="p-3.5 rounded-xl bg-gray-50/80 border border-gray-100 space-y-2">
                                <p class="text-xs font-bold text-gray-700">Kolesterol Total</p>
                                <div v-for="item in getDistributionEntries(distributions.kolesterol)" :key="item.label" class="flex justify-between text-xs">
                                    <span class="text-gray-600">{{ item.label }}</span>
                                    <span class="font-bold" :class="isRiskLabel(item.label) ? 'text-rose-600' : 'text-emerald-700'">
                                        {{ item.count }} ({{ item.percent }}%)
                                    </span>
                                </div>
                            </div>
                            <div class="p-3.5 rounded-xl bg-gray-50/80 border border-gray-100 space-y-2">
                                <p class="text-xs font-bold text-gray-700">Asam Urat</p>
                                <div v-for="item in getDistributionEntries(distributions.asam_urat)" :key="item.label" class="flex justify-between text-xs">
                                    <span class="text-gray-600">{{ item.label }}</span>
                                    <span class="font-bold" :class="isRiskLabel(item.label) ? 'text-rose-600' : 'text-emerald-700'">
                                        {{ item.count }} ({{ item.percent }}%)
                                    </span>
                                </div>
                            </div>
                            <div class="p-3.5 rounded-xl bg-gray-50/80 border border-gray-100 space-y-2">
                                <p class="text-xs font-bold text-gray-700">Hemoglobin (Hb)</p>
                                <div v-for="item in getDistributionEntries(distributions.hemoglobin)" :key="item.label" class="flex justify-between text-xs">
                                    <span class="text-gray-600">{{ item.label }}</span>
                                    <span class="font-bold" :class="isRiskLabel(item.label) ? 'text-rose-600' : 'text-emerald-700'">
                                        {{ item.count }} ({{ item.percent }}%)
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                        <div class="bg-gray-50/70 px-5 py-3.5 border-b border-gray-100 font-bold text-sm text-gray-800 flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-sky-600 rounded-full"></span>
                            Lingkar Perut &amp; Tindak Lanjut Screening
                        </div>
                        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="p-3.5 rounded-xl bg-gray-50/80 border border-gray-100 space-y-2.5">
                                <p class="text-xs font-bold text-gray-700">Status Lingkar Perut</p>
                                <div v-for="item in getDistributionEntries(distributions.lingkar_perut)" :key="item.label" class="space-y-1">
                                    <div class="flex justify-between text-xs">
                                        <span class="text-gray-600">{{ item.label }}</span>
                                        <span class="font-bold" :class="isRiskLabel(item.label) ? 'text-rose-600' : 'text-sky-700'">
                                            {{ item.count }} ({{ item.percent }}%)
                                        </span>
                                    </div>
                                    <div class="w-full bg-slate-200/70 rounded-full h-1.5 overflow-hidden">
                                        <div
                                            :class="['h-full rounded-full', isRiskLabel(item.label) ? 'bg-rose-500' : 'bg-sky-500']"
                                            :style="{ width: item.percent + '%' }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                            <div class="p-3.5 rounded-xl bg-gray-50/80 border border-gray-100 space-y-2.5">
                                <p class="text-xs font-bold text-gray-700">Tindak Lanjut</p>
                                <div v-for="item in getDistributionEntries(distributions.tindak_lanjut)" :key="item.label" class="space-y-1">
                                    <div class="flex justify-between text-xs">
                                        <span class="text-gray-600">{{ item.label }}</span>
                                        <span class="font-bold text-indigo-700">
                                            {{ item.count }} ({{ item.percent }}%)
                                        </span>
                                    </div>
                                    <div class="w-full bg-slate-200/70 rounded-full h-1.5 overflow-hidden">
                                        <div
                                            :class="['h-full rounded-full', isRiskLabel(item.label) ? 'bg-rose-500' : 'bg-indigo-500']"
                                            :style="{ width: item.percent + '%' }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- =================================================== -->
            <!-- MODE 2: REKAP PER PASIEN                            -->
            <!-- =================================================== -->
            <template v-else>
                <!-- Filter Bar Periode Mode Per Pasien -->
                <div class="bg-gray-50/70 p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-col lg:flex-row justify-between items-start lg:items-end gap-4">
                    <div class="flex flex-wrap items-end gap-4">
                        <div class="flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest ml-1">Tanggal Mulai</span>
                            <DatePicker
                                v-model="startDate"
                                dateFormat="dd/mm/yy"
                                showIcon
                                iconDisplay="input"
                                class="w-44"
                                inputClass="!border-gray-200 !rounded-xl !text-xs !py-2 !pl-3 !pr-10 shadow-sm w-full"
                            />
                        </div>
                        <div class="hidden sm:flex items-center pb-2.5">
                            <i class="pi pi-arrow-right text-gray-400 text-xs"></i>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest ml-1">Tanggal Akhir</span>
                            <DatePicker
                                v-model="endDate"
                                dateFormat="dd/mm/yy"
                                showIcon
                                iconDisplay="input"
                                class="w-44"
                                inputClass="!border-gray-200 !rounded-xl !text-xs !py-2 !pl-3 !pr-10 shadow-sm w-full"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <Button
                                v-if="pasienRekap"
                                label="Terapkan Periode"
                                icon="pi pi-filter"
                                @click="applyPasienFilter"
                                severity="success"
                                class="!rounded-xl !text-xs font-bold shadow-sm !px-4 !py-2"
                            />
                            <Button
                                label="Reset Periode"
                                icon="pi pi-refresh"
                                @click="resetFilter"
                                severity="secondary"
                                outlined
                                class="!rounded-xl !text-xs font-semibold !px-3 !py-2"
                            />
                        </div>
                    </div>

                    <div v-if="pasienRekap" class="flex items-center gap-2">
                        <Button
                            label="Kembali ke Daftar Pasien"
                            icon="pi pi-users"
                            severity="info"
                            outlined
                            @click="clearSelectedPasien"
                            class="!rounded-xl !text-xs font-bold !px-4 !py-2"
                        />
                    </div>
                </div>

                <!-- Daftar Pasien Screening (Filter, Search, Sort) untuk Memilih Pasien -->
                <div v-if="!pasienRekap" class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="bg-gray-50/70 px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-blue-600 rounded-full"></span>
                            <h3 class="font-bold text-sm text-gray-800">Daftar Pasien Screening</h3>
                        </div>
                        <span class="text-xs text-gray-500">
                            Menampilkan <strong class="text-gray-800">{{ filteredPasienDirectory.length }}</strong> dari {{ formattedPasienOptions.length }} pasien — pilih pasien untuk melihat rekap &amp; tren
                        </span>
                    </div>

                    <!-- Controls: Search, Filter Jenis Pasien, Filter Gender, Sort -->
                    <div class="p-4 border-b border-gray-100 bg-gray-50/40 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="flex flex-col gap-1">
                            <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Cari Pasien</span>
                            <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-blue-500/20">
                                <InputGroupAddon class="!bg-white !border-0 !px-3">
                                    <i class="pi pi-search text-blue-500 text-[10px]"></i>
                                </InputGroupAddon>
                                <InputText
                                    v-model="pasienSearch"
                                    placeholder="Nama / No. RM / NIK / Email..."
                                    class="!border-0 !text-xs !py-2 !pl-0 focus:!ring-0"
                                />
                            </InputGroup>
                        </div>

                        <div class="flex flex-col gap-1">
                            <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Jenis Pasien</span>
                            <Select
                                v-model="pasienFilterTipe"
                                :options="tipePasienOptions"
                                optionLabel="label"
                                optionValue="value"
                                class="w-full !rounded-xl !border-gray-200 !text-xs shadow-sm"
                            />
                        </div>

                        <div class="flex flex-col gap-1">
                            <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Jenis Kelamin</span>
                            <Select
                                v-model="pasienFilterGender"
                                :options="pasienGenderOptions"
                                optionLabel="label"
                                optionValue="value"
                                class="w-full !rounded-xl !border-gray-200 !text-xs shadow-sm"
                            />
                        </div>

                        <div class="flex flex-col gap-1">
                            <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Urutkan</span>
                            <Select
                                v-model="pasienSort"
                                :options="pasienSortOptions"
                                optionLabel="label"
                                optionValue="value"
                                class="w-full !rounded-xl !border-gray-200 !text-xs shadow-sm"
                            />
                        </div>
                    </div>

                    <DataTable
                        :value="filteredPasienDirectory"
                        :paginator="filteredPasienDirectory.length > 10"
                        :rows="10"
                        :rowsPerPageOptions="[10, 25, 50]"
                        dataKey="id"
                        responsiveLayout="scroll"
                        class="p-datatable-sm text-xs"
                        stripedRows
                        emptyMessage="Tidak ada pasien screening yang sesuai dengan filter."
                    >
                        <Column header="No" style="width: 50px">
                            <template #body="{ index }">{{ index + 1 }}</template>
                        </Column>
                        <Column field="nomor_rm" header="No. RM" style="min-width: 120px">
                            <template #body="{ data }">
                                <span class="font-mono text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100">
                                    {{ data.nomor_rm }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Nama Pasien" style="min-width: 220px">
                            <template #body="{ data }">
                                <div class="font-bold text-gray-900">{{ data.nama }}</div>
                                <div class="text-[11px] mt-0.5" :class="data.email ? 'text-teal-700' : 'text-amber-600'">
                                    <i class="pi pi-envelope text-[10px] mr-1"></i>
                                    <span>{{ data.email ? data.email : 'Email belum terdaftar' }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Jenis Pasien" style="min-width: 150px">
                            <template #body="{ data }">
                                <Tag :value="data.tipeLabel" :severity="getTipeSeverity(data.tipe_pasien)" class="!text-[10px]" />
                                <div v-if="data.fakultas" class="text-[10px] text-gray-500 mt-1">
                                    {{ data.fakultas }}{{ data.prodi ? ' / ' + data.prodi : '' }}
                                </div>
                            </template>
                        </Column>
                        <Column header="J.K / Usia" style="min-width: 115px">
                            <template #body="{ data }">
                                <div class="font-medium text-gray-700">{{ data.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                                <div class="text-[10px] text-gray-500">{{ data.umur !== null ? `${data.umur} Thn` : '-' }}</div>
                            </template>
                        </Column>
                        <Column header="Riwayat Screening" style="min-width: 150px">
                            <template #body="{ data }">
                                <div class="font-bold text-gray-800">{{ data.screening_count }} kali</div>
                                <div class="text-[10px] text-gray-500">Terakhir: {{ formatLastScreening(data.last_screening_at) }}</div>
                            </template>
                        </Column>
                        <Column header="Aksi" style="width: 150px" class="text-center">
                            <template #body="{ data }">
                                <Button
                                    label="Lihat Rekap"
                                    icon="pi pi-chart-line"
                                    severity="success"
                                    size="small"
                                    class="!rounded-xl !text-[11px] font-bold !px-3 !py-1.5 shadow-sm"
                                    @click="selectPasienFromList(data.id)"
                                />
                            </template>
                        </Column>
                    </DataTable>
                </div>

                <!-- Konten Rekap Pasien Terpilih -->
                <template v-else>
                    <!-- Identitas Pasien & Email Status -->
                    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-teal-500 to-cyan-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                <i class="pi pi-user text-xl"></i>
                            </div>
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-gray-900">{{ pasienRekap.pasien.nama }}</h3>
                                    <Tag :value="pasienRekap.pasien.nomor_rm" severity="secondary" class="!text-[10px] !font-mono" />
                                    <Tag :value="pasienRekap.pasien.tipe_pasien_label" severity="info" class="!text-[10px]" />
                                </div>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
                                    <span>{{ pasienRekap.pasien.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                                    <span>Usia: <strong class="text-gray-700">{{ pasienRekap.pasien.umur !== null ? `${pasienRekap.pasien.umur} Thn` : '-' }}</strong></span>
                                    <span v-if="pasienRekap.pasien.fakultas">
                                        {{ pasienRekap.pasien.tipe_pasien === 'tendik' ? 'Unit Kerja' : 'Fakultas' }}:
                                        <strong class="text-gray-700">{{ pasienRekap.pasien.fakultas }}</strong>
                                        <template v-if="pasienRekap.pasien.prodi"> / {{ pasienRekap.pasien.prodi }}</template>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <div
                                class="flex items-center gap-2 px-3.5 py-2 rounded-xl border text-xs"
                                :class="pasienRekap.pasien.email ? 'bg-teal-50/70 border-teal-200 text-teal-800' : 'bg-amber-50 border-amber-200 text-amber-800'"
                            >
                                <i class="pi pi-envelope text-xs"></i>
                                <span v-if="pasienRekap.pasien.email">
                                    Email: <strong>{{ pasienRekap.pasien.email }}</strong>
                                </span>
                                <span v-else>
                                    <strong>Email belum terdaftar</strong> pada data pasien
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- KPI Ringkasan Pasien -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Kunjungan Screening</span>
                            <p class="text-3xl font-black text-teal-600 mt-2">{{ pasienRekap.summary.total_screening }}</p>
                            <p class="text-xs text-gray-500 mt-1">Total pemeriksaan screening pada periode ini</p>
                        </div>
                        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">IMT Rata-rata</span>
                                <Tag
                                    v-if="pasienRekap.averages.imt.value !== null"
                                    :value="pasienRekap.averages.imt.category"
                                    :severity="getImtSeverity(pasienRekap.averages.imt.category)"
                                    class="!text-[10px]"
                                />
                            </div>
                            <p class="text-3xl font-black text-gray-900 mt-2">
                                {{ pasienRekap.averages.imt.value ?? '-' }}
                                <span v-if="pasienRekap.averages.imt.value !== null" class="text-xs font-semibold text-gray-400">kg/m2</span>
                            </p>
                            <p class="text-xs text-gray-500 mt-1">Perubahan: <strong class="text-gray-700">{{ pasienRekap.comparison.imt.delta_label }}</strong></p>
                        </div>
                        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Tekanan Darah Rata-rata</span>
                                <Tag
                                    v-if="pasienRekap.averages.tekanan_darah.formatted"
                                    :value="pasienRekap.averages.tekanan_darah.category"
                                    :severity="getTdSeverity(pasienRekap.averages.tekanan_darah.category)"
                                    class="!text-[10px]"
                                />
                            </div>
                            <p class="text-3xl font-black text-gray-900 mt-2">
                                {{ pasienRekap.averages.tekanan_darah.formatted ?? '-' }}
                                <span v-if="pasienRekap.averages.tekanan_darah.formatted" class="text-xs font-semibold text-gray-400">mmHg</span>
                            </p>
                            <p class="text-xs text-gray-500 mt-1">Perubahan: <strong class="text-gray-700">{{ pasienRekap.comparison.tekanan_darah.delta_label }}</strong></p>
                        </div>
                        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100">
                            <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Hasil Perlu Perhatian</span>
                            <p class="text-3xl font-black text-rose-600 mt-2">{{ pasienRekap.summary.persen_abnormal }}%</p>
                            <p class="text-xs text-gray-500 mt-1">
                                {{ pasienRekap.summary.total_abnormal }} dari {{ pasienRekap.summary.total_terukur }} pemeriksaan
                            </p>
                        </div>
                    </div>

                    <!-- Grafik Tren Individual Pasien -->
                    <div v-if="pasienRekap.trends.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                            <div class="mb-4">
                                <h4 class="font-bold text-sm text-gray-800">Tren IMT &amp; Tekanan Darah Pasien</h4>
                                <p class="text-xs text-gray-500 mt-0.5">Perkembangan sistolik, diastolik (mmHg), dan IMT pada setiap kunjungan screening</p>
                            </div>
                            <div class="h-72">
                                <Chart type="line" :data="pasienBpImtChartData" :options="bpImtChartOptions" class="h-full w-full" />
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                            <div class="mb-4">
                                <h4 class="font-bold text-sm text-gray-800">Tren Laboratorium Darah Pasien</h4>
                                <p class="text-xs text-gray-500 mt-0.5">Perkembangan gula darah, kolesterol, asam urat, dan hemoglobin</p>
                            </div>
                            <div class="h-72">
                                <Chart type="line" :data="pasienLabChartData" :options="labChartOptions" class="h-full w-full" />
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="bg-white rounded-2xl border border-gray-100 border-dashed p-10 flex flex-col items-center justify-center text-gray-400"
                    >
                        <i class="pi pi-calendar-times text-3xl mb-2 text-gray-300"></i>
                        <p class="text-sm font-semibold text-gray-600">Tidak ada kunjungan screening pada periode ini</p>
                        <p class="text-xs text-gray-400 mt-1">Perluas rentang tanggal mulai dan akhir untuk melihat riwayat screening pasien ini</p>
                    </div>

                    <!-- Tabel Perbandingan Awal vs Terakhir & Rata-rata -->
                    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                        <div class="bg-gray-50/70 px-6 py-4 border-b border-gray-100 flex items-center gap-2">
                            <span class="w-1.5 h-4 bg-teal-600 rounded-full"></span>
                            <h3 class="font-bold text-sm text-gray-800">Ringkasan Rata-rata &amp; Perkembangan (Awal vs Terakhir)</h3>
                        </div>
                        <DataTable
                            :value="pasienComparisonRows"
                            dataKey="label"
                            responsiveLayout="scroll"
                            class="p-datatable-sm text-xs"
                            stripedRows
                        >
                            <Column field="label" header="Parameter" style="min-width: 190px">
                                <template #body="{ data }">
                                    <span class="font-bold text-gray-800">{{ data.label }}</span>
                                </template>
                            </Column>
                            <Column field="avg" header="Rata-rata" style="min-width: 110px">
                                <template #body="{ data }">
                                    <span class="font-bold text-teal-700">{{ data.avg }}</span>
                                </template>
                            </Column>
                            <Column field="first" header="Hasil Pertama" style="min-width: 110px" />
                            <Column field="latest" header="Hasil Terakhir" style="min-width: 110px">
                                <template #body="{ data }">
                                    <span class="font-semibold text-gray-900">{{ data.latest }}</span>
                                </template>
                            </Column>
                            <Column field="delta" header="Perubahan" style="min-width: 110px">
                                <template #body="{ data }">
                                    <span class="font-mono font-bold text-gray-700">{{ data.delta }}</span>
                                </template>
                            </Column>
                            <Column field="note" header="Keterangan" style="min-width: 210px">
                                <template #body="{ data }">
                                    <span class="text-gray-500">{{ data.note }}</span>
                                </template>
                            </Column>
                        </DataTable>
                    </div>

                    <!-- Tabel Riwayat Detail Screening Pasien -->
                    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
                        <div class="bg-gray-50/70 px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-1.5 h-4 bg-blue-600 rounded-full"></span>
                                <h3 class="font-bold text-sm text-gray-800">Riwayat Detail Screening Pasien</h3>
                            </div>
                            <span class="text-xs text-gray-500">{{ pasienRekap.history.length }} pemeriksaan</span>
                        </div>

                        <DataTable
                            :value="pasienRekap.history"
                            :paginator="pasienRekap.history.length > 10"
                            :rows="10"
                            dataKey="id"
                            responsiveLayout="scroll"
                            class="p-datatable-sm text-xs"
                            stripedRows
                            emptyMessage="Tidak ada riwayat screening pada periode ini."
                        >
                            <Column header="No" style="width: 48px">
                                <template #body="{ index }">{{ index + 1 }}</template>
                            </Column>
                            <Column header="Tanggal" style="min-width: 135px">
                                <template #body="{ data }">
                                    <div class="font-bold text-gray-800">{{ data.tanggal_label }}</div>
                                    <div class="text-[10px] text-gray-400 font-mono">{{ data.nomor_kunjungan }}</div>
                                </template>
                            </Column>
                            <Column header="IMT" style="min-width: 125px">
                                <template #body="{ data }">
                                    <div :class="data.imt_critical ? 'text-rose-600 font-bold' : 'text-gray-800 font-semibold'">
                                        {{ data.imt ?? '-' }}
                                    </div>
                                    <div class="text-[10px] text-gray-500">{{ data.imt_category }}</div>
                                </template>
                            </Column>
                            <Column header="Lingkar Perut" style="min-width: 115px">
                                <template #body="{ data }">
                                    <div :class="data.lp_critical ? 'text-rose-600 font-bold' : 'text-gray-800 font-semibold'">
                                        {{ data.lingkar_perut !== null ? `${data.lingkar_perut} cm` : '-' }}
                                    </div>
                                    <div class="text-[10px] text-gray-500">{{ data.lp_status }}</div>
                                </template>
                            </Column>
                            <Column header="Tekanan Darah" style="min-width: 130px">
                                <template #body="{ data }">
                                    <div :class="data.td_critical ? 'text-rose-600 font-bold' : 'text-gray-800 font-semibold'">
                                        {{ data.tekanan_darah ?? '-' }}
                                    </div>
                                    <div class="text-[10px] text-gray-500">{{ data.td_category }}</div>
                                </template>
                            </Column>
                            <Column header="Gula Darah" style="min-width: 115px">
                                <template #body="{ data }">
                                    <div :class="data.gd_critical ? 'text-rose-600 font-bold' : 'text-gray-800 font-semibold'">
                                        {{ data.gula_darah !== null ? `${data.gula_darah} mg/dL` : '-' }}
                                    </div>
                                    <div class="text-[10px] text-gray-500">{{ data.gd_category }}</div>
                                </template>
                            </Column>
                            <Column header="Kolesterol" style="min-width: 115px">
                                <template #body="{ data }">
                                    <div :class="data.kolesterol_critical ? 'text-rose-600 font-bold' : 'text-gray-800 font-semibold'">
                                        {{ data.kolesterol !== null ? `${data.kolesterol} mg/dL` : '-' }}
                                    </div>
                                    <div class="text-[10px] text-gray-500">{{ data.kolesterol_category }}</div>
                                </template>
                            </Column>
                            <Column header="Asam Urat" style="min-width: 110px">
                                <template #body="{ data }">
                                    <div :class="data.au_critical ? 'text-rose-600 font-bold' : 'text-gray-800 font-semibold'">
                                        {{ data.asam_urat !== null ? `${data.asam_urat} mg/dL` : '-' }}
                                    </div>
                                    <div class="text-[10px] text-gray-500">{{ data.au_category }}</div>
                                </template>
                            </Column>
                            <Column header="Hemoglobin" style="min-width: 100px">
                                <template #body="{ data }">
                                    <div :class="data.hb_critical ? 'text-rose-600 font-bold' : 'text-gray-800 font-semibold'">
                                        {{ data.hemoglobin !== null ? `${data.hemoglobin} g/dL` : '-' }}
                                    </div>
                                    <div class="text-[10px] text-gray-500">{{ data.hb_category }}</div>
                                </template>
                            </Column>
                            <Column header="Tindak Lanjut" style="min-width: 150px">
                                <template #body="{ data }">
                                    <Tag
                                        :value="data.tindak_lanjut_label"
                                        :severity="data.tindak_lanjut === 'rujuk' ? 'danger' : (data.tindak_lanjut === 'rawat_jalan' ? 'info' : (data.tindak_lanjut === 'edukasi' ? 'success' : 'secondary'))"
                                        class="!text-[10px]"
                                    />
                                    <p v-if="data.keterangan" class="text-[10px] text-gray-500 mt-1">{{ data.keterangan }}</p>
                                </template>
                            </Column>
                        </DataTable>
                    </div>
                </template>
            </template>
        </div>
    </AppLayout>
</template>
