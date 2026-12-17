import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import Login from '@/Pages/Auth/Login.vue';

const loginMock = vi.fn().mockResolvedValue({
    user: { id: 1, name: 'Admin', email: 'admin@gym.test', role: 'admin' },
    redirect_to: '/dashboard',
});
const pushMock = vi.fn();

vi.mock('vue-router', () => ({
    RouterLink: { template: '<a :href="to"><slot /></a>', props: ['to'] },
    useRouter: () => ({ push: pushMock }),
}));

vi.mock('@/stores/auth', async () => {
    const actual = await vi.importActual<typeof import('@/stores/auth')>('@/stores/auth');
    return {
        ...actual,
        useAuth: () => ({
            ...actual.useAuth(),
            login: loginMock,
        }),
    };
});

describe('Login.vue', () => {
    it('renders login form fields and submits credentials', async () => {
        const wrapper = mount(Login);

        expect(wrapper.find('input[type="email"]').exists()).toBe(true);
        expect(wrapper.find('input[type="password"]').exists()).toBe(true);
        expect(wrapper.find('button[type="submit"]').exists()).toBe(true);

        await wrapper.find('input[type="email"]').setValue('admin@gym.test');
        await wrapper.find('input[type="password"]').setValue('secret123');
        await wrapper.find('form').trigger('submit.prevent');

        expect(loginMock).toHaveBeenCalledWith({
            email: 'admin@gym.test',
            password: 'secret123',
            remember: false,
        });
    });
});
