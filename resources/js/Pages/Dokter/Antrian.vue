<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import Dialog from 'primevue/dialog';
import Textarea from 'primevue/textarea';
import InputText from 'primevue/inputtext';
import Card from 'primevue/card';
import Checkbox from 'primevue/checkbox';
import InputNumber from 'primevue/inputnumber';
import Select from 'primevue/select';
import AutoComplete from 'primevue/autocomplete';
import DatePicker from 'primevue/datepicker';
import InputGroup from 'primevue/inputgroup';
import InputGroupAddon from 'primevue/inputgroupaddon';
import { useToast } from 'primevue/usetoast';
import Tabs from 'primevue/tabs';
import TabList from 'primevue/tablist';
import Tab from 'primevue/tab';
import TabPanels from 'primevue/tabpanels';
import TabPanel from 'primevue/tabpanel';
import Avatar from 'primevue/avatar';
import Swal from 'sweetalert2';
import { icd10List } from '@/data/icd10';


interface Obat {
    id: number;
    kode: string;
    nama: string;
    satuan: string;
    stok: number;
}

interface Tindakan {
    id: number;
    kode: string;
    nama: string;
    biaya: number;
}

interface AntrianItem {
    id: number;
    nomor_kunjungan: string;
    catatan: string;
    tanggal_kunjungan: string;
    created_at: string;
    pasien: {
        id: number;
        nomor_rm: string;
        nama: string;
        jenis_kelamin: string;
        tanggal_lahir: string;
        tipe_pasien: string;
        golongan_darah?: string;
    };
    jenis_layanan: string;
    anamnesis: {
        tekanan_darah: string;
        suhu: number;
        nadi: number;
        respirasi: number;
        tinggi_badan: number;
        berat_badan: number;
        keluhan_utama: string;
        riwayat_alergi: string;
        buta_warna?: string;
    } | null;
}

interface Props {
    antrian: AntrianItem[];
    obats: Obat[];
    tindakans: Tindakan[];
    pasien_selesai: AntrianItem[];
    antrian_terlewat: AntrianItem[];
    filters: {
        tanggal_selesai?: string;
        searchSelesai?: string;
        is_filtered?: boolean;
        jenis_layanan?: string;
        tipe_pasien?: string;
    };
}

const props = defineProps<Props>();
const toast = useToast();
const page = usePage<any>();
const currentUser = page.props.auth?.user;
const canProcessPemeriksaan = ['superadmin', 'dokter'].includes(currentUser?.role);
const canManageAntrian = ['superadmin', 'admin'].includes(currentUser?.role);

const showPemeriksaanDialog = ref(false);
const showSuratSehatDialog = ref(false);
const selectedPasien = ref<AntrianItem | null>(null);

const searchSelesai = ref(props.filters?.searchSelesai || '');
const searchAntrian = ref('');
const searchTerlewat = ref('');
const searchSuratSehat = ref('');
const filterTanggal = ref(props.filters?.tanggal_selesai ? new Date(props.filters.tanggal_selesai) : null);
const activeTab = ref((typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('tab') : null) || (props.filters?.is_filtered ? '1' : '0'));

const filterJenisLayanan = ref(props.filters?.jenis_layanan === 'semua' ? '' : (props.filters?.jenis_layanan || ''));
const filterTipePasien = ref(props.filters?.tipe_pasien === 'semua' ? '' : (props.filters?.tipe_pasien || ''));

const sortOptions = [
    { label: 'Waktu: Terbaru', value: 'waktu_desc' },
    { label: 'Waktu: Terlama', value: 'waktu_asc' },
    { label: 'Jadwal: Terbaru', value: 'jadwal_desc' },
    { label: 'Jadwal: Terlama', value: 'jadwal_asc' },
    { label: 'Pasien: A-Z', value: 'nama_asc' },
    { label: 'Pasien: Z-A', value: 'nama_desc' },
    { label: 'No. Kunjungan: A-Z', value: 'kunjungan_asc' },
    { label: 'No. Kunjungan: Z-A', value: 'kunjungan_desc' },
];
const selectedSort = ref('waktu_desc');
const selectedSortTerlewat = ref('jadwal_desc');
const selectedSortSelesai = ref('waktu_desc');
const selectedSortSuratSehat = ref('waktu_desc');
const selectedSortSelesaiSuratSehat = ref('waktu_desc');

const sortDokterItems = <T extends { created_at?: string; updated_at?: string; tanggal_kunjungan?: string; nomor_kunjungan?: string; pasien?: { nama?: string } }>(
    items: T[] | undefined,
    sortKey: string
): T[] => {
    const list = [...(items || [])];
    list.sort((a, b) => {
        switch (sortKey) {
            case 'waktu_asc':
                return new Date(a.updated_at || a.created_at || 0).getTime() - new Date(b.updated_at || b.created_at || 0).getTime();
            case 'waktu_desc':
                return new Date(b.updated_at || b.created_at || 0).getTime() - new Date(a.updated_at || a.created_at || 0).getTime();
            case 'jadwal_asc':
                return new Date(a.tanggal_kunjungan || a.created_at || 0).getTime() - new Date(b.tanggal_kunjungan || b.created_at || 0).getTime();
            case 'jadwal_desc':
                return new Date(b.tanggal_kunjungan || b.created_at || 0).getTime() - new Date(a.tanggal_kunjungan || a.created_at || 0).getTime();
            case 'nama_asc':
                return (a.pasien?.nama || '').localeCompare(b.pasien?.nama || '', 'id');
            case 'nama_desc':
                return (b.pasien?.nama || '').localeCompare(a.pasien?.nama || '', 'id');
            case 'kunjungan_asc':
                return (a.nomor_kunjungan || '').localeCompare(b.nomor_kunjungan || '', 'id');
            case 'kunjungan_desc':
                return (b.nomor_kunjungan || '').localeCompare(a.nomor_kunjungan || '', 'id');
            default:
                return 0;
        }
    });
    return list;
};


const doFilterSelesai = () => {
    applyGlobalFilter();
};

const resetFilterSelesai = () => {
    searchSelesai.value = '';
    filterTanggal.value = null;
    router.get(route('dokter.antrian'), {}, { replace: true });
};

const resetFilterSuratSehat = () => {
    searchSelesai.value = '';
    filterTanggal.value = null;
    router.get(route('dokter.antrian'), { tab: '4' }, { replace: true });
};

const applyGlobalFilter = () => {
    const params: any = {};

    if (searchSelesai.value) params.searchSelesai = searchSelesai.value;
    if (filterTanggal.value) {
        const d = filterTanggal.value;
        const pad = (n: number) => String(n).padStart(2, '0');
        params.tanggal_selesai = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }
    
    if (filterJenisLayanan.value) params.jenis_layanan = filterJenisLayanan.value;
    if (filterTipePasien.value) params.tipe_pasien = filterTipePasien.value;
    
    // Aktifkan filter hanya jika ada input
    if (Object.keys(params).length > 0) {
        params.is_filtered = 1;
    }
    
    params.tab = activeTab.value;
    
    router.get(route('dokter.antrian'), params, { 
        preserveState: true,
        replace: true,
        preserveScroll: true
    });
};


const form = useForm({
    rekam_medis_id: 0,
    pemeriksaan_fisik: '',
    hasil_pemeriksaan: '',
    diagnosis_utama: '',
    diagnosis_sekunder: '',
    kode_icd10: '',
    prognosis: '',
    anjuran: '',
    penatalaksanaan_medis: '',
    selectedTindakans: [] as number[],
    resepObat: [] as { obat_id: number; jumlah: number; dosis: string; aturan_pakai: string; keterangan: string }[],
    // Surat Keterangan Dokter
    buat_surat: false,
    jenis_surat: '' as string,
    keperluan_surat: '',
    jumlah_hari_istirahat: 1,
    tanggal_mulai: null as Date | null,
    tanggal_selesai: null as Date | null,
    // Fisik Surat Sehat
    tinggi_badan: null as number | null,
    berat_badan: null as number | null,
    tekanan_darah: '',
    nadi: null as number | null,
    suhu: null as number | null,
    golongan_darah: '',
    buta_warna: '',
});

const golonganDarahOptions = [
    { label: 'A', value: 'A' },
    { label: 'B', value: 'B' },
    { label: 'AB', value: 'AB' },
    { label: 'O', value: 'O' },
    { label: 'Tidak Tahu', value: 'Tidak Tahu' }
];

const prognosisOptions = [
    { label: 'Baik', value: 'Baik' },
    { label: 'Sedang', value: 'Sedang' },
    { label: 'Buruk', value: 'Buruk' }
];


const butaWarnaOptions = [
    { label: 'Tidak Buta Warna', value: 'Tidak Buta Warna' },
    { label: 'Buta Warna', value: 'Buta Warna' }
];

// icd10List imported from centralized data module @/data/icd10

const filteredDiagnoses = ref<string[]>([]);

const searchDiagnosis = (event: any) => {
    const query = event.query.toLowerCase();
    filteredDiagnoses.value = icd10List.filter(item => item.toLowerCase().includes(query));
};

const onDiagnosisSelect = (event: any) => {
    const selected = event.value;
    const parts = selected.split(' - ');
    if (parts.length > 1) {
        form.kode_icd10 = parts[0];
        form.diagnosis_utama = parts.slice(1).join(' - ');
    }
};

const jenisSuratOptions = [
    { label: 'Surat Keterangan Sehat', value: 'surat_sehat' },
    { label: 'Surat Keterangan Sakit', value: 'surat_sakit' },
];

const getStatusLabel = (status: string) => {
    const labels: Record<string, string> = {
        menunggu_perawat: 'Menunggu Perawat',
        proses_anamnesis: 'Proses Anamnesis',
        siap_dokter: 'Siap Dokter',
        sedang_diperiksa: 'Sedang Diperiksa',
        selesai: 'Selesai',
        batal: 'Batal'
    };
    return labels[status] || status?.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') || status;
};

const getStatusSeverity = (status: string) => {
    const severities: Record<string, string> = {
        menunggu_perawat: 'warn',
        proses_anamnesis: 'info',
        siap_dokter: 'info',
        sedang_diperiksa: 'warn',
        selesai: 'success',
        batal: 'danger'
    };
    return severities[status] || 'secondary';
};

const openPemeriksaanDialog = (item: AntrianItem) => {
    selectedPasien.value = item;
    form.rekam_medis_id = item.id;
    if (item.jenis_layanan === 'surat_sehat') {
        if (item.anamnesis) {
            form.tinggi_badan = item.anamnesis.tinggi_badan;
            form.berat_badan = item.anamnesis.berat_badan;
            form.tekanan_darah = item.anamnesis.tekanan_darah || '';
            form.nadi = item.anamnesis.nadi;
            form.suhu = item.anamnesis.suhu;
            form.buta_warna = item.anamnesis.buta_warna || '';
        }
        if (item.pasien) {
            form.golongan_darah = item.pasien.golongan_darah || '';
        }
        showSuratSehatDialog.value = true;
    } else {
        router.get(route('dokter.pemeriksaan.form', item.id));
    }
};

const closeDialog = () => {
    showPemeriksaanDialog.value = false;
    showSuratSehatDialog.value = false;
    selectedPasien.value = null;
    resetForm();
};

const getSuratList = (data: any) => {
    if (data.surat_dokters && data.surat_dokters.length > 0) {
        return data.surat_dokters;
    }
    if (data.surat_dokter) {
        return [data.surat_dokter];
    }
    return [];
};

const showNomorSuratDialog = ref(false);
const selectedSuratDokter = ref<any>(null);
const nomorSuratForm = useForm({
    nomor_input: null as number | null
});
const currentYear = new Date().getFullYear();

const openNomorSuratDialog = (surat: any) => {
    selectedSuratDokter.value = surat;
    nomorSuratForm.nomor_input = null;
    showNomorSuratDialog.value = true;
};

const submitNomorSurat = () => {
    if (!selectedSuratDokter.value) return;
    
    nomorSuratForm.patch(route('surat-dokter.update-nomor', selectedSuratDokter.value.id), {
        onSuccess: () => {
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Nomor surat berhasil disimpan', life: 3000 });
            showNomorSuratDialog.value = false;
            selectedSuratDokter.value = null;
        },
        onError: () => {
            toast.add({ severity: 'error', summary: 'Gagal', detail: 'Periksa kembali isian Anda', life: 3000 });
        }
    });
};

const deleteAntrian = (item: AntrianItem) => {
    Swal.fire({
        title: 'Konfirmasi Hapus',
        text: `Apakah Anda yakin ingin menghapus antrian untuk pasien ${item.pasien?.nama}?`,
        icon: 'warning',
        iconColor: '#f43f5e',
        showCancelButton: true,
        buttonsStyling: false,
        background: '#ffffff',
        customClass: {
            popup: 'rounded-3xl shadow-2xl border border-gray-100',
            title: 'text-2xl font-bold !text-rose-700',
            htmlContainer: 'text-gray-500 text-sm mt-2',
            actions: 'flex gap-3 mt-6',
            confirmButton: '!bg-gradient-to-r !from-rose-500 !to-red-600 hover:!from-rose-600 hover:!to-red-700 !text-white rounded-xl px-6 py-2.5 font-semibold transition-all shadow-md hover:shadow-lg',
            cancelButton: 'bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl px-6 py-2.5 font-semibold transition-all border border-gray-200'
        },
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('antrian.destroy', item.id), {
                onSuccess: () => {
                    toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Antrian berhasil dihapus', life: 3000 });
                },
                onError: () => {
                    toast.add({ severity: 'error', summary: 'Gagal', detail: 'Gagal menghapus antrian', life: 3000 });
                }
            });
        }
    });
};

const resetForm = () => {
    form.reset();
    form.clearErrors();
};

const addResepObat = () => {
    form.resepObat.push({
        obat_id: 0,
        jumlah: 1,
        dosis: '',
        aturan_pakai: '',
        keterangan: ''
    });
};

const removeResepObat = (index: number) => {
    form.resepObat.splice(index, 1);
};

const submitPemeriksaan = () => {
    form.post(route('dokter.pemeriksaan.store'), {
        onSuccess: () => {
            toast.add({
                severity: 'success',
                summary: 'Berhasil',
                detail: 'Data pemeriksaan berhasil disimpan',
                life: 3000
            });
            closeDialog();
        },
        onError: () => {
            toast.add({
                severity: 'error',
                summary: 'Gagal',
                detail: 'Periksa kembali field yang ditandai merah',
                life: 5000
            });
        }
    });
};

const submitSuratSehat = () => {
    form.diagnosis_utama = 'Pemeriksaan Sehat';
    form.buat_surat = true;
    form.jenis_surat = 'surat_sehat';
    
    form.post(route('dokter.pemeriksaan.store'), {
        onSuccess: () => {
            toast.add({
                severity: 'success',
                summary: 'Berhasil',
                detail: 'Surat sehat berhasil disimpan',
                life: 3000
            });
            closeDialog();
        },
        onError: () => {
            toast.add({
                severity: 'error',
                summary: 'Gagal',
                detail: 'Gagal menyimpan surat sehat',
                life: 5000
            });
        }
    });
};

const getAge = (birthDate: string) => {
    const today = new Date();
    const birth = new Date(birthDate);
    let age = today.getFullYear() - birth.getFullYear();
    const m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) {
        age--;
    }
    return age;
};

const filteredUmum = computed(() => {
    let list = props.antrian.filter(item => item.jenis_layanan !== 'surat_sehat');
    if (searchAntrian.value) {
        const s = searchAntrian.value.toLowerCase();
        list = list.filter(item =>
            item.pasien.nama.toLowerCase().includes(s) ||
            item.pasien.nomor_rm.toLowerCase().includes(s) ||
            item.nomor_kunjungan.toLowerCase().includes(s)
        );
    }
    return sortDokterItems(list, selectedSort.value);
});

const filteredSuratSehat = computed(() => {
    let list = props.antrian.filter(item => item.jenis_layanan === 'surat_sehat');
    if (searchSuratSehat.value) {
        const s = searchSuratSehat.value.toLowerCase();
        list = list.filter(item =>
            item.pasien.nama.toLowerCase().includes(s) ||
            item.pasien.nomor_rm.toLowerCase().includes(s) ||
            item.nomor_kunjungan.toLowerCase().includes(s)
        );
    }
    return sortDokterItems(list, selectedSortSuratSehat.value);
});

const selesaiUmum = computed(() => {
    const list = props.pasien_selesai.filter(item => item.jenis_layanan !== 'surat_sehat');
    return sortDokterItems(list, selectedSortSelesai.value);
});

const selesaiSuratSehat = computed(() => {
    const list = props.pasien_selesai.filter(item => item.jenis_layanan === 'surat_sehat');
    return sortDokterItems(list, selectedSortSelesaiSuratSehat.value);
});

const filteredTerlewat = computed(() => {
    let list = props.antrian_terlewat || [];
    if (searchTerlewat.value) {
        const s = searchTerlewat.value.toLowerCase();
        list = list.filter(item =>
            item.pasien.nama.toLowerCase().includes(s) ||
            item.pasien.nomor_rm.toLowerCase().includes(s) ||
            item.nomor_kunjungan.toLowerCase().includes(s)
        );
    }
    return sortDokterItems(list, selectedSortTerlewat.value);
});

// Watcher untuk filter global
import { watch } from 'vue';
watch([filterJenisLayanan, filterTipePasien], () => {
    applyGlobalFilter();
});

const getLayananLabel = (layanan: string) => {
    const labels: Record<string, string> = {
        berobat: 'Pemeriksaan Umum',
        surat_sehat: 'Surat Sehat',
        screening: 'Screening',
    };
    return labels[layanan] || layanan;
};

const getTipePasienLabel = (tipe: string) => {
    const labels: Record<string, string> = {
        mahasiswa: 'Mahasiswa',
        dosen: 'Dosen',
        tendik: 'Tendik',
        umum: 'Umum'
    };
    return labels[tipe] || tipe;
};
</script>

<template>
    <Head title="Pasien Siap Periksa" />
    <AppLayout>
        <template #header>Antrian Pasien</template>

        <div class="space-y-6">


            <Tabs v-model:value="activeTab" class="bg-transparent">
                <TabList class="!bg-white/80 !backdrop-blur-md !border-b !border-gray-200 !rounded-t-xl overflow-hidden shadow-sm sticky top-0 z-10">
                    <Tab value="0" class="!px-8 !py-4 !transition-all !duration-300">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg" :class="activeTab === '0' ? 'bg-emerald-100 text-emerald-600' : 'bg-gray-100 text-gray-400'">
                                <i class="pi pi-check-circle text-lg"></i>
                            </div>
                            <div class="flex flex-col items-start">
                                <span class="font-bold" :class="activeTab === '0' ? 'text-emerald-700' : 'text-gray-500'">Siap Diperiksa</span>
                                <span class="text-[10px] uppercase tracking-wider font-semibold opacity-60">{{ props.antrian.filter(i => i.jenis_layanan !== 'surat_sehat').length }} Pasien Menunggu</span>
                            </div>
                        </div>
                    </Tab>
                    <Tab value="1" class="!px-8 !py-4 !transition-all !duration-300">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg" :class="activeTab === '1' ? 'bg-blue-100 text-blue-600' : 'bg-gray-100 text-gray-400'">
                                <i class="pi pi-history text-lg"></i>
                            </div>
                            <div class="flex flex-col items-start">
                                <span class="font-bold" :class="activeTab === '1' ? 'text-blue-700' : 'text-gray-500'">Sudah Diperiksa</span>
                                <span class="text-[10px] uppercase tracking-wider font-semibold opacity-60">{{ pasien_selesai?.length || 0 }} Riwayat</span>
                            </div>
                        </div>
                    </Tab>
                    <Tab value="2" class="!px-8 !py-4 !transition-all !duration-300">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg" :class="activeTab === '2' ? 'bg-orange-100 text-orange-600' : 'bg-gray-100 text-gray-400'">
                                <i class="pi pi-exclamation-triangle text-lg"></i>
                            </div>
                            <div class="flex flex-col items-start">
                                <span class="font-bold" :class="activeTab === '2' ? 'text-orange-700' : 'text-gray-500'">Terlewat Jadwal</span>
                                <span class="text-[10px] uppercase tracking-wider font-semibold opacity-60">{{ antrian_terlewat?.length || 0 }} Terlewat</span>
                            </div>
                        </div>
                    </Tab>
                    <Tab value="3" class="!px-8 !py-4 !transition-all !duration-300">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg" :class="activeTab === '3' ? 'bg-purple-100 text-purple-600' : 'bg-gray-100 text-gray-400'">
                                <i class="pi pi-file-edit text-lg"></i>
                            </div>
                            <div class="flex flex-col items-start">
                                <span class="font-bold" :class="activeTab === '3' ? 'text-purple-700' : 'text-gray-500'">Surat Sehat</span>
                                <span class="text-[10px] uppercase tracking-wider font-semibold opacity-60">{{ props.antrian.filter(i => i.jenis_layanan === 'surat_sehat').length }} Pasien</span>
                            </div>
                        </div>
                    </Tab>
                    <Tab value="4" class="!px-8 !py-4 !transition-all !duration-300">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg" :class="activeTab === '4' ? 'bg-teal-100 text-teal-600' : 'bg-gray-100 text-gray-400'">
                                <i class="pi pi-check-square text-lg"></i>
                            </div>
                            <div class="flex flex-col items-start">
                                <span class="font-bold" :class="activeTab === '4' ? 'text-teal-700' : 'text-gray-500'">Surat Sehat Selesai</span>
                                <span class="text-[10px] uppercase tracking-wider font-semibold opacity-60">{{ selesaiSuratSehat.length }} Riwayat</span>
                            </div>
                        </div>
                    </Tab>
                </TabList>

                <TabPanels class="!bg-transparent !p-0 !mt-4">
                    <TabPanel value="0" class="!p-0">
                        <Card class="shadow-md border-0 overflow-hidden ring-1 ring-gray-200">
                            <template #content>
                                <div class="mb-6">
                                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2 mb-4">
                                        <span class="w-2 h-6 bg-emerald-500 rounded-full"></span>
                                        Daftar Antrian Pasien
                                    </h3>
                                    
                                    <div class="bg-gray-50/50 p-4 rounded-xl border border-gray-100 w-full max-w-xl shadow-sm space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <!-- Field: Search -->
                                            <div class="flex flex-col gap-1.5">
                                                <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Cari Pasien</span>
                                                <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-emerald-500/20 transition-all">
                                                    <InputGroupAddon class="!bg-white !border-0 !px-3">
                                                        <i class="pi pi-search text-emerald-500 text-[10px]"></i>
                                                    </InputGroupAddon>
                                                    <InputText
                                                        v-model="searchAntrian"
                                                        placeholder="Nama / RM / No. Kunj..."
                                                        class="!border-0 !text-xs !py-2 !pl-0 focus:!ring-0 placeholder:text-gray-300"
                                                    />
                                                </InputGroup>
                                            </div>

                                            <!-- Field: Sort -->
                                            <div class="flex flex-col gap-1.5">
                                                <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Urutan Antrian</span>
                                                <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-emerald-500/20 transition-all">
                                                    <InputGroupAddon class="!bg-white !border-0 !px-3">
                                                        <i class="pi pi-sort-alt text-emerald-500 text-[10px]"></i>
                                                    </InputGroupAddon>
                                                    <Select 
                                                        v-model="selectedSort" 
                                                        :options="sortOptions" 
                                                        optionLabel="label" 
                                                        optionValue="value"
                                                        placeholder="Urutkan" 
                                                        class="!border-0 !text-xs !py-0 focus:!ring-0 flex-1"
                                                        :pt="{
                                                            root: { class: '!border-0 !shadow-none' },
                                                            label: { class: '!py-2 !px-0 !text-xs' }
                                                        }"
                                                    />
                                                </InputGroup>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                    <DataTable
                        :value="filteredUmum"
                        :paginator="filteredUmum.length > 10"
                        :rows="10"
                        dataKey="id"
                        responsiveLayout="scroll"
                        class="p-datatable-sm"
                        emptyMessage="Tidak ada pasien yang siap diperiksa"
                    >
                        <Column header="No" style="width: 60px">
                            <template #body="{ index }">
                                {{ index + 1 }}
                            </template>
                        </Column>
                        <Column field="nomor_kunjungan" header="No. Kunjungan" style="width: 150px">
                            <template #body="{ data }">
                                <span class="font-mono text-[11px] text-emerald-700 bg-emerald-50 px-2 py-1 rounded border border-emerald-100/50 shadow-sm">{{ data.nomor_kunjungan }}</span>
                            </template>
                        </Column>
                        <Column header="Pasien">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1.5">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ data.pasien.nama }}</p>
                                        <p class="text-[11px] text-gray-500">
                                            {{ data.pasien.nomor_rm }} | {{ data.pasien.jenis_kelamin === 'L' ? 'L' : 'P' }} |
                                            {{ getAge(data.pasien.tanggal_lahir) }} thn
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-1">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-emerald-100 text-emerald-800">
                                            {{ getLayananLabel(data.jenis_layanan) }}
                                        </span>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-blue-100 text-blue-800">
                                            {{ getTipePasienLabel(data.pasien.tipe_pasien) }}
                                        </span>
                                        <span
                                            v-if="data.dokter"
                                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-teal-100 text-teal-800"
                                        >
                                            <i class="pi pi-user text-[8px]"></i>
                                            {{ data.dokter.name }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="Vital Sign" style="width: 200px">
                            <template #body="{ data }">
                                <div class="text-xs space-y-1" v-if="data.anamnesis">
                                    <p>TD: {{ data.anamnesis.tekanan_darah || '-' }} mmHg</p>
                                    <p>Suhu: {{ data.anamnesis.suhu }}°C | Nadi: {{ data.anamnesis.nadi }}x/m</p>
                                    <p class="text-gray-600">{{ data.anamnesis.keluhan_utama }}</p>
                                </div>
                                <span v-else class="text-gray-400">-</span>
                            </template>
                        </Column>
                        <Column header="Catatan">
                            <template #body="{ data }">
                                <span class="text-gray-600 text-sm italic">{{ data.catatan || '-' }}</span>
                            </template>
                        </Column>
                        <Column header="Waktu Daftar" style="width: 140px">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-gray-700">
                                        {{ new Date(data.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) }}
                                    </span>
                                    <div class="flex items-center gap-1 text-emerald-600 text-[10px]">
                                        <i class="pi pi-clock"></i>
                                        <span>{{ new Date(data.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }} WITA</span>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="Aksi" style="width: 140px" class="text-center" v-if="canProcessPemeriksaan || canManageAntrian">
                            <template #body="{ data }">
                                <div class="flex gap-2 justify-center">
                                    <Link :href="route('dokter.pemeriksaan.form', data.id)" v-if="canProcessPemeriksaan">
                                        <Button
                                            label="Periksa"
                                            severity="success"
                                            class="!rounded-xl !text-[11px] !py-2 !px-4 shadow-sm hover:shadow-md hover:shadow-emerald-100 transition-all font-bold"
                                        />
                                    </Link>
                                    <Link :href="route('pasien.rekam-medis', data.pasien.id)" v-if="canProcessPemeriksaan">
                                        <Button
                                            icon="pi pi-folder-open"
                                            severity="info"
                                            class="!rounded-xl !w-9 !h-9 shadow-sm hover:shadow-md transition-all"
                                            v-tooltip.top="'Lihat Rekam Medis'"
                                        />
                                    </Link>
                                    <Button
                                        v-if="canManageAntrian"
                                        icon="pi pi-trash"
                                        severity="danger"
                                        class="!rounded-xl !w-9 !h-9 shadow-sm"
                                        v-tooltip.top="'Batalkan / Hapus Antrian'"
                                        @click="deleteAntrian(data)"
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </Card>
        </TabPanel>

        <!-- Tab: Terlewat Jadwal -->
        <TabPanel value="2" class="!p-0">
            <Card class="shadow-md border-0 overflow-hidden ring-1 ring-gray-200">
                <template #content>
                    <div class="mb-6">
                        <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2 mb-4">
                            <span class="w-2 h-6 bg-orange-500 rounded-full"></span>
                            Daftar Antrian Terlewat
                        </h3>
                        
                        <div class="bg-gray-50/50 p-4 rounded-xl border border-gray-100 w-full max-w-xl shadow-sm space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Field: Search -->
                                <div class="flex flex-col gap-1.5">
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Cari Pasien Terlewat</span>
                                    <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-orange-500/20 transition-all">
                                        <InputGroupAddon class="!bg-white !border-0 !px-3">
                                            <i class="pi pi-search text-orange-500 text-[10px]"></i>
                                        </InputGroupAddon>
                                        <InputText
                                            v-model="searchTerlewat"
                                            placeholder="Nama / RM / No. Kunj..."
                                            class="!border-0 !text-xs !py-2 !pl-0 focus:!ring-0 placeholder:text-gray-300"
                                        />
                                    </InputGroup>
                                </div>

                                <!-- Field: Sort -->
                                <div class="flex flex-col gap-1.5">
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Urutan Antrian</span>
                                    <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-orange-500/20 transition-all">
                                        <InputGroupAddon class="!bg-white !border-0 !px-3">
                                            <i class="pi pi-sort-alt text-orange-500 text-[10px]"></i>
                                        </InputGroupAddon>
                                        <Select
                                            v-model="selectedSortTerlewat"
                                            :options="sortOptions"
                                            optionLabel="label"
                                            optionValue="value"
                                            placeholder="Urutkan"
                                            class="!border-0 !text-xs !py-0 focus:!ring-0 flex-1"
                                            :pt="{
                                                root: { class: '!border-0 !shadow-none' },
                                                label: { class: '!py-2 !px-0 !text-xs' }
                                            }"
                                        />
                                    </InputGroup>
                                </div>
                            </div>
                        </div>
                    </div>

                    <DataTable
                        :value="filteredTerlewat"
                        :paginator="filteredTerlewat && filteredTerlewat.length > 10"
                        :rows="10"
                        dataKey="id"
                        responsiveLayout="scroll"
                        class="p-datatable-sm"
                        stripedRows
                        emptyMessage="Tidak ada antrian yang terlewat"
                    >
                        <Column header="No" style="width: 60px">
                            <template #body="{ index }">
                                {{ index + 1 }}
                            </template>
                        </Column>
                        <Column field="nomor_kunjungan" header="No. Kunjungan" style="width: 150px">
                            <template #body="{ data }">
                                <span class="font-mono text-[11px] font-bold text-orange-700 bg-orange-50 px-2 py-1 rounded border border-orange-100/50 shadow-sm">{{ data.nomor_kunjungan }}</span>
                            </template>
                        </Column>
                        <Column header="Pasien">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1.5">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ data.pasien.nama }}</p>
                                        <p class="text-[11px] text-gray-500">
                                            {{ data.pasien.nomor_rm }} | {{ data.pasien.jenis_kelamin === 'L' ? 'L' : 'P' }} |
                                            {{ getAge(data.pasien.tanggal_lahir) }} thn
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-1">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-emerald-100 text-emerald-800">
                                            {{ getLayananLabel(data.jenis_layanan) }}
                                        </span>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-blue-100 text-blue-800">
                                            {{ getTipePasienLabel(data.pasien.tipe_pasien) }}
                                        </span>
                                        <span
                                            v-if="data.dokter"
                                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-teal-100 text-teal-800"
                                        >
                                            <i class="pi pi-user text-[8px]"></i>
                                            {{ data.dokter.name }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="Jadwal Kunjungan" style="width: 180px">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-gray-700">
                                        {{ new Date(data.tanggal_kunjungan).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) }}
                                    </span>
                                    <div class="flex items-center gap-1 text-orange-600 text-[10px]">
                                        <i class="pi pi-clock"></i>
                                        <span>{{ new Date(data.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }} WITA</span>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column field="status" header="Status" style="width: 150px">
                            <template #body="{ data }">
                                <Tag :value="getStatusLabel(data.status)" :severity="getStatusSeverity(data.status)" class="!text-[10px] !px-2 font-medium" />
                            </template>
                        </Column>
                        <Column header="Aksi" style="width: 150px" class="text-center" v-if="canProcessPemeriksaan || canManageAntrian">
                            <template #body="{ data }">
                                <div class="flex gap-2 justify-center">
                                    <Link :href="route('dokter.pemeriksaan.form', data.id)" v-if="canProcessPemeriksaan">
                                        <Button
                                            label="Periksa"
                                            severity="success"
                                            class="!rounded-xl !text-[11px] !py-2 !px-4 shadow-sm hover:shadow-md transition-all font-bold flex-1 justify-center text-center"
                                        />
                                    </Link>
                                    <Link :href="route('pasien.rekam-medis', data.pasien.id)" v-if="canProcessPemeriksaan">
                                        <Button
                                            icon="pi pi-folder-open"
                                            severity="info"
                                            class="!rounded-xl !w-9 !h-9 shadow-sm hover:shadow-md transition-all"
                                            v-tooltip.top="'Lihat Rekam Medis'"
                                        />
                                    </Link>
                                    <Button
                                        v-if="canManageAntrian"
                                        icon="pi pi-trash"
                                        severity="danger"
                                        class="!rounded-xl !w-9 !h-9 shadow-sm"
                                        v-tooltip.top="'Batalkan / Hapus Antrian'"
                                        @click="deleteAntrian(data)"
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </Card>
        </TabPanel>

        <TabPanel value="1" class="!p-0">
                        <Card class="shadow-md border-0 overflow-hidden ring-1 ring-gray-200">
                            <template #content>
                                <div class="mb-6">
                                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2 mb-4">
                                        <span class="w-2 h-6 bg-blue-500 rounded-full"></span>
                                        Riwayat Pemeriksaan
                                    </h3>
                                    <div class="bg-gray-50/50 p-4 rounded-xl border border-gray-100 w-full max-w-xl shadow-sm space-y-3">
                                        <div class="flex flex-col gap-1.5">
                                            <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Cari Nama / Nomor Rekam Medis</span>
                                            <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-blue-500/20 transition-all">
                                                <InputGroupAddon class="!bg-white !border-0 !px-3">
                                                    <i class="pi pi-search text-blue-500 text-[10px]"></i>
                                                </InputGroupAddon>
                                                <InputText
                                                    v-model="searchSelesai"
                                                    placeholder="Ketik di sini..."
                                                    class="!border-0 !text-xs !py-2 !pl-0 focus:!ring-0 placeholder:text-gray-300"
                                                    @keyup.enter="doFilterSelesai"
                                                />
                                            </InputGroup>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <!-- Field: Date Picker -->
                                            <div class="flex flex-col gap-1.5">
                                                <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Filter Tanggal Pemeriksaan</span>
                                                <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-blue-500/20 transition-all">
                                                    <InputGroupAddon class="!bg-white !border-0 !px-3">
                                                        <i class="pi pi-calendar text-blue-500 text-[10px]"></i>
                                                    </InputGroupAddon>
                                                    <DatePicker 
                                                        v-model="filterTanggal" 
                                                        dateFormat="dd/mm/yy"
                                                        placeholder="Pilih Tanggal"
                                                        class="!border-0 !text-xs !py-0 focus:!ring-0 flex-1"
                                                        inputClass="!border-0 !p-0 !h-9 !text-xs"
                                                        :showClear="true"
                                                        @date-select="doFilterSelesai"
                                                        @clear="doFilterSelesai"
                                                    />
                                                </InputGroup>
                                            </div>

                                            <!-- Field: Sort -->
                                            <div class="flex flex-col gap-1.5">
                                                <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Urutan Data</span>
                                                <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-blue-500/20 transition-all">
                                                    <InputGroupAddon class="!bg-white !border-0 !px-3">
                                                        <i class="pi pi-sort-alt text-blue-500 text-[10px]"></i>
                                                    </InputGroupAddon>
                                                    <Select 
                                                        v-model="selectedSortSelesai" 
                                                        :options="sortOptions" 
                                                        optionLabel="label" 
                                                        optionValue="value"
                                                        placeholder="Urutkan" 
                                                        class="!border-0 !text-xs !py-0 focus:!ring-0 flex-1"
                                                        :pt="{
                                                            root: { class: '!border-0 !shadow-none' },
                                                            label: { class: '!py-2 !px-0 !text-xs' }
                                                        }"
                                                    />
                                                </InputGroup>
                                            </div>
                                        </div>

                                        <!-- Action Buttons -->
                                        <div class="flex items-center gap-2 pt-1">
                                            <Button 
                                                label="Tampilkan Pasien" 
                                                icon="pi pi-search" 
                                                severity="info" 
                                                @click="doFilterSelesai" 
                                                class="!rounded-xl flex-1 h-9 shadow-sm !text-[11px] font-bold transition-all hover:shadow-md hover:shadow-blue-100" 
                                            />
                                            <Button 
                                                v-if="searchSelesai || filterTanggal || props.filters?.is_filtered"
                                                icon="pi pi-refresh" 
                                                severity="secondary" 
                                                outlined
                                                class="!rounded-xl h-9 w-9"
                                                title="Reset"
                                                @click="resetFilterSelesai"
                                            />
                                        </div>
                                    </div>

                                </div>

                    <DataTable
                        :value="selesaiUmum"
                        :paginator="true"
                        :rows="10"
                        dataKey="id"
                        responsiveLayout="scroll"
                        class="p-datatable-sm"
                        emptyMessage="Tidak ada riwayat pasien yang selesai diperiksa"
                    >
                        <Column header="No" style="width: 60px">
                            <template #body="{ index }">
                                {{ index + 1 }}
                            </template>
                        </Column>
                        <Column field="nomor_kunjungan" header="No. Kunjungan" style="width: 150px">
                            <template #body="{ data }">
                                <span class="font-mono text-[11px] text-blue-700 bg-blue-50 px-2 py-1 rounded border border-blue-100/50 shadow-sm">{{ data.nomor_kunjungan }}</span>
                            </template>
                        </Column>
                        <Column header="Pasien">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1.5">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ data.pasien.nama }}</p>
                                        <p class="text-[11px] text-gray-500">
                                            {{ data.pasien.nomor_rm }} | {{ data.pasien.jenis_kelamin === 'L' ? 'L' : 'P' }} |
                                            {{ getAge(data.pasien.tanggal_lahir) }} thn
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-1">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-emerald-100 text-emerald-800">
                                            {{ getLayananLabel(data.jenis_layanan) }}
                                        </span>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-blue-100 text-blue-800">
                                            {{ getTipePasienLabel(data.pasien.tipe_pasien) }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="Diagnosis" style="width: 200px">
                            <template #body="{ data }">
                                <div class="text-xs" v-if="data.pemeriksaan">
                                    <p class="font-semibold text-gray-800">{{ data.pemeriksaan.diagnosis_utama }}</p>
                                    <p class="text-gray-500 mt-0.5" v-if="data.pemeriksaan.diagnosis_sekunder">{{ data.pemeriksaan.diagnosis_sekunder }}</p>
                                </div>
                                <span v-else class="text-gray-400 italic">Belum ada diagnosis</span>
                            </template>
                        </Column>
                        <Column header="Dokter" style="width: 160px">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <Avatar :label="data.dokter ? data.dokter.name.charAt(0) : '?'" class="bg-blue-100 text-blue-800 text-xs" shape="circle" size="small" />
                                    <span class="text-sm font-medium text-gray-700">
                                        {{ data.dokter ? data.dokter.name : '-' }}
                                    </span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Waktu Selesai" style="width: 140px">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-gray-700">
                                        {{ new Date(data.updated_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) }}
                                    </span>
                                    <div class="flex items-center gap-1 text-blue-600 text-[10px]">
                                        <i class="pi pi-clock"></i>
                                        <span>{{ new Date(data.updated_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }} WITA</span>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="Surat Dokter / Rujukan" style="width: 260px">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1.5" v-if="getSuratList(data).length > 0">
                                    <div v-for="surat in getSuratList(data)" :key="surat.id" class="flex items-center justify-between gap-2 p-2 rounded-xl border bg-gray-50/70 border-gray-200/80">
                                        <div class="flex flex-col">
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-md w-max"
                                                  :class="surat.jenis_surat === 'surat_rujukan' ? 'bg-blue-100 text-blue-700' : (surat.jenis_surat === 'surat_sehat' ? 'bg-emerald-100 text-emerald-700' : (surat.jenis_surat === 'surat_berobat' ? 'bg-indigo-100 text-indigo-700' : 'bg-amber-100 text-amber-700'))">
                                                {{ surat.jenis_surat === 'surat_rujukan' ? 'Surat Rujukan' : (surat.jenis_surat === 'surat_sehat' ? 'Surat Sehat' : (surat.jenis_surat === 'surat_berobat' ? 'Surat Berobat' : 'Surat Sakit')) }}
                                            </span>
                                            <span v-if="surat.nomor_surat" class="text-[9px] font-mono text-gray-500 mt-0.5 truncate max-w-[120px]">
                                                {{ surat.nomor_surat }}
                                            </span>
                                        </div>

                                        <div class="flex items-center gap-1">
                                            <a
                                                v-if="surat.nomor_surat"
                                                :href="route('surat-dokter.pdf', surat.id)"
                                                target="_blank"
                                                class="p-button p-component p-button-warning p-button-sm !rounded-lg !text-[10px] !py-1 !px-2.5 shadow-sm hover:shadow font-bold text-white no-underline flex items-center gap-1"
                                                v-tooltip.top="'Cetak PDF'"
                                            >
                                                <i class="pi pi-print text-[10px]"></i>
                                                <span>Cetak</span>
                                            </a>
                                            <Button
                                                v-if="!surat.nomor_surat && canManageAntrian"
                                                severity="info"
                                                class="!rounded-lg !text-[10px] !py-1 !px-2.5 shadow-sm font-bold flex items-center gap-1"
                                                v-tooltip.top="'Input No. Surat'"
                                                @click="openNomorSuratDialog(surat)"
                                            >
                                                <i class="pi pi-pencil text-[10px]"></i>
                                                <span>Input No</span>
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                                <span v-else class="text-xs text-gray-400 italic">Tanpa surat</span>
                            </template>
                        </Column>
                        <Column header="Aksi" style="width: 150px" class="text-center">
                            <template #body="{ data }">
                                <div class="flex gap-2 justify-center">
                                    <Link :href="route('pasien.rekam-medis', data.pasien.id)">
                                        <Button
                                            label="Rekam Medis"
                                            icon="pi pi-folder-open"
                                            severity="info"
                                            class="!rounded-xl !text-[11px] !py-2 !px-3 shadow-sm hover:shadow-md transition-all font-bold"
                                        />
                                    </Link>
                                    <Button
                                        v-if="canManageAntrian"
                                        icon="pi pi-trash"
                                        severity="danger"
                                        class="!rounded-xl !w-9 !h-9 shadow-sm"
                                        v-tooltip.top="'Hapus Antrian'"
                                        @click="deleteAntrian(data)"
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </Card>
        </TabPanel>

        <!-- Tab: Surat Sehat -->
        <TabPanel value="3" class="!p-0">
            <Card class="shadow-md border-0 overflow-hidden ring-1 ring-gray-200">
                <template #content>
                    <div class="mb-6">
                        <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2 mb-4">
                            <span class="w-2 h-6 bg-purple-500 rounded-full"></span>
                            Daftar Surat Sehat Pasien
                        </h3>
                        
                        <div class="bg-gray-50/50 p-4 rounded-xl border border-gray-100 w-full max-w-xl shadow-sm space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Field: Search -->
                                <div class="flex flex-col gap-1.5">
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Cari Pasien</span>
                                    <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-purple-500/20 transition-all">
                                        <InputGroupAddon class="!bg-white !border-0 !px-3">
                                            <i class="pi pi-search text-purple-500 text-[10px]"></i>
                                        </InputGroupAddon>
                                        <InputText
                                            v-model="searchSuratSehat"
                                            placeholder="Nama / RM / No. Kunj..."
                                            class="!border-0 !text-xs !py-2 !pl-0 focus:!ring-0 placeholder:text-gray-300"
                                        />
                                    </InputGroup>
                                </div>

                                <!-- Field: Sort -->
                                <div class="flex flex-col gap-1.5">
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Urutan Antrian</span>
                                    <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-purple-500/20 transition-all">
                                        <InputGroupAddon class="!bg-white !border-0 !px-3">
                                            <i class="pi pi-sort-alt text-purple-500 text-[10px]"></i>
                                        </InputGroupAddon>
                                        <Select 
                                            v-model="selectedSortSuratSehat" 
                                            :options="sortOptions" 
                                            optionLabel="label" 
                                            optionValue="value"
                                            placeholder="Urutkan" 
                                            class="!border-0 !text-xs !py-0 focus:!ring-0 flex-1"
                                            :pt="{
                                                root: { class: '!border-0 !shadow-none' },
                                                label: { class: '!py-2 !px-0 !text-xs' }
                                            }"
                                        />
                                    </InputGroup>
                                </div>
                            </div>
                        </div>
                    </div>

                    <DataTable
                        :value="filteredSuratSehat"
                        :paginator="filteredSuratSehat.length > 10"
                        :rows="10"
                        dataKey="id"
                        responsiveLayout="scroll"
                        class="p-datatable-sm"
                        stripedRows
                        emptyMessage="Tidak ada antrian surat sehat"
                    >
                        <Column header="No" style="width: 60px">
                            <template #body="{ index }">
                                {{ index + 1 }}
                            </template>
                        </Column>
                        <Column field="nomor_kunjungan" header="No. Kunjungan" style="width: 150px">
                            <template #body="{ data }">
                                <span class="font-mono text-[11px] font-bold text-purple-700 bg-purple-50 px-2 py-1 rounded border border-purple-100/50 shadow-sm">{{ data.nomor_kunjungan }}</span>
                            </template>
                        </Column>
                        <Column header="Pasien">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1.5">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ data.pasien.nama }}</p>
                                        <p class="text-[11px] text-gray-500">
                                            {{ data.pasien.nomor_rm }} | {{ data.pasien.jenis_kelamin === 'L' ? 'L' : 'P' }} |
                                            {{ getAge(data.pasien.tanggal_lahir) }} thn
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-1">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-medium bg-purple-100 text-purple-800">
                                            Surat Sehat
                                        </span>
                                        <span
                                            v-if="data.dokter"
                                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-teal-100 text-teal-800"
                                        >
                                            <i class="pi pi-user text-[8px]"></i>
                                            {{ data.dokter.name }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="Waktu Daftar" style="width: 180px">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-gray-700">
                                        {{ new Date(data.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) }}
                                    </span>
                                    <div class="flex items-center gap-1 text-purple-600 text-[10px]">
                                        <i class="pi pi-clock"></i>
                                        <span>{{ new Date(data.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }} WITA</span>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="Aksi" style="width: 150px" class="text-center" v-if="canProcessPemeriksaan || canManageAntrian">
                            <template #body="{ data }">
                                <div class="flex gap-2 justify-center">
                                    <Button
                                        v-if="canProcessPemeriksaan"
                                        label="Verifikasi"
                                        severity="success"
                                        class="!rounded-xl !text-[11px] !py-2 !px-4 shadow-sm hover:shadow-md transition-all font-bold flex-1 justify-center text-center"
                                        @click="openPemeriksaanDialog(data)"
                                    />
                                    <Link :href="route('pasien.rekam-medis', data.pasien.id)" v-if="canProcessPemeriksaan">
                                        <Button
                                            icon="pi pi-folder-open"
                                            severity="info"
                                            class="!rounded-xl !w-9 !h-9 shadow-sm hover:shadow-md transition-all"
                                            v-tooltip.top="'Lihat Rekam Medis'"
                                        />
                                    </Link>
                                </div>
                            </template>
                        </Column>
                    </DataTable>

                </template>
            </Card>
        </TabPanel>

        <!-- Tab 4: Surat Sehat Selesai -->
        <TabPanel value="4" class="!p-0">
            <Card class="shadow-md border-0 overflow-hidden ring-1 ring-gray-200">
                <template #content>
                    <div class="mb-6">
                        <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2 mb-2">
                            <span class="w-2 h-6 bg-teal-500 rounded-full"></span>
                            Riwayat Surat Sehat & Cetak Surat
                        </h3>
                        <p class="text-sm text-gray-500 ml-4 mb-4">
                            Butuh Admin/Super Admin untuk mengisi nomor surat dan mencetak surat sehat pasien di bawah ini.
                        </p>

                        <div class="bg-gray-50/50 p-4 rounded-xl border border-gray-100 w-full max-w-xl shadow-sm space-y-3">
                            <div class="flex flex-col gap-1.5">
                                <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Cari Nama / Nomor Rekam Medis</span>
                                <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-teal-500/20 transition-all">
                                    <InputGroupAddon class="!bg-white !border-0 !px-3">
                                        <i class="pi pi-search text-teal-500 text-[10px]"></i>
                                    </InputGroupAddon>
                                    <InputText
                                        v-model="searchSelesai"
                                        placeholder="Ketik di sini..."
                                        class="!border-0 !text-xs !py-2 !pl-0 focus:!ring-0 placeholder:text-gray-300"
                                        @keyup.enter="doFilterSelesai"
                                    />
                                </InputGroup>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Field: Date Picker -->
                                <div class="flex flex-col gap-1.5">
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Filter Tanggal Pemeriksaan</span>
                                    <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-teal-500/20 transition-all">
                                        <InputGroupAddon class="!bg-white !border-0 !px-3">
                                            <i class="pi pi-calendar text-teal-500 text-[10px]"></i>
                                        </InputGroupAddon>
                                        <DatePicker 
                                            v-model="filterTanggal" 
                                            dateFormat="dd/mm/yy"
                                            placeholder="Pilih Tanggal"
                                            class="!border-0 !text-xs !py-0 focus:!ring-0 flex-1"
                                            inputClass="!border-0 !p-0 !h-9 !text-xs"
                                            :showClear="true"
                                            @date-select="doFilterSelesai"
                                            @clear="doFilterSelesai"
                                        />
                                    </InputGroup>
                                </div>

                                <!-- Field: Sort -->
                                <div class="flex flex-col gap-1.5">
                                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest ml-1">Urutan Data</span>
                                    <InputGroup class="!shadow-sm !rounded-xl overflow-hidden border border-gray-200 focus-within:ring-2 focus-within:ring-teal-500/20 transition-all">
                                        <InputGroupAddon class="!bg-white !border-0 !px-3">
                                            <i class="pi pi-sort-alt text-teal-500 text-[10px]"></i>
                                        </InputGroupAddon>
                                        <Select 
                                            v-model="selectedSortSelesaiSuratSehat" 
                                            :options="sortOptions" 
                                            optionLabel="label" 
                                            optionValue="value"
                                            placeholder="Urutkan" 
                                            class="!border-0 !text-xs !py-0 focus:!ring-0 flex-1"
                                            :pt="{
                                                root: { class: '!border-0 !shadow-none' },
                                                label: { class: '!py-2 !px-0 !text-xs' }
                                            }"
                                        />
                                    </InputGroup>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="flex items-center gap-2 pt-1">
                                <Button 
                                    label="Tampilkan Pasien" 
                                    icon="pi pi-search" 
                                    severity="info" 
                                    @click="doFilterSelesai" 
                                    class="!rounded-xl flex-1 h-9 shadow-sm !text-[11px] font-bold transition-all hover:shadow-md hover:shadow-teal-100" 
                                />
                                <Button 
                                    v-if="searchSelesai || filterTanggal || props.filters?.is_filtered"
                                    icon="pi pi-refresh" 
                                    severity="secondary" 
                                    outlined
                                    class="!rounded-xl h-9 w-9"
                                    title="Reset"
                                    @click="resetFilterSuratSehat"
                                />
                            </div>
                        </div>
                    </div>

                    <DataTable
                        :value="selesaiSuratSehat"
                        :paginator="selesaiSuratSehat.length > 10"
                        :rows="10"
                        dataKey="id"
                        responsiveLayout="scroll"
                        class="p-datatable-sm"
                        stripedRows
                        emptyMessage="Tidak ada riwayat surat sehat"
                    >
                        <Column header="No" style="width: 60px">
                            <template #body="{ index }">
                                {{ index + 1 }}
                            </template>
                        </Column>
                        <Column field="nomor_kunjungan" header="No. Kunjungan" style="width: 150px">
                            <template #body="{ data }">
                                <span class="font-mono text-[11px] font-bold text-purple-700 bg-purple-50 px-2 py-1 rounded border border-purple-100/50 shadow-sm">{{ data.nomor_kunjungan }}</span>
                            </template>
                        </Column>
                        <Column header="Pasien">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1.5">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ data.pasien.nama }}</p>
                                        <p class="text-[11px] text-gray-500">
                                            {{ data.pasien.nomor_rm }} | {{ data.pasien.jenis_kelamin === 'L' ? 'L' : 'P' }} |
                                            {{ getAge(data.pasien.tanggal_lahir) }} thn
                                        </p>
                                    </div>
                                </div>
                            </template>
                        </Column>
                        <Column header="Status" style="width: 150px">
                            <template #body="{ data }">
                                <Tag value="Selesai" severity="success" class="!text-[10px] !px-2 font-medium" />
                            </template>
                        </Column>
                        <Column header="Aksi" style="width: 250px" class="text-center">
                            <template #body="{ data }">
                                <div class="flex gap-2 justify-center">
                                    <template v-if="data.surat_dokter">
                                        <a
                                            v-if="data.surat_dokter.nomor_surat"
                                            :href="route('surat-dokter.pdf', data.surat_dokter.id)"
                                            target="_blank"
                                            class="p-button p-component p-button-warning p-button-sm !rounded-xl !text-[11px] !py-2 !px-4 shadow-sm hover:shadow-md transition-all font-bold text-white no-underline flex items-center justify-center gap-1"
                                        >
                                            <i class="pi pi-print"></i>
                                            <span>Cetak Surat</span>
                                        </a>
                                        <Button
                                            v-else
                                            disabled
                                            severity="warning"
                                            class="!rounded-xl !text-[11px] !py-2 !px-4 shadow-sm font-bold flex items-center justify-center gap-1 opacity-50 cursor-not-allowed"
                                        >
                                            <i class="pi pi-print"></i>
                                            <span>Cetak Surat</span>
                                        </Button>

                                        <Button
                                            v-if="!data.surat_dokter.nomor_surat && canManageAntrian"
                                            severity="info"
                                            class="!rounded-xl !text-[11px] !py-2 !px-4 shadow-sm hover:shadow-md transition-all font-bold flex items-center justify-center gap-1"
                                            @click="openNomorSuratDialog(data.surat_dokter)"
                                        >
                                            <i class="pi pi-pencil"></i>
                                            <span>Input No. Surat</span>
                                        </Button>
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </Card>
        </TabPanel>
    </TabPanels>
</Tabs>
        </div>


        <!-- Dialog Surat Sehat Anamnesis Dokter -->
        <Dialog
            v-model:visible="showSuratSehatDialog"
            modal
            header="Verifikasi Surat Sehat"
            :style="{ width: '800px' }"
            :closable="true"
            @hide="closeDialog"
        >
            <div v-if="selectedPasien" class="space-y-3">
                <!-- Info Pasien -->
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500">Nama Pasien:</span>
                            <p class="font-medium">{{ selectedPasien.pasien?.nama || 'Data Dihapus' }}</p>
                        </div>
                        <div>
                            <span class="text-gray-500">Umur / JK:</span>
                            <p class="font-medium">
                                {{ getAge(selectedPasien.pasien?.tanggal_lahir) }} Thn / 
                                {{ selectedPasien.pasien?.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-gray-500">No. RM:</span>
                            <p class="font-medium">{{ selectedPasien.pasien?.nomor_rm || '-' }}</p>
                        </div>
                        <div>
                            <span class="text-gray-500">Jenis Layanan:</span>
                            <p class="font-medium">
                                <Tag value="Surat Sehat" severity="success" class="!text-[10px] !px-2 font-medium" />
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-x-6 gap-y-3 mt-4" v-if="selectedPasien.anamnesis">
                    <div class="flex flex-col gap-1 border-b pb-2">
                        <span class="text-xs text-gray-500">Tinggi Badan (cm)</span>
                        <InputNumber v-model="form.tinggi_badan" placeholder="0.00" :minFractionDigits="0" :maxFractionDigits="2" class="w-full !rounded-xl" inputClass="!py-1" suffix=" cm" />
                    </div>

                    <div class="flex flex-col gap-1 border-b pb-2">
                        <span class="text-xs text-gray-500">Berat Badan (kg)</span>
                        <InputNumber v-model="form.berat_badan" placeholder="0.00" :minFractionDigits="0" :maxFractionDigits="2" class="w-full !rounded-xl" inputClass="!py-1" suffix=" kg" />
                    </div>

                    <div class="flex flex-col gap-1 border-b pb-2">
                        <span class="text-xs text-gray-500">Tekanan Darah (mmHg)</span>
                        <InputText v-model="form.tekanan_darah" placeholder="120/80" class="w-full !rounded-xl !py-1" />
                    </div>

                    <div class="flex flex-col gap-1 border-b pb-2">
                        <span class="text-xs text-gray-500">Nadi (x/menit)</span>
                        <InputNumber v-model="form.nadi" placeholder="80" class="w-full !rounded-xl" inputClass="!py-1" />
                    </div>

                    <div class="flex flex-col gap-1 border-b pb-2">
                        <span class="text-xs text-gray-500">Suhu (°C)</span>
                        <InputNumber v-model="form.suhu" placeholder="36.5" :minFractionDigits="0" :maxFractionDigits="1" class="w-full !rounded-xl" inputClass="!py-1" suffix=" °C" />
                    </div>
                    
                    <div class="flex flex-col gap-1 border-b pb-2">
                        <span class="text-xs text-gray-500">Golongan Darah</span>
                        <Select v-model="form.golongan_darah" :options="golonganDarahOptions" optionLabel="label" optionValue="value" placeholder="Pilih..." class="w-full !rounded-xl !py-0" />
                    </div>

                    <div class="flex flex-col gap-1 border-b pb-2 col-span-2">
                        <span class="text-xs text-gray-500">Buta Warna</span>
                        <Select v-model="form.buta_warna" :options="butaWarnaOptions" optionLabel="label" optionValue="value" placeholder="Pilih..." class="w-full !rounded-xl !py-0" />
                    </div>
                </div>

                <div class="mt-4 border-t pt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Keperluan Surat (Opsional)</label>
                    <InputText v-model="form.keperluan_surat" placeholder="Cth: Mendaftar CPNS, Melamar Pekerjaan..." class="w-full !rounded-xl" />
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2 w-full mt-4">
                    <Button label="Batal" severity="secondary" @click="closeDialog" />
                    <Button label="Simpan Surat Sehat" icon="pi pi-check" @click="submitSuratSehat" severity="success" :loading="form.processing" :disabled="form.processing" />
                </div>
            </template>
        </Dialog>


        <!-- Dialog Input Nomor Surat -->
        <Dialog 
            v-model:visible="showNomorSuratDialog" 
            modal 
            :header="selectedSuratDokter?.jenis_surat === 'surat_rujukan' ? 'Input Nomor Surat Rujukan Puskesmas' : 'Input Nomor Surat Keterangan Dokter'" 
            :style="{ width: '32rem' }"
        >
            <div class="space-y-4 pt-2">
                <p class="text-sm text-gray-600 mb-4">Masukkan nomor urut surat. Format nomor lengkap akan digenerate secara otomatis.</p>
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium text-gray-700">Nomor Urut Surat <span class="text-red-500">*</span></label>
                    <InputGroup>
                        <InputNumber 
                            v-model="nomorSuratForm.nomor_input" 
                            inputId="withoutgrouping" 
                            :useGrouping="false" 
                            placeholder="Contoh: 001"
                            :class="{ 'p-invalid': nomorSuratForm.errors.nomor_input }"
                        />
                        <InputGroupAddon>/IT10/TU.03/{{ currentYear }}</InputGroupAddon>
                    </InputGroup>
                    <small v-if="nomorSuratForm.errors.nomor_input" class="text-red-500">{{ nomorSuratForm.errors.nomor_input }}</small>
                </div>
            </div>
            
            <template #footer>
                <Button label="Batal" icon="pi pi-times" text @click="showNomorSuratDialog = false" />
                <Button label="Simpan Nomor" icon="pi pi-check" @click="submitNomorSurat" severity="success" :loading="nomorSuratForm.processing" />
            </template>
        </Dialog>
    </AppLayout>
</template>
