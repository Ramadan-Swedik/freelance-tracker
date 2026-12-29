export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

/**
 * Sign-in providers the server has keys for, in the order to show them. The login and register
 * pages get them as `socialProviders`; an empty list means no "Continue with" buttons.
 */
export type SocialProvider = 'google' | 'github';
