import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { useAuth } from '@/stores/auth';
import type { MemberRecord } from '@/types/member';
import Index from '@/Pages/Members/Index.vue';

const { sampleMembers } = vi.hoisted(() => ({
    sampleMembers: [
        {
            id: 1,
            user_id: 10,
            member_code: 'MEM-123ABC',
            phone: '555-0101',
            date_of_birth: '1995-05-10',
            address: '123 Main St',
            emergency_contact_name: 'Pat Doe',
            emergency_contact_phone: '555-0199',
            status: 'active' as const,
            joined_at: '2026-12-01',
            notes: null,
            user: { id: 10, name: 'Mia Member', email: 'mia@gym.test' },
        },
    ] satisfies MemberRecord[],
}));

vi.mock('vue-router', () => ({
    RouterLink: { template: '<a :href="to"><slot /></a>', props: ['to'] },
    useRoute: () => ({ query: {} }),
    useRouter: () => ({ push: vi.fn(), replace: vi.fn() }),
}));

vi.mock('@/api/client', () => ({
    api: {
        get: vi.fn().mockResolvedValue({ members: sampleMembers }),
    },
}));

describe('Members/Index.vue', () => {
    const { setUser } = useAuth();

    beforeEach(() => {
        setUser(null);
    });

    it('shows New Member and Edit links for staff', async () => {
        setUser({ id: 2, name: 'Sam Staff', email: 'sam@gym.test', role: 'staff', is_active: true });
        const wrapper = mount(Index);
        await flushPromises();

        expect(wrapper.text()).toContain('Mia Member');
        expect(wrapper.text()).toContain('MEM-123ABC');
        expect(wrapper.text()).toContain('New Member');
        expect(wrapper.text()).toContain('Edit');
    });

    it('hides New Member and Edit links for trainer', async () => {
        setUser({ id: 3, name: 'Tina Trainer', email: 'tina@gym.test', role: 'trainer', is_active: true });
        const wrapper = mount(Index);
        await flushPromises();

        expect(wrapper.text()).toContain('Mia Member');
        expect(wrapper.text()).not.toContain('New Member');
        expect(wrapper.text()).not.toContain('Edit');
    });
});
