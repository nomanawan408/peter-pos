<template>
  <AppLayout title="Create User" :breadcrumbs="[
      { title: 'Users', href: '/users' },
      { title: 'Create User', href: '/users/create' }
    ]">
    <Head title="Create User" />
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-2xl font-bold">Create New User</h1>
            <p class="text-sm text-muted-foreground">Add a new user to your team</p>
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

              <!-- Security -->
              <div class="space-y-4">
                <h3 class="text-lg font-semibold">Security</h3>
                
                <div>
                  <label class="block text-sm font-medium mb-2">Password *</label>
                  <input
                    v-model="form.password"
                    type="password"
                    class="w-full px-3 py-2 border rounded-md"
                    :class="{ 'border-red-500': form.errors.password }"
                    placeholder="Enter password"
                  />
                  <p v-if="form.errors.password" class="text-sm text-red-600 mt-1">{{ form.errors.password }}</p>
                </div>

                <div>
                  <label class="block text-sm font-medium mb-2">Confirm Password *</label>
                  <input
                    v-model="form.password_confirmation"
                    type="password"
                    class="w-full px-3 py-2 border rounded-md"
                    :class="{ 'border-red-500': form.errors.password_confirmation }"
                    placeholder="Confirm password"
                  />
                  <p v-if="form.errors.password_confirmation" class="text-sm text-red-600 mt-1">{{ form.errors.password_confirmation }}</p>
                </div>
              </div>
            </div>

            <!-- Role Selection -->
            <div class="space-y-4">
              <h3 class="text-lg font-semibold">Role</h3>
              
              <div>
                <label class="block text-sm font-medium mb-2">Role *</label>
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
                <Plus class="w-4 h-4 mr-2" />
                Create User
              </button>
            </div>
          </form>
        </div>
      </div>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import ArrowLeft from '@/icons/ArrowLeft.vue';
import Plus from '@/icons/Plus.vue';

const props = defineProps({
  roles: Array,
});

const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: '',
});

const submit = () => {
  form.post(route('users.store'));
};
</script>
