<template>
  <div class="fixed bottom-4 right-4 z-50 w-full max-w-sm space-y-3">
    <Transition
      v-for="notification in notifications"
      :key="notification.id"
      :show="notificationStates[notification.id]"
      enter="transition-all duration-300 ease-out"
      enter-from="translate-x-full opacity-0 scale-95"
      enter-to="translate-x-0 opacity-100 scale-100"
      leave="transition-all duration-200 ease-in"
      leave-from="translate-x-0 opacity-100 scale-100"
      leave-to="translate-x-full opacity-0 scale-95"
    >
      <div
        class="relative w-full overflow-hidden rounded-md border bg-white p-4 shadow-lg dark:bg-gray-800"
        :class="{
          'border-green-500/50': notification.type === 'success',
          'border-red-500/50': notification.type === 'error',
          'border-yellow-500/50': notification.type === 'warning',
          'border-blue-500/50': notification.type === 'info',
        }"
      >
        <div
          class="absolute left-0 top-0 h-full w-1.5"
          :class="{
            'bg-green-500': notification.type === 'success',
            'bg-red-500': notification.type === 'error',
            'bg-yellow-500': notification.type === 'warning',
            'bg-blue-500': notification.type === 'info',
          }"
        ></div>

        <div class="ml-4 flex items-start">
          <div class="flex-shrink-0">
            <CheckCircle2 v-if="notification.type === 'success'" class="h-6 w-6 text-green-500" />
            <XCircle v-if="notification.type === 'error'" class="h-6 w-6 text-red-500" />
            <AlertTriangle v-if="notification.type === 'warning'" class="h-6 w-6 text-yellow-500" />
            <Info v-if="notification.type === 'info'" class="h-6 w-6 text-blue-500" />
          </div>
          <div class="ml-3 w-0 flex-1">
            <p class="text-base font-medium text-gray-900 dark:text-gray-100">
              {{ getTitle(notification.type) }}
            </p>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
              {{ notification.message }}
            </p>
          </div>
          <div class="ml-4 flex-shrink-0">
            <button
              @click="removeNotification(notification.id)"
              class="inline-flex rounded-md p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:hover:bg-gray-700"
            >
              <X class="h-5 w-5" />
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup lang="ts">
import { useAppStore } from '@/stores/app';
import { storeToRefs } from 'pinia';
import { ref, watch } from 'vue';
import { AlertTriangle, CheckCircle2, Info, X, XCircle } from 'lucide-vue-next';

const appStore = useAppStore();
const { notifications } = storeToRefs(appStore);

// Create a local copy of notifications to manage transition states
const notificationStates = ref<Record<string, boolean>>({});

// Watch for new notifications and add them to our local state
watch(notifications, (newNotifications) => {
  newNotifications.forEach(notification => {
    if (!(notification.id in notificationStates.value)) {
      notificationStates.value[notification.id] = true;
    }
  });
}, { immediate: true });

const removeNotification = (id: string) => {
  // Set the notification state to false to trigger the leave transition
  notificationStates.value[id] = false;
  
  // Actually remove the notification after a delay to allow the transition to complete
  setTimeout(() => {
    appStore.removeNotification(id);
    delete notificationStates.value[id];
  }, 200); // Match the transition duration
};

const getTitle = (type: string): string => {
  switch (type) {
    case 'success':
      return 'Success';
    case 'error':
      return 'Error';
    case 'warning':
      return 'Warning';
    case 'info':
      return 'Information';
    default:
      return 'Notification';
  }
};
</script>
