<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, ArrowLeft } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Expenses', href: '/expenses' },
  { title: 'Create Expense', href: '/expenses/create' },
];

const form = useForm({
  category: '',
  description: '',
  amount: '',
  type: 'monthly',
  expense_date: '',
  notes: '',
});

const submit = () => form.post('/expenses');
</script>

<template>
  <Head title="Create Expense" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold">Create Expense</h1>
          <p class="text-sm text-muted-foreground">Record a new expense</p>
        </div>
        <Link href="/expenses" class="inline-flex items-center rounded-md border h-10 px-4">
          <ArrowLeft class="w-4 h-4 mr-2" /> Back
        </Link>
      </div>

      <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
        <form @submit.prevent="submit" class="p-6 space-y-6">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-medium mb-2">Category *</label>
              <input v-model="form.category" class="w-full px-3 py-2 border rounded-md" />
            </div>
            <div>
              <label class="block text-sm font-medium mb-2">Amount *</label>
              <input v-model="form.amount" type="number" step="0.01" min="0" class="w-full px-3 py-2 border rounded-md" />
            </div>
            <div>
              <label class="block text-sm font-medium mb-2">Type *</label>
              <select v-model="form.type" class="w-full px-3 py-2 border rounded-md">
                <option value="monthly">Monthly</option>
                <option value="one-time">One-time</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium mb-2">Date *</label>
              <input v-model="form.expense_date" type="date" class="w-full px-3 py-2 border rounded-md" />
            </div>
            <div class="md:col-span-2">
              <label class="block text-sm font-medium mb-2">Description *</label>
              <input v-model="form.description" class="w-full px-3 py-2 border rounded-md" />
            </div>
            <div class="md:col-span-2">
              <label class="block text-sm font-medium mb-2">Notes</label>
              <textarea v-model="form.notes" rows="3" class="w-full px-3 py-2 border rounded-md"></textarea>
            </div>
          </div>

          <div class="flex justify-end gap-2">
            <Link href="/expenses" class="inline-flex items-center rounded-md border h-10 px-4">Cancel</Link>
            <button type="submit" class="inline-flex items-center rounded-md bg-primary text-primary-foreground h-10 px-4">
              <Plus class="w-4 h-4 mr-2" /> Create Expense
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
 </template>



