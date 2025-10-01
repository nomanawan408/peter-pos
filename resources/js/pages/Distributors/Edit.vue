<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from 'lucide-vue-next';

interface Props {
    distributor: {
        id: number;
        name: string;
        code: string;
        contact_info: string;
        email: string;
        phone: string;
        address: string;
        product_type: string;
        is_active: boolean;
    };
}

const props = defineProps<Props>();

// Split address into components if it exists
const addressParts = props.distributor.address ? props.distributor.address.split(', ') : [];

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Distributors',
        href: '/distributors',
    },
    {
        title: 'Edit Distributor',
        href: `/distributors/${props.distributor.id}/edit`,
    },
];

const form = useForm({
    name: props.distributor.name,
    code: props.distributor.code,
    contact_person: props.distributor.contact_info,
    email: props.distributor.email,
    phone: props.distributor.phone,
    alt_phone: '',
    address: addressParts[0] || '',
    city: addressParts[1] || '',
    state: addressParts[2] || '',
    zip_code: addressParts[3] || '',
    country: addressParts[4] || '',
    payment_terms: '',
    credit_limit: 0,
    notes: '',
    is_active: props.distributor.is_active,
});

const submitForm = () => {
    form.put(`/distributors/${props.distributor.id}`, {
        onSuccess: () => {
            console.log('Distributor updated successfully!');
        },
        onError: (errors) => {
            const errorMessages = Object.values(errors).join(' ');
            console.error('Failed to update distributor:', errorMessages);
        },
    });
};
</script>

<template>
    <Head title="Edit Distributor" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Edit Distributor</h1>
                    <p class="text-sm text-muted-foreground">Update distributor information</p>
                </div>
                <Link
                    href="/distributors"
                    class="inline-flex items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none ring-offset-background border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 py-2 px-4"
                >
                    <ArrowLeft class="w-4 h-4 mr-2" />
                    Back to Distributors
                </Link>
            </div>

            <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
                <form @submit.prevent="submitForm" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Basic Information -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold">Basic Information</h3>
                            
                            <div>
                                <label class="block text-sm font-medium mb-2">Distributor Name *</label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.name }"
                                />
                                <p v-if="form.errors.name" class="text-sm text-red-600 mt-1">{{ form.errors.name }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Distributor Code *</label>
                                <input
                                    v-model="form.code"
                                    type="text"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.code }"
                                />
                                <p v-if="form.errors.code" class="text-sm text-red-600 mt-1">{{ form.errors.code }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Contact Person *</label>
                                <input
                                    v-model="form.contact_person"
                                    type="text"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.contact_person }"
                                />
                                <p v-if="form.errors.contact_person" class="text-sm text-red-600 mt-1">{{ form.errors.contact_person }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Email Address *</label>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    class="w-full px-3 py-2 border rounded-md"
                                    :class="{ 'border-red-500': form.errors.email }"
                                />
                                <p v-if="form.errors.email" class="text-sm text-red-600 mt-1">{{ form.errors.email }}</p>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold">Contact Information</h3>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-2">Phone Number *</label>
                                    <input
                                        v-model="form.phone"
                                        type="tel"
                                        class="w-full px-3 py-2 border rounded-md"
                                        :class="{ 'border-red-500': form.errors.phone }"
                                    />
                                    <p v-if="form.errors.phone" class="text-sm text-red-600 mt-1">{{ form.errors.phone }}</p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium mb-2">Alternative Phone</label>
                                    <input
                                        v-model="form.alt_phone"
                                        type="tel"
                                        class="w-full px-3 py-2 border rounded-md"
                                    />
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Address</label>
                                <input
                                    v-model="form.address"
                                    type="text"
                                    class="w-full px-3 py-2 border rounded-md"
                                />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-2">City</label>
                                    <input
                                        v-model="form.city"
                                        type="text"
                                        class="w-full px-3 py-2 border rounded-md"
                                    />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium mb-2">State</label>
                                    <input
                                        v-model="form.state"
                                        type="text"
                                        class="w-full px-3 py-2 border rounded-md"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-2">Zip Code</label>
                                    <input
                                        v-model="form.zip_code"
                                        type="text"
                                        class="w-full px-3 py-2 border rounded-md"
                                    />
                                </div>

                                <div>
                                    <label class="block text-sm font-medium mb-2">Country</label>
                                    <input
                                        v-model="form.country"
                                        type="text"
                                        class="w-full px-3 py-2 border rounded-md"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold">Additional Information</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-2">Payment Terms</label>
                                <select
                                    v-model="form.payment_terms"
                                    class="w-full px-3 py-2 border rounded-md"
                                >
                                    <option value="">Select Payment Terms</option>
                                    <option value="net_15">Net 15</option>
                                    <option value="net_30">Net 30</option>
                                    <option value="net_45">Net 45</option>
                                    <option value="net_60">Net 60</option>
                                    <option value="cash_on_delivery">Cash on Delivery</option>
                                    <option value="prepaid">Prepaid</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Credit Limit</label>
                                <input
                                    v-model="form.credit_limit"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-full px-3 py-2 border rounded-md"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">Notes</label>
                            <textarea
                                v-model="form.notes"
                                rows="3"
                                class="w-full px-3 py-2 border rounded-md"
                            ></textarea>
                        </div>

                        <div>
                            <label class="flex items-center space-x-2">
                                <input
                                    v-model="form.is_active"
                                    type="checkbox"
                                    class="rounded border-gray-300"
                                />
                                <span class="text-sm font-medium">Active Distributor</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-4">
                        <Link
                            href="/distributors"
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
                            {{ form.processing ? 'Updating...' : 'Update Distributor' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>