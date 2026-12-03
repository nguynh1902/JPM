import { describe, it, expect, beforeEach, vi } from 'vitest';
import { setActivePinia, createPinia } from 'pinia';
import axiosClient from '@/api/axiosClient';
import { useAuthStore } from '@/stores/authStore';

vi.mock('@/api/axiosClient', () => ({
  default: {
    post: vi.fn(),
    get: vi.fn(),
  },
}));

describe('authStore Portal Email OTP & Trusted Device', () => {
  beforeEach(() => {
    localStorage.clear();
    vi.clearAllMocks();
    setActivePinia(createPinia());
  });

  it('sends stored jpm_portal_device_token when logging into portal channel and exposes email OTP metadata', async () => {
    localStorage.setItem('jpm_portal_device_token', 'saved-device-token-123');
    axiosClient.post.mockResolvedValue({
      success: true,
      requires_2fa: true,
      data: {
        method: 'email',
        challenge_token: 'challenge-xyz',
        masked_email: 'ad***@jpm.vn',
        login_ip: '203.0.113.10',
        expires_in: 300,
        resend_cooldown: 60,
      },
    });

    const store = useAuthStore();
    const res = await store.login({
      login_id: 'admin@jpm.vn',
      password: 'StrongPassword#2026',
      login_channel: 'portal',
    });

    expect(axiosClient.post).toHaveBeenCalledWith('/login', {
      login_id: 'admin@jpm.vn',
      password: 'StrongPassword#2026',
      login_channel: 'portal',
      device_token: 'saved-device-token-123',
    });
    expect(res).toEqual({
      ok: true,
      requires2fa: true,
      method: 'email',
      challengeToken: 'challenge-xyz',
      maskedEmail: 'ad***@jpm.vn',
      loginIp: '203.0.113.10',
      expiresIn: 300,
      resendCooldown: 60,
    });
  });

  it('persists trusted_device_token on verifyTwoFactor when trustDevice is true', async () => {
    axiosClient.post.mockResolvedValue({
      success: true,
      data: {
        token: 'sanctum-bearer-token',
        user: { id: 1, name: 'Admin', roles: ['admin'], permissions: [] },
        trusted_device_token: 'new-trusted-token-999',
      },
    });

    const store = useAuthStore();
    const res = await store.verifyTwoFactor('challenge-xyz', '123456', true);

    expect(axiosClient.post).toHaveBeenCalledWith('/login/2fa', {
      challenge_token: 'challenge-xyz',
      code: '123456',
      trust_device: true,
    });
    expect(res).toEqual({ ok: true });
    expect(localStorage.getItem('auth_token')).toBe('sanctum-bearer-token');
    expect(localStorage.getItem('jpm_portal_device_token')).toBe('new-trusted-token-999');
  });

  it('calls /login/2fa/resend and propagates resendCooldown', async () => {
    axiosClient.post.mockResolvedValue({
      success: true,
      message: 'Đã gửi lại mã OTP.',
      data: { resend_cooldown: 60 },
    });

    const store = useAuthStore();
    const res = await store.resendTwoFactorCode('challenge-xyz');

    expect(axiosClient.post).toHaveBeenCalledWith('/login/2fa/resend', {
      challenge_token: 'challenge-xyz',
    });
    expect(res).toEqual({
      ok: true,
      message: 'Đã gửi lại mã OTP.',
      resendCooldown: 60,
    });
  });
});
