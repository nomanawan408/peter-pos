<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import NavFooter from '@/components/NavFooter.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { BookOpen, Folder, LayoutGrid, ShoppingCart, CreditCard, Package, Users, Settings, Award, BarChart3, Archive, AlertTriangle, UserPlus, Building } from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';
import { SidebarProvider } from '@/components/ui/sidebar';

const mainNavItems = computed(() => {
    const items: NavItem[] = [
        { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
    ];

    if (hasPermission('create sales')) {
        items.push({ title: 'Quick Sale', href: '/sales/create', icon: ShoppingCart });
    }
    if (hasPermission('view sales')) {
        items.push({ title: 'Sales History', href: '/sales', icon: CreditCard });
    }
    if (hasPermission('view products')) {
        items.push({ title: 'Products', href: '/products', icon: Package });
    }
    if (hasPermission('view products')) {
        items.push({ title: 'Low Stock Alerts', href: '/inventory/low-stock', icon: AlertTriangle });
    }
    if (hasPermission('view customers')) {
        items.push({ title: 'Customers', href: '/customers', icon: Users });
    }
    // Loyalty Program link removed from sidebar
    if (hasPermission('view reports')) {
        items.push({ title: 'Reports', href: '/reports', icon: BarChart3 });
    }
    if (hasPermission('view expenses') || hasPermission('create expenses')) {
        items.push({ title: 'Expenses', href: '/expenses', icon: CreditCard });
    }
    if (hasPermission('manage inventory')) {
        items.push({ title: 'Inventory', href: '/inventory', icon: Archive });
        items.push({ title: 'Inventory Receiving', href: '/inventory/receivings', icon: Archive });
    }
    // Show Distributors if user has ANY distributor permission
    const distributorPermissions = [
        'view distributors',
        'create distributors',
        'edit distributors',
        'delete distributors',
        'manage suppliers',
        'manage distributors',
    ];
    if (distributorPermissions.some(perm => hasPermission(perm))) {
        items.push({ title: 'Distributors', href: '/distributors', icon: Building });
    }
    if (hasPermission('manage users')) {
        items.push({ title: 'Users', href: '/users', icon: Users });
    }

    return items;
});

const page = usePage();

const hasPermission = (permission: string): boolean => {
    const user = page.props.auth.user as any;
    if (!user) return false;

    const allPermissions = user.all_permissions || [];
    return allPermissions.includes(permission);
};

const footerNavItems = computed(() => {
    const items: NavItem[] = [
        { title: 'Documentation', href: 'https://www.google.com', icon: BookOpen, external: true },
    ];

    if (hasPermission('system settings')) {
        items.unshift({ title: 'Settings', href: '/settings', icon: Settings });
    }

    return items;
});
</script>

<template>
    <SidebarProvider>
    <div class="flex h-screen w-screen overflow-hidden">
        <Sidebar collapsible="icon" variant="inset" class="h-full">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" as-child>
                            <Link href="/dashboard">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain :items="mainNavItems" />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter :items="footerNavItems" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
        <main class="flex-1 w-full min-w-0 h-full overflow-y-auto">
            <slot />
        </main>
    </div>
    </SidebarProvider>
</template>
