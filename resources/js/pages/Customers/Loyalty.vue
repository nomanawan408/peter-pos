<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Award, TrendingUp, Users, DollarSign, BarChart3, Search, PlusCircle, ShoppingCart, Eye } from 'lucide-vue-next';

const props = defineProps<{
    customers: Array<{
        id: number;
        name: string;
        email: string;
        phone: string;
        loyalty_points: number;
        account_balance: number;
        total_spent: number;
        total_purchases: number;
        is_active: boolean;
        last_purchase_date?: string;
    }>;
}>()

const breadcrumbs = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Loyalty Program', href: '/customers/loyalty' },
];

const searchQuery = ref('');

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(amount);
};

const filteredCustomers = computed(() => {
    if (!searchQuery.value) return props.customers;
    
    const query = searchQuery.value.toLowerCase();
    return props.customers.filter(customer => 
        customer.name.toLowerCase().includes(query) ||
        customer.email.toLowerCase().includes(query) ||
        customer.phone?.toLowerCase().includes(query)
    );
});

const totalLoyaltyPoints = computed(() => 
    props.customers?.reduce((sum, customer) => sum + (customer.loyalty_points || 0), 0) || 0
);

const totalAccountBalance = computed(() => 
    props.customers?.reduce((sum, customer) => sum + (customer.account_balance || 0), 0) || 0
);

const totalRevenue = computed(() => 
    props.customers?.reduce((sum, customer) => sum + (customer.total_spent || 0), 0) || 0
);

const activeCustomers = computed(() => 
    props.customers?.filter(customer => customer.is_active)?.length || 0
);

const averagePoints = computed(() => 
    props.customers?.length > 0 ? Math.round(totalLoyaltyPoints.value / props.customers.length) : 0
);

const averageSpending = computed(() => 
    props.customers?.length > 0 ? totalRevenue.value / props.customers.length : 0
);
</script>

<template>
    <Head title="Loyalty Program Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <!-- Header Section -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Loyalty Program</h1>
                    <p class="text-sm text-muted-foreground mt-1">Comprehensive customer loyalty management and analytics</p>
                </div>
            </div>

            <!-- Search Section -->
            <div class="relative">
                <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                <input 
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search customers by name, email, or phone..."
                    class="w-full pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
            </div>

            <!-- Enhanced Statistics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                <div class="rounded-lg border bg-card p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Points</p>
                            <p class="text-2xl font-bold text-purple-600">{{ totalLoyaltyPoints.toLocaleString() }}</p>
                        </div>
                        <Award class="h-8 w-8 text-purple-500" />
                    </div>
                </div>

                <div class="rounded-lg border bg-card p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Account Balance</p>
                            <p class="text-2xl font-bold text-green-600">{{ formatCurrency(totalAccountBalance) }}</p>
                        </div>
                        <DollarSign class="h-8 w-8 text-green-500" />
                    </div>
                </div>

                <div class="rounded-lg border bg-card p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Revenue</p>
                            <p class="text-2xl font-bold text-orange-600">{{ formatCurrency(totalRevenue) }}</p>
                        </div>
                        <TrendingUp class="h-8 w-8 text-orange-500" />
                    </div>
                </div>

                <div class="rounded-lg border bg-card p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Active Members</p>
                            <p class="text-2xl font-bold text-blue-600">{{ activeCustomers }}</p>
                        </div>
                        <Users class="h-8 w-8 text-blue-500" />
                    </div>
                </div>

                <div class="rounded-lg border bg-card p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Avg Points</p>
                            <p class="text-2xl font-bold text-indigo-600">{{ averagePoints }}</p>
                        </div>
                        <BarChart3 class="h-8 w-8 text-indigo-500" />
                    </div>
                </div>

                <div class="rounded-lg border bg-card p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Avg Spending</p>
                            <p class="text-2xl font-bold text-pink-600">{{ formatCurrency(averageSpending) }}</p>
                        </div>
                        <TrendingUp class="h-8 w-8 text-pink-500" />
                    </div>
                </div>
            </div>

            <!-- Program Overview & Quick Actions -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Program Details -->
                <div class="lg:col-span-2 rounded-lg border bg-card p-6">
                    <h3 class="text-xl font-semibold mb-4 flex items-center">
                        <Award class="h-5 w-5 mr-2 text-purple-500" />
                        Program Overview
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-3">
                            <div class="flex justify-between items-center p-3 bg-purple-50 rounded-lg">
                                <span class="text-sm font-medium">Earning Rate</span>
                                <span class="text-sm font-bold text-purple-600">2.5% of sale value</span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-green-50 rounded-lg">
                                <span class="text-sm font-medium">Redemption Rate</span>
                                <span class="text-sm font-bold text-green-600">100 points = $1</span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-blue-50 rounded-lg">
                                <span class="text-sm font-medium">Points Value</span>
                                <span class="text-sm font-bold text-blue-600">1 point = $0.01</span>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center p-3 bg-orange-50 rounded-lg">
                                <span class="text-sm font-medium">Example Calculation</span>
                                <span class="text-sm font-bold text-orange-600">$100 = 2.5 points</span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-indigo-50 rounded-lg">
                                <span class="text-sm font-medium">Auto Credit</span>
                                <span class="text-sm font-bold text-indigo-600">After each sale</span>
                            </div>
                            <div class="flex justify-between items-center p-3 bg-red-50 rounded-lg">
                                <span class="text-sm font-medium">Validation</span>
                                <span class="text-sm font-bold text-red-600">Prevents over-redemption</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="rounded-lg border bg-card p-6">
                    <h3 class="text-xl font-semibold mb-4 flex items-center">
                        <PlusCircle class="h-5 w-5 mr-2 text-green-500" />
                        Quick Actions
                    </h3>
                    <div class="space-y-3">
                        <Link href="/customers/create" class="w-full flex items-center justify-center px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            <PlusCircle class="h-4 w-4 mr-2" />
                            Add New Customer
                        </Link>
                        <Link href="/customers" class="w-full flex items-center justify-center px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                            <Users class="h-4 w-4 mr-2" />
                            View All Customers
                        </Link>
                        <Link href="/sales/create" class="w-full flex items-center justify-center px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                            <ShoppingCart class="h-4 w-4 mr-2" />
                            Process Sale with Points
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Enhanced Customer List -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <div class="p-6 border-b">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-semibold">Loyalty Members Directory</h3>
                        <span class="text-sm text-muted-foreground">{{ filteredCustomers.length }} members</span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-muted/50">
                            <tr>
                                <th class="text-left p-4 font-semibold">Customer</th>
                                <th class="text-left p-4 font-semibold">Contact</th>
                                <th class="text-center p-4 font-semibold">Loyalty Points</th>
                                <th class="text-center p-4 font-semibold">Account Balance</th>
                                <th class="text-center p-4 font-semibold">Total Spent</th>
                                <th class="text-center p-4 font-semibold">Purchases</th>
                                <th class="text-center p-4 font-semibold">Status</th>
                                <th class="text-center p-4 font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="customer in filteredCustomers" :key="customer.id" class="border-b hover:bg-muted/50 transition-colors">
                                <td class="p-4">
                                    <div>
                                        <p class="font-medium text-foreground">{{ customer.name }}</p>
                                        <p class="text-sm text-muted-foreground">{{ customer.email }}</p>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <p class="text-sm text-muted-foreground">{{ customer.phone || 'N/A' }}</p>
                                </td>
                                <td class="p-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-800">
                                        {{ customer.loyalty_points || 0 }}
                                    </span>
                                </td>
                                <td class="p-4 text-center">
                                    <span class="font-medium text-green-600">{{ formatCurrency(customer.account_balance || 0) }}</span>
                                </td>
                                <td class="p-4 text-center">
                                    <span class="font-medium text-orange-600">{{ formatCurrency(customer.total_spent || 0) }}</span>
                                </td>
                                <td class="p-4 text-center">
                                    <span class="text-sm text-muted-foreground">{{ customer.total_purchases || 0 }}</span>
                                </td>
                                <td class="p-4 text-center">
                                    <span :class="customer.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'" 
                                          class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium">
                                        {{ customer.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <Link :href="`/customers/${customer.id}`" class="text-blue-600 hover:text-blue-800 p-1">
                                            <Eye class="h-4 w-4" />
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="filteredCustomers.length === 0" class="text-center py-12">
                <Users class="h-12 w-12 text-muted-foreground mx-auto mb-4" />
                <h3 class="text-lg font-semibold mb-2">No customers found</h3>
                <p class="text-muted-foreground mb-4">{{ searchQuery ? 'No customers match your search criteria.' : 'Get started by adding your first customer.' }}</p>
                <Link href="/customers/create" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <PlusCircle class="h-4 w-4 mr-2" />
                    Add Your First Customer
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
