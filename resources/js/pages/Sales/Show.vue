<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { defineProps } from 'vue';

// Helper to format currency safely
const formatCurrency = (amount: number | string | null | undefined) => {
    const num = Number(amount);
    if (isNaN(num)) {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(0);
    } 
    
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(num);
};

// Helper to format date
const formatDate = (dateString: string) => {
    const options: Intl.DateTimeFormatOptions = {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: 'numeric',
        minute: 'numeric',
        hour12: true,
    };
    return new Date(dateString).toLocaleDateString('en-US', options);
};

const props = defineProps<{
    sale: {
        id: number;
        transaction_id: string;
        created_at: string;
        user: {
            name: string;
        };
        customer: {
            name: string;
        } | null;
        items: {
            id: number;
            product: {
                name: string;
                sku: string;
            };
            quantity: number;
            unit_price: number;
            total_price: number;
        }[];
        subtotal: number;
        tax_amount: number;
        loyalty_discount: number;
        total_amount: number;
        payment_method: string;
        discount_type?: string;
        discount_value?: number;
    };
}>()

const breadcrumbs = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Sales', href: '/sales' },
    { title: `Receipt #${props.sale.transaction_id}`, href: `/sales/${props.sale.id}` },
];

const printReceipt = () => {
    window.print();
};

</script>

<template>
    <Head :title="`Sale Receipt #${sale.transaction_id}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="max-w-2xl mx-auto bg-white p-8 rounded-lg shadow-md print:shadow-none">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold">POS RECEIPT</h1>
                <p class="text-gray-500">Transaction #{{ sale.transaction_id }}</p>
            </div>

            <div class="grid grid-cols-2 gap-4 mb-8">
                <div>
                    <p><strong>Date:</strong> {{ formatDate(sale.created_at) }}</p>
                    <p><strong>Cashier:</strong> {{ sale.user.name }}</p>
                </div>
                <div class="text-right">
                    <p><strong>Payment Method:</strong> <span class="capitalize">{{ sale.payment_method }}</span></p>
                    <p v-if="sale.customer"><strong>Customer:</strong> {{ sale.customer.name }}</p>
                </div>
            </div>

            <div class="mb-8">
                <h2 class="text-xl font-semibold border-b pb-2 mb-4">Items Purchased</h2>
                <table class="w-full">
                    <thead>
                        <tr class="border-b">
                            <th class="text-left py-2">Item</th>
                            <th class="text-center py-2">Qty</th>
                            <th class="text-right py-2">Price</th>
                            <th class="text-right py-2">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in sale.items" :key="item.id" class="border-b">
                            <td class="py-2">
                                <div>{{ item.product.name }}</div>
                                <div class="text-xs text-gray-500">{{ item.product.sku }}</div>
                            </td>
                            <td class="text-center py-2">{{ item.quantity }}</td>
                            <td class="text-right py-2">{{ formatCurrency(item.unit_price) }}</td>
                            <td class="text-right py-2">{{ formatCurrency(item.total_price) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-2 gap-x-4 w-full md:w-1/2 ml-auto text-sm">
                <div class="font-semibold">Subtotal:</div>
                <div class="text-right">{{ formatCurrency(sale.subtotal) }}</div>

                <div v-if="sale.discount_type && sale.discount_value > 0" class="font-semibold">Discount:</div>
                <div v-if="sale.discount_type && sale.discount_value > 0" class="text-right">
                    <span v-if="sale.discount_type === 'percentage'">
                        -{{ sale.discount_value }}% ({{ formatCurrency(sale.subtotal * sale.discount_value / 100) }})
                    </span>
                    <span v-else>
                        -{{ formatCurrency(sale.discount_value) }}
                    </span>
                </div>

                <div class="font-semibold">Tax:</div>
                <div class="text-right">{{ formatCurrency(sale.tax_amount) }}</div>

                <div v-if="sale.loyalty_discount > 0" class="font-semibold">Loyalty Discount:</div>
                <div v-if="sale.loyalty_discount > 0" class="text-right">-{{ formatCurrency(sale.loyalty_discount) }}</div>

                <div class="font-bold text-xl border-t pt-2 mt-2">Total:</div>
                <div class="font-bold text-xl text-right border-t pt-2 mt-2">{{ formatCurrency(sale.total_amount) }}</div>
            </div>

            <div class="text-center mt-8">
                <p>Thank you for your purchase!</p>
                <p class="text-sm text-gray-500">Please keep this receipt for your records</p>
            </div>

            <div class="text-center mt-6 print:hidden">
                <button @click="printReceipt" class="bg-violet-500 text-white px-4 py-2 rounded hover:bg-violet-600">
                    Print Receipt
                </button>
            </div>
        </div>
    </AppLayout>
</template>
