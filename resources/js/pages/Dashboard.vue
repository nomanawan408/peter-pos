<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ShoppingCart, Package, Users, TrendingUp, DollarSign, AlertTriangle, CreditCard, BarChart3, Archive, Folder, Award, Edit3, FileText, ArrowRight } from 'lucide-vue-next';
import { ref, computed } from 'vue';

const props = defineProps<{
    todayRevenue?: number;
    totalProducts?: number;
    lowStockItems?: number;
    totalCustomers?: number;
    recentSales?: Array<{
        id: number;
        customer: string;
        amount: string;
        time: string;
        status: string;
    }>;
    topProducts?: Array<{
        id: number;
        name: string;
        sku: string;
        stockQuantity: number;
        isLowStock: boolean;
    }>;
    lowStockProducts?: Array<any>;
    recentAdjustments?: Array<any>;
}>()

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

const formatCurrency = (value: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(value);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

// Build stats cards from numeric props (fallback to zeros if absent)
const stats = computed(() => [
    { title: "Today's Sales", value: formatCurrency(Number(props.todayRevenue || 0)), change: '', icon: DollarSign, color: "text-green-600" },
    { title: "Total Products", value: String(Number(props.totalProducts || 0)), change: '', icon: Package, color: "text-blue-600" },
    { title: "Low Stock Items", value: String(Number(props.lowStockItems || 0)), change: '', icon: AlertTriangle, color: "text-orange-600" },
    { title: "Total Customers", value: String(Number(props.totalCustomers || 0)), change: '', icon: Users, color: "text-purple-600" },
]);

const recentSales = computed(() => props.recentSales || [
    {
        id: 1,
        customer: 'Demo Customer',
        amount: formatCurrency(99.99),
        time: 'Just now',
        status: 'completed'
    }
]);

const topProducts = computed(() => props.topProducts || [
    {
        id: 1,
        name: 'Demo Product',
        sku: 'DEMO001',
        stockQuantity: 10,
        isLowStock: false,
    }
]);

const quickActions = ref([
    {
        title: "New Sale",
        description: "Start processing a new sale",
        icon: ShoppingCart,
        href: "/sales/create",
        color: "bg-blue-500 hover:bg-blue-600"
    },
    {
        title: "Add Product",
        description: "Add new product to inventory",
        icon: Package,
        href: "/products/create",
        color: "bg-green-500 hover:bg-green-600"
    },
    {
        title: "Add Customer",
        description: "Register new customer",
        icon: Users,
        href: "/customers/create",
        color: "bg-purple-500 hover:bg-purple-600"
    },
    {
        title: "View Reports",
        description: "Check sales analytics",
        icon: BarChart3,
        href: "/reports",
        color: "bg-orange-500 hover:bg-orange-600"
    }
]);

const navigationLinks = ref([
    {
        title: "Sales Management",
        items: [
            { title: "New Sale", href: "/sales/create", icon: ShoppingCart, description: "Start POS transaction" },
            { title: "All Sales", href: "/sales", icon: CreditCard, description: "View sales history" },
            { title: "Sales Reports", href: "/reports", icon: BarChart3, description: "Sales analytics" }
        ]
    },
    {
        title: "Product Management",
        items: [
            { title: "All Products", href: "/products", icon: Package, description: "Manage inventory" },
            { title: "Add Product", href: "/products/create", icon: Package, description: "Add new product" }
        ]
    },
    {
        title: "Customer Management",
        items: [
            { title: "All Customers", href: "/customers", icon: Users, description: "Customer database" },
            { title: "Add Customer", href: "/customers/create", icon: Users, description: "Register new customer" }
        ]
    },
    {
        title: "Inventory & Stock",
        items: [
            { title: "Inventory Overview", href: "/inventory", icon: Archive, description: "Stock levels" },
            { title: "Low Stock Alerts", href: "/inventory/low-stock", icon: AlertTriangle, description: "Stock alerts" }
        ]
    },
    {
        title: "Reports & Analytics",
        items: [
            { title: "Sales Reports", href: "/reports", icon: BarChart3, description: "Sales analytics" },
            { title: "Customer Reports", href: "/reports/customers", icon: Users, description: "Customer analytics" }
        ]
    }
]);
</script>

<template>
    <Head title="POS Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold">POS Dashboard</h1>
                <div class="flex gap-2">
                    <Link
                        href="/sales/create"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-10 px-4 py-2"
                    >
                        <ShoppingCart class="mr-2 h-4 w-4" />
                        New Sale
                    </Link>
                    <Link
                        href="/products"
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2"
                    >
                        <Package class="mr-2 h-4 w-4" />
                        Products
                    </Link>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div v-for="stat in stats" :key="stat.title" class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">{{ stat.title }}</p>
                            <p class="text-2xl font-bold">{{ stat.value }}</p>
                            <p class="text-sm text-muted-foreground">{{ stat.change }}</p>
                        </div>
                        <component :is="stat.icon" class="h-8 w-8" :class="stat.color" />
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid gap-4 md:grid-cols-3">
                <Link
                    href="/sales/create"
                    class="rounded-lg border bg-card text-card-foreground shadow-sm p-6 hover:bg-muted/50 transition-colors"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold">New Sale</h3>
                            <p class="text-sm text-muted-foreground">Start a new transaction</p>
                        </div>
                        <ShoppingCart class="h-8 w-8 text-blue-600" />
                    </div>
                </Link>

                <Link
                    href="/products"
                    class="rounded-lg border bg-card text-card-foreground shadow-sm p-6 hover:bg-muted/50 transition-colors"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold">Products</h3>
                            <p class="text-sm text-muted-foreground">Manage inventory</p>
                        </div>
                        <Package class="h-8 w-8 text-green-600" />
                    </div>
                </Link>

                <Link
                    href="/customers"
                    class="rounded-lg border bg-card text-card-foreground shadow-sm p-6 hover:bg-muted/50 transition-colors"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold">Customers</h3>
                            <p class="text-sm text-muted-foreground">Manage customer data</p>
                        </div>
                        <Users class="h-8 w-8 text-purple-600" />
                    </div>
                </Link>
            </div>

            <!-- Navigation Sections -->
            <div class="grid gap-6 lg:grid-cols-2 xl:grid-cols-3">
                <div v-for="section in navigationLinks" :key="section.title" class="rounded-lg border bg-card text-card-foreground shadow-sm">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">{{ section.title }}</h3>
                        <div class="space-y-3">
                            <Link
                                v-for="item in section.items"
                                :key="item.href"
                                :href="item.href"
                                class="flex items-center justify-between p-3 bg-muted/50 rounded-lg hover:bg-muted transition-colors"
                            >
                                <div class="flex items-center gap-3">
                                    <component :is="item.icon" class="h-5 w-5 text-muted-foreground" />
                                    <div>
                                        <p class="font-medium">{{ item.title }}</p>
                                        <p class="text-sm text-muted-foreground">{{ item.description }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <ArrowRight class="h-4 w-4 text-muted-foreground" />
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Products -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Top Products</h3>
                    <div class="space-y-3">
                        <div
                            v-for="product in topProducts"
                            :key="product.id"
                            class="flex items-center justify-between p-3 bg-muted/50 rounded-lg"
                        >
                            <div>
                                <p class="font-medium">{{ product.name }}</p>
                                <p class="text-sm text-muted-foreground">{{ product.sku }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold">{{ product.stockQuantity }} in stock</p>
                                <p v-if="product.isLowStock" class="text-sm text-orange-600">Low stock</p>
                            </div>
                        </div>
                        <div v-if="topProducts.length === 0" class="text-center py-8">
                            <Package class="w-8 h-8 mx-auto text-muted-foreground opacity-50" />
                            <p class="mt-2 text-muted-foreground">No products found</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
