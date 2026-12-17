export type UserRole = 'admin' | 'staff' | 'trainer' | 'member';

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    is_active: boolean;
}

export interface FlashMessages {
    status?: string | null;
    error?: string | null;
}

export type PageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: AuthUser | null;
    };
    flash?: FlashMessages;
};
