<template>
    <AppLayout title="Low Stock Items">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-8">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-900">Low Stock Items</h1>
                            <p class="mt-2 text-gray-600">Products that need restocking</p>
                        </div>
                        <div class="flex items-center space-x-4">
                            <button 
                                @click="refreshData"
                                :disabled="loading"
                                class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
                            >
                                <ArrowPathIcon class="w-4 h-4 mr-2" :class="{ 'animate-spin': loading }" />
                                Refresh
                            </button>
                            <button
                                @click="generateReorderReport"
                                class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium bg-primary text-primary-foreground hover:bg-primary/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-ring"
                            >
                                <DocumentArrowDownIcon class="w-4 h-4 mr-2" />
                                Generate Reorder Report
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <ExclamationTriangleIcon class="h-6 w-6 text-orange-500" />
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Low Stock Items</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ lowStockProducts.length }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <BuildingStorefrontIcon class="h-6 w-6 text-primary" />
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Distributors Affected</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ uniqueDistributors.length }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <CurrencyDollarIcon class="h-6 w-6 text-green-600" />
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Estimated Reorder Cost</dt>
                                        <dd class="text-lg font-medium text-gray-900">${{ estimatedReorderCost.toFixed(2) }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white shadow rounded-lg mb-6">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-medium text-gray-900">Filters</h3>
                        </div>
                    </div>
                    <div class="px-6 py-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Search Products</label>
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Search by name or SKU..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Distributor</label>
                                <select
                                    v-model="selectedDistributor"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                                >
                                    <option value="">All Distributors</option>
                                    <option v-for="distributor in uniqueDistributors" :key="distributor.id" :value="distributor.id">
                                        {{ distributor.name }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Sort By</label>
                                <select
                                    v-model="sortBy"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                                >
                                    <option value="urgency">Urgency (Stock %)</option>
                                    <option value="name">Product Name</option>
                                    <option value="quantity">Current Stock</option>
                                    <option value="distributor">Distributor</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Products Table -->
                <div class="bg-white shadow overflow-hidden sm:rounded-md">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Low Stock Products</h3>
                    </div>
                    
                    <div v-if="loading" class="px-6 py-12 text-center">
                        <div class="inline-flex items-center">
                            <ArrowPathIcon class="w-5 h-5 animate-spin mr-2" />
                            Loading low stock items...
                        </div>
                    </div>

                    <div v-else-if="filteredProducts.length === 0" class="px-6 py-12 text-center">
                        <ExclamationTriangleIcon class="mx-auto h-12 w-12 text-gray-400" />
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No low stock items</h3>
                        <p class="mt-1 text-sm text-gray-500">All products are adequately stocked.</p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Current Stock</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Threshold</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock %</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Distributor</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="product in filteredProducts" :key="product.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">{{ product.name }}</div>
                                            <div class="text-sm text-gray-500">SKU: {{ product.sku }}</div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="getStockColorClass(product)" class="text-sm font-medium">
                                            {{ product.stock_quantity }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ product.low_stock_threshold }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-16 bg-gray-200 rounded-full h-2 mr-2">
                                                <div 
                                                    :class="getProgressBarClass(product)"
                                                    class="h-2 rounded-full transition-all duration-300"
                                                    :style="{ width: `${Math.min(getStockPercentage(product), 100)}%` }"
                                                ></div>
                                            </div>
                                            <span class="text-sm text-gray-600">{{ getStockPercentage(product) }}%</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ product.distributor?.name || 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <button
                                            @click="openRestockModal(product)"
                                            class="text-indigo-600 hover:text-indigo-900"
                                        >
                                            Quick Restock
                                        </button>
                                        <Link
                                            :href="route('products.edit', product.id)"
                                            class="text-gray-600 hover:text-gray-900"
                                        >
                                            Edit
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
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
                                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </div>
                                        
                                        <div>
                                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-100">
                                                <PlusIcon class="h-6 w-6 text-green-600" />
                                            </div>
                                            <div class="mt-3 text-center sm:mt-5">
                                                <DialogTitle as="h3" class="text-base font-semibold leading-6 text-gray-900">
                                                    Quick Restock: {{ selectedProduct?.name }}
                                                </DialogTitle>
                                                <div class="mt-2 space-y-1">
                                                    <p class="text-sm text-gray-500">
                                                        Current stock: <span class="font-medium text-orange-600">{{ selectedProduct?.stock_quantity }} units</span>
                                                    </p>
                                                    <p class="text-sm text-gray-500">
                                                        Threshold: <span class="font-medium">{{ selectedProduct?.low_stock_threshold }} units</span>
                                                    </p>
                                                    <p class="text-sm text-gray-500">
                                                        SKU: <span class="font-medium">{{ selectedProduct?.sku }}</span>
                                                    </p>
                                                    <div class="mt-2">
                                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                                            <div 
                                                                class="bg-orange-500 h-2 rounded-full transition-all duration-300"
                                                                :style="{ width: `${Math.min(getStockPercentage(selectedProduct), 100)}%` }"
                                                            ></div>
                                                        </div>
                                                        <p class="text-xs text-gray-500 mt-1">{{ getStockPercentage(selectedProduct) }}% of threshold</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <form @submit.prevent="submitRestock" class="mt-5">
                                            <div class="mb-4">
                                                <label class="block text-sm font-medium text-gray-700 mb-2">Quantity to Add</label>
                                                <input
                                                    v-model="restockForm.quantity"
                                                    type="number"
                                                    min="1"
                                                    required
                                                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                                                    placeholder="Enter quantity to add"
                                                />
                                            </div>
                                            
                                            <div class="mb-4">
                                                <label class="block text-sm font-medium text-gray-700 mb-2">Notes (Optional)</label>
                                                <textarea
                                                    v-model="restockForm.notes"
                                                    rows="3"
                                                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                                                    placeholder="Add any notes about this restock..."
                                                ></textarea>
                                            </div>

                                            <div class="mt-5 sm:mt-6 sm:grid sm:grid-flow-row-dense sm:grid-cols-2 sm:gap-3">
                                                <button
                                                    type="submit"
                                                    :disabled="restockForm.processing"
                                                    class="inline-flex w-full justify-center rounded-md bg-primary px-3 py-2 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring sm:col-start-2 disabled:opacity-50"
                                                >
                                                    <span v-if="restockForm.processing">Processing...</span>
                                                    <span v-else>Restock Product</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="closeRestockModal"
                                                    class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:col-start-1 sm:mt-0"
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
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { 
    ExclamationTriangleIcon, 
    ArrowPathIcon, 
    DocumentArrowDownIcon,
    BuildingStorefrontIcon,
    CurrencyDollarIcon,
    PlusIcon
} from '@heroicons/vue/24/outline'
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue'

interface Product {
    id: number
    name: string
    sku: string
    barcode?: string
    stock_quantity: number
    low_stock_threshold: number
    cost_price: number
    sale_price: number
    distributor?: {
        id: number
        name: string
        contact_info?: string
    }
}

// Props
interface Props {
    products: Product[]
}

const props = defineProps<Props>()

// Reactive data
const lowStockProducts = ref<Product[]>(props.products)
const loading = ref(false)
const searchQuery = ref('')
const selectedDistributor = ref('')
const sortBy = ref('urgency')
const showRestockModal = ref(false)
const selectedProduct = ref<Product | null>(null)

// Restock form
const restockForm = useForm({
    quantity: '',
    notes: ''
})

// Computed properties
const uniqueDistributors = computed(() => {
    const distributors = lowStockProducts.value
        .map(p => p.distributor)
        .filter(d => d !== undefined)
    return [...new Map(distributors.map(d => [d!.id, d])).values()]
})

const estimatedReorderCost = computed(() => {
    return lowStockProducts.value.reduce((total, product) => {
        const suggestedQuantity = Math.max(product.low_stock_threshold - product.stock_quantity, 0)
        return total + (suggestedQuantity * product.cost_price)
    }, 0)
})

const filteredProducts = computed(() => {
    let filtered = lowStockProducts.value

    // Search filter
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase()
        filtered = filtered.filter(product => 
            product.name.toLowerCase().includes(query) ||
            product.sku.toLowerCase().includes(query)
        )
    }

    // Distributor filter
    if (selectedDistributor.value) {
        filtered = filtered.filter(product => 
            product.distributor?.id.toString() === selectedDistributor.value
        )
    }

    // Sort
    filtered.sort((a, b) => {
        switch (sortBy.value) {
            case 'urgency':
                return getStockPercentage(a) - getStockPercentage(b)
            case 'name':
                return a.name.localeCompare(b.name)
            case 'quantity':
                return a.stock_quantity - b.stock_quantity
            case 'distributor':
                return (a.distributor?.name || '').localeCompare(b.distributor?.name || '')
            default:
                return 0
        }
    })

    return filtered
})

// Methods
const fetchLowStockProducts = async () => {
    loading.value = true
    try {
        const response = await fetch('/api/inventory/low-stock-api')
        const data = await response.json()
        lowStockProducts.value = data.products || []
    } catch (error) {
        console.error('Error fetching low stock products:', error)
    } finally {
        loading.value = false
    }
}

const refreshData = () => {
    fetchLowStockProducts()
}

const getStockPercentage = (product: Product): number => {
    if (product.low_stock_threshold === 0) return 100
    return Math.round((product.stock_quantity / product.low_stock_threshold) * 100)
}

const getStockColorClass = (product: Product): string => {
    const percentage = getStockPercentage(product)
    if (percentage <= 25) return 'text-red-600'
    if (percentage <= 50) return 'text-orange-600'
    return 'text-yellow-600'
}

const getProgressBarClass = (product: Product): string => {
    const percentage = getStockPercentage(product)
    if (percentage <= 25) return 'bg-red-500'
    if (percentage <= 50) return 'bg-orange-500'
    return 'bg-yellow-500'
}

const openRestockModal = (product: Product) => {
    selectedProduct.value = product
    restockForm.reset()
    showRestockModal.value = true
}

const closeRestockModal = () => {
    showRestockModal.value = false
    selectedProduct.value = null
    restockForm.reset()
}

const submitRestock = () => {
    if (!selectedProduct.value) return

    const data = {
        product_id: selectedProduct.value.id,
        adjustment_type: 'addition',
        quantity: parseInt(restockForm.quantity),
        reason: 'Quick restock from low stock page',
        notes: restockForm.notes
    };

    restockForm.post('/inventory/adjustments', {
        data,
        onSuccess: () => {
            closeRestockModal()
            fetchLowStockProducts() // Refresh the data
        },
        onError: (errors) => {
            console.error('Restock error:', errors)
        }
    })
}

const generateReorderReport = () => {
    // Download the reorder report CSV from backend
    window.open('/inventory/reorder-report', '_blank');
}

// Lifecycle - no need to fetch on mount since we have initial data from props
</script>