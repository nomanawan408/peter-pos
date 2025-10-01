<script setup lang="ts">
import { ref, onUnmounted, watch, nextTick, computed } from 'vue';
import { ScanLine, X, ShoppingCart, Minus, Plus, CheckCircle } from 'lucide-vue-next';

interface Props {
  show: boolean;
  cartItems?: Array<{
    product: {
      id: number;
      name: string;
      sale_price: number;
      sku: string;
    };
    quantity: number;
  }>;
}

interface Emits {
  (e: 'update:show', value: boolean): void;
  (e: 'scan', barcode: string): void;
  (e: 'error', error: string): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const barcodeInput = ref<HTMLInputElement | null>(null);
const manualBarcode = ref('');
const isScanning = ref(false);
const lastScanTime = ref(0);
const scanCooldown = 1000; // 1 second between scans
const scanBuffer = ref('');
const SCAN_DEBOUNCE = 50; // milliseconds - much faster
const productCache = ref<Map<string, any>>(new Map());
const SCAN_TIMEOUT = 100; // 100ms timeout to detect end of barcode input

const focusInput = async () => {
  await nextTick();
  if (barcodeInput.value) {
    barcodeInput.value.focus();
    isScanning.value = true;
  }
};

const handleKeyInput = (event: KeyboardEvent) => {
  const char = event.key;
  const now = Date.now();
  
  // Handle Enter key (end of barcode scan)
  if (char === 'Enter') {
    event.preventDefault();
    if (scanBuffer.value.length > 0) {
      processBarcodeInput();
    }
    return;
  }
  
  // Only process printable characters
  if (char.length === 1 && /[\x20-\x7E]/.test(char)) {
    // Reset buffer if too much time has passed (new scan)
    if (now - lastScanTime.value > 200) {
      scanBuffer.value = '';
    }
    
    scanBuffer.value += char;
    lastScanTime.value = now;
    
    // Process immediately if looks like complete barcode
    if (scanBuffer.value.length >= 8) {
      // Use debounce to prevent multiple rapid calls
      setTimeout(() => {
        if (Date.now() - lastScanTime.value >= SCAN_DEBOUNCE) {
          processBarcodeInput();
        }
      }, SCAN_DEBOUNCE);
    }
  }
};

const resetForNextScan = () => {
  // Reset immediately for next scan
  scanBuffer.value = '';
  manualBarcode.value = '';
  
  // Instant refocus - no delay
  if (barcodeInput.value) {
    barcodeInput.value.focus();
  }
};

const processBarcodeInput = async () => {
  const barcode = scanBuffer.value.trim() || manualBarcode.value.trim();
  
  if (barcode) {
    // Check cache first for instant response
    if (productCache.value.has(barcode)) {
      const cachedProduct = productCache.value.get(barcode);
      emit('scan', barcode);
      
      // Instant haptic feedback
      if ('vibrate' in navigator) {
        navigator.vibrate(50); // Shorter vibration for speed
      }
      
      resetForNextScan();
      return;
    }
    
    emit('scan', barcode);
    
    // Instant haptic feedback
    if ('vibrate' in navigator) {
      navigator.vibrate(50);
    }
    
    resetForNextScan();
  }
};

const resetScanner = () => {
  scanBuffer.value = '';
  manualBarcode.value = '';
  lastScanTime.value = 0;
  productCache.value.clear();
};

// Cache successful product lookups
const cacheProduct = (barcode: string, product: any) => {
  productCache.value.set(barcode, product);
  // Limit cache size to prevent memory issues
  if (productCache.value.size > 100) {
    const firstKey = productCache.value.keys().next().value;
    if (firstKey) {
      productCache.value.delete(firstKey);
    }
  }
};

// Expose cache function for parent component
defineExpose({
  cacheProduct
});

const formatCurrency = (amount: number) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(amount);
};

const cartTotal = computed(() => {
  if (!props.cartItems) return 0;
  return props.cartItems.reduce((sum, item) => {
    return sum + (item.product.sale_price * item.quantity);
  }, 0);
});

const cartItemCount = computed(() => {
  if (!props.cartItems) return 0;
  return props.cartItems.reduce((sum, item) => sum + item.quantity, 0);
});

const submitManualBarcode = () => {
  processBarcodeInput();
};

const closeScanner = () => {
  resetScanner();
  isScanning.value = false;
  emit('update:show', false);
};

// Watch for show prop changes
watch(() => props.show, (newVal) => {
  if (newVal) {
    focusInput();
  } else {
    resetScanner();
    isScanning.value = false;
  }
});

onUnmounted(() => {
  resetScanner();
});
</script>

<template>
  <div v-if="show" class="fixed inset-0 bg-black/90 backdrop-blur-sm flex items-center justify-center z-50">
    <div class="relative w-full max-w-4xl mx-4 bg-white rounded-2xl shadow-2xl overflow-hidden">
      <!-- Header -->
      <div class="bg-gradient-to-r from-blue-600 to-purple-600 px-6 py-4">
        <div class="flex items-center justify-between text-white">
          <div class="flex items-center gap-3">
            <ScanLine class="w-6 h-6" />
            <div>
              <h3 class="text-lg font-semibold">Barcode Scanner</h3>
              <p class="text-sm text-blue-100">Ready for barcode input</p>
            </div>
          </div>
          <button
            @click="closeScanner"
            class="p-2 rounded-full bg-white/20 text-white hover:bg-white/30 transition-colors"
          >
            <X class="w-5 h-5" />
          </button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="flex h-[600px]">
        <!-- Left Side - Scanner -->
        <div class="w-1/2 p-6 border-r border-gray-200">
          <!-- Scanner Status -->
          <div class="text-center mb-6">
            <div class="w-16 h-16 mx-auto mb-4 bg-blue-100 rounded-full flex items-center justify-center">
              <ScanLine :class="['w-8 h-8 text-blue-600', isScanning ? 'animate-pulse' : '']" />
            </div>
            <h4 class="text-lg font-semibold text-gray-900 mb-2">
              {{ isScanning ? 'Ready to Scan' : 'Barcode Scanner' }}
            </h4>
            <p class="text-sm text-gray-600">
              {{ isScanning ? 'Scan multiple products continuously' : 'Click in the field below to activate' }}
            </p>
          </div>
          
          <!-- Barcode Input Field -->
          <div class="space-y-4">
            <div class="relative">
              <input
                ref="barcodeInput"
                v-model="manualBarcode"
                type="text"
                placeholder="Scan barcode or type manually..."
                class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-lg font-mono"
                @keydown="handleKeyInput"
                @keyup.enter="submitManualBarcode"
                @focus="isScanning = true"
                @blur="isScanning = false"
                autocomplete="off"
                spellcheck="false"
              />
              <div v-if="isScanning" class="absolute right-3 top-1/2 transform -translate-y-1/2">
                <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
              </div>
            </div>
            
            <!-- Instructions -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
              <h5 class="font-medium text-blue-900 mb-2">How to use:</h5>
              <ul class="text-sm text-blue-800 space-y-1">
                <li>• Click in the input field above</li>
                <li>• Use your barcode scanner to scan products</li>
                <li>• Products will be added automatically</li>
                <li>• Scanner stays open for multiple scans</li>
              </ul>
            </div>
            
            <!-- Manual Submit Button -->
            <button
              @click="submitManualBarcode"
              :disabled="!manualBarcode.trim()"
              class="w-full py-3 px-4 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors font-medium"
            >
              <ScanLine class="w-4 h-4 inline mr-2" />
              Lookup Product
            </button>
          </div>
        </div>

        <!-- Right Side - Cart Items -->
        <div class="w-1/2 p-6">
          <!-- Cart Header -->
          <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-2">
              <ShoppingCart class="w-6 h-6 text-violet-600" />
              <h4 class="text-lg font-semibold text-gray-900">Cart Items</h4>
            </div>
            <div class="text-sm text-gray-600">
              {{ cartItemCount }} items
            </div>
          </div>

          <!-- Cart Items List -->
          <div class="flex-1 overflow-y-auto max-h-96 space-y-3">
            <div v-if="!cartItems || cartItems.length === 0" class="text-center py-8">
              <ShoppingCart class="w-12 h-12 mx-auto mb-3 text-gray-300" />
              <p class="text-gray-500">No items in cart</p>
              <p class="text-sm text-gray-400 mt-1">Start scanning to add products</p>
            </div>
            
            <div v-else>
              <div 
                v-for="item in cartItems" 
                :key="item.product.id"
                class="bg-gray-50 rounded-lg p-3 border border-gray-200"
              >
                <div class="flex items-center justify-between">
                  <div class="flex-1">
                    <h5 class="font-medium text-gray-900 text-sm">{{ item.product.name }}</h5>
                    <p class="text-xs text-gray-600 mt-1">SKU: {{ item.product.sku }}</p>
                    <p class="text-sm text-violet-600 font-semibold mt-1">
                      {{ formatCurrency(item.product.sale_price) }} × {{ item.quantity }}
                    </p>
                  </div>
                  <div class="text-right">
                    <p class="font-bold text-gray-900">
                      {{ formatCurrency(item.product.sale_price * item.quantity) }}
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Cart Total -->
          <div v-if="cartItems && cartItems.length > 0" class="mt-6 pt-4 border-t border-gray-200">
            <div class="flex items-center justify-between text-lg font-bold mb-4">
              <span class="text-gray-900">Total:</span>
              <span class="text-violet-600">{{ formatCurrency(cartTotal) }}</span>
            </div>
            
            <!-- Complete Scanning Button -->
            <button
              @click="closeScanner"
              class="w-full py-3 px-4 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg hover:from-green-700 hover:to-emerald-700 transition-all duration-200 font-semibold shadow-lg hover:shadow-xl flex items-center justify-center gap-2"
            >
              <CheckCircle class="w-5 h-5" />
              Complete Scanning
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
@keyframes scan-line {
  0% { transform: translateY(0); }
  100% { transform: translateY(160px); }
}

.animate-scan {
  animation: scan-line 2s ease-in-out infinite;
}
</style>
