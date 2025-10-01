<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import Pagination from '@/components/Pagination.vue';
import { ref, computed } from 'vue';
import { 
  Plus, 
  Edit, 
  Trash2, 
  Search, 
  Building, 
  CheckCircle, 
  Package, 
  DollarSign,
  ArrowUpDown,
  Eye
} from 'lucide-vue-next';
import { useConfirm } from '@/composables/useConfirm';
import ConfirmModal from '@/components/ConfirmModal.vue';

interface Distributor {
  id: number;
  name: string;
  code: string;
  contact_info: string;
  email: string;
  phone: string;
  address: string;
  product_type: string;
  is_active: boolean;
  products_count?: number;
  total_value?: number;
}

interface Props {
  distributors: {
    data: Distributor[];
    from: number;
    to: number;
    total: number;
    links: any[];
  };
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Dashboard',
    href: '/',
  },
  {
    title: 'Distributors',
    href: '/distributors',
  },
];

// Use confirm composable
const { showConfirm, confirmMessage, confirmTitle, confirmText, cancelText, show, handleConfirm, handleCancel } = useConfirm();

const searchQuery = ref('');
const sortField = ref('name');
const sortDirection = ref<'asc' | 'desc'>('asc');

const filteredDistributors = computed(() => {
  if (!props.distributors.data || !Array.isArray(props.distributors.data)) return [];
  
  const query = searchQuery.value.toLowerCase();
  let filtered = props.distributors.data.filter(distributor => {
    if (!distributor) return false;
    const name = (distributor.name || '').toLowerCase();
    const email = (distributor.email || '').toLowerCase();
    const contact = (distributor.contact_info || '').toLowerCase();
    const code = (distributor.code || '').toLowerCase();
    return name.includes(query) || 
           email.includes(query) || 
           contact.includes(query) ||
           code.includes(query);
  });

  // Sort the filtered results
  filtered.sort((a, b) => {
    const aValue = a[sortField.value]?.toString().toLowerCase() ?? '';
    const bValue = b[sortField.value]?.toString().toLowerCase() ?? '';
    return sortDirection.value === 'asc' 
      ? aValue.localeCompare(bValue)
      : bValue.localeCompare(aValue);
  });

  return filtered;
});

const activeDistributors = computed(() => 
  props.distributors.data?.filter(d => d.is_active).length || 0
);

const totalProducts = computed(() => 
  props.distributors.data?.reduce((sum, d) => sum + (d.products_count || 0), 0) || 0
);

const totalValue = computed(() => 
  props.distributors.data?.reduce((sum, d) => sum + (d.total_value || 0), 0) || 0
);

const toggleSort = (field: string) => {
  if (sortField.value === field) {
    sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortField.value = field;
    sortDirection.value = 'asc';
  }
};

const deleteDistributor = async (id: number) => {
  const confirmed = await show(
    'Are you sure you want to delete this distributor? This action cannot be undone.',
    'Delete Distributor'
  );
  if (confirmed) {
    router.delete(`/distributors/${id}`, {
      preserveScroll: true,
      preserveState: true,
    });
  }
};

const formatCurrency = (amount: number) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
  }).format(amount || 0);
};
</script>

<template>
  <Head title="Distributors Management" />

  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
      <!-- Header -->
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold">Distributors Management</h1>
          <p class="text-sm text-muted-foreground">Manage your suppliers and distributors</p>
        </div>
        <Link
          href="/distributors/create"
          class="inline-flex items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none ring-offset-background bg-primary text-primary-foreground hover:bg-primary/90 h-10 py-2 px-4"
        >
          <Plus class="w-4 h-4 mr-2" />
          Add Distributor
        </Link>
      </div>

      <!-- Stats Cards -->
      <div class="grid gap-4 md:grid-cols-4">
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-muted-foreground">Total Distributors</p>
              <p class="text-2xl font-bold">{{ distributors.total }}</p>
            </div>
            <div class="p-3 rounded-full bg-blue-100">
              <Building class="w-6 h-6 text-blue-600" />
            </div>
          </div>
        </div>

        <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-muted-foreground">Active Suppliers</p>
              <p class="text-2xl font-bold">{{ activeDistributors }}</p>
            </div>
            <div class="p-3 rounded-full bg-green-100">
              <CheckCircle class="w-6 h-6 text-green-600" />
            </div>
          </div>
        </div>

        <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-muted-foreground">Total Products</p>
              <p class="text-2xl font-bold">{{ totalProducts }}</p>
            </div>
            <div class="p-3 rounded-full bg-purple-100">
              <Package class="w-6 h-6 text-purple-600" />
            </div>
          </div>
        </div>

        <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-sm font-medium text-muted-foreground">Total Value</p>
              <p class="text-2xl font-bold">{{ formatCurrency(totalValue) }}</p>
            </div>
            <div class="p-3 rounded-full bg-orange-100">
              <DollarSign class="w-6 h-6 text-orange-600" />
            </div>
          </div>
        </div>
      </div>

      <!-- Search and Filters -->
      <div class="flex items-center justify-between gap-4">
        <div class="relative flex-1 md:max-w-sm">
          <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
            <Search class="w-5 h-5 text-gray-400" />
          </span>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search distributors..."
            class="block w-full pl-10 pr-3 py-2 bg-white border border-gray-300 rounded-lg shadow-sm focus:border-primary focus:ring-2 focus:ring-primary/50 transition placeholder-gray-400"
          />
        </div>
      </div>

      <!-- Distributors Table -->
      <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="border-b bg-muted/50">
                <th 
                  v-for="(label, field) in {
                    name: 'Name',
                    contact_info: 'Contact',
                    email: 'Email',
                    phone: 'Phone',
                    products_count: 'Products',
                    is_active: 'Status'
                  }"
                  :key="field"
                  class="text-left p-4 font-medium"
                  @click="toggleSort(field)"
                >
                  <div class="flex items-center gap-2 cursor-pointer hover:text-primary">
                    {{ label }}
                    <ArrowUpDown class="w-4 h-4" :class="{ 'text-primary': sortField === field }" />
                  </div>
                </th>
                <th class="text-left p-4 font-medium">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr 
                v-for="distributor in filteredDistributors" 
                :key="distributor.id" 
                class="border-b transition-colors hover:bg-muted/50"
              >
                <td class="p-4">
                  <div>
                    <p class="font-medium">{{ distributor.name }}</p>
                    <p class="text-sm text-muted-foreground">{{ distributor.code }}</p>
                  </div>
                </td>
                <td class="p-4">
                  <p class="text-sm">{{ distributor.contact_info }}</p>
                </td>
                <td class="p-4">
                  <p class="text-sm">{{ distributor.email }}</p>
                </td>
                <td class="p-4">
                  <p class="text-sm">{{ distributor.phone }}</p>
                </td>
                <td class="p-4">
                  <p class="text-sm font-medium">{{ distributor.products_count || 0 }}</p>
                </td>
                <td class="p-4">
                  <span 
                    :class="`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                      distributor.is_active 
                        ? 'bg-green-100 text-green-800' 
                        : 'bg-red-100 text-red-800'
                    }`"
                  >
                    {{ distributor.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td class="p-4">
                  <div class="flex gap-2">
                    <Link
                      :href="`/distributors/${distributor.id}`"
                      class="p-2 text-blue-600 hover:bg-blue-50 rounded transition-colors"
                      title="View Details"
                    >
                      <Eye class="w-4 h-4" />
                    </Link>
                    <Link
                      :href="`/distributors/${distributor.id}/edit`"
                      class="p-2 text-blue-600 hover:bg-blue-50 rounded transition-colors"
                      title="Edit"
                    >
                      <Edit class="w-4 h-4" />
                    </Link>
                    <button
                      @click="deleteDistributor(distributor.id)"
                      class="p-2 text-red-600 hover:bg-red-50 rounded transition-colors"
                      title="Delete"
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
        <div 
          v-if="filteredDistributors.length === 0" 
          class="text-center py-12"
        >
          <Building class="w-12 h-12 mx-auto text-muted-foreground opacity-50" />
          <p class="mt-2 text-muted-foreground">No distributors found</p>
          <p class="text-sm text-muted-foreground">Try adjusting your search or filters</p>
        </div>

        <!-- Pagination -->
        <div class="p-6 flex justify-between items-center border-t">
          <div>
            <p class="text-sm text-muted-foreground">
              Showing {{ distributors.from }} to {{ distributors.to }} of {{ distributors.total }} results
            </p>
          </div>
          <Pagination :links="distributors.links" />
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