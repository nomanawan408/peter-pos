<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Save, Plus, ArrowDown, ArrowUp } from 'lucide-vue-next';

const props = defineProps<{ 
  receivings: any;
  products: any;
}>();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Inventory', href: '/inventory' },
  { title: 'Receivings', href: '/inventory/receivings' },
];

// For quick restock functionality
const selectedProduct = ref('');
const quickQuantity = ref(1);
const quickForm = useForm({
  product_id: '',
  quantity: 1,
  notes: ''
});

// For expanded view of receiving items
const expandedReceivings = ref<number[]>([]);

const toggleExpand = (id: number) => {
  const index = expandedReceivings.value.indexOf(id);
  if (index === -1) {
    expandedReceivings.value.push(id);
  } else {
    expandedReceivings.value.splice(index, 1);
  }
};

const isExpanded = (id: number) => {
  return expandedReceivings.value.includes(id);
};

const handleQuickRestock = () => {
  quickForm.product_id = selectedProduct.value;
  quickForm.quantity = quickQuantity.value;
  
  quickForm.post('/inventory/quick-restock', {
    preserveScroll: true,
    onSuccess: () => {
      selectedProduct.value = '';
      quickQuantity.value = 1;
      quickForm.reset();
    }
  });
};

// Format date for display
const formatDate = (dateString: string) => {
  return new Date(dateString).toLocaleString();
};
</script>

<template>
  <Head title="Inventory Receivings" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold">Inventory Receivings</h1>
          <p class="text-sm text-muted-foreground">Manage inventory receiving and restock products</p>
        </div>
        <div class="flex gap-2">
          <Link href="/inventory/receivings/create" class="inline-flex items-center rounded-md bg-primary text-primary-foreground h-10 px-4">
            <Plus class="w-4 h-4 mr-2" /> Create Receiving
          </Link>
        </div>
      </div>

      <!-- Quick Restock Form -->
      <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-4 mb-4">
        <h2 class="text-xl font-semibold mb-4">Quick Restock</h2>
        <form @submit.prevent="handleQuickRestock" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
          <div>
            <label class="block text-sm font-medium mb-2">Product *</label>
            <select 
              v-model="selectedProduct" 
              class="w-full px-3 py-2 border rounded-md focus:ring-primary"
              required
            >
              <option value="">Select product</option>
              <option 
                v-for="p in products" 
                :key="p.id" 
                :value="p.id"
                :class="{ 'text-red-500 font-bold': p.stock_quantity <= p.low_stock_threshold }"
              >
                {{ p.name }} ({{ p.sku }}) - {{ p.stock_quantity }} in stock
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium mb-2">Quantity *</label>
            <input 
              v-model="quickQuantity" 
              type="number" 
              min="1"
              class="w-full px-3 py-2 border rounded-md" 
              required
            />
          </div>
          <div>
            <label class="block text-sm font-medium mb-2">Notes</label>
            <input 
              v-model="quickForm.notes" 
              type="text"
              placeholder="Optional notes"
              class="w-full px-3 py-2 border rounded-md" 
            />
          </div>
          <div>
            <button 
              type="submit" 
              class="inline-flex items-center rounded-md bg-primary text-primary-foreground h-10 px-4 w-full"
              :disabled="quickForm.processing"
            >
              <Save class="w-4 h-4 mr-2" /> 
              <span v-if="quickForm.processing">Processing...</span>
              <span v-else>Restock Now</span>
            </button>
          </div>
        </form>
      </div>

      <!-- Receiving History -->
      <div class="rounded-lg border bg-card text-card-foreground shadow-sm overflow-hidden">
        <div class="p-4 border-b">
          <h2 class="text-xl font-semibold">Receiving History</h2>
        </div>
        
        <div v-if="receivings.data.length === 0" class="p-6 text-center">
          <p class="text-muted-foreground">No receiving records found</p>
        </div>
        
        <div v-else class="divide-y">
          <div v-for="receiving in receivings.data" :key="receiving.id" class="p-4">
            <div @click="toggleExpand(receiving.id)" class="flex justify-between items-center cursor-pointer">
              <div>
                <div class="flex items-center gap-2">
                  <span class="font-medium">Receiving #{{ receiving.id }}</span>
                  <span class="text-sm text-muted-foreground">{{ formatDate(receiving.created_at) }}</span>
                </div>
                <div class="text-sm text-muted-foreground">
                  By: {{ receiving.user?.name || 'Unknown' }}
                </div>
              </div>
              
              <div class="flex items-center">
                <span class="text-sm mr-2">{{ receiving.items.length }} items</span>
                <button class="p-1 rounded hover:bg-muted">
                  <ArrowDown v-if="!isExpanded(receiving.id)" class="w-4 h-4" />
                  <ArrowUp v-else class="w-4 h-4" />
                </button>
              </div>
            </div>
            
            <!-- Expanded View -->
            <div v-if="isExpanded(receiving.id)" class="mt-4">
              <div class="text-sm mb-2">
                <strong>Notes:</strong> {{ receiving.notes || 'No notes' }}
              </div>
              
              <table class="w-full text-sm">
                <thead>
                  <tr class="bg-muted/50">
                    <th class="px-4 py-2 text-left">Product</th>
                    <th class="px-4 py-2 text-left">SKU</th>
                    <th class="px-4 py-2 text-left">Quantity</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="item in receiving.items" :key="item.id" class="border-t">
                    <td class="px-4 py-2">{{ item.product?.name || 'Unknown Product' }}</td>
                    <td class="px-4 py-2">{{ item.product?.sku || 'N/A' }}</td>
                    <td class="px-4 py-2">{{ item.quantity }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        
        <!-- Pagination -->
        <div v-if="receivings.links && receivings.links.length > 3" class="p-4 border-t">
          <div class="flex items-center justify-between">
            <div class="text-sm text-muted-foreground">
              Showing {{ receivings.from }} to {{ receivings.to }} of {{ receivings.total }} receivings
            </div>
            <div class="flex">
              <Link
                v-for="(link, i) in receivings.links"
                :key="i"
                :href="link.url"
                v-html="link.label"
                class="px-2 py-1 border rounded mx-1"
                :class="{
                  'bg-primary text-primary-foreground': link.active,
                  'cursor-not-allowed opacity-50': !link.url,
                  'hover:bg-muted': link.url && !link.active
                }"
              />
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>


