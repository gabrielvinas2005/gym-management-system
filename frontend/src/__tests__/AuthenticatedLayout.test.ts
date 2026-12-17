import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { useAuth } from '@/stores/auth';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

vi.mock('vue-router', () => ({
    RouterLink: { template: '<a :href="to"><slot /></a>', props: ['to'] },
    useRouter: () => ({ push: vi.fn() }),
}));

describe('AuthenticatedLayout.vue', () => {
    const { setUser } = useAuth();

    beforeEach(() => {
        setUser(null);
    });

    it('shows Dashboard and Users links for admin', () => {
        setUser({ id: 1, name: 'Ada Admin', email: 'ada@gym.test', role: 'admin', is_active: true });
        const wrapper = mount(AuthenticatedLayout, { slots: { default: '<p>Content</p>' } });

        expect(wrapper.text()).toContain('Dashboard');
        expect(wrapper.text()).toContain('Users');
        expect(wrapper.text()).not.toContain('Member Portal');
    });

    it('shows Dashboard but not Users for staff', () => {
        setUser({ id: 2, name: 'Sam Staff', email: 'sam@gym.test', role: 'staff', is_active: true });
        const wrapper = mount(AuthenticatedLayout);

        expect(wrapper.text()).toContain('Dashboard');
        expect(wrapper.text()).not.toContain('Users');
    });

    it('shows Member Portal only for member role', () => {
        setUser({ id: 3, name: 'Mia Member', email: 'mia@gym.test', role: 'member', is_active: true });
        const wrapper = mount(AuthenticatedLayout);

        expect(wrapper.text()).toContain('Member Portal');
        expect(wrapper.text()).not.toContain('Dashboard');
        expect(wrapper.text()).not.toContain('Users');
    });
});
