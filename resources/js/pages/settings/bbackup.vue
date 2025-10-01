<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { 
  ShoppingCart, 
  Package, 
  Users, 
  TrendingUp, 
  DollarSign, 
  CreditCard,
  BarChart3,
  Receipt,
  Store,
  Clock,
  AlertCircle,
  CheckCircle,
  ChevronRight
} from 'lucide-vue-next';
import { 
  Disclosure, 
  DisclosureButton, 
  DisclosurePanel,
  Menu,
  MenuButton,
  MenuItem,
  MenuItems,
  TabGroup,
  TabList,
  Tab,
  TabPanels,
  TabPanel
} from '@headlessui/vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

// Professional POS dashboard data
const todayStats = [
    {
        title: "Today's Sales",
        value: "$2,847.50",
        change: "+15.3% from yesterday",
        icon: DollarSign,
        color: "text-green-600",
        bgColor: "bg-green-50",
        iconBg: "bg-green-100",
    },
    {
        title: "Transactions",
        value: "47",
        change: "+8 from yesterday",
        icon: Receipt,
        color: "text-blue-600",
        bgColor: "bg-blue-50",
        iconBg: "bg-blue-100",
    },
    {
        title: "Items Sold",
        value: "89",
        change: "+12 from yesterday",
        icon: Package,
        color: "text-purple-600",
        bgColor: "bg-purple-50",
        iconBg: "bg-purple-100",
    },
    {
        title: "Average Sale",
        value: "$60.59",
        change: "+5.2% from yesterday",
        icon: TrendingUp,
        color: "text-orange-600",
        bgColor: "bg-orange-50",
        iconBg: "bg-orange-100",
    },
];

const quickActions = [
    {
        name: "New Sale",
        href: "/sales/new",
        icon: ShoppingCart,
        color: "bg-blue-600 hover:bg-blue-700",
        description: "Start new transaction"
    },
    {
        name: "Products",
        href: "/products",
        icon: Package,
        color: "bg-purple-600 hover:bg-purple-700",
        description: "Manage inventory"
    },
    {
        name: "Customers",
        href: "/customers",
        icon: Users,
        color: "bg-green-600 hover:bg-green-700",
        description: "Customer management"
    },
    {
        name: "Reports",
        href: "/reports",
        icon: BarChart3,
        color: "bg-orange-600 hover:bg-orange-700",
        description: "Sales analytics"
    },
];

const recentTransactions = [
    {
        id: "TXN-2024-001",
        customer: "John Smith",
        items: 3,
        amount: 89.99,
        payment: "Card",
        time: "2:30 PM",
        status: "completed",
        avatar: "JS"
    },
    {
        id: "TXN-2024-002",
        customer: "Sarah Johnson",
        items: 2,
        amount: 45.50,
        payment: "Cash",
        time: "1:15 PM",
        status: "completed",
        avatar: "SJ"
    },
    {
        id: "TXN-2024-003",
        customer: "Mike Davis",
        items: 5,
        amount: 123.75,
        payment: "Card",
        time: "12:45 PM",
        status: "completed",
        avatar: "MD"
    },
    {
        id: "TXN-2024-004",
        customer: "Emma Wilson",
        items: 1,
        amount: 24.99,
        payment: "Card",
        time: "11:30 AM",
        status: "completed",
        avatar: "EW"
    },
];

const lowStockAlerts = [
    {
        product: "Wireless Headphones",
        sku: "WH-001",
        stock: 3,
        minStock: 5,
        supplier: "TechCorp"
    },
    {
        product: "Organic Coffee Beans",
        sku: "CB-003",
        stock: 2,
        minStock: 8,
        supplier: "FoodPlus"
    },
];

const topProducts = [
    {
        name: "Wireless Headphones",
        sales: 12,
        revenue: 959.88,
        percentage: 35
    },
    {
        name: "Organic Coffee Beans",
        sales: 18,
        revenue: 359.82,
        percentage: 25
    },
    {
        name: "Smartphone Charger",
        sales: 25,
        revenue: 624.75,
        percentage: 22
    },
];
</script>

<template>
    <Head title="POS Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="min-h-screen bg-gray-50">
            <!-- Header Section -->
            <div class="bg-white shadow-sm border-b border-gray-200">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between items-center py-4">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">POS Dashboard</h1>
                            <p class="text-sm text-gray-500">Real-time sales overview</p>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="text-sm text-gray-500">
                                <Clock class="inline w-4 h-4 mr-1" />
                                Last updated: 2:45 PM
                            </div>
                            <Link
                                href="/sales/new"
                                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                <ShoppingCart class="w-4 h-4 mr-2" />
                                New Sale
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="stat in todayStats"
                        :key="stat.title"
                        class="relative bg-white pt-5 px-4 pb-12 sm:pt-6 sm:px-6 shadow rounded-lg overflow-hidden"
                    >
                        <dt>
                            <div :class="`absolute bg-white rounded-md p-3 ${stat.iconBg}`">
                                <component :is="stat.icon" :class="`w-6 h-6 ${stat.color}`" aria-hidden="true" />
                            </div>
                            <p class="ml-16 text-sm font-medium text-gray-500 truncate">{{ stat.title }}</p>
                        </dt>
                        <dd class="ml-16 pb-6 flex items-baseline sm:py-5">
                            <p class="text-2xl font-semibold text-gray-900">{{ stat.value }}</p>
                            <p class="ml-2 flex items-baseline text-sm font-semibold" :class="stat.color">
                                {{ stat.change }}
                            </p>
                        </dd>
                    </div>
                </div>

                <div class="mt-8 grid grid-cols-1 gap-5 lg:grid-cols-3">
                    <!-- Quick Actions -->
                    <div class="lg:col-span-1">
                        <div class="bg-white shadow rounded-lg">
                            <div class="px-4 py-5 sm:p-6">
                                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Quick Actions</h3>
                                <div class="space-y-3">
                                    <Link
                                        v-for="action in quickActions"
                                        :key="action.name"
                                        :href="action.href"
                                        class="group flex items-center justify-between p-3 bg-gray-50 hover:bg-gray-100 rounded-lg transition-colors"
                                    >
                                        <div class="flex items-center">
                                            <div :class="`flex-shrink-0 w-10 h-10 rounded-lg ${action.color} flex items-center justify-center`">
                                                <component :is="action.icon" class="w-5 h-5 text-white" />
                                            </div>
                                            <div class="ml-4">
                                                <p class="text-sm font-medium text-gray-900">{{ action.name }}</p>
                                                <p class="text-xs text-gray-500">{{ action.description }}</p>
                                            </div>
                                        </div>
                                        <ChevronRight class="w-5 h-5 text-gray-400 group-hover:text-gray-600" />
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- Low Stock Alerts -->
                        <div class="mt-5 bg-white shadow rounded-lg">
                            <div class="px-4 py-5 sm:p-6">
                                <div class="flex items-center mb-4">
                                    <AlertCircle class="w-5 h-5 text-orange-500 mr-2" />
                                    <h3 class="text-lg leading-6 font-medium text-gray-900">Low Stock Alerts</h3>
                                </div>
                                <div class="space-y-3">
                                    <div
                                        v-for="alert in lowStockAlerts"
                                        :key="alert.product"
                                        class="flex items-center justify-between p-3 bg-orange-50 rounded-lg"
                                    >
                                        <div>
                                            <p class="text-sm font-medium text-gray-900">{{ alert.product }}</p>
                                            <p class="text-xs text-gray-500">{{ alert.sku }} • {{ alert.supplier }}</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-sm font-semibold text-orange-600">{{ alert.stock }}/{{ alert.minStock }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Content Area -->
                    <div class="lg:col-span-2 space-y-5">
                        <!-- Recent Transactions -->
                        <div class="bg-white shadow rounded-lg">
                            <div class="px-4 py-5 sm:p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-lg leading-6 font-medium text-gray-900">Recent Transactions</h3>
                                    <Link href="/sales" class="text-sm text-blue-600 hover:text-blue-500">
                                        View all
                                    </Link>
                                </div>
                                <div class="flow-root">
                                    <ul class="-my-3 divide-y divide-gray-200">
                                        <li
                                            v-for="transaction in recentTransactions"
                                            :key="transaction.id"
                                            class="py-4 hover:bg-gray-50 transition-colors"
                                        >
                                            <div class="flex items-center space-x-4">
                                                <div class="flex-shrink-0">
                                                    <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center">
                                                        <span class="text-sm font-medium text-gray-700">{{ transaction.avatar }}</span>
                                                    </div>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm font-medium text-gray-900 truncate">{{ transaction.customer }}</p>
                                                    <p class="text-sm text-gray-500 truncate">{{ transaction.id }} • {{ transaction.items }} items</p>
                                                </div>
                                                <div class="text-right">
                                                    <p class="text-sm font-semibold text-gray-900">${{ transaction.amount }}</p>
                                                    <p class="text-sm text-gray-500">{{ transaction.payment }} • {{ transaction.time }}</p>
                                                </div>
                                                <div class="flex items-center">
                                                    <CheckCircle class="w-5 h-5 text-green-500" />
                                                </div>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Top Products -->
                        <div class="bg-white shadow rounded-lg">
                            <div class="px-4 py-5 sm:p-6">
                                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Top Products Today</h3>
                                <div class="space-y-4">
                                    <div
                                        v-for="product in topProducts"
                                        :key="product.name"
                                        class="flex items-center"
                                    >
                                        <div class="flex-1">
                                            <div class="flex items-center justify-between">
                                                <p class="text-sm font-medium text-gray-900">{{ product.name }}</p>
                                                <p class="text-sm text-gray-600">{{ product.sales }} sold</p>
                                            </div>
                                            <div class="mt-1 relative">
                                                <div class="overflow-hidden h-2 text-xs flex rounded bg-gray-200">
                                                    <div
                                                        :style="`width: ${product.percentage}%`"
                                                        class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-500"
                                                    ></div>
                                                </div>
                                            </div>
                                            <div class="flex items-center justify-between mt-1">
                                                <p class="text-xs text-gray-500">${{ product.revenue }} revenue</p>
                                                <p class="text-xs text-gray-500">{{ product.percentage }}%</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
