<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Edit, User, Mail, Phone, MapPin, Award, DollarSign, ShoppingCart, Calendar, FileText, Shield, TrendingUp } from 'lucide-vue-next';

const props = defineProps<{
    customer: {
        id: number;
        name: string;
        email: string;
        phone: string;
        address: string;
        city: string;
        postal_code: string;
        date_of_birth: string;
        loyalty_points: number;
        account_balance: number;
        total_purchases: number;
        total_spent: number;
        notes: string;
        is_active: boolean;
        created_at: string;
        sales: Array<any>;
    };
    stats: {
        total_spent: number;
        total_purchases: number;
        average_order_value: number;
        loyalty_points_value: number;
        recent_purchases: Array<any>;
    };
}>()

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Customers',
        href: '/customers',
    },
    {
        title: props.customer.name,
        href: `/customers/${props.customer.id}`,
    },
];

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(amount);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};
</script>

<template>
    <Head :title="customer.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">{{ customer.name }}</h1>
                    <p class="text-sm text-muted-foreground">Customer details and purchase history</p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="`/customers/${customer.id}/edit`"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2"
                    >
                        <Edit class="mr-2 h-4 w-4" />
                        Edit
                    </Link>
                    <Link
                        href="/customers"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2"
                    >
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Customer Information -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Customer Details -->
                    <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                        <div class="p-6">
                            <h3 class="text-lg font-semibold mb-4">Customer Details</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-4">
                                    <div class="flex items-start gap-3">
                                        <User class="w-5 h-5 text-muted-foreground mt-0.5" />
                                        <div>
                                            <p class="text-sm font-medium">Full Name</p>
                                            <p class="text-sm text-muted-foreground">{{ customer.name }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <Mail class="w-5 h-5 text-muted-foreground mt-0.5" />
                                        <div>
                                            <p class="text-sm font-medium">Email Address</p>
                                            <p class="text-sm text-muted-foreground">{{ customer.email || 'N/A' }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <Phone class="w-5 h-5 text-muted-foreground mt-0.5" />
                                        <div>
                                            <p class="text-sm font-medium">Phone Number</p>
                                            <p class="text-sm text-muted-foreground">{{ customer.phone || 'N/A' }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <MapPin class="w-5 h-5 text-muted-foreground mt-0.5" />
                                        <div>
                                            <p class="text-sm font-medium">Complete Address</p>
                                            <p class="text-sm text-muted-foreground">
                                                {{ customer.address || 'N/A' }}<br>
                                                {{ customer.city || '' }} {{ customer.postal_code || '' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="space-y-4">
                                    <div class="flex items-start gap-3">
                                        <Calendar class="w-5 h-5 text-muted-foreground mt-0.5" />
                                        <div>
                                            <p class="text-sm font-medium">Date of Birth</p>
                                            <p class="text-sm text-muted-foreground">{{ customer.date_of_birth ? formatDate(customer.date_of_birth) : 'N/A' }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <FileText class="w-5 h-5 text-muted-foreground mt-0.5" />
                                        <div>
                                            <p class="text-sm font-medium">Notes</p>
                                            <p class="text-sm text-muted-foreground">{{ customer.notes || 'No notes available' }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <Shield class="w-5 h-5 text-muted-foreground mt-0.5" />
                                        <div>
                                            <p class="text-sm font-medium">Account Status</p>
                                            <span :class="customer.is_active ? 'text-green-600' : 'text-red-600'" 
                                                  class="text-sm font-medium">
                                                {{ customer.is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Account Summary -->
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">Account Summary</h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-muted-foreground flex items-center">
                                    <Award class="mr-2 h-4 w-4" />
                                    Loyalty Points
                                </label>
                                <p class="text-lg font-medium text-purple-600">{{ customer.loyalty_points }} points</p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground flex items-center">
                                    <DollarSign class="mr-2 h-4 w-4" />
                                    Account Balance
                                </label>
                                <p class="text-lg font-medium">{{ formatCurrency(customer.account_balance) }}</p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground flex items-center">
                                    <ShoppingCart class="mr-2 h-4 w-4" />
                                    Total Purchases
                                </label>
                                <p class="text-lg font-medium">{{ customer.sales?.length || 0 }} orders</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Purchase History -->
            <div class="lg:col-span-2">
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold">Purchase History</h3>
                            <span class="text-sm text-muted-foreground">
                                {{ customer.sales?.length || 0 }} total purchases
                            </span>
                        </div>
                        
                        <div v-if="customer.sales && customer.sales.length > 0" class="space-y-3">
                            <div v-for="sale in customer.sales" :key="sale.id" 
                                 class="flex items-center justify-between p-4 border rounded-lg hover:bg-muted/50 transition-colors">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium">Order #{{ sale.id }}</span>
                                        <span v-if="sale.loyalty_points_earned > 0" 
                                              class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">
                                            +{{ sale.loyalty_points_earned }} pts
                                        </span>
                                        <span v-if="sale.loyalty_points_redeemed > 0" 
                                              class="text-xs bg-red-100 text-red-800 px-2 py-1 rounded-full">
                                            -{{ sale.loyalty_points_redeemed }} pts
                                        </span>
                                    </div>
                                    <p class="text-sm text-muted-foreground">{{ formatDate(sale.created_at) }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold">{{ formatCurrency(sale.total_amount) }}</p>
                                    <p class="text-sm text-muted-foreground">{{ sale.items?.length || 0 }} items</p>
                                </div>
                            </div>
                        </div>
                        
                        <div v-else class="text-center py-8">
                            <ShoppingCart class="w-12 h-12 text-muted-foreground mx-auto mb-2" />
                            <p class="text-muted-foreground">No purchases yet</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
