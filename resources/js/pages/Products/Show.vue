<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Edit, Package, DollarSign, BarChart3, Building } from 'lucide-vue-next';

const props = defineProps<{
    product: {
        id: number;
        name: string;
        brand: string;
        sku: string;
        barcode: string;
        cost_price: number;
        sale_price: number;
        stock_quantity: number;
        low_stock_threshold: number;
        description: string;
        is_active: boolean;
        distributor: {
            id: number;
            name: string;
        };
    };
}>()

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Products',
        href: '/products',
    },
    {
        title: props.product.name,
        href: `/products/${props.product.id}`,
    },
];

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(amount);
};
</script>

<template>
    <Head :title="product.name" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">{{ product.name }}</h1>
                    <p class="text-sm text-muted-foreground">Product details and inventory information</p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="`/products/${product.id}/edit`"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2"
                    >
                        <Edit class="mr-2 h-4 w-4" />
                        Edit
                    </Link>
                    <Link
                        href="/products"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2"
                    >
                        <ArrowLeft class="mr-2 h-4 w-4" />
                        Back
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Basic Information -->
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">Basic Information</h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Product Name</label>
                                <p class="text-lg font-medium">{{ product.name }}</p>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Brand</label>
                                <p class="text-lg font-medium">{{ product.brand || 'N/A' }}</p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">SKU</label>
                                <p class="text-lg font-mono">{{ product.sku }}</p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Barcode</label>
                                <p class="text-lg font-mono">{{ product.barcode || 'N/A' }}</p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Distributor</label>
                                <p class="text-lg font-medium flex items-center">
                                    <Building class="mr-2 h-4 w-4" />
                                    {{ product.distributor?.name || 'N/A' }}
                                </p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Status</label>
                                <p class="text-lg font-medium">
                                    <span :class="product.is_active ? 'text-green-600' : 'text-red-600'">
                                        {{ product.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pricing & Inventory -->
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">Pricing & Inventory</h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Cost Price</label>
                                <p class="text-lg font-medium flex items-center">
                                    <DollarSign class="mr-2 h-4 w-4" />
                                    {{ formatCurrency(product.cost_price) }}
                                </p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Sale Price</label>
                                <p class="text-lg font-medium flex items-center">
                                    <DollarSign class="mr-2 h-4 w-4" />
                                    {{ formatCurrency(product.sale_price) }}
                                </p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Profit Margin</label>
                                <p class="text-lg font-medium flex items-center">
                                    <BarChart3 class="mr-2 h-4 w-4" />
                                    {{ formatCurrency(product.sale_price - product.cost_price) }}
                                </p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Stock Quantity</label>
                                <p class="text-lg font-medium flex items-center">
                                    <Package class="mr-2 h-4 w-4" />
                                    {{ product.stock_quantity }} units
                                </p>
                            </div>
                            
                            <div>
                                <label class="text-sm font-medium text-muted-foreground">Low Stock Threshold</label>
                                <p class="text-lg font-medium">{{ product.low_stock_threshold }} units</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm" v-if="product.description">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Description</h3>
                    <p class="text-base">{{ product.description }}</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
