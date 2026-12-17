export type MemberStatus = 'active' | 'frozen' | 'expired';

export interface MemberUserSummary {
    id: number;
    name: string;
    email: string;
}

export interface MemberRecord {
    id: number;
    user_id: number;
    member_code: string;
    phone: string | null;
    date_of_birth: string | null;
    address: string | null;
    emergency_contact_name: string;
    emergency_contact_phone: string;
    status: MemberStatus;
    joined_at: string;
    notes: string | null;
    user: MemberUserSummary;
}
