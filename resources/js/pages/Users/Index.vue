<template>
  <AppLayout title="Users" :breadcrumbs="[
      { title: 'Dashboard', href: '/' },
      { title: 'Users', href: '/users' }
    ]">
    <Head title="Users" />

      <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4 overflow-x-auto">
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-2xl font-bold">User Management</h1>
            <p class="text-sm text-muted-foreground">Manage your team members and their roles</p>
          </div>
          <Link
            href="/users/create"
            class="inline-flex items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none ring-offset-background bg-primary text-primary-foreground hover:bg-primary/90 h-10 py-2 px-4"
          >
            <Plus class="w-4 h-4 mr-2" />
            Add User
          </Link>
        </div>

        <!-- Stats Cards -->
        <div class="grid gap-4 md:grid-cols-4">
          <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-muted-foreground">Total Users</p>
                <p class="text-2xl font-bold">{{ users.total }}</p>
              </div>
              <div class="p-3 rounded-full bg-blue-100">
                <Users class="w-6 h-6 text-blue-600" />
              </div>
            </div>
          </div>

          <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-muted-foreground">Active Users</p>
                <p class="text-2xl font-bold">{{ activeUsersCount }}</p>
              </div>
              <div class="p-3 rounded-full bg-green-100">
                <CheckCircle class="w-6 h-6 text-green-600" />
              </div>
            </div>
          </div>

          <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-muted-foreground">Admin Users</p>
                <p class="text-2xl font-bold">{{ adminUsersCount }}</p>
              </div>
              <div class="p-3 rounded-full bg-red-100">
                <Shield class="w-6 h-6 text-red-600" />
              </div>
            </div>
          </div>

          <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-6">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-muted-foreground">Managers</p>
                <p class="text-2xl font-bold">{{ managerUsersCount }}</p>
              </div>
              <div class="p-3 rounded-full bg-purple-100">
                <Briefcase class="w-6 h-6 text-purple-600" />
              </div>
            </div>
          </div>
        </div>

        <!-- Users Search -->
        <div class="flex items-center justify-end mb-4">
          <div class="relative w-full md:w-80">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
              <Search class="w-5 h-5 text-gray-400" />
            </span>
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search users..."
              class="block w-full pl-10 pr-3 py-2 bg-white border border-gray-300 rounded-lg shadow-sm focus:border-primary focus:ring-2 focus:ring-primary/50 transition placeholder-gray-400"
              aria-label="Search users"
            />
          </div>
        </div>

        <!-- Users Table -->
        <div class="rounded-lg border bg-card text-card-foreground shadow-sm">
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b">
                  <th class="text-left p-4 font-medium">User</th>
                  <th class="text-left p-4 font-medium">Email</th>
                  <th class="text-left p-4 font-medium">Role</th>
                  <th class="text-left p-4 font-medium">Status</th>
                  <th class="text-left p-4 font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="user in filteredUsers" :key="user.id" class="border-b hover:bg-muted/50">
                  <td class="p-4">
                    <div class="flex items-center">
                      <div class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center">
                        <span class="text-sm font-medium text-gray-700">{{ user.name.charAt(0).toUpperCase() }}</span>
                      </div>
                      <div class="ml-4">
                        <p class="font-medium">{{ user.name }}</p>
                      </div>
                    </div>
                  </td>
                  <td class="p-4">
                    <p class="text-sm text-muted-foreground">{{ user.email }}</p>
                  </td>
                  <td class="p-4">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" :class="getRoleColor(user.roles[0]?.name)">
                      {{ user.roles[0]?.name.charAt(0).toUpperCase() + user.roles[0]?.name.slice(1) || 'No Role' }}
                    </span>
                  </td>
                  <td class="p-4">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                      Active
                    </span>
                  </td>
                  <td class="p-4">
                    <div class="flex gap-2">
                      <Link
                        :href="`/users/${user.id}/edit`"
                        class="p-2 text-blue-600 hover:bg-blue-50 rounded"
                      >
                        <Edit class="w-4 h-4" />
                      </Link>
                      <button
                        @click="deleteUser(user.id)"
                        class="p-2 text-red-600 hover:bg-red-50 rounded"
                      >
                        <Trash2 class="w-4 h-4" />
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Empty State -->
          <div v-if="users.data.length === 0" class="text-center py-12">
            <Users class="w-12 h-12 mx-auto text-muted-foreground opacity-50" />
            <p class="mt-2 text-muted-foreground">No users found</p>
          </div>

          <!-- Pagination -->
          <div class="p-6 flex justify-between items-center">
            <div>
              <p class="text-sm text-muted-foreground">
                Showing {{ users.from }} to {{ users.to }} of {{ users.total }} results
              </p>
            </div>
            <Pagination :links="users.links" />
          </div>
        </div>
      </div>
  </AppLayout>

  <!-- Global Confirmation Modal -->
  <ConfirmModal
    v-model:show="showConfirm"
    :message="confirmMessage"
    :title="confirmTitle"
    :confirm-text="confirmText"
    :cancel-text="cancelText"
    @confirm="handleConfirm"
    @cancel="handleCancel"
  />
</template>

<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Pagination from '@/components/Pagination.vue';
import { ref, computed } from 'vue';
import { Plus, Edit, Trash2, Users, CheckCircle, Shield, Briefcase, Search } from 'lucide-vue-next';
import { useConfirm } from '@/composables/useConfirm';
import ConfirmModal from '@/components/ConfirmModal.vue';

const props = defineProps({
  users: Object,
});

const activeUsersCount = computed(() => 
  props.users.data?.filter(u => u.email_verified_at).length || 0
);

const adminUsersCount = computed(() => 
  props.users.data?.filter(u => u.roles?.[0]?.name === 'admin').length || 0
);

const managerUsersCount = computed(() => 
  props.users.data?.filter(u => u.roles?.[0]?.name === 'manager').length || 0
);

const searchQuery = ref('');

// Use confirm composable
const { showConfirm, confirmMessage, confirmTitle, confirmText, cancelText, show, handleConfirm, handleCancel } = useConfirm();

const filteredUsers = computed(() => {
  if (!props.users.data || !Array.isArray(props.users.data)) return [];
  const query = searchQuery.value.toLowerCase();
  return props.users.data.filter(user => {
    if (!user) return false;
    const name = (user.name || '').toLowerCase();
    const email = (user.email || '').toLowerCase();
    const role = (user.roles?.[0]?.name || '').toLowerCase();
    return (
      name.includes(query) ||
      email.includes(query) ||
      role.includes(query)
    );
  });
});

const deleteUser = async (id) => {
  const confirmed = await show('Are you sure you want to delete this user?', 'Confirm Deletion');
  if (confirmed) {
    router.delete(`/users/${id}`);
  }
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