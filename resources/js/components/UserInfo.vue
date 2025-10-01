<script setup lang="ts">
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';
import { computed } from 'vue';

interface Props {
    user: User | null | undefined;
    showEmail?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    user: undefined,
    showEmail: false,
});

const { getInitials } = useInitials();

// Compute whether we should show the avatar image
const showAvatar = computed(() => {
    if (!props.user?.avatar) return false;
    return props.user.avatar.trim() !== '';
});
</script>

<template>
    <div class="flex items-center gap-2">
        <Avatar class="h-8 w-8 overflow-hidden rounded-lg">
            <AvatarImage 
                v-if="showAvatar && user?.avatar" 
                :src="user.avatar" 
                :alt="user.name || 'User'" 
            />
            <AvatarFallback class="rounded-lg text-black dark:text-white">
                {{ user?.name ? getInitials(user.name) : 'U' }}
            </AvatarFallback>
        </Avatar>

        <div class="grid flex-1 text-left text-sm leading-tight min-w-0">
            <span class="truncate font-medium">{{ user?.name || 'User' }}</span>
            <span v-if="showEmail && user?.email" class="truncate text-xs text-muted-foreground">
                {{ user.email }}
            </span>
        </div>
    </div>
</template>
