<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Eye, DollarSign, Calendar, User, ShoppingCart, Filter } from 'lucide-vue-next';

const props = defineProps<{
    sales: any;
    filters: {
        search: string;
        date_from: string;
        date_to: string;
        status: string;
    };
}>()

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sales',
        href: '/sales',
    },
];

const searchQuery = ref(props.filters.search || '');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const statusFilter = ref(props.filters.status || '');

const filteredSales = computed(() => {
    if (!props.sales?.data) return [];
    
    return props.sales.data.filter((sale: any) => {
        const matchesSearch = !searchQuery.value || 
            sale.customer?.name?.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            sale.id.toString().includes(searchQuery.value);
        
        return matchesSearch;
    });
});

const totalSales = computed(() => props.sales?.total || 0);
const totalAmount = computed(() => {
    if (!props.sales?.data) return 0;
    return props.sales.data.reduce((sum: number, sale: any) => sum + parseFloat(sale.total_amount), 0);
});

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(amount);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Head title="Sales Management" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Sales Management</h1>
                    <p class="text-sm text-muted-foreground">View and manage all sales transactions</p>
                </div>
                <Link
                    href="/sales/create"
                    class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-10 px-4 py-2"
                >
                    <ShoppingCart class="mr-2 h-4 w-4" />
                    New Sale
                </Link>
            </div>

            <!-- Stats Cards -->
            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Sales</p>
                            <p class="text-2xl font-bold">{{ totalSales }}</p>
                        </div>
                        <ShoppingCart class="h-8 w-8 text-muted-foreground" />
                    </div>
                </div>
                
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Revenue</p>
                            <p class="text-2xl font-bold">{{ formatCurrency(totalAmount) }}</p>
                        </div>
                        <DollarSign class="h-8 w-8 text-green-600" />
                    </div>
                </div>
                
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Avg Sale</p>
                            <p class="text-2xl font-bold">{{ formatCurrency(totalAmount / (totalSales || 1)) }}</p>
                        </div>
                        <Calendar class="h-8 w-8 text-blue-600" />
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-4">
                <div class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <label class="text-sm font-medium">Search</label>
                        <input 
                            v-model="searchQuery" 
                            type="text" 
                            placeholder="Search by customer name or sale ID..."
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        />
                    </div>
                </div>
            </div>

            <!-- Sales Table -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left p-4 font-medium">Sale ID</th>
                                <th class="text-left p-4 font-medium">Customer</th>
                                <th class="text-left p-4 font-medium">Date</th>
                                <th class="text-left p-4 font-medium">Items</th>
                                <th class="text-left p-4 font-medium">Total</th>
                                <th class="text-left p-4 font-medium">Payment</th>
                                <th class="text-left p-4 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="sale in filteredSales" :key="sale.id" class="border-b hover:bg-muted/50">
                                <td class="p-4 font-mono">#{{ sale.id.toString().padStart(6, '0') }}</td>
                                <td class="p-4">
                                    <div>
                                        <p class="font-medium">{{ sale.customer?.name || 'Walk-in Customer' }}</p>
                                        <p class="text-sm text-muted-foreground">{{ sale.customer?.email || '' }}</p>
                                    </div>
                                </td>
                                <td class="p-4 text-sm">{{ formatDate(sale.created_at) }}</td>
                                <td class="p-4">{{ sale.items?.length || 0 }} items</td>
                                <td class="p-4 font-semibold">{{ formatCurrency(sale.total_amount) }}</td>
                                <td class="p-4">
                                    <span class="px-2 py-1 text-xs rounded-full" :class="sale.payment_method === 'cash' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'">
                                        {{ sale.payment_method?.toUpperCase() }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    <div class="flex gap-2">
                                        <Link
                                            :href="`/sales/${sale.id}`"
                                            class="p-2 text-blue-600 hover:bg-blue-50 rounded"
                                        >
                                            <Eye class="w-4 h-4" />
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-if="filteredSales.length === 0" class="text-center py-12">
                    <ShoppingCart class="w-12 h-12 mx-auto text-muted-foreground opacity-50" />
                    <p class="mt-2 text-muted-foreground">No sales found</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
