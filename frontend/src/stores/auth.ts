import { computed, ref } from 'vue';
import { api, ensureCsrfCookie } from '@/api/client';
import type { AuthUser, UserRole } from '@/types/auth';

const user = ref<AuthUser | null>(null);
const initialized = ref(false);
const flashStatus = ref<string | null>(null);

export function getHomeRouteForRole(role: UserRole): string {
    return role === 'member' ? '/portal' : '/dashboard';
}

export function useAuth() {
    const isAuthenticated = computed(() => user.value !== null);

    async function fetchUser(force = false): Promise<AuthUser | null> {
        if (initialized.value && !force) {
            return user.value;
        }

        try {
            const response = await api.get<{ user: AuthUser }>('/api/user');
            user.value = response.user;
        } catch {
            user.value = null;
        } finally {
            initialized.value = true;
        }

        return user.value;
    }

    async function login(payload: { email: string; password: string; remember: boolean }): Promise<{ user: AuthUser; redirect_to: string }> {
        await ensureCsrfCookie();
        const response = await api.post<{ user: AuthUser; redirect_to: string }>('/api/login', payload);
        user.value = response.user;
        initialized.value = true;
        return response;
    }

    async function logout(): Promise<void> {
        try {
            await api.post('/api/logout');
        } finally {
            user.value = null;
            initialized.value = true;
        }
    }

    function setUser(nextUser: AuthUser | null): void {
        user.value = nextUser;
        initialized.value = true;
    }

    function setFlash(message: string | null): void {
        flashStatus.value = message;
    }

    return {
        user,
        initialized,
        isAuthenticated,
        flashStatus,
        fetchUser,
        login,
        logout,
        setUser,
        setFlash,
    };
}
