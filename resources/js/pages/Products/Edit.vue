<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

import { Save, ArrowLeft } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Products',
        href: '/products',
    },
    {
        title: 'Edit Product',
        href: '#',
    },
];



const props = defineProps<{
    product: any;
    distributors: Array<{
        id: number;
        name: string;
    }>;
}>();

const form = useForm({
    name: props.product.name,
    brand: props.product.brand,
    sku: props.product.sku,
    barcode: props.product.barcode,
    distributor_id: props.product.distributor_id,
    cost_price: props.product.cost_price,
    sale_price: props.product.sale_price,
    stock_quantity: props.product.stock_quantity,
    low_stock_threshold: props.product.low_stock_threshold,
    description: props.product.description,
    is_active: props.product.is_active,
});

const submit = () => {
    form.put(`/products/${props.product.id}`, {
        onStart: () => {
            console.log('Updating product...');
        },
        onSuccess: () => {
            console.log('Product updated successfully!');
        },
        onError: (errors) => {
            const errorMessages = Object.values(errors).join(' ');
            console.error('Failed to update product:', errorMessages);
        },
        onFinish: () => {
            console.log('Product update complete');
        },
    });
};
</script>

<template>
    <Head title="Edit Product" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Edit Product</h1>
                    <p class="text-sm text-muted-foreground">Update product information</p>
                </div>
                <Link
                    href="/products"
                    class="inline-flex items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none ring-offset-background border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 py-2 px-4"
                >
                    <ArrowLeft class="w-4 h-4 mr-2" />
                    Back to Products
                </Link>
            </div>

            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <form @submit.prevent="submit" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Basic Information -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold">Basic Information</h3>
                            
                            <div>
                                <label class="block text-sm font-medium mb-2">Product Name *</label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.name }"
                                />
                                <p v-if="form.errors.name" class="text-sm text-red-600 mt-1">{{ form.errors.name }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Brand</label>
                                <input
                                    v-model="form.brand"
                                    type="text"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.brand }"
                                />
                                <p v-if="form.errors.brand" class="text-sm text-red-600 mt-1">{{ form.errors.brand }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">SKU *</label>
                                <input
                                    v-model="form.sku"
                                    type="text"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.sku }"
                                />
                                <p v-if="form.errors.sku" class="text-sm text-red-600 mt-1">{{ form.errors.sku }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Barcode</label>
                                <input
                                    v-model="form.barcode"
                                    type="text"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.barcode }"
                                />
                                <p v-if="form.errors.barcode" class="text-sm text-red-600 mt-1">{{ form.errors.barcode }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Distributor *</label>
                                <select
                                    v-model="form.distributor_id"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.distributor_id }"
                                >
                                    <option value="">Select Distributor</option>
                                    <option v-for="distributor in distributors" :key="distributor.id" :value="distributor.id">
                                        {{ distributor.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.distributor_id" class="text-sm text-red-600 mt-1">{{ form.errors.distributor_id }}</p>
                            </div>
                        </div>

                        <!-- Pricing & Inventory -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold">Pricing & Inventory</h3>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-2">Cost Price *</label>
                                    <input
                                        v-model="form.cost_price"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="w-full px-3 py-2 border rounded-md"
                                        :class="{ 'border-red-500': form.errors.cost_price }"
                                    />
                                    <p v-if="form.errors.cost_price" class="text-sm text-red-600 mt-1">{{ form.errors.cost_price }}</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium mb-2">Sale Price *</label>
                                    <input
                                        v-model="form.sale_price"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="w-full px-3 py-2 border rounded-md"
                                        :class="{ 'border-red-500': form.errors.sale_price }"
                                    />
                                    <p v-if="form.errors.sale_price" class="text-sm text-red-600 mt-1">{{ form.errors.sale_price }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-2">Stock Quantity *</label>
                                    <input
                                        v-model="form.stock_quantity"
                                        type="number"
                                        min="0"
                                        class="w-full px-3 py-2 border rounded-md"
                                        :class="{ 'border-red-500': form.errors.stock_quantity }"
                                    />
                                    <p v-if="form.errors.stock_quantity" class="text-sm text-red-600 mt-1">{{ form.errors.stock_quantity }}</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium mb-2">Low Stock Threshold *</label>
                                    <input
                                        v-model="form.low_stock_threshold"
                                        type="number"
                                        min="0"
                                        class="w-full px-3 py-2 border rounded-md"
                                        :class="{ 'border-red-500': form.errors.low_stock_threshold }"
                                    />
                                    <p v-if="form.errors.low_stock_threshold" class="text-sm text-red-600 mt-1">{{ form.errors.low_stock_threshold }}</p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Description</label>
                                <textarea
                                    v-model="form.description"
                                    rows="3"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.description }"
                                ></textarea>
                                <p v-if="form.errors.description" class="text-sm text-red-600 mt-1">{{ form.errors.description }}</p>
                            </div>

                            <div>
                                <label class="flex items-center space-x-2">
                                    <input
                                        v-model="form.is_active"
                                        type="checkbox"
                                        class="rounded border-gray-300"
                                    />
                                    <span class="text-sm font-medium">Active Product</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-4">
                        <Link
                            href="/products"
                            class="inline-flex items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none ring-offset-background border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 py-2 px-4"
                        >
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none ring-offset-background bg-primary text-primary-foreground hover:bg-primary/90 h-10 py-2 px-4"
                        >
                            <Save class="w-4 h-4 mr-2" />
                            Update Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
