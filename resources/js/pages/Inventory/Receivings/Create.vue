<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Save, Search, Upload, X } from 'lucide-vue-next';
import { ref, computed } from 'vue';

const props = defineProps<{ 
  products: Array<{ 
    id: number; 
    name: string; 
    sku: string; 
    stock_quantity: number;
    low_stock_threshold: number;
  }> 
}>();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Inventory', href: '/inventory' },
  { title: 'Receivings', href: '/inventory/receivings' },
  { title: 'Create', href: '/inventory/receivings/create' },
];

// Main form for receivings
const form = useForm({
  items: [] as Array<{ product_id: number | string; quantity: number | string }>,
  notes: '',
});

// For searching/filtering products
const searchQuery = ref('');
const lowStockOnly = ref(false);
const showBulkMode = ref(false);

// For CSV upload
const csvData = ref<string>('');
const csvError = ref<string>('');
const csvHeaders = ref<string[]>([]);
const csvRows = ref<any[]>([]);
const skuColumn = ref<number>(-1);
const quantityColumn = ref<number>(-1);

// Filter products based on search and low stock filter
const filteredProducts = computed(() => {
  return props.products.filter(p => {
    // Low stock filter
    if (lowStockOnly.value && p.stock_quantity > p.low_stock_threshold) {
      return false;
    }
    
    // Search filter
    if (searchQuery.value) {
      const query = searchQuery.value.toLowerCase();
      return p.name.toLowerCase().includes(query) || 
             p.sku.toLowerCase().includes(query);
    }
    
    return true;
  });
});

// Utility functions for form
const addItem = () => {
  form.items.push({ product_id: '', quantity: 1 });
};

const removeItem = (index: number) => {
  form.items.splice(index, 1);
};

const addProduct = (productId: number, quantity: number = 1) => {
  // Check if product already exists in the items
  const existingIndex = form.items.findIndex(item => item.product_id === productId);
  
  if (existingIndex !== -1) {
    // Update quantity if product already exists
    const currentQuantity = parseInt(form.items[existingIndex].quantity as string) || 0;
    form.items[existingIndex].quantity = currentQuantity + quantity;
  } else {
    // Add new product
    form.items.push({ product_id: productId, quantity: quantity });
  }
};

const addAllLowStock = () => {
  const lowStockProducts = props.products.filter(p => p.stock_quantity <= p.low_stock_threshold);
  
  lowStockProducts.forEach(p => {
    const restockAmount = p.low_stock_threshold * 2 - p.stock_quantity;
    if (restockAmount > 0) {
      addProduct(p.id, restockAmount);
    }
  });
};

const submit = () => {
  if (showBulkMode.value && csvData.value) {
    processCsvData();
  }
  
  form.post('/inventory/receivings');
};

// CSV Processing functions
const handleFileChange = (e: Event) => {
  const input = e.target as HTMLInputElement;
  if (!input.files || input.files.length === 0) return;
  
  const file = input.files[0];
  const reader = new FileReader();
  
  reader.onload = (event) => {
    if (event.target?.result) {
      csvData.value = event.target.result as string;
      parseCsv();
    }
  };
  
  reader.readAsText(file);
};

const parseCsv = () => {
  csvError.value = '';
  csvHeaders.value = [];
  csvRows.value = [];
  skuColumn.value = -1;
  quantityColumn.value = -1;
  
  try {
    // Split by lines
    const lines = csvData.value.split(/\r\n|\n/);
    if (lines.length < 2) {
      csvError.value = 'CSV file must contain at least a header row and one data row';
      return;
    }
    
    // Parse headers
    const headers = lines[0].split(',').map(h => h.trim());
    csvHeaders.value = headers;
    
    // Try to auto-detect SKU and Quantity columns
    headers.forEach((header, index) => {
      const headerLower = header.toLowerCase();
      if (headerLower.includes('sku') || headerLower.includes('code') || headerLower.includes('barcode')) {
        skuColumn.value = index;
      }
      if (headerLower.includes('qty') || headerLower.includes('quantity') || headerLower.includes('amount')) {
        quantityColumn.value = index;
      }
    });
    
    // Parse rows
    csvRows.value = lines.slice(1).filter(line => line.trim() !== '').map(line => {
      const values = line.split(',').map(v => v.trim());
      return values;
    });
  } catch (error) {
    csvError.value = 'Error parsing CSV: ' + (error as Error).message;
  }
};

const processCsvData = () => {
  if (skuColumn.value === -1 || quantityColumn.value === -1) {
    csvError.value = 'Please select both SKU and Quantity columns';
    return;
  }
  
  csvRows.value.forEach(row => {
    const sku = row[skuColumn.value];
    const quantity = parseInt(row[quantityColumn.value]);
    
    if (sku && !isNaN(quantity) && quantity > 0) {
      // Find product by SKU
      const product = props.products.find(p => p.sku === sku);
      if (product) {
        addProduct(product.id, quantity);
      }
    }
  });
  
  // Clear CSV data after processing
  csvData.value = '';
  csvHeaders.value = [];
  csvRows.value = [];
  showBulkMode.value = false;
};
</script>

<template>
  <Head title="Create Receiving" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold">Create Receiving</h1>
          <p class="text-sm text-muted-foreground">Add received items to inventory</p>
        </div>
        <Link href="/inventory/receivings" class="inline-flex items-center rounded-md border h-10 px-4">
          <ArrowLeft class="w-4 h-4 mr-2" /> Back
        </Link>
      </div>

      <!-- Main Form -->
      <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
        <form @submit.prevent="submit" class="p-6 space-y-6">
          <!-- Mode Selection -->
          <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-4">
              <button 
                type="button" 
                @click="showBulkMode = false" 
                class="px-4 py-2 rounded-md" 
                :class="!showBulkMode ? 'bg-primary text-primary-foreground' : 'border'"
              >
                Manual Entry
              </button>
              <button 
                type="button" 
                @click="showBulkMode = true" 
                class="px-4 py-2 rounded-md" 
                :class="showBulkMode ? 'bg-primary text-primary-foreground' : 'border'"
              >
                Bulk Import
              </button>
            </div>
            <button 
              type="button" 
              @click="addAllLowStock" 
              class="inline-flex items-center rounded-md border h-10 px-4 bg-amber-100 text-amber-900 border-amber-200 hover:bg-amber-200"
            >
              Add All Low Stock Items
            </button>
          </div>

          <!-- Manual Entry Mode -->
          <div v-if="!showBulkMode" class="space-y-4">
            <!-- Product Search and Filter -->
            <div class="mb-6 border-b pb-4">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="col-span-2 relative">
                  <label class="block text-sm font-medium mb-2">Search Products</label>
                  <div class="relative">
                    <Search class="absolute left-3 top-3 h-4 w-4 text-muted-foreground" />
                    <input 
                      v-model="searchQuery" 
                      type="text" 
                      placeholder="Search by name or SKU..."
                      class="w-full pl-10 pr-3 py-2 border rounded-md" 
                    />
                  </div>
                </div>
                <div>
                  <label class="block text-sm font-medium mb-2">Filter</label>
                  <label class="flex items-center space-x-2 py-2">
                    <input 
                      v-model="lowStockOnly" 
                      type="checkbox" 
                      class="rounded" 
                    />
                    <span>Show only low stock items</span>
                  </label>
                </div>
              </div>
              
              <!-- Product Quick Add List -->
              <div class="mt-4 max-h-60 overflow-y-auto">
                <table class="w-full text-sm">
                  <thead>
                    <tr class="bg-muted/50">
                      <th class="px-4 py-2 text-left">Product</th>
                      <th class="px-4 py-2 text-left">SKU</th>
                      <th class="px-4 py-2 text-left">Current Stock</th>
                      <th class="px-4 py-2 text-left">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr 
                      v-for="p in filteredProducts" 
                      :key="p.id" 
                      class="border-t hover:bg-muted/50"
                      :class="{ 'bg-red-50': p.stock_quantity <= p.low_stock_threshold }"
                    >
                      <td class="px-4 py-2">{{ p.name }}</td>
                      <td class="px-4 py-2">{{ p.sku }}</td>
                      <td class="px-4 py-2">
                        <span :class="{ 'text-red-600 font-medium': p.stock_quantity <= p.low_stock_threshold }">
                          {{ p.stock_quantity }}
                        </span>
                      </td>
                      <td class="px-4 py-2">
                        <button 
                          type="button"
                          @click="addProduct(p.id)"
                          class="text-sm text-primary hover:text-primary-foreground hover:bg-primary px-2 py-1 rounded"
                        >
                          Add to List
                        </button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

          <div class="space-y-4">
              <h3 class="text-lg font-medium">Selected Items</h3>
              
              <div v-if="form.items.length === 0" class="text-center py-8 text-muted-foreground">
                No items added yet. Use the search above to add products.
              </div>
              
              <div v-for="(item, index) in form.items" :key="index" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end bg-muted/30 p-3 rounded-md">
              <div>
                <label class="block text-sm font-medium mb-2">Product *</label>
                <select v-model="item.product_id" class="w-full px-3 py-2 border rounded-md">
                  <option value="">Select product</option>
                    <option v-for="p in props.products" :key="p.id" :value="p.id">
                      {{ p.name }} ({{ p.sku }}) - {{ p.stock_quantity }} in stock
                    </option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium mb-2">Quantity *</label>
                <input v-model="item.quantity" type="number" min="1" class="w-full px-3 py-2 border rounded-md" />
              </div>
              <div>
                  <button 
                    type="button" 
                    @click="removeItem(index)" 
                    class="inline-flex items-center rounded-md border h-10 px-4 text-red-500 hover:bg-red-50"
                  >
                    <X class="w-4 h-4 mr-2" /> Remove
                  </button>
                </div>
              </div>
              
              <button 
                type="button" 
                @click="addItem" 
                class="inline-flex items-center rounded-md border h-10 px-4"
              >
                <Plus class="w-4 h-4 mr-2" /> Add Item Manually
              </button>
            </div>
          </div>

          <!-- Bulk Import Mode -->
          <div v-else class="space-y-4">
            <div class="border p-4 rounded-md">
              <h3 class="text-lg font-medium mb-4">CSV Bulk Import</h3>
              
              <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Upload CSV File</label>
                <input 
                  type="file"
                  accept=".csv"
                  @change="handleFileChange"
                  class="w-full border rounded-md p-2"
                />
              </div>
              
              <div v-if="csvError" class="bg-red-50 border border-red-200 text-red-700 p-3 rounded mb-4">
                {{ csvError }}
              </div>
              
              <div v-if="csvHeaders.length > 0" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <label class="block text-sm font-medium mb-2">SKU Column</label>
                    <select v-model="skuColumn" class="w-full px-3 py-2 border rounded-md">
                      <option value="-1">Select SKU column</option>
                      <option v-for="(header, index) in csvHeaders" :key="index" :value="index">
                        {{ header }}
                      </option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-sm font-medium mb-2">Quantity Column</label>
                    <select v-model="quantityColumn" class="w-full px-3 py-2 border rounded-md">
                      <option value="-1">Select Quantity column</option>
                      <option v-for="(header, index) in csvHeaders" :key="index" :value="index">
                        {{ header }}
                      </option>
                    </select>
                  </div>
                </div>
                
                <div class="bg-muted/30 p-4 rounded-md">
                  <h4 class="font-medium mb-2">Preview:</h4>
                  <div class="max-h-60 overflow-y-auto">
                    <table class="w-full text-sm">
                      <thead>
                        <tr class="bg-muted/50">
                          <th 
                            v-for="(header, index) in csvHeaders" 
                            :key="index"
                            class="px-4 py-2 text-left"
                            :class="{
                              'bg-primary/20': index === skuColumn || index === quantityColumn
                            }"
                          >
                            {{ header }}
                            <div v-if="index === skuColumn" class="text-xs text-primary">SKU</div>
                            <div v-if="index === quantityColumn" class="text-xs text-primary">Quantity</div>
                          </th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-for="(row, rowIndex) in csvRows.slice(0, 5)" :key="rowIndex" class="border-t">
                          <td 
                            v-for="(cell, cellIndex) in row" 
                            :key="cellIndex" 
                            class="px-4 py-2"
                            :class="{
                              'bg-primary/10': cellIndex === skuColumn || cellIndex === quantityColumn
                            }"
                          >
                            {{ cell }}
                          </td>
                        </tr>
                      </tbody>
                    </table>
                    <div v-if="csvRows.length > 5" class="text-center text-muted-foreground text-sm py-2">
                      ... {{ csvRows.length - 5 }} more rows
                    </div>
                  </div>
                </div>
                
                <div v-if="skuColumn !== -1 && quantityColumn !== -1" class="bg-green-50 border border-green-200 text-green-700 p-3 rounded">
                  Ready to import {{ csvRows.length }} rows. Submit the form to process.
                </div>
              </div>
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium mb-2">Notes</label>
            <textarea v-model="form.notes" rows="3" class="w-full px-3 py-2 border rounded-md"></textarea>
          </div>

          <div class="flex justify-end gap-2">
            <Link href="/inventory/receivings" class="inline-flex items-center rounded-md border h-10 px-4">Cancel</Link>
            <button 
              type="submit" 
              class="inline-flex items-center rounded-md bg-primary text-primary-foreground h-10 px-4"
              :disabled="form.processing || (form.items.length === 0 && !csvData)"
            >
              <Save class="w-4 h-4 mr-2" /> 
              <span v-if="form.processing">Processing...</span>
              <span v-else>Submit</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
 </template>




