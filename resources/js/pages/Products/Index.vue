<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Plus, Edit, Trash2, Search, Package, AlertCircle } from 'lucide-vue-next';
import { usePage } from '@inertiajs/vue3';
import Pagination from '@/components/Pagination.vue';
import { useConfirm } from '@/composables/useConfirm';
import ConfirmModal from '@/components/ConfirmModal.vue';

// Import functionality
const importFile = ref<HTMLInputElement>();
const importSuccess = ref('');
const importError = ref('');
const importExpanded = ref(false);

// Modal and preview state
const showImportModal = ref(false);
const modalFile = ref<HTMLInputElement | null>(null);
const previewHeaders = ref<any[]>([]);
const previewRows = ref<any[]>([]);
const previewError = ref('');

const importFailedRows = ref<any[]>([]);
const importProducts = () => {
    importSuccess.value = '';
    importError.value = '';
    importFailedRows.value = [];
    const fileInput = importFile.value;
    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        importError.value = 'Please select a file.';
        return;
    }
    const formData = new FormData();
    formData.append('file', fileInput.files[0]);
    router.post('/products/import', formData, {
        onSuccess: (page) => {
            importSuccess.value = 'Products imported successfully.';
            importFailedRows.value = [];
            importExpanded.value = false; // Collapse after successful import
            if (fileInput) {
                fileInput.value = '';
            }
        },
        onError: (errors) => {
            // Try to extract failed rows from response
            const response = errors?.response?.data || {};
            importError.value = response.error || 'Import failed. Please check your file.';
            importFailedRows.value = response.failedRows || [];
            // Keep expanded state on error to show error details
        },
    });
};

const openImportModal = () => {
    previewHeaders.value = [];
    previewRows.value = [];
    previewError.value = '';
    showImportModal.value = true;
};

const previewFile = async () => {
    previewError.value = '';
    const input = modalFile.value;
    if (!input || !input.files || input.files.length === 0) {
        previewError.value = 'Please choose a file to preview.';
        return;
    }

    const fd = new FormData();
    fd.append('file', input.files[0]);

    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/products/import/preview', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        if (!res.ok) {
            const j = await res.json().catch(() => ({}));
            previewError.value = j.error || 'Failed to preview file';
            return;
        }
        const data = await res.json();
        previewHeaders.value = data.headers || [];
        previewRows.value = data.rows || [];
    } catch (e) {
        previewError.value = 'Preview request failed';
    }
};

const modalFailedRows = ref<any[]>([]);
const importFromModal = async () => {
    modalFailedRows.value = [];
    const input = modalFile.value;
    if (!input || !input.files || input.files.length === 0) {
        previewError.value = 'Please choose a file to import.';
        return;
    }

    const fd = new FormData();
    fd.append('file', input.files[0]);

    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/products/import', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        const j = await res.json().catch(() => ({}));
        if (!res.ok) {
            previewError.value = j.error || 'Import failed';
            modalFailedRows.value = j.failedRows || [];
            return;
        }
        importSuccess.value = 'Products imported successfully.';
        modalFailedRows.value = [];
        showImportModal.value = false;
    } catch (e) {
        previewError.value = 'Import request failed';
    }
};

const props = defineProps<{
    products: {
        data: any[];
        links: any[];
        from: number;
        to: number;
        total: number;
    };
    distributors: any[];
    flash?: {
        success?: string;
        error?: string;
    };
}>();



const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Products',
        href: '/products',
    },
];

// Use reactive props directly instead of local ref
const products = computed(() => props.products.data || []);
const searchQuery = ref('');
const selectedDistributor = ref('');
const lowStockFilter = ref(false);

// Use confirm composable
const { showConfirm, confirmMessage, confirmTitle, confirmText, cancelText, show, handleConfirm, handleCancel } = useConfirm();

const distributors = computed(() => {
    return props.distributors || [];
});

const filteredProducts = computed(() => {
    if (!products.value || !Array.isArray(products.value)) return [];
    
    return products.value.filter(product => {
        if (!product) return false;
        
        const matchesSearch = (product.name || '').toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                            (product.brand || '').toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                            (product.sku || '').toLowerCase().includes(searchQuery.value.toLowerCase()) ||
                            (product.barcode || '').includes(searchQuery.value);
        
        const distributorName = product.distributor?.name || '';
        const matchesDistributor = selectedDistributor.value === '' || distributorName === selectedDistributor.value;
        
        const matchesLowStock = !lowStockFilter.value || (product.stock_quantity || 0) <= (product.low_stock_threshold || 0);
        
        return matchesSearch && matchesDistributor && matchesLowStock;
    });
});

const lowStockCount = computed(() => {
    return products.value.filter(p => (p.stock_quantity || 0) <= (p.low_stock_threshold || 0)).length;
});

const totalProducts = computed(() => props.products.total || products.value.length);
const totalValue = computed(() => {
    return products.value.reduce((sum, product) => sum + ((product.sale_price || 0) * (product.stock_quantity || 0)), 0);
});

const deleteProduct = async (id: number) => {
    const confirmed = await show('Are you sure you want to delete this product?', 'Confirm Deletion');
    if (confirmed) {
        router.delete(`/products/${id}`, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                console.log('Product deleted successfully!');
            },
            onError: (errors) => {
                const errorMessages = Object.values(errors).join(' ');
                console.error('Failed to delete product:', errorMessages);
            },
            onFinish: () => {
                console.log('Product deletion complete');
            },
        });
    }
};

const toggleProductStatus = (product: any) => {
    const original = product.is_active;
    // Optimistic update
    product.is_active = !original;

    router.patch(`/products/${product.id}/toggle-status`,
        { is_active: product.is_active },
        {
            preserveScroll: true,
            preserveState: true,
            onError: () => {
                // Revert on failure
                product.is_active = original;
            },
        }
    );
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(amount);
};
</script>

<template>
    <Head title="Products Management" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Import Form (accordion-style enhanced design) -->
        <div class="mb-6">
            <!-- Collapsed State (Initial View) -->
            <div v-if="!importExpanded" class="p-4 bg-gradient-to-br from-white via-blue-50 to-indigo-50 border border-blue-200 rounded-xl shadow-sm">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                            </svg>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-1">Import Products</h3>
                            <p class="text-sm text-gray-600">Upload an Excel file to add multiple products at once</p>
                        </div>
                    </div>

                    <button
                        @click="importExpanded = true"
                        class="px-6 py-2 rounded-lg bg-gradient-to-r from-violet-600 to-indigo-600 text-white text-sm font-medium hover:from-violet-700 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-violet-500 transition-all shadow-sm"
                    >
                        Import Products
                    </button>
                </div>
            </div>

            <!-- Expanded State (Full Import Interface) -->
            <div v-if="importExpanded" class="bg-gradient-to-br from-white via-blue-50 to-indigo-50 border border-blue-200 rounded-xl shadow-sm overflow-hidden">
                <!-- Header Bar -->
                <div class="p-4 border-b border-blue-100">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center shadow-md">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">Import Products</h3>
                                <p class="text-sm text-gray-600">Upload an Excel file to add multiple products at once</p>
                            </div>
                        </div>

                        <button
                            @click="importExpanded = false"
                            class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg transition-colors"
                            title="Collapse import section"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Import Controls -->
                <div class="p-6">
                    <div class="flex items-center justify-between gap-6">
                        <!-- Left side - Template download -->
                        <div class="flex items-center gap-3">
                            <a
                                href="/products/import/template/public"
                                title="Download Excel template"
                                class="inline-flex items-center justify-center w-10 h-10 rounded-lg bg-white border border-gray-200 text-gray-600 hover:bg-gray-50 hover:border-gray-300 transition-all shadow-sm"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-4-4m4 4l4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </a>

                            <div class="text-sm">
                                <p class="font-medium text-gray-900">Ready to import?</p>
                                <p class="text-gray-600">Download the template first</p>
                            </div>
                        </div>

                        <!-- Right side - File upload and import -->
                        <form @submit.prevent="importProducts" enctype="multipart/form-data" class="flex items-center gap-3">
                            <label class="relative overflow-hidden rounded-lg bg-white border border-gray-200 hover:border-blue-300 hover:bg-blue-50 cursor-pointer px-4 py-2 text-sm font-medium text-gray-700 transition-all shadow-sm">
                                <input
                                    type="file"
                                    ref="importFile"
                                    accept=".xlsx,.xls"
                                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                    required
                                />
                                <span class="inline-flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                    </svg>
                                    Choose file
                                </span>
                            </label>

                            <button
                                type="submit"
                                class="px-6 py-2 rounded-lg bg-gradient-to-r from-violet-600 to-indigo-600 text-white text-sm font-medium hover:from-violet-700 hover:to-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-violet-500 disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-sm"
                            >
                                Import Products
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Requirements section -->
                <div class="px-6 pb-4">
                    <div class="p-3 bg-white/60 backdrop-blur-sm rounded-lg border border-white/20">
                        <div class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <p class="text-sm font-medium text-gray-900 mb-1">Required Columns:</p>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-1 text-xs text-gray-600">
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                        name
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                        sku
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                        distributor_id
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                        cost_price
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                        sale_price
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                        stock_quantity
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                        low_stock_threshold
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status messages -->
                <div class="px-6 pb-6 space-y-2">
                    <!-- Success Message -->
                    <div v-if="importSuccess" class="bg-green-50 border border-green-200 rounded-lg p-3">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <p class="text-sm font-medium text-green-800">{{ importSuccess }}</p>
                        </div>
                    </div>

                    <!-- Error Message -->
                    <div v-if="importError" class="bg-red-50 border border-red-200 rounded-lg p-3">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-red-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                            </svg>
                            <p class="text-sm font-medium text-red-800">{{ importError }}</p>
                        </div>
                    </div>

                    <!-- Failed Rows Table -->
                    <div v-if="importFailedRows.length" class="bg-white border border-red-200 rounded-lg overflow-hidden shadow-sm">
                        <div class="px-4 py-3 bg-red-50 border-b border-red-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-sm font-medium text-red-800">Import Issues</h4>
                                    <p class="text-sm text-red-600">{{ importFailedRows.length }} row(s) had validation errors</p>
                                </div>
                                <button @click="importFailedRows = []" class="text-red-600 hover:text-red-800 text-sm">
                                    Clear
                                </button>
                            </div>
                        </div>
                        <div class="p-4">
                            <div class="overflow-x-auto max-h-48">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Row</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Errors</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Data</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <tr v-for="(row, idx) in importFailedRows" :key="idx" class="hover:bg-gray-50">
                                            <td class="px-3 py-2 text-sm text-gray-900">{{ row.rowNumber }}</td>
                                            <td class="px-3 py-2 text-sm">
                                                <ul class="text-red-600 space-y-1">
                                                    <li v-for="(err, ei) in row.errors" :key="ei" class="text-xs">{{ err }}</li>
                                                </ul>
                                            </td>
                                            <td class="px-3 py-2 text-xs text-gray-500">
                                                <div class="space-y-1">
                                                    <div v-for="(val, key, vi) in row.data" :key="vi">
                                                        <span class="font-medium">{{ key }}:</span> {{ val }}
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Import Modal -->
        <div v-if="showImportModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40">
            <div class="bg-white rounded-lg w-11/12 max-w-3xl p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-lg font-medium">Import Products</h3>
                    <button @click="showImportModal = false" class="text-gray-500">✕</button>
                </div>

                <div class="flex items-center gap-3 mb-3">
                    <label class="relative overflow-hidden rounded-md bg-gray-100 hover:bg-gray-200 cursor-pointer px-3 py-2 text-sm">
                        <input ref="modalFile" type="file" accept=".xlsx,.xls" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" />
                        <span class="inline-flex items-center gap-2 text-gray-700">Choose file</span>
                    </label>
                    <button @click.prevent="previewFile" class="px-3 py-2 rounded bg-blue-600 text-white text-sm">Preview</button>
                    <button @click.prevent="importFromModal" class="px-3 py-2 rounded bg-violet-600 text-white text-sm">Import</button>
                </div>

                <div v-if="previewError" class="text-red-600 text-sm mb-2">{{ previewError }}</div>
                <div v-if="modalFailedRows.length" class="mb-2">
                    <div class="text-sm text-red-700 font-semibold mb-1">Import failed for the following rows:</div>
                    <div class="overflow-x-auto max-h-48 border rounded">
                        <table class="w-full text-xs">
                            <thead class="bg-gray-50 sticky top-0">
                                <tr>
                                    <th>Row</th>
                                    <th>Errors</th>
                                    <th>Data</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, idx) in modalFailedRows" :key="idx" class="even:bg-gray-50">
                                    <td class="p-2">{{ row.rowNumber }}</td>
                                    <td class="p-2 text-red-600">
                                        <ul>
                                            <li v-for="(err, ei) in row.errors" :key="ei">{{ err }}</li>
                                        </ul>
                                    </td>
                                    <td class="p-2">
                                        <span v-for="(val, key, vi) in row.data" :key="vi">
                                            <span class="font-semibold">{{ key }}:</span> {{ val }}<span v-if="vi < Object.keys(row.data).length - 1">, </span>
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div v-if="previewHeaders.length" class="overflow-x-auto max-h-64 border rounded">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 sticky top-0">
                            <tr>
                                <th v-for="(h, idx) in previewHeaders" :key="idx" class="p-2 text-left">{{ h }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(r, ri) in previewRows" :key="ri" class="even:bg-gray-50">
                                <td v-for="(h, hi) in previewHeaders" :key="hi" class="p-2">{{ r[h] }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 text-xs text-gray-500">
                    Use the preview to validate column alignment before importing.
                </div>
            </div>
        </div>
        <!-- Flash Messages -->
        <div v-if="props.flash?.success" class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ props.flash.success }}
        </div>
        <div v-if="props.flash?.error" class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            {{ props.flash.error }}
        </div>
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Products Management</h1>
                    <p class="text-sm text-muted-foreground">Manage your inventory and products</p>
                </div>
                <Link
                    href="/products/create"
                    class="inline-flex items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none ring-offset-background bg-primary text-primary-foreground hover:bg-primary/90 h-10 py-2 px-4"
                >
                    <Plus class="w-4 h-4 mr-2" />
                    Add Product
                </Link>
            </div>

            <!-- Stats Cards -->
            <div class="grid gap-4 md:grid-cols-4">
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Products</p>
                            <p class="text-2xl font-bold">{{ totalProducts }}</p>
                        </div>
                        <div class="p-3 rounded-full bg-blue-100">
                            <Package class="w-6 h-6 text-blue-600" />
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Low Stock Items</p>
                            <p class="text-2xl font-bold text-orange-600">{{ lowStockCount }}</p>
                        </div>
                        <div class="p-3 rounded-full bg-orange-100">
                            <AlertCircle class="w-6 h-6 text-orange-600" />
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Inventory Value</p>
                            <p class="text-2xl font-bold">{{ formatCurrency(totalValue) }}</p>
                        </div>
                        <div class="p-3 rounded-full bg-green-100">
                            <Package class="w-6 h-6 text-green-600" />
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Active Products</p>
                            <p class="text-2xl font-bold">
                                {{ products.filter(p => p.is_active).length }}
                            </p>
                        </div>
                        <div class="p-3 rounded-full bg-purple-100">
                            <Package class="w-6 h-6 text-purple-600" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2">Search</label>
                        <div class="relative">
                            <Search class="w-4 h-4 absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search products..."
                                class="w-full pl-10 pr-3 py-2 border rounded-md"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Distributor</label>
                        <select v-model="selectedDistributor" class="w-full p-2 border rounded-md">
                            <option value="">All Distributors</option>
                            <option v-for="distributor in distributors" :key="distributor.id" :value="distributor.name">
                                {{ distributor.name }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Status</label>
                        <label class="flex items-center space-x-2">
                            <input
                                v-model="lowStockFilter"
                                type="checkbox"
                                class="rounded border-gray-300"
                            />
                            <span class="text-sm">Low Stock Only</span>
                        </label>
                    </div>

                    <div class="flex items-end">
                        <button
                            @click="searchQuery = ''; selectedDistributor = ''; lowStockFilter = false"
                            class="w-full px-4 py-2 text-sm border rounded-md hover:bg-muted"
                        >
                            Clear Filters
                        </button>
                    </div>
                </div>
            </div>

            <!-- Products Table -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left p-4 font-medium">Product</th>
                                <th class="text-left p-4 font-medium">Brand</th>
                                <th class="text-left p-4 font-medium">SKU</th>
                                <th class="text-left p-4 font-medium">Price</th>
                                <th class="text-left p-4 font-medium">Stock</th>
                                <th class="text-left p-4 font-medium">Distributor</th>
                                <th class="text-left p-4 font-medium">Status</th>
                                <th class="text-left p-4 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="product in filteredProducts" :key="product.id" class="border-b hover:bg-muted/50">
                                <td class="p-4">
                                    <div>
                                        <p class="font-medium">{{ product.name }}</p>
                                        <p class="text-sm text-muted-foreground">{{ product.barcode }}</p>
                                    </div>
                                </td>
                                <td class="p-4 text-sm">{{ product.brand || 'N/A' }}</td>
                                <td class="p-4 font-mono text-sm">{{ product.sku }}</td>
                                <td class="p-4">{{ formatCurrency(product.sale_price) }}</td>
                                <td class="p-4">
                                    <span 
                                        :class="product.stock_quantity <= product.low_stock_threshold ? 'text-orange-600 font-semibold' : 'text-gray-900'"
                                    >
                                        {{ product.stock_quantity }}
                                    </span>
                                    <span class="text-sm text-muted-foreground"> / {{ product.low_stock_threshold }}</span>
                                </td>
                                <td class="p-4 text-sm">{{ product.distributor?.name || 'N/A' }}</td>
                                <td class="p-4">
                                    <button
                                        @click="toggleProductStatus(product)"
                                        :class="`px-2 py-1 text-xs rounded-full ${product.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`"
                                    >
                                        {{ product.is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>
                                <td class="p-4">
                                    <div class="flex gap-2">
                                        <Link
                                            :href="`/products/${product.id}/edit`"
                                            class="p-2 text-blue-600 hover:bg-blue-50 rounded"
                                        >
                                            <Edit class="w-4 h-4" />
                                        </Link>
                                        <button
                                            @click="deleteProduct(product.id)"
                                            class="p-2 text-red-600 hover:bg-red-50 rounded"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                                <!-- Pagination -->
                <div class="p-6 flex justify-between items-center">
                    <div>
                        <p class="text-sm text-muted-foreground">
                            Showing {{ props.products.from }} to {{ props.products.to }} of {{ props.products.total }} results
                        </p>
                    </div>
                    <Pagination :links="props.products.links" />
                </div>

                <!-- Empty State -->
                <div v-if="filteredProducts.length === 0" class="text-center py-12">
                    <Package class="w-12 h-12 mx-auto text-muted-foreground opacity-50" />
                    <p class="mt-2 text-muted-foreground">No products found</p>
                </div>
            </div>
        </div>
    </AppLayout>

    <!-- Global Confirmation Modal -->
    <ConfirmModal
        v-model:show="showConfirm"
        :message="confirmMessage"
        :title="confirmTitle"
        :confirm-text="confirmText"
        :cancel-text="cancelText"
        @confirm="handleConfirm"
        @cancel="handleCancel"
    />
</template>
