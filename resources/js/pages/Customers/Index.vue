<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';

import { ref, computed } from 'vue';
import { Plus, Edit, Trash2, Search, Users, ShoppingCart, Award, TrendingUp, Eye } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Customers',
        href: '/customers',
    },
];



const props = defineProps<{
    customers: any;
}>();

const searchQuery = ref('');

const filteredCustomers = computed(() => {
    if (!searchQuery.value) return props.customers?.data || [];
    
    return props.customers?.data?.filter((customer: any) => 
        customer?.name?.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        customer?.email?.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
        customer?.phone?.includes(searchQuery.value)
    ) || [];
});

const totalCustomers = computed(() => props.customers?.total || 0);
const totalLoyaltyPoints = computed(() => 
    props.customers?.data?.reduce((sum: number, customer: any) => sum + (customer.loyalty_points || 0), 0) || 0
);

const totalAccountBalance = computed(() => 
    props.customers?.data?.reduce((sum: number, customer: any) => sum + (customer.account_balance || 0), 0) || 0
);

const totalSpent = computed(() => 
    props.customers?.data?.reduce((sum: number, customer: any) => sum + (customer.total_spent || 0), 0) || 0
);

const deleteCustomer = (id: number) => {
    if (confirm('Are you sure you want to delete this customer?')) {
        router.delete(`/customers/${id}`, {
            preserveScroll: true,
            onStart: () => appStore.setLoading(true),
            onSuccess: () => {
                appStore.addNotification({ type: 'success', message: 'Customer deleted successfully!' });
            },
            onError: () => {
                appStore.addNotification({ type: 'error', message: 'Failed to delete customer.' });
            },
            onFinish: () => appStore.setLoading(false),
        });
    }
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(amount);
};
</script>

<template>
    <Head title="Customer Management" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Customer Management</h1>
                    <p class="text-sm text-muted-foreground">Manage your customer database and loyalty program</p>
                </div>
                <Link
                    href="/customers/create"
                    class="inline-flex items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none ring-offset-background bg-primary text-primary-foreground hover:bg-primary/90 h-10 py-2 px-4"
                >
                    <Plus class="w-4 h-4 mr-2" />
                    Add Customer
                </Link>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                <div class="rounded-lg border bg-card p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Customers</p>
                            <p class="text-2xl font-bold">{{ totalCustomers }}</p>
                        </div>
                        <Users class="h-8 w-8 text-blue-500" />
                    </div>
                </div>
                <div class="rounded-lg border bg-card p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Loyalty Points</p>
                            <p class="text-2xl font-bold">{{ totalLoyaltyPoints.toLocaleString() }}</p>
                        </div>
                        <Award class="h-8 w-8 text-green-500" />
                    </div>
                </div>
                <div class="rounded-lg border bg-card p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Account Balance</p>
                            <p class="text-2xl font-bold">{{ formatCurrency(totalAccountBalance) }}</p>
                        </div>
                        <ShoppingCart class="h-8 w-8 text-purple-500" />
                    </div>
                </div>
                <div class="rounded-lg border bg-card p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Revenue</p>
                            <p class="text-2xl font-bold">{{ formatCurrency(totalSpent) }}</p>
                        </div>
                        <TrendingUp class="h-8 w-8 text-orange-500" />
                    </div>
                </div>
            </div>

            <!-- Search -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                <div class="relative">
                    <Search class="w-4 h-4 absolute left-3 top-1/2 transform -translate-y-1/2 text-muted-foreground" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search customers..."
                        class="w-full pl-10 pr-3 py-2 border rounded-md"
                    />
                </div>
            </div>

            <!-- Customers Table -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left p-4 font-medium">Customer</th>
                                <th class="text-left p-4 font-medium">Contact</th>
                                <th class="text-left p-4 font-medium">Loyalty Points</th>
                                <th class="text-left p-4 font-medium">Account Balance</th>
                                <th class="text-left p-4 font-medium">Total Spent</th>
                                <th class="text-left p-4 font-medium">Status</th>
                                <th class="text-left p-4 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="customer in filteredCustomers" :key="customer.id" class="border-b hover:bg-muted/50">
                                <td class="p-4">
                                    <div>
                                        <p class="font-medium">{{ customer.name }}</p>
                                        <p class="text-sm text-muted-foreground">{{ customer.email }}</p>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <p class="text-sm">{{ customer.phone || 'No phone' }}</p>
                                    <p class="text-sm text-muted-foreground">{{ customer.address || 'No address' }}</p>
                                    <p class="text-sm text-muted-foreground">{{ customer.city || '' }} {{ customer.postal_code || '' }}</p>
                                </td>
                                <td class="p-4">
                                    <span class="font-semibold text-purple-600">{{ customer.loyalty_points || 0 }}</span>
                                </td>
                                <td class="p-4">
                                    {{ formatCurrency(customer.account_balance || 0) }}
                                </td>
                                <td class="p-4">
                                    <span class="font-medium">{{ formatCurrency(customer.total_spent || 0) }}</span>
                                </td>
                                <td class="p-4">
                                    <span :class="customer.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'" 
                                          class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium">
                                        {{ customer.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        <Link :href="`/customers/${customer.id}`" class="text-blue-600 hover:text-blue-800">
                                            <Eye class="h-4 w-4" />
                                        </Link>
                                        <Link :href="`/customers/${customer.id}/edit`" class="text-blue-600 hover:text-blue-800">
                                            <Edit class="h-4 w-4" />
                                        </Link>
                                        <button @click="deleteCustomer(customer.id)" class="text-red-600 hover:text-red-800">
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-if="filteredCustomers.length === 0" class="text-center py-12">
                    <Users class="w-12 h-12 mx-auto text-muted-foreground opacity-50" />
                    <p class="mt-2 text-muted-foreground">No customers found</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
