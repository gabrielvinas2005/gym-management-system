import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import { getHomeRouteForRole, useAuth } from '@/stores/auth';
import type { UserRole } from '@/types/auth';

const routes: RouteRecordRaw[] = [
    {
        path: '/',
        name: 'home',
        redirect: () => {
            const { user } = useAuth();
            return user.value ? getHomeRouteForRole(user.value.role) : '/login';
        },
    },
    {
        path: '/login',
        name: 'login',
        component: () => import('@/Pages/Auth/Login.vue'),
        meta: { guestOnly: true, title: 'Log in' },
    },
    {
        path: '/forgot-password',
        name: 'password.request',
        component: () => import('@/Pages/Auth/ForgotPassword.vue'),
        meta: { guestOnly: true, title: 'Forgot password' },
    },
    {
        path: '/reset-password/:token',
        name: 'password.reset',
        component: () => import('@/Pages/Auth/ResetPassword.vue'),
        meta: { guestOnly: true, title: 'Reset password' },
    },
    {
        path: '/profile',
        name: 'profile.edit',
        component: () => import('@/Pages/Auth/Profile.vue'),
        meta: { requiresAuth: true, title: 'Profile' },
    },
    {
        path: '/dashboard',
        name: 'dashboard',
        component: () => import('@/Pages/Dashboard.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff', 'trainer'], title: 'Dashboard' },
    },
    {
        path: '/portal',
        name: 'portal',
        component: () => import('@/Pages/Portal.vue'),
        meta: { requiresAuth: true, roles: ['member'], title: 'Member Portal' },
    },
    {
        path: '/admin/users',
        name: 'admin.users.index',
        component: () => import('@/Pages/Admin/Users/Index.vue'),
        meta: { requiresAuth: true, roles: ['admin'], title: 'Staff & Trainers' },
    },
    {
        path: '/admin/users/create',
        name: 'admin.users.create',
        component: () => import('@/Pages/Admin/Users/Create.vue'),
        meta: { requiresAuth: true, roles: ['admin'], title: 'Create Staff/Trainer' },
    },
    {
        path: '/admin/users/:id/edit',
        name: 'admin.users.edit',
        component: () => import('@/Pages/Admin/Users/Edit.vue'),
        meta: { requiresAuth: true, roles: ['admin'], title: 'Edit Staff/Trainer' },
    },
    {
        path: '/members',
        name: 'members.index',
        component: () => import('@/Pages/Members/Index.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff', 'trainer'], title: 'Members' },
    },
    {
        path: '/members/create',
        name: 'members.create',
        component: () => import('@/Pages/Members/Create.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff'], title: 'Register Member' },
    },
    {
        path: '/members/:id',
        name: 'members.show',
        component: () => import('@/Pages/Members/Show.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff', 'trainer'], title: 'Member Details' },
    },
    {
        path: '/members/:id/edit',
        name: 'members.edit',
        component: () => import('@/Pages/Members/Edit.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff'], title: 'Edit Member' },
    },
    {
        path: '/membership-plans',
        name: 'membership-plans.index',
        component: () => import('@/Pages/Memberships/Plans.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff'], title: 'Membership Plans' },
    },
    {
        path: '/subscriptions',
        name: 'subscriptions.index',
        component: () => import('@/Pages/Memberships/Subscriptions.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff'], title: 'Subscriptions' },
    },
    {
        path: '/classes',
        name: 'classes.index',
        component: () => import('@/Pages/Classes/Index.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff', 'trainer'], title: 'Classes' },
    },
    {
        path: '/classes/:id',
        name: 'classes.show',
        component: () => import('@/Pages/Classes/Show.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff', 'trainer'], title: 'Class Roster' },
    },
    {
        path: '/attendance',
        name: 'attendance.index',
        component: () => import('@/Pages/Attendance/Index.vue'),
        meta: { requiresAuth: true, roles: ['admin', 'staff'], title: 'Attendance' },
    },
];

const appName = import.meta.env.VITE_APP_NAME || 'Fitness King Moonwalk';

export const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const { fetchUser, setFlash } = useAuth();
    const currentUser = await fetchUser();

    if (to.meta.guestOnly && currentUser) {
        return getHomeRouteForRole(currentUser.role);
    }

    if (to.meta.requiresAuth && !currentUser) {
        return '/login';
    }

    const allowedRoles = to.meta.roles as UserRole[] | undefined;
    if (allowedRoles && currentUser && !allowedRoles.includes(currentUser.role)) {
        return getHomeRouteForRole(currentUser.role);
    }

    if (to.name !== 'login') {
        // Keep flash across a single redirect if set, clear on subsequent navigation
    } else {
        setFlash(null);
    }

    return true;
});

router.afterEach((to) => {
    const title = to.meta.title as string | undefined;
    document.title = title ? `${title} - ${appName}` : appName;
});

export default router;
