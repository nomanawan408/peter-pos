<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { Package, CreditCard, DollarSign, User, Search, PlusCircle, MinusCircle, ShoppingCart, Printer, Users, X, ScanLine, CheckCircle, Trash2 } from 'lucide-vue-next';
import ConfirmModal from '@/components/ConfirmModal.vue';
import BarcodeScanner from '@/components/BarcodeScanner.vue';

const breadcrumbs = [
    { title: 'Sales', href: '/sales' },
    { title: 'New Sale', href: '/sales/create' },
];

// Format currency safely
const formatCurrency = (amount: number) => {
    const num = Number(amount) || 0;
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(num);
};

interface Product {
    id: number;
    name: string;
    sale_price: number;
    stock_quantity: number;
    sku: string;
    distributor?: {
        name: string;
    };
}

interface Customer {
    id: number;
    name: string;
    email: string;
    phone: string;
    loyalty_points: number;
    account_balance: number;
}

const props = defineProps<{
    products: Product[];
    customers: Customer[];
}>()

// State management
const showCustomerModal = ref(false);
const showPaymentModal = ref(false);
const showReceiptModal = ref(false);
const showBarcodeScanner = ref(false);
const scannerError = ref('');
const isProcessingBarcode = ref(false);
const successToast = ref('');
const errorToast = ref('');
const toastTimeout = ref<number | null>(null);

// Use confirm composable
import { useConfirm } from '@/composables/useConfirm'
const { showConfirm, confirmMessage, confirmTitle, confirmText, cancelText, show, handleConfirm, handleCancel } = useConfirm()
const customerSearchQuery = ref('');
const searchQuery = ref('');

const selectedProducts = ref<Array<{
    product: Product;
    quantity: number;
}>>([]);

const selectedCustomer = ref<Customer | null>(null);

const form = useForm({
    items: [] as Array<{
        product_id: number;
        quantity: number;
        price: number;
    }>,
    customer_id: null as number | null,
    payment_method: 'cash' as 'cash' | 'card',
    loyalty_points_redeemed: 0,
    amount_tendered: 0,
    change: 0,
    notes: '',
    discount_type: null as 'percentage' | 'fixed' | null,
    discount_value: 0,
});

// Customer search and selection
const filteredCustomers = computed(() => {
    if (!customerSearchQuery.value) return props.customers;
    
    const query = customerSearchQuery.value.toLowerCase();
    return props.customers.filter(customer => 
        customer.name.toLowerCase().includes(query) ||
        customer.email.toLowerCase().includes(query) ||
        customer.phone.toLowerCase().includes(query)
    );
});

// Cart items for barcode scanner
const cartItems = computed(() => {
    return selectedProducts.value.map(item => ({
        product: {
            id: item.product.id,
            name: item.product.name,
            sale_price: item.product.sale_price,
            sku: item.product.sku,
        },
        quantity: item.quantity
    }));
});

const selectCustomer = (customer: Customer) => {
    selectedCustomer.value = customer;
    form.customer_id = customer.id;
    showCustomerModal.value = false;
};

const createNewCustomer = () => {
    router.visit('/customers/create', {
        data: { return_url: '/sales/create' }
    });
};

const skipCustomerSelection = () => {
    selectedCustomer.value = null;
    form.customer_id = null;
    showCustomerModal.value = false;
};

// Product management
const filteredProducts = computed(() => {
    if (!searchQuery.value) return props.products;
    
    const query = searchQuery.value.toLowerCase();
    return props.products.filter(product => 
        product.name.toLowerCase().includes(query) ||
        product.sku.toLowerCase().includes(query)
    );
});

const addProduct = (product: Product) => {
    const existing = selectedProducts.value.find(p => p.product.id === product.id);
    if (existing) {
        existing.quantity++;
    } else {
        selectedProducts.value.push({
            product,
            quantity: 1,
        });
    }
    updateFormProducts();
};

const handleBarcodeScanned = async (barcode: string) => {
    // Check cache first for instant response
    if (productCache.value.has(barcode)) {
        const cachedProduct = productCache.value.get(barcode)!;
        addProduct(cachedProduct);
        showSuccessToast(`⚡ ${cachedProduct.name} added to cart!`);
        return;
    }

    isProcessingBarcode.value = true;
    scannerError.value = '';
    
    try {
        const axios = await initializeAxios();
        
        // Make the API call with minimal overhead
        const response = await axios.post('/products/barcode-lookup', { barcode });
        const data = response.data;
        
        if (data.success && data.product) {
            // Cache the product for future instant lookups
            productCache.value.set(barcode, data.product);
            
            // Cache in scanner component too
            if (barcodeScanner.value?.cacheProduct) {
                barcodeScanner.value.cacheProduct(barcode, data.product);
            }
            
            addProduct(data.product);
            showSuccessToast(`✅ ${data.product.name} added to cart!`);
        } else {
            scannerError.value = data.message || 'Product not found';
            showErrorToast(`❌ ${data.message || 'Product not found'}`);
        }
    } catch (error: any) {
        console.error('Barcode lookup error:', error);
        const errorMessage = error.response?.data?.message || 'Product not found';
        scannerError.value = errorMessage;
        showErrorToast(`❌ ${errorMessage}`);
    } finally {
        isProcessingBarcode.value = false;
    }
};

const removeProduct = async (productId: number) => {
    const product = selectedProducts.value.find(p => p.product.id === productId);
    if (!product) return;
    
    const confirmed = await show(`Remove ${product.product.name} from cart?`, 'Confirm Removal');
    if (confirmed) {
        selectedProducts.value = [...selectedProducts.value.filter(p => p.product.id !== productId)];
        updateFormProducts();
    }
};

const updateQuantity = (productId: number, newQuantity: number) => {
    const item = selectedProducts.value.find(p => p.product.id === productId);
    if (item) {
        if (newQuantity <= 0) {
            removeProduct(productId);
        } else {
            item.quantity = newQuantity;
        }
        updateFormProducts();
    }
};

const updateFormProducts = () => {
    form.items = selectedProducts.value.map(item => ({
        product_id: item.product.id,
        quantity: item.quantity,
        price: item.product.sale_price,
    }));
};

// Product cache for instant lookups
const productCache = ref<Map<string, Product>>(new Map());
const barcodeScanner = ref<any>(null);

// Pre-import axios for faster access
let axiosInstance: any = null;
const initializeAxios = async () => {
    if (!axiosInstance) {
        axiosInstance = (await import('axios')).default;
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (token) {
            axiosInstance.defaults.headers.common['X-CSRF-TOKEN'] = token;
        }
    }
    return axiosInstance;
};

// Initialize axios immediately
initializeAxios();

// Discount calculations
const calculateDiscount = computed(() => {
    if (!form.discount_type || !form.discount_value) return 0;
    
    const discountValue = parseFloat(form.discount_value) || 0;
    if (form.discount_type === 'percentage') {
        if (discountValue > 100) {
            form.discount_value = 100;
            return subtotal.value;
        }
        return (subtotal.value * discountValue) / 100;
    }
    
    if (discountValue > subtotal.value) {
        form.discount_value = subtotal.value;
        return subtotal.value;
    }
    return discountValue;
});

// Calculations
const subtotal = computed(() => {
    return selectedProducts.value.reduce((sum, item) => {
        const price = Number(item.product.sale_price) || 0;
        const quantity = Number(item.quantity) || 0;
        return sum + (price * quantity);
    }, 0);
});

const tax = computed(() => {
    return subtotal.value * 0.13; // 13% tax rate
});

const total = computed(() => {
    const discountAmount = calculateDiscount.value;
    const loyaltyDiscount = (Number(form.loyalty_points_redeemed) || 0) / 100;
    const discountedSubtotal = subtotal.value - discountAmount;
    const taxAmount = discountedSubtotal * 0.13; // Tax calculated after discount
    let result = discountedSubtotal + taxAmount - loyaltyDiscount;
    // Round to nearest 0.05 for cash payments
    if (form.payment_method === 'cash') {
        result = Math.round(result * 20) / 20;
    }
    return result;
});

const change = computed(() => {
    if (form.payment_method === 'cash') {
        const tendered = Number(form.amount_tendered) || 0;
        const rawChange = tendered - total.value;
        // Round to nearest 5 cents (0.05)
        return Math.round(rawChange * 20) / 20;
    }
    return 0;
});

const maxRedeemablePoints = computed(() => {
    return selectedCustomer.value ? Math.min(selectedCustomer.value.loyalty_points, Math.floor(total.value * 100)) : 0;
});

// Hardware integration
const processPayment = () => {
    if (form.payment_method === 'card') {
        // Send amount to debit machine
        sendToCardMachine(total.value);
    } else if (form.payment_method === 'cash') {
        // Open cash drawer
        openCashDrawer();
    }
    
    showPaymentModal.value = false;
    submitSale();
};

const sendToCardMachine = (amount: number) => {
    console.log(`Processing card payment: $${amount.toFixed(2)}`);
    // Real implementation would integrate with debit machine SDK
};

const openCashDrawer = () => {
    console.log('Opening cash drawer...');
    // Real implementation would trigger cash drawer mechanism
};

const printReceipt = () => {
    console.log('Printing receipt...');
    // Real implementation would send data to C-Print3 NCP33LB printer
};

const submitSale = () => {
    // Validate cart is not empty
    if (selectedProducts.value.length === 0) {
        alert('Please add items to the cart before proceeding.');
        return;
    }

    // Validate payment method
    if (form.payment_method === 'cash' && form.amount_tendered < total.value) {
        alert('Amount tendered must be greater than or equal to total amount');
        return;
    }

    // Prepare form data
    form.transform((data) => ({
        customer_id: selectedCustomer.value?.id || null,
        items: selectedProducts.value.map(item => ({
            product_id: item.product.id,
            quantity: item.quantity,
            price: item.product.sale_price,
        })),
        payment_method: data.payment_method,
        loyalty_points_redeemed: data.loyalty_points_redeemed,
        amount_tendered: data.amount_tendered,
        change: data.change,
        discount_type: data.discount_type,
        discount_value: data.discount_value,
        notes: data.notes || '',
    })).post('/sales', {
        preserveScroll: true,
        onSuccess: (response) => {
            console.log('Sale completed successfully:', response);
            if (confirm('Sale completed! Print receipt?')) {
                printReceipt();
            }
            resetForm();
            showPaymentModal.value = false;
        },
        onError: (errors) => {
            console.error('Sale error:', errors);
            alert('Error processing sale: ' + Object.values(errors).flat().join(', '));
        }
    });
};

const resetForm = () => {
    selectedProducts.value = [];
    selectedCustomer.value = null;
    form.reset();
};

const clearDiscount = () => {
    form.discount_type = null;
    form.discount_value = 0;
};

const selectDiscountType = (type: 'percentage' | 'fixed') => {
    form.discount_type = type;
    form.discount_value = 0;
};

const validateDiscountInput = () => {
    if (!form.discount_value) return;
    
    const value = parseFloat(form.discount_value.toString());
    if (form.discount_type === 'percentage') {
        if (value > 100) form.discount_value = 100;
        if (value < 0) form.discount_value = 0;
    } else {
        if (value > subtotal.value) form.discount_value = subtotal.value;
        if (value < 0) form.discount_value = 0;
    }
};

// Watch for amount tendered changes
watch(() => form.amount_tendered, (newVal) => {
    const tendered = Number(newVal) || 0;
    form.change = Math.max(0, tendered - total.value);
});
</script>

<template>
    <Head title="New Sale" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">New Sale</h1>
                    <p class="text-sm text-muted-foreground">Process a new sale with hardware integration</p>
                </div>
                <button 
                    @click="showCustomerModal = true"
                    class="flex items-center gap-2 px-4 py-2 bg-violet-600 text-white rounded-md hover:bg-violet-700"
                >
                    <User class="h-4 w-4" />
                    {{ selectedCustomer ? selectedCustomer.name : 'Select Customer' }}
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Products Section -->
                <div class="lg:col-span-2 space-y-4">
                    <!-- Product Search with Barcode Scanner -->
                    <div class="space-y-3">
                        <div class="relative">
                            <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                            <input 
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search products by name, SKU, or barcode..."
                                class="w-full pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500"
                            />
                        </div>
                        
                        <!-- Barcode Scanner Button -->
                        <button
                            @click="showBarcodeScanner = true"
                            :disabled="isProcessingBarcode"
                            class="w-full flex items-center justify-center gap-2 px-4 py-3 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-lg hover:from-blue-700 hover:to-purple-600 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 shadow-lg hover:shadow-xl"
                        >
                            <ScanLine class="h-5 w-5" />
                            <span class="font-medium">
                                {{ isProcessingBarcode ? 'Processing...' : 'Scan Barcode' }}
                            </span>
                        </button>
                        
                        <!-- Scanner Error Display -->
                        <div v-if="scannerError" class="p-3 bg-red-50 border border-red-200 rounded-lg">
                            <p class="text-sm text-red-600">{{ scannerError }}</p>
                        </div>
                        
                        <!-- Toast Notifications -->
                        <div v-if="successToast" class="p-3 bg-green-50 border border-green-200 rounded-lg">
                            <p class="text-sm text-green-600">{{ successToast }}</p>
                        </div>
                        <div v-if="errorToast" class="p-3 bg-red-50 border border-red-200 rounded-lg">
                            <p class="text-sm text-red-600">{{ errorToast }}</p>
                        </div>
                    </div>

                    <!-- Products Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div 
                            v-for="product in filteredProducts" 
                            :key="product.id"
                            class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-200 cursor-pointer group"
                            @click="addProduct(product)"
                        >
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-900">{{ product.name }}</h3>
                                    <div class="flex items-center gap-2 mt-1">
                                        <Package class="w-4 h-4 text-gray-400" />
                                        <span class="text-sm text-gray-500">{{ product.sku }}</span>
                                        <span v-if="product.brand" class="text-sm text-violet-600 font-medium">
                                            {{ product.brand }}
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-xl font-bold text-violet-600">{{ formatCurrency(product.sale_price) }}</p>
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div 
                                        :class="[
                                            'px-2 py-1 rounded-full text-xs font-medium',
                                            product.stock_quantity > 10 ? 'bg-green-100 text-green-800' :
                                            product.stock_quantity > 0 ? 'bg-yellow-100 text-yellow-800' :
                                            'bg-red-100 text-red-800'
                                        ]"
                                    >
                                        {{ product.stock_quantity > 0 ? `${product.stock_quantity} in stock` : 'Out of stock' }}
                                    </div>
                                </div>
                                <div class="opacity-0 group-hover:opacity-100 transition-opacity">
                                    <PlusCircle class="w-5 h-5 text-violet-600" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cart Section -->
                <div class="space-y-4">
                    <!-- Cart Items -->
                    <div class="bg-white border border-gray-200 rounded-xl shadow-sm">
                        <div class="bg-gradient-to-r from-violet-50 to-purple-50 px-4 py-3 border-b">
                            <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                                <ShoppingCart class="w-5 h-5 text-violet-600" />
                                Cart ({{ selectedProducts.length }} items)
                            </h3>
                        </div>
                        
                        <div class="p-4">
                            <div v-if="selectedProducts.length === 0" class="text-center py-8">
                                <ShoppingCart class="h-16 w-16 mx-auto mb-4 text-gray-300" />
                                <p class="text-gray-500 text-lg">No items in cart</p>
                                <p class="text-sm text-gray-400 mt-2">Add products to get started</p>
                            </div>

                            <div v-else class="space-y-3">
                                <div 
                                    v-for="item in selectedProducts" 
                                    :key="item.product.id"
                                    class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors"
                                >
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-900">{{ item.product.name }}</p>
                                        <p class="text-sm text-gray-600">{{ formatCurrency(item.product.sale_price) }} × {{ item.quantity }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button 
                                            @click="updateQuantity(item.product.id, item.quantity - 1)"
                                            class="p-1.5 rounded-full hover:bg-gray-200 transition-colors"
                                        >
                                            <MinusCircle class="h-4 w-4 text-gray-600" />
                                        </button>
                                        <span class="w-8 text-center font-medium text-gray-700">{{ item.quantity }}</span>
                                        <button 
                                            @click="updateQuantity(item.product.id, item.quantity + 1)"
                                            class="p-1.5 rounded-full hover:bg-gray-200 transition-colors"
                                        >
                                            <PlusCircle class="h-4 w-4 text-gray-600" />
                                        </button>
                                        <button 
                                            @click="removeProduct(item.product.id)"
                                            class="p-1.5 rounded-full hover:bg-red-100 text-red-600 transition-colors"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Totals -->
                        <div class="border rounded-lg p-4 space-y-2">
                            <div class="flex justify-between">
                                <span>Subtotal:</span>
                                <span class="font-semibold">{{ formatCurrency(subtotal) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Tax (13%):</span>
                                <span class="font-semibold">{{ formatCurrency(tax) }}</span>
                            </div>
                            <div v-if="form.loyalty_points_redeemed > 0" class="flex justify-between text-violet-600">
                                <span>Loyalty Discount:</span>
                                <span class="font-semibold">-{{ formatCurrency(form.loyalty_points_redeemed / 100) }}</span>
                            </div>
                            <!-- Discount Section -->
                            <div class="space-y-2 border-t pt-2">
                                <div class="flex justify-between items-center">
                                    <label class="text-sm font-medium">Apply Discount:</label>
                                    <button 
                                        v-if="form.discount_type"
                                        @click="clearDiscount"
                                        class="text-xs text-red-600 hover:text-red-700"
                                    >
                                        Remove Discount
                                    </button>
                                </div>
                                <div class="flex gap-2">
                                    <button 
                                        @click="selectDiscountType('percentage')"
                                        :class="form.discount_type === 'percentage' ? 'bg-violet-600 text-white' : 'bg-gray-200'"
                                        class="flex-1 py-2 px-3 rounded text-sm font-medium transition-colors"
                                    >
                                        Percentage (%)
                                    </button>
                                    <button 
                                        @click="selectDiscountType('fixed')"
                                        :class="form.discount_type === 'fixed' ? 'bg-violet-600 text-white' : 'bg-gray-200'"
                                        class="flex-1 py-2 px-3 rounded text-sm font-medium transition-colors"
                                    >
                                        Fixed Amount ($)
                                    </button>
                                </div>
                                <div v-if="form.discount_type" class="space-y-2">
                                    <div class="flex items-center gap-2">
                                        <div class="relative flex-1">
                                            <input 
                                                v-model="form.discount_value"
                                                type="number"
                                                :min="0"
                                                :max="form.discount_type === 'percentage' ? 100 : subtotal"
                                                :step="form.discount_type === 'percentage' ? 1 : 0.01"
                                                :placeholder="form.discount_type === 'percentage' ? 'Enter percentage' : 'Enter amount'"
                                                class="w-full px-3 py-2 border rounded-md pr-8"
                                                @input="validateDiscountInput"
                                            />
                                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500">
                                                {{ form.discount_type === 'percentage' ? '%' : '$' }}
                                            </span>
                                        </div>
                                    </div>
                                    <div v-if="form.discount_type === 'percentage' && form.discount_value" 
                                        class="text-sm text-gray-600"
                                    >
                                        Discount Amount: {{ formatCurrency(calculateDiscount) }}
                                    </div>
                                </div>
                                <div v-if="calculateDiscount > 0" 
                                    class="flex justify-between text-violet-600 font-medium border-t pt-2"
                                >
                                    <span>Total Discount:</span>
                                    <span>-{{ formatCurrency(calculateDiscount) }}</span>
                                </div>
                            </div>

                            <div class="flex justify-between text-lg font-bold border-t pt-2">
                                <span>Total:</span>
                                <span>{{ formatCurrency(total) }}</span>
                            </div>

                            <!-- Loyalty Points -->
                            <div v-if="selectedCustomer" class="space-y-2">
                                <div class="text-sm text-muted-foreground">
                                    Available Points: {{ selectedCustomer.loyalty_points }}
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="text-sm">Redeem Points:</label>
                                    <input 
                                        v-model.number="form.loyalty_points_redeemed"
                                        type="number"
                                        min="0"
                                        :max="maxRedeemablePoints"
                                        class="w-20 px-2 py-1 border rounded text-sm"
                                    />
                                    <span class="text-sm">= {{ formatCurrency(form.loyalty_points_redeemed / 100) }}</span>
                                </div>
                            </div>

                            <!-- Payment Method -->
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Payment Method:</label>
                                <div class="flex gap-2">
                                    <button 
                                        @click="form.payment_method = 'cash'"
                                        :class="form.payment_method === 'cash' ? 'bg-violet-600 text-white' : 'bg-gray-200'"
                                        class="flex-1 py-2 px-3 rounded text-sm"
                                    >
                                        <DollarSign class="h-4 w-4 inline mr-1" />
                                        Cash
                                    </button>
                                    <button 
                                        @click="form.payment_method = 'card'"
                                        :class="form.payment_method === 'card' ? 'bg-violet-600 text-white' : 'bg-gray-200'"
                                        class="flex-1 py-2 px-3 rounded text-sm"
                                    >
                                        <CreditCard class="h-4 w-4 inline mr-1" />
                                        Card
                                    </button>
                                </div>
                            </div>

                            <!-- Cash Tendered (if cash payment) -->
                            <div v-if="form.payment_method === 'cash'" class="space-y-2">
                                <div class="flex justify-between">
                                    <span>Amount Tendered:</span>
                                    <span>
                                        <input 
                                            v-model="form.amount_tendered"
                                            type="number" 
                                            step="0.01"
                                            min="0"
                                            class="w-24 text-right border rounded px-2 py-1"
                                        />
                                    </span>
                                </div>
                                <div v-if="form.amount_tendered > 0" class="flex justify-between text-violet-600">
                                    <span>Change:</span>
                                    <span class="font-bold">{{ formatCurrency(change) }}</span>
                                </div>
                            </div>

                            <!-- Pay Now Button -->
                            <button 
                                @click="showPaymentModal = true"
                                :disabled="selectedProducts.length === 0 || total <= 0"
                                class="w-full py-3 bg-violet-600 text-white rounded-lg hover:bg-violet-700 disabled:bg-gray-300"
                            >
                                Pay Now - {{ formatCurrency(total) }}
                            </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Confirmation Modal -->
<div v-if="showPaymentModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4">
        <div class="bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-4">
            <h3 class="text-xl font-semibold text-white flex items-center gap-2">
                <CreditCard class="w-5 h-5" />
                Confirm Payment
            </h3>
        </div>
        
        <div class="p-6">
            <div class="space-y-3 mb-6">
                <!-- Payment Method -->
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <span class="text-gray-600">Payment Method:</span>
                    <span class="font-semibold text-gray-900 flex items-center gap-2">
                        <span :class="form.payment_method === 'cash' ? 'text-green-600' : 'text-blue-600'">
                            {{ form.payment_method === 'cash' ? '💵' : '💳' }}
                        </span>
                        {{ form.payment_method === 'cash' ? 'Cash' : 'Card' }}
                    </span>
                </div>

                <!-- Price Breakdown -->
                <div class="space-y-2 text-sm border-b border-gray-100 pb-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Subtotal:</span>
                        <span class="font-medium">{{ formatCurrency(subtotal) }}</span>
                    </div>
                    
                    <!-- Discount if applied -->
                    <div v-if="calculateDiscount > 0" class="flex justify-between text-rose-600">
                        <span>
                            Discount 
                            <span class="text-gray-500">
                                ({{ form.discount_type === 'percentage' ? `${form.discount_value}%` : 'Fixed' }})
                            </span>:
                        </span>
                        <span class="font-medium">-{{ formatCurrency(calculateDiscount) }}</span>
                    </div>

                    <!-- Tax -->
                    <div class="flex justify-between">
                        <span class="text-gray-600">Tax (13%):</span>
                        <span class="font-medium">{{ formatCurrency(tax) }}</span>
                    </div>

                    <!-- Loyalty Points if used -->
                    <div v-if="form.loyalty_points_redeemed > 0" class="flex justify-between text-emerald-600">
                        <span>Loyalty Points:</span>
                        <span class="font-medium">-{{ formatCurrency(form.loyalty_points_redeemed / 100) }}</span>
                    </div>
                </div>

                <!-- Total Amount -->
                <div class="flex justify-between items-center py-2">
                    <span class="text-gray-800 font-medium">Total Amount:</span>
                    <span class="font-bold text-xl text-violet-600">{{ formatCurrency(total) }}</span>
                </div>

                <!-- Cash Payment Details -->
                <div v-if="form.payment_method === 'cash' && form.amount_tendered > 0" 
                    class="space-y-2 pt-2 border-t border-gray-100">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Amount Tendered:</span>
                        <span class="font-medium">{{ formatCurrency(form.amount_tendered) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Change Due:</span>
                        <span class="font-bold text-emerald-600">{{ formatCurrency(change) }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button 
                    @click="submitSale"
                    class="py-3 px-4 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-medium flex items-center justify-center gap-2"
                >
                    <CheckCircle class="w-4 h-4" />
                    Confirm Payment
                </button>
                <button 
                    @click="showPaymentModal = false"
                    class="py-3 px-4 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors font-medium"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Customer Selection Modal -->
<div v-if="showCustomerModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 max-h-[90vh] overflow-hidden">
        <div class="bg-gradient-to-r from-violet-600 to-purple-600 px-6 py-4">
            <h3 class="text-xl font-semibold text-white flex items-center gap-2">
                <Users class="w-5 h-5" />
                Select Customer
            </h3>
        </div>
        
        <div class="p-6">
            <div class="relative mb-4">
                <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-5 w-5 text-gray-400" />
                <input 
                    v-model="customerSearchQuery"
                    type="text"
                    placeholder="Search by name, email, or phone..."
                    class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-violet-500 focus:border-violet-500 transition-colors"
                />
            </div>

            <div class="max-h-64 overflow-y-auto space-y-2 mb-6">
                <div 
                    v-for="customer in filteredCustomers" 
                    :key="customer.id"
                    @click="selectCustomer(customer)"
                    class="p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-violet-50 hover:border-violet-300 transition-all duration-200"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">{{ customer.name }}</p>
                            <p class="text-sm text-gray-600">{{ customer.email }}</p>
                            <p class="text-sm text-gray-500">{{ customer.phone }}</p>
                        </div>
                        <div class="text-right">
                            <div class="bg-purple-100 text-purple-800 px-2 py-1 rounded-full text-xs font-medium">
                                {{ customer.loyalty_points }} pts
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <button 
                    @click="createNewCustomer"
                    class="py-3 px-4 bg-violet-600 text-white rounded-lg hover:bg-violet-700 transition-colors font-medium"
                >
                    Create New
                </button>
                <button 
                    @click="skipCustomerSelection"
                    class="py-3 px-4 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors font-medium"
                >
                    Skip
                </button>
                <button 
                    @click="showCustomerModal = false"
                    class="py-3 px-4 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-medium"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div v-if="showReceiptModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4">
        <div class="bg-gradient-to-r from-violet-600 to-purple-600 px-6 py-4">
            <h3 class="text-xl font-semibold text-white flex items-center gap-2">
                <Printer class="w-5 h-5" />
                Receipt
            </h3>
        </div>
        
        <div class="p-6">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <CheckCircle class="w-8 h-8 text-green-600" />
                </div>
                <h4 class="font-bold text-xl text-gray-900">MY POS</h4>
                <p class="text-gray-600 mt-1">Thank you for your purchase!</p>
                <p class="text-sm text-gray-500 mt-1">Receipt #{{ Math.floor(Math.random() * 10000) }}</p>
            </div>
            
            <div class="space-y-3 mb-6">
                <div class="border-b border-gray-200 pb-3">
                    <div v-for="item in selectedProducts" :key="item.product.id" class="flex justify-between py-2">
                        <span class="text-gray-700">{{ item.product.name }} × {{ item.quantity }}</span>
                        <span class="font-medium text-gray-900">{{ formatCurrency(item.product.sale_price * item.quantity) }}</span>
                    </div>
                </div>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Subtotal:</span>
                        <span>{{ formatCurrency(subtotal) }}</span>
                    </div>
                    
                    <!-- Show Discount if applied -->
                    <div v-if="calculateDiscount > 0" class="flex justify-between text-rose-600">
                        <span>
                            Discount 
                            <span class="text-gray-500">
                                ({{ form.discount_type === 'percentage' ? `${form.discount_value}%` : 'Fixed' }})
                            </span>:
                        </span>
                        <span>-{{ formatCurrency(calculateDiscount) }}</span>
                    </div>

                    <!-- Show Tax -->
                    <div class="flex justify-between text-gray-600">
                        <span>Tax (13%):</span>
                        <span>{{ formatCurrency(tax) }}</span>
                    </div>

                    <!-- Show Loyalty Points if redeemed -->
                    <div v-if="form.loyalty_points_redeemed > 0" class="flex justify-between text-emerald-600">
                        <span>Loyalty Points:</span>
                        <span>-{{ formatCurrency(form.loyalty_points_redeemed / 100) }}</span>
                    </div>

                    <!-- Divider -->
                    <div class="border-t border-gray-200 my-2"></div>

                    <!-- Final Total -->
                    <div class="flex justify-between font-bold text-lg">
                        <span class="text-gray-900">Total:</span>
                        <span class="text-violet-600">{{ formatCurrency(total) }}</span>
                    </div>

                    <!-- Payment Info -->
                    <div v-if="form.payment_method === 'cash'" class="mt-2 space-y-1 border-t border-gray-200 pt-2">
                        <div class="flex justify-between text-gray-600">
                            <span>Cash Tendered:</span>
                            <span>{{ formatCurrency(form.amount_tendered) }}</span>
                        </div>
                        <div class="flex justify-between font-medium">
                            <span>Change:</span>
                            <span class="text-emerald-600">{{ formatCurrency(change) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button 
                    @click="printReceipt"
                    class="py-3 px-4 bg-violet-600 text-white rounded-lg hover:bg-violet-700 transition-colors font-medium flex items-center justify-center gap-2"
                >
                    <Printer class="w-4 h-4" />
                    Print Receipt
                </button>
                <button 
                    @click="resetForm"
                    class="py-3 px-4 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors font-medium"
                >
                    Done
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Barcode Scanner Component -->
<BarcodeScanner 
    ref="barcodeScanner"
    v-model:show="showBarcodeScanner"
    :cart-items="cartItems"
    @scan="handleBarcodeScanned"
/>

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

</AppLayout>
</template>
