<template>
  <AppLayout title="Edit User" :breadcrumbs="[
      { title: 'Users', href: '/users' },
      { title: 'Edit User', href: `/users/${user.id}/edit` }
    ]">
    <Head title="Edit User" />
    
      <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-2xl font-bold">Edit User: {{ user.name }}</h1>
            <p class="text-sm text-muted-foreground">Update user information and role</p>
          </div>
          <Link
            href="/users"
            class="inline-flex items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none ring-offset-background border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 py-2 px-4"
          >
            <ArrowLeft class="w-4 h-4 mr-2" />
            Back to Users
          </Link>
        </div>

        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
          <!-- User Header -->
          <div class="p-6 border-b">
            <div class="flex items-center">
              <div class="h-16 w-16 rounded-full bg-gray-300 flex items-center justify-center">
                <span class="text-2xl font-medium text-gray-700">{{ user.name.charAt(0).toUpperCase() }}</span>
              </div>
              <div class="ml-4">
                <h3 class="text-lg font-semibold">{{ user.name }}</h3>
                <p class="text-sm text-muted-foreground">{{ user.email }}</p>
                <p class="text-sm text-muted-foreground">Member since {{ new Date(user.created_at).toLocaleDateString() }}</p>
              </div>
            </div>
            <div class="mt-4">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" :class="getRoleColor(user.roles[0]?.name)">
                {{ user.roles[0]?.name.charAt(0).toUpperCase() + user.roles[0]?.name.slice(1) || 'No Role' }}
              </span>
            </div>
          </div>

          <form @submit.prevent="submit" class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Basic Information -->
              <div class="space-y-4">
                <h3 class="text-lg font-semibold">Basic Information</h3>
                
                <div>
                  <label class="block text-sm font-medium mb-2">Name *</label>
                  <input
                    v-model="form.name"
                    type="text"
                    class="w-full px-3 py-2 border rounded-md"
                    :class="{ 'border-red-500': form.errors.name }"
                    placeholder="Enter user name"
                  />
                  <p v-if="form.errors.name" class="text-sm text-red-600 mt-1">{{ form.errors.name }}</p>
                </div>

                <div>
                  <label class="block text-sm font-medium mb-2">Email *</label>
                  <input
                    v-model="form.email"
                    type="email"
                    class="w-full px-3 py-2 border rounded-md"
                    :class="{ 'border-red-500': form.errors.email }"
                    placeholder="Enter email address"
                  />
                  <p v-if="form.errors.email" class="text-sm text-red-600 mt-1">{{ form.errors.email }}</p>
                </div>
              </div>

              <!-- Role Selection -->
              <div class="space-y-4">
                <h3 class="text-lg font-semibold">Role</h3>
                
                <div>
                  <label class="block text-sm font-medium mb-2">Current Role</label>
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" :class="getRoleColor(user.roles[0]?.name)">
                    {{ user.roles[0]?.name.charAt(0).toUpperCase() + user.roles[0]?.name.slice(1) || 'No Role' }}
                  </span>
                </div>

                <div>
                  <label class="block text-sm font-medium mb-2">New Role *</label>
                  <select
                    v-model="form.role"
                    class="w-full px-3 py-2 border rounded-md"
                    :class="{ 'border-red-500': form.errors.role }"
                  >
                    <option value="">Select a role</option>
                    <option v-for="role in roles" :key="role.name" :value="role.name">
                      {{ role.name.charAt(0).toUpperCase() + role.name.slice(1) }}
                    </option>
                  </select>
                  <p v-if="form.errors.role" class="text-sm text-red-600 mt-1">{{ form.errors.role }}</p>
                </div>
              </div>
            </div>

            <div class="flex justify-end space-x-4">
              <Link
                href="/users"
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
                Update User
              </button>
            </div>
          </form>
        </div>
      </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm, Head } from '@inertiajs/vue3';
import ArrowLeft from '@/icons/ArrowLeft.vue';
import Save from '@/icons/Save.vue';

const props = defineProps({
  user: Object,
  roles: Array,
});

const form = useForm({
  name: props.user.name,
  email: props.user.email,
  role: props.user.roles[0]?.name || '',
});

const submit = () => {
  form.put(`/users/${props.user.id}`, {
    preserveScroll: true,
  });
};

const getRoleColor = (role) => {
  const colors = {
    admin: 'bg-red-100 text-red-800',
    manager: 'bg-green-100 text-green-800',
    cashier: 'bg-blue-100 text-blue-800',
    default: 'bg-gray-100 text-gray-800'
  };
  return colors[role] || colors.default;
};
</script>
