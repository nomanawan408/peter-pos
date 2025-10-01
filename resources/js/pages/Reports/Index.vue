<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';

import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
// Charts (loaded from CDN at runtime to avoid bundler resolution issues)
// We will access Chart via window.Chart after loading the UMD build
import { 
    TrendingUp, 
    DollarSign, 
    ShoppingCart, 
    Users, 
    Package, 
    Calendar, 
    Download, 
    Filter,
    BarChart3,
    PieChart,
    Activity
} from 'lucide-vue-next';

const props = defineProps<{
    range?: string;
    stats: {
        totalRevenue: number;
        totalSales: number;
        totalProducts: number;
        totalCustomers: number;
        averageOrderValue: number;
        monthlyGrowth: number;
    };
    salesData: any;
    productData: any;
    customerData: any;
    topProducts: any;
    recentSales: any;
}>()

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Reports',
        href: '/reports',
    },
];

const dateRange = ref(props.range ?? '30d');
const selectedReport = ref('overview');


watch(dateRange, (newValue) => {
    router.visit('/reports', {
        method: 'get',
        data: { range: newValue },
        preserveScroll: true,
        replace: true,
        preserveState: false,
    });
});

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(amount);
};

const formatNumber = (num: number) => {
    return new Intl.NumberFormat('en-US').format(num);
};

const getGrowthColor = (growth: number) => {
    return growth >= 0 ? 'text-green-600' : 'text-red-600';
};

const getGrowthIcon = (growth: number) => {
    return growth >= 0 ? '↗' : '↘';
};

// ----- Export (CSV) -----
function csvEscape(val: any): string {
    if (val === null || val === undefined) return '';
    const s = String(val);
    if (/[",\n]/.test(s)) {
        return '"' + s.replace(/"/g, '""') + '"';
    }
    return s;
}

// ----- Export (PDF) -----
const reportRef = ref<HTMLElement | null>(null);

function swapCanvasesForImages(root: HTMLElement) {
    const replaced: Array<{ img: HTMLImageElement; canvas: HTMLCanvasElement }> = [];
    root.querySelectorAll('canvas').forEach((c) => {
        const canvas = c as HTMLCanvasElement;
        try {
            const dataUrl = canvas.toDataURL('image/png');
            const img = new Image();
            img.src = dataUrl;
            // Preserve dimensions/styles for layout stability
            img.style.width = getComputedStyle(canvas).width;
            img.style.height = getComputedStyle(canvas).height;
            img.style.display = canvas.style.display || '';
            canvas.style.display = 'none';
            canvas.parentElement?.insertBefore(img, canvas);
            replaced.push({ img, canvas });
        } catch (e) {
            // ignore canvases that can't be exported
        }
    });
    return () => {
        replaced.forEach(({ img, canvas }) => {
            img.remove();
            canvas.style.display = '';
        });
    };
}

async function exportPdf() {
    console.log('PDF export started...');
    // Load html2pdf bundle (includes html2canvas + jsPDF) from local asset
    try {
        console.log('Loading html2pdf...');
        await loadScript('/vendor/html2pdf/html2pdf.bundle.min.js');
        console.log('html2pdf loaded successfully');
    } catch (e) {
        console.error('Failed to load html2pdf:', e);
        alert('PDF export failed: Could not load PDF renderer. Please check the console for details.');
        return;
    }
    // Ensure html2pdf is available
    // @ts-ignore
    if (!(window as any).html2pdf) {
        // Small retry in case the script tag was present but not yet ready
        await new Promise((r) => setTimeout(r, 200));
    }
    // @ts-ignore
    if (!(window as any).html2pdf) {
        alert('Unable to load PDF renderer. Please check your internet connection or content security policy.');
        return;
    }
    const el = reportRef.value;
    if (!el) return;
    const date = new Date().toISOString().slice(0, 10);
    const opt: any = {
        margin: 10,
        filename: `report_${dateRange.value}_${date}.pdf`,
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak: { mode: ['css', 'legacy'] },
    };
    const restore = swapCanvasesForImages(el);
    try {
        // @ts-ignore
        await (window as any).html2pdf().set(opt).from(el).save();
    } finally {
        restore();
    }
}

function buildCSV(): string {
    const lines: string[] = [];
    const today = new Date().toISOString();
    lines.push(`Report Generated,${csvEscape(today)}`);
    lines.push(`Range,${csvEscape(dateRange.value)}`);
    lines.push('');

    // Stats
    lines.push('Section,Stats');
    lines.push('Metric,Value');
    const st = props.stats as any;
    lines.push(`Total Revenue,${st ? formatCurrency(st.totalRevenue) : '0'}`);
    lines.push(`Total Sales,${st ? st.totalSales : 0}`);
    lines.push(`Average Order Value,${st ? formatCurrency(st.averageOrderValue) : '0'}`);
    lines.push(`Total Customers,${st ? st.totalCustomers : 0}`);
    lines.push(`Growth %,${st ? st.monthlyGrowth : 0}`);
    lines.push('');

    // Sales by Day
    lines.push('Section,Sales by Day');
    lines.push('Date,Total,Count');
    (props.salesData?.by_day || []).forEach((row: any) => {
        lines.push([csvEscape(row.date), csvEscape(row.total), csvEscape(row.count)].join(','));
    });
    lines.push('');

    // Top Products
    lines.push('Section,Top Products');
    lines.push('Name,SKU,Units Sold,Revenue,Stock');
    (props.topProducts || []).forEach((p: any) => {
        lines.push([
            csvEscape(p.name),
            csvEscape(p.sku),
            csvEscape(p.units_sold),
            csvEscape(p.revenue),
            csvEscape(p.stock_quantity),
        ].join(','));
    });
    lines.push('');

    // Recent Sales
    lines.push('Section,Recent Sales');
    lines.push('Sale ID,Total Amount,Created At,Customer');
    (props.recentSales || []).forEach((s: any) => {
        const customerName = s.customer?.name || 'Walk-in Customer';
        lines.push([
            csvEscape(s.id),
            csvEscape(s.total_amount),
            csvEscape(s.created_at),
            csvEscape(customerName),
        ].join(','));
    });

    return lines.join('\n');
}

function exportReport() {
    const csv = '\ufeff' + buildCSV(); // BOM for Excel compatibility
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    const date = new Date().toISOString().slice(0, 10);
    a.href = url;
    a.download = `report_${dateRange.value}_${date}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

// Chart datasets
const salesLabels = computed(() => (props.salesData?.by_day || []).map((d: any) => d.date));
const salesTotals = computed(() => (props.salesData?.by_day || []).map((d: any) => d.total));
const salesCanvas = ref<HTMLCanvasElement | null>(null);
let salesChart: any = null;

const productsCanvas = ref<HTMLCanvasElement | null>(null);
let productsChart: any = null;

const barOptions: any = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: true } },
    scales: { y: { beginAtZero: true } },
};

const pieColors = [
    '#6366F1', '#22C55E', '#F59E0B', '#EF4444', '#3B82F6', '#A855F7', '#06B6D4', '#84CC16', '#E11D48', '#F97316'
];

function getChartCtor() {
    // @ts-ignore
    return (window as any).Chart as any;
}

function renderSalesChart() {
    if (!salesCanvas.value) return;
    const ctx = salesCanvas.value.getContext('2d');
    if (!ctx) return;
    const Chart = getChartCtor();
    if (!Chart) return;
    if (salesChart) salesChart.destroy();
    salesChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: salesLabels.value,
            datasets: [
                {
                    label: 'Sales ($) by day',
                    data: salesTotals.value,
                    backgroundColor: 'rgba(59, 130, 246, 0.6)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 1,
                },
            ],
        },
        options: barOptions,
    });
}

function renderProductsChart() {
    if (!productsCanvas.value) return;
    const ctx = productsCanvas.value.getContext('2d');
    if (!ctx) return;
    const Chart = getChartCtor();
    if (!Chart) return;
    if (productsChart) productsChart.destroy();
    const labels = (props.topProducts || []).map((p: any) => p.name);
    const data = (props.topProducts || []).map((p: any) => p.units_sold);
    productsChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels,
            datasets: [
                {
                    label: 'Units Sold',
                    data,
                    backgroundColor: pieColors.slice(0, Math.max(1, data.length)),
                },
            ],
        },
        options: { responsive: true, maintainAspectRatio: false },
    });
}

function loadScript(src: string) {
    return new Promise<void>((resolve, reject) => {
        const existing = document.querySelector(`script[src="${src}"]`) as HTMLScriptElement | null;
        if (existing) {
            // If already loaded or global available, resolve immediately
            // @ts-ignore
            const ready = (existing as any)._loaded || (existing as any).readyState === 'loaded' || (existing as any).readyState === 'complete';
            // @ts-ignore
            if (ready || (src.includes('html2pdf') && (window as any).html2pdf)) return resolve();
            existing.addEventListener('load', () => resolve(), { once: true });
            existing.addEventListener('error', () => reject(new Error(`Failed to load ${src}`)), { once: true });
            return;
        }
        const s = document.createElement('script');
        s.src = src;
        s.async = true;
        // @ts-ignore
        s._loaded = false;
        s.onload = () => {
            // @ts-ignore
            s._loaded = true;
            resolve();
        };
        s.onerror = () => reject(new Error(`Failed to load ${src}`));
        document.head.appendChild(s);
    });
}

onMounted(async () => {
    // Load Chart.js UMD from CDN (no local dependency required)
    await loadScript('https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js');
    renderSalesChart();
    renderProductsChart();
});

watch([salesLabels, salesTotals], () => {
    renderSalesChart();
});

watch(() => props.topProducts, () => {
    renderProductsChart();
});

onBeforeUnmount(() => {
    if (salesChart) salesChart.destroy();
    if (productsChart) productsChart.destroy();
});
</script>

<template>
    <Head title="Reports & Analytics" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div ref="reportRef" class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Reports & Analytics</h1>
                    <p class="text-sm text-muted-foreground">Comprehensive business insights and performance metrics</p>
                </div>
                <div class="flex gap-2">
                    <select 
                        v-model="dateRange" 
                        class="flex h-10 w-32 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    >
                        <option value="today">Today</option>
                        <option value="7d">Last 7 days</option>
                        <option value="30d">Last 30 days</option>
                        <option value="90d">Last 90 days</option>
                        <option value="1y">Last year</option>
                    </select>
                    
                    <button
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-primary text-primary-foreground hover:bg-primary/90 h-10 px-4 py-2"
                        @click="exportReport"
                    >
                        <Download class="mr-2 h-4 w-4" />
                        Export Report
                    </button>

                    <!-- <button
                        class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-secondary text-secondary-foreground hover:bg-secondary/90 h-10 px-4 py-2"
                        @click="exportPdf"
                        id="exportPdfBtn"
                    >
                        <Download class="mr-2 h-4 w-4" />
                        Export PDF
                    </button> -->
                </div>
            </div>

            <!-- Key Metrics -->
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Revenue</p>
                            <p class="text-2xl font-bold">{{ formatCurrency(stats.totalRevenue) }}</p>
                            <p class="text-sm" :class="getGrowthColor(stats.monthlyGrowth)">
                                {{ getGrowthIcon(stats.monthlyGrowth) }} {{ Math.abs(stats.monthlyGrowth) }}% vs last month
                            </p>
                        </div>
                        <DollarSign class="h-8 w-8 text-green-600" />
                    </div>
                </div>
                
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Sales</p>
                            <p class="text-2xl font-bold">{{ formatNumber(stats.totalSales) }}</p>
                            <p class="text-sm text-muted-foreground">Completed transactions</p>
                        </div>
                        <ShoppingCart class="h-8 w-8 text-blue-600" />
                    </div>
                </div>
                
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Average Order Value</p>
                            <p class="text-2xl font-bold">{{ formatCurrency(stats.averageOrderValue) }}</p>
                            <p class="text-sm text-muted-foreground">Per transaction</p>
                        </div>
                        <TrendingUp class="h-8 w-8 text-purple-600" />
                    </div>
                </div>
                
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Customers</p>
                            <p class="text-2xl font-bold">{{ formatNumber(stats.totalCustomers) }}</p>
                            <p class="text-sm text-muted-foreground">Active customers</p>
                        </div>
                        <Users class="h-8 w-8 text-orange-600" />
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="grid gap-4 md:grid-cols-2">
                <!-- Sales Chart -->
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">Sales Trend</h3>
                        <div class="h-64 bg-muted/50 rounded-lg">
                            <canvas ref="salesCanvas"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Product Performance -->
                <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">Top Products</h3>
                        <div class="h-64 bg-muted/50 rounded-lg">
                            <canvas ref="productsCanvas"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Products -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Top Selling Products</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left p-4 font-medium">Product</th>
                                    <th class="text-center p-4 font-medium">Units Sold</th>
                                    <th class="text-right p-4 font-medium">Revenue</th>
                                    <th class="text-center p-4 font-medium">Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="product in topProducts" :key="product.id" class="border-b hover:bg-muted/50">
                                    <td class="p-4">
                                        <div>
                                            <p class="font-medium">{{ product.name }}</p>
                                            <p class="text-sm text-muted-foreground">{{ product.sku }}</p>
                                        </div>
                                    </td>
                                    <td class="p-4 text-center">{{ formatNumber(product.units_sold) }}</td>
                                    <td class="p-4 text-right font-medium">{{ formatCurrency(product.revenue) }}</td>
                                    <td class="p-4 text-center">
                                        <span :class="product.stock_quantity <= 5 ? 'text-red-600' : 'text-green-600'">
                                            {{ product.stock_quantity }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Recent Sales Activity</h3>
                    <div class="space-y-4">
                        <div v-for="sale in recentSales" :key="sale.id" class="flex items-center justify-between p-4 bg-muted/50 rounded-lg">
                            <div class="flex items-center">
                                <Activity class="h-8 w-8 text-blue-600 mr-3" />
                                <div>
                                    <p class="font-medium">Sale #{{ sale.id.toString().padStart(6, '0') }}</p>
                                    <p class="text-sm text-muted-foreground">{{ sale.customer?.name || 'Walk-in Customer' }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold">{{ formatCurrency(sale.total_amount) }}</p>
                                <p class="text-sm text-muted-foreground">{{ new Date(sale.created_at).toLocaleDateString() }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
