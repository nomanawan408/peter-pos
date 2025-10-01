<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import NotificationToast from '@/components/NotificationToast.vue';
import LoadingSpinner from '@/components/LoadingSpinner.vue';
import { useAppStore } from '@/stores/app';
import { storeToRefs } from 'pinia';
import type { BreadcrumbItemType } from '@/types';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const appStore = useAppStore();
const { loading } = storeToRefs(appStore);
</script>

<template>
  <div class="flex h-full w-full flex-col bg-black">
    <div class="flex h-full w-full">
      <!-- Sidebar -->
      <aside class="w-64 bg-violet-950 border-r border-violet-800">
        <AppSidebar />
      </aside>

      <!-- Main Content -->
      <main class="flex-1 overflow-y-auto bg-black">
        <AppContent variant="sidebar" class="overflow-x-hidden">
          <AppSidebarHeader :breadcrumbs="breadcrumbs" />
          <slot />
        </AppContent>
        <NotificationToast />
        <LoadingSpinner v-if="loading" />
      </main>
    </div>
  </div>
</template>
