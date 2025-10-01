<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm, router } from '@inertiajs/vue3';

import { ref, computed } from 'vue';
import { Package, AlertTriangle, Plus, Minus, Search, Filter, RefreshCw, DollarSign, Pencil, History, X } from 'lucide-vue-next';
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue';



const props = defineProps<{
    products: any;
    lowStockProducts?: any;
    recentAdjustments?: any;
}>()

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Inventory',
        href: '/inventory',
    },
];

const searchQuery = ref('');
const showLowStockOnly = ref(false);

const filteredProducts = computed(() => {
    if (!props.products?.data) return [];
    
    return props.products.data.filter((product: any) => {
        const matchesSearch = !searchQuery.value || 
            product.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            product.sku.toLowerCase().includes(searchQuery.value.toLowerCase());
        
        const matchesStock = !showLowStockOnly.value || product.is_low_stock;
        
        return matchesSearch && matchesStock;
    });
});

const totalProducts = computed(() => props.products?.total || 0);
const totalValue = computed(() => {
    if (!props.products?.data) return 0;
    return props.products.data.reduce((sum: number, product: any) => 
        sum + (product.stock_quantity * product.cost_price), 0);
});

const lowStockCount = computed(() => props.lowStockProducts?.length || 0);

// Quick restock modal state
const showRestockModal = ref(false);
const selectedProduct = ref<any>(null);
const adjustmentType = ref<'addition' | 'subtraction'>('addition');

// Forms
const quickRestockForm = useForm({
    product_id: '',
    adjustment_type: 'addition' as 'addition' | 'subtraction',
    quantity: 1,
    reason: '',
    notes: ''
});

// Helper to convert form values to proper types
const prepareQuickRestockData = () => ({
    ...quickRestockForm,
    quantity: Number(quickRestockForm.quantity) || 0,
    product_id: Number(quickRestockForm.product_id) || 0
});

const adjustmentForm = useForm({
    product_id: '',
    adjustment_type: 'addition' as 'addition' | 'subtraction' | 'set',
    quantity: 0,
    reason: '',
    notes: ''
});

const openQuickRestockModal = (product: any, type: 'addition' | 'subtraction' = 'addition') => {
    console.log('Opening quick restock modal for product:', product);
    selectedProduct.value = product;
    adjustmentType.value = type;
    
    // Reset form with initial values
    quickRestockForm.reset();
    
    // Set form values
    quickRestockForm.product_id = product.id;
    quickRestockForm.adjustment_type = type;
    quickRestockForm.reason = type === 'addition' ? 'restock' : 'adjustment';
    quickRestockForm.quantity = 1; // Set default quantity
    
    // If it's a subtraction, set default quantity to 1 but don't allow more than current stock
    if (type === 'subtraction' && product.stock_quantity > 0) {
        quickRestockForm.quantity = 1;
    }
    
    console.log('Form data after setting:', {
        product_id: quickRestockForm.product_id,
        adjustment_type: quickRestockForm.adjustment_type,
        reason: quickRestockForm.reason,
        quantity: quickRestockForm.quantity
    });
    
    showRestockModal.value = true;
};

const closeRestockModal = () => {
    showRestockModal.value = false;
    selectedProduct.value = null;
    quickRestockForm.reset();
};

// Quick restock form (new endpoint)
const quickRestockApiForm = useForm({
    product_id: '',
    quantity: 1,
    notes: ''
});

const submitQuickRestock = () => {
    console.log('submitQuickRestock called');

    if (!selectedProduct.value) {
        console.error('No product selected');
        return;
    }

    if (adjustmentType.value === 'addition') {
        // For addition, use the new quick restock endpoint
        quickRestockApiForm.product_id = quickRestockForm.product_id;
        quickRestockApiForm.quantity = Number(quickRestockForm.quantity) || 0;
        quickRestockApiForm.notes = quickRestockForm.reason + (quickRestockForm.notes ? ' - ' + quickRestockForm.notes : '');

        quickRestockApiForm.post('/inventory/quick-restock', {
            preserveScroll: true,
            onSuccess: () => {
                console.log('Quick restock submitted successfully');
                closeRestockModal();
                router.visit('/inventory', { only: ['products'], preserveScroll: true });
                quickRestockApiForm.reset();
            },
            onError: (errors) => {
                console.error('Quick restock error:', errors);
            }
        });
    } else {
        // For subtraction, continue using the adjustment endpoint
        adjustmentForm.product_id = quickRestockForm.product_id;
        adjustmentForm.adjustment_type = quickRestockForm.adjustment_type;
        adjustmentForm.quantity = Number(quickRestockForm.quantity) || 0;
        adjustmentForm.reason = quickRestockForm.reason;
        adjustmentForm.notes = quickRestockForm.notes;

        const productStock = selectedProduct.value.stock_quantity || 0;

        if (adjustmentForm.adjustment_type === 'subtraction' && adjustmentForm.quantity > productStock) {
            const errorMsg = `Cannot subtract more than the current stock (${productStock}).`;
            adjustmentForm.setError('quantity', errorMsg);
            return;
        }

        console.log('Submitting adjustment form with data:', adjustmentForm.data());

        adjustmentForm.post('/inventory/adjustments', {
            preserveScroll: true,
            onSuccess: () => {
                console.log('Form submitted successfully');
                closeRestockModal();
                router.visit('/inventory', { only: ['products'], preserveScroll: true });
                adjustmentForm.reset();
            },
            onError: (errors) => {
                console.error('Form submission error:', errors);
            }
        });
    }
};

const submitAdjustment = () => {
    adjustmentForm.post('/inventory/adjustments', {
        onStart: () => console.log('Adjusting stock...'),
        onSuccess: () => {
            console.log('Stock adjusted successfully!');
            adjustmentForm.reset();
            router.visit('/inventory', { only: ['products'], preserveScroll: true });
        },
        onError: (errors) => {
            const errorMessages = Object.values(errors).join(' ');
            console.error('Failed to adjust stock:', errorMessages);
        },
        onFinish: () => console.log('Stock adjustment complete'),
    });
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(amount);
};

const getStockStatus = (product: any) => {
    if (product.stock_quantity <= 0) return { text: 'Out of Stock', color: 'text-red-600' };
    if (product.stock_quantity <= product.reorder_threshold) return { text: 'Low Stock', color: 'text-yellow-600' };
    return { text: 'In Stock', color: 'text-green-600' };
};

// Adjust quantity with increment/decrement buttons
const adjustQuantity = (amount: number) => {
    const newValue = Number(quickRestockForm.quantity) + amount;
    // Ensure quantity doesn't go below 1 for subtraction or 0 for addition
    const minValue = adjustmentType.value === 'subtraction' ? 1 : 0;
    quickRestockForm.quantity = Math.max(minValue, newValue);
    
    // For subtraction, don't allow more than current stock
    if (adjustmentType.value === 'subtraction' && selectedProduct.value) {
        quickRestockForm.quantity = Math.min(
            quickRestockForm.quantity,
            selectedProduct.value.stock_quantity
        );
    }
};

// Validate quantity input
const validateQuantity = () => {
    // Ensure quantity is a number
    quickRestockForm.quantity = Number(quickRestockForm.quantity) || 0;
    
    // Ensure minimum value
    const minValue = adjustmentType.value === 'subtraction' ? 1 : 0;
    if (quickRestockForm.quantity < minValue) {
        quickRestockForm.quantity = minValue;
    }
    
    // For subtraction, ensure we don't exceed current stock
    if (adjustmentType.value === 'subtraction' && selectedProduct.value) {
        quickRestockForm.quantity = Math.min(
            quickRestockForm.quantity,
            selectedProduct.value.stock_quantity
        );
    }
};
</script>

<template>
    <Head title="Inventory Management" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Inventory Management</h1>
                    <p class="text-sm text-muted-foreground">Track and manage your inventory levels</p>
                </div>
                <div class="flex gap-2">
                    <Link
                        href="/products"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2"
                    >
                        <Package class="mr-2 h-4 w-4" />
                        Products
                    </Link>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid gap-4 md:grid-cols-4">
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Products</p>
                            <p class="text-2xl font-bold">{{ totalProducts }}</p>
                        </div>
                        <Package class="h-8 w-8 text-primary" />
                    </div>
                </div>
                
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Inventory Value</p>
                            <p class="text-2xl font-bold">{{ formatCurrency(totalValue) }}</p>
                        </div>
                        <RefreshCw class="h-8 w-8 text-green-600" />
                    </div>
                </div>
                
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Low Stock Items</p>
                            <p class="text-2xl font-bold text-orange-600">{{ lowStockCount }}</p>
                        </div>
                        <AlertTriangle class="h-8 w-8 text-orange-600" />
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-4">
                <div class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <label class="text-sm font-medium">Search Products</label>
                        <div class="relative">
                            <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                            <input 
                                v-model="searchQuery" 
                                type="text" 
                                placeholder="Search by name or SKU..."
                                class="flex h-10 w-full pl-10 pr-3 rounded-md border border-input bg-background py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            />
                        </div>
                    </div>
                    
                    <div class="flex items-end">
                        <label class="flex items-center space-x-2 cursor-pointer">
                            <input 
                                v-model="showLowStockOnly" 
                                type="checkbox" 
                                class="rounded border-input"
                            />
                            <span class="text-sm">Show low stock only</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Inventory Table -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left p-4 font-medium">Product</th>
                                <th class="text-left p-4 font-medium">SKU</th>
                                <th class="text-center p-4 font-medium">Stock</th>
                                <th class="text-right p-4 font-medium">Cost</th>
                                <th class="text-right p-4 font-medium">Value</th>
                                <th class="text-center p-4 font-medium">Status</th>
                                <th class="text-center p-4 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="product in filteredProducts" :key="product.id" class="border-b hover:bg-muted/50">
                                <td class="p-4">
                                    <div>
                                        <p class="font-medium">{{ product.name }}</p>
                                        <p class="text-sm text-muted-foreground">{{ product.distributor?.name }}</p>
                                    </div>
                                </td>
                                <td class="p-4 font-mono text-sm">{{ product.sku }}</td>
                                <td class="p-4 text-center">
                                    <span class="font-semibold" :class="getStockStatus(product).color">
                                        {{ product.stock_quantity }}
                                    </span>
                                </td>
                                <td class="p-4 text-right">{{ formatCurrency(product.cost_price) }}</td>
                                <td class="p-4 text-right font-medium">
                                    {{ formatCurrency(product.stock_quantity * product.cost_price) }}
                                </td>
                                <td class="p-4 text-center">
                                    <span :class="getStockStatus(product).color" class="text-sm font-medium">
                                        {{ getStockStatus(product).text }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    <div class="flex gap-1 justify-center">
                                        <button
                                            @click="openQuickRestockModal(product, 'addition')"
                                            class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-green-50 hover:border-green-300 h-8 w-8"
                                            title="Add Stock"
                                        >
                                            <Plus class="w-4 h-4 text-green-600" />
                                        </button>
                                        <button
                                            @click="openQuickRestockModal(product, 'subtraction')"
                                            class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-red-50 hover:border-red-300 h-8 w-8"
                                            title="Remove Stock"
                                        >
                                            <Minus class="w-4 h-4 text-red-600" />
                                        </button>
                                        <Link
                                            :href="`/products/${product.id}/edit`"
                                            class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent/10 hover:border-accent h-8 w-8"
                                            title="Edit Product"
                                        >
                                            <Pencil class="w-4 h-4 text-accent" />
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-if="filteredProducts.length === 0" class="text-center py-12">
                    <Package class="w-12 h-12 mx-auto text-muted-foreground opacity-50" />
                    <p class="mt-2 text-muted-foreground">No products found</p>
                </div>
            </div>

            <!-- Bulk Stock Adjustment Form -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold">Bulk Stock Adjustment</h3>
                        <p class="text-sm text-muted-foreground">For larger adjustments or multiple products</p>
                    </div>
                    
                    <form @submit.prevent="submitAdjustment" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-2">Product *</label>
                                <select 
                                    v-model="adjustmentForm.product_id" 
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    :class="{ 'border-red-500': adjustmentForm.errors.product_id }"
                                    required
                                >
                                    <option value="">Select Product</option>
                                    <option v-for="product in filteredProducts" :key="product.id" :value="product.id">
                                        {{ product.name }} ({{ product.sku }}) - Current: {{ product.stock_quantity }}
                                    </option>
                                </select>
                                <p v-if="adjustmentForm.errors.product_id" class="text-sm text-red-600 mt-1">{{ adjustmentForm.errors.product_id }}</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-2">Adjustment Type *</label>
                                <select 
                                    v-model="adjustmentForm.adjustment_type" 
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                >
                                    <option value="addition">Add Stock (+)</option>
                                    <option value="subtraction">Remove Stock (-)</option>
                                    <option value="set">Set Exact Amount (=)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-2">Quantity *</label>
                                <input 
                                    v-model.number="adjustmentForm.quantity" 
                                    type="number" 
                                    min="0"
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    :class="{ 'border-red-500': adjustmentForm.errors.quantity }"
                                    :placeholder="adjustmentForm.adjustment_type === 'set' ? 'New stock level' : 'Quantity to adjust'"
                                    required
                                />
                                <p v-if="adjustmentForm.errors.quantity" class="text-sm text-red-600 mt-1">{{ adjustmentForm.errors.quantity }}</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-2">Reason *</label>
                                <select 
                                    v-model="adjustmentForm.reason" 
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    :class="{ 'border-red-500': adjustmentForm.errors.reason }"
                                    required
                                >
                                    <option value="">Select reason</option>
                                    <option v-if="adjustmentForm.adjustment_type === 'addition' || adjustmentForm.adjustment_type === 'set'" value="restock">Restock</option>
                                    <option v-if="adjustmentForm.adjustment_type === 'addition'" value="return">Return from customer</option>
                                    <option value="adjustment">Inventory adjustment</option>
                                    <option v-if="adjustmentForm.adjustment_type === 'subtraction'" value="sale">Sale</option>
                                    <option v-if="adjustmentForm.adjustment_type === 'subtraction'" value="damage">Damaged</option>
                                </select>
                                <p v-if="adjustmentForm.errors.reason" class="text-sm text-red-600 mt-1">{{ adjustmentForm.errors.reason }}</p>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-2">Additional Notes</label>
                            <textarea 
                                v-model="adjustmentForm.notes" 
                                rows="3"
                                placeholder="Optional: Add any additional details about this adjustment..."
                                class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            ></textarea>
                        </div>
                        
                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="adjustmentForm.processing"
                                class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-10 px-6 py-2"
                            >
                                <RefreshCw class="mr-2 h-4 w-4" :class="{ 'animate-spin': adjustmentForm.processing }" />
                                {{ adjustmentForm.processing ? 'Processing...' : 'Apply Adjustment' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Quick Restock Modal -->
            <TransitionRoot as="template" :show="showRestockModal">
                <Dialog as="div" class="relative z-10" @close="closeRestockModal">
                    <TransitionChild as="template" enter="ease-out duration-300" enter-from="opacity-0" enter-to="opacity-100" leave="ease-in duration-200" leave-from="opacity-100" leave-to="opacity-0">
                        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" />
                    </TransitionChild>

                    <div class="fixed inset-0 z-10 overflow-y-auto">
                        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                            <TransitionChild as="template" enter="ease-out duration-300" enter-from="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" enter-to="opacity-100 translate-y-0 sm:scale-100" leave="ease-in duration-200" leave-from="opacity-100 translate-y-0 sm:scale-100" leave-to="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                                <DialogPanel class="relative transform overflow-hidden rounded-lg bg-white px-4 pb-4 pt-5 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:p-6">
                                    <div class="absolute right-0 top-0 hidden pr-4 pt-4 sm:block">
                                        <button
                                            type="button"
                                            class="rounded-md bg-white text-gray-400 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                                            @click="closeRestockModal"
                                        >
                                            <span class="sr-only">Close</span>
                                            <X class="h-6 w-6" />
                                        </button>
                                    </div>
                                    
                                    <div>
                                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full" :class="adjustmentType === 'addition' ? 'bg-green-100' : 'bg-red-100'">
                                            <Plus v-if="adjustmentType === 'addition'" class="h-6 w-6 text-green-600" />
                                            <Minus v-else class="h-6 w-6 text-red-600" />
                                        </div>
                                        <div class="mt-3 text-center sm:mt-5">
                                            <DialogTitle as="h3" class="text-base font-semibold leading-6 text-gray-900">
                                                {{ adjustmentType === 'addition' ? 'Add Stock' : 'Remove Stock' }}: {{ selectedProduct?.name }}
                                            </DialogTitle>
                                            <div class="mt-2">
                                                <p class="text-sm text-gray-500">
                                                    Current stock: <span class="font-medium">{{ selectedProduct?.stock_quantity }} units</span>
                                                </p>
                                                <p class="text-sm text-gray-500">
                                                    SKU: <span class="font-medium">{{ selectedProduct?.sku }}</span>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <form @submit.prevent="submitQuickRestock" class="mt-5">
                                        <div class="mb-4">
                                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                                Quantity to {{ adjustmentType === 'addition' ? 'Add' : 'Remove' }}
                                            </label>
                                            <div class="flex items-center gap-2">
                                                <button
                                                    type="button"
                                                    @click="adjustQuantity(-1)"
                                                    class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed"
                                                    :disabled="quickRestockForm.quantity <= (adjustmentType === 'subtraction' ? 1 : 0)"
                                                >
                                                    -
                                                </button>
                                                <input
                                                    v-model.number="quickRestockForm.quantity"
                                                    type="number"
                                                    :min="adjustmentType === 'subtraction' ? 1 : 0"
                                                    :max="adjustmentType === 'subtraction' ? selectedProduct?.stock_quantity : null"
                                                    class="w-full text-center rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                                    required
                                                    @input="validateQuantity"
                                                />
                                                <button
                                                    type="button"
                                                    @click="adjustQuantity(1)"
                                                    class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed"
                                                    :disabled="adjustmentType === 'subtraction' && quickRestockForm.quantity >= (selectedProduct?.stock_quantity || 0)"
                                                >
                                                    +
                                                </button>
                                            </div>
                                            <p v-if="adjustmentType === 'subtraction'" class="mt-1 text-xs text-gray-500">
                                                Current stock: {{ selectedProduct?.stock_quantity }}
                                            </p>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Reason</label>
                                            <select
                                                v-model="quickRestockForm.reason"
                                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                                required
                                            >
                                                <option v-if="adjustmentType === 'addition'" value="restock">Restock</option>
                                                <option v-if="adjustmentType === 'addition'" value="return">Return from customer</option>
                                                <option v-if="adjustmentType === 'addition'" value="adjustment">Inventory adjustment</option>
                                                <option v-if="adjustmentType === 'subtraction'" value="sale">Sale</option>
                                                <option v-if="adjustmentType === 'subtraction'" value="damage">Damaged</option>
                                                <option v-if="adjustmentType === 'subtraction'" value="adjustment">Inventory adjustment</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                                            <textarea
                                                v-model="quickRestockForm.notes"
                                                rows="2"
                                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                                placeholder="Add any additional details about this adjustment..."
                                            ></textarea>
                                        </div>

                                        <div class="mt-5 sm:mt-6 sm:grid sm:grid-flow-row-dense sm:grid-cols-2 sm:gap-3">
                                            <button
                                                type="submit"
                                                class="inline-flex w-full justify-center rounded-md border border-transparent px-4 py-2 text-base font-medium text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 sm:text-sm"
                                                :class="{
                                                    'bg-indigo-600 hover:bg-indigo-700 focus:ring-indigo-500': !quickRestockForm.processing,
                                                    'bg-gray-400 cursor-not-allowed': quickRestockForm.processing
                                                }"
                                                :disabled="quickRestockForm.processing || 
                                                    (adjustmentType === 'subtraction' && 
                                                    (!quickRestockForm.quantity || quickRestockForm.quantity > selectedProduct?.stock_quantity))"
                                            >
                                                {{ quickRestockForm.processing ? 'Processing...' : 'Update Stock' }}
                                            </button>
                                            <button
                                                type="button"
                                                class="mt-3 inline-flex w-full justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-base font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:col-start-1 sm:mt-0 sm:text-sm"
                                                @click="closeRestockModal"
                                                :disabled="quickRestockForm.processing"
                                            >
                                                Cancel
                                            </button>
                                        </div>
                                    </form>
                                </DialogPanel>
                            </TransitionChild>
                        </div>
                    </div>
                </Dialog>
            </TransitionRoot>
        </div>
    </AppLayout>
</template>
