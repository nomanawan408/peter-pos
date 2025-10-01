<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Edit, Trash2, Search } from 'lucide-vue-next';
import { ref, computed } from 'vue';

const props = defineProps<{ expenses: any; filters?: any }>();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Expenses', href: '/expenses' },
];

const search = ref(props.filters?.search || '');
const doSearch = () => router.get('/expenses', { search: search.value }, { preserveState: true, replace: true });
</script>

<template>
  <Head title="Expenses" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold">Expenses</h1>
          <p class="text-sm text-muted-foreground">Track monthly and one-time expenses</p>
        </div>
        <Link href="/expenses/create" class="inline-flex items-center rounded-md bg-primary text-primary-foreground h-10 px-4">
          <Plus class="w-4 h-4 mr-2" /> Add Expense
        </Link>
      </div>

      <div class="flex items-center justify-between gap-4">
        <div class="relative flex-1 md:max-w-sm">
          <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
            <Search class="w-5 h-5 text-gray-400" />
          </span>
          <input v-model="search" @keyup.enter="doSearch" type="text" placeholder="Search..." class="block w-full pl-10 pr-3 py-2 bg-white border rounded-lg" />
        </div>
      </div>

      <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="border-b">
                <th class="p-4 text-left">Date</th>
                <th class="p-4 text-left">Category</th>
                <th class="p-4 text-left">Description</th>
                <th class="p-4 text-left">Type</th>
                <th class="p-4 text-left">Amount</th>
                <th class="p-4 text-left">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="e in expenses.data" :key="e.id" class="border-b hover:bg-muted/50">
                <td class="p-4">{{ e.expense_date }}</td>
                <td class="p-4">{{ e.category }}</td>
                <td class="p-4">{{ e.description }}</td>
                <td class="p-4 capitalize">{{ e.type }}</td>
                <td class="p-4">${{ Number(e.amount).toFixed(2) }}</td>
                <td class="p-4">
                  <div class="flex gap-2">
                    <Link :href="`/expenses/${e.id}/edit`" class="p-2 text-blue-600 hover:bg-blue-50 rounded">
                      <Edit class="w-4 h-4" />
                    </Link>
                    <button @click="router.delete(`/expenses/${e.id}`)" class="p-2 text-red-600 hover:bg-red-50 rounded">
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="p-4">
          <p class="text-sm text-muted-foreground">Showing {{ expenses.from }} to {{ expenses.to }} of {{ expenses.total }}</p>
        </div>
      </div>
    </div>
  </AppLayout>
  </template>



