import { describe, it, expect, beforeEach, vi } from 'vitest';
import { setActivePinia, createPinia } from 'pinia';
import axiosClient from '@/api/axiosClient';
import { useCartStore } from '@/stores/cartStore';

vi.mock('@/api/axiosClient', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
}));

describe('cartStore stale item pruning', () => {
  beforeEach(() => {
    localStorage.clear();
    vi.clearAllMocks();
    setActivePinia(createPinia());
  });

  it('clears orphaned localStorage items when server updateCart prunes them during fetchFromCloud', async () => {
    localStorage.setItem('auth_token', 'test-token');
    localStorage.setItem('jpm_cart', JSON.stringify([
      { id: 3, ma_phu_tung: 'FT1P', ten_phu_tung: 'Old Product', loai_san_pham: 'san_pham', quantity: 1 },
      { id: 3001, ma_phu_tung: '8M0142205', ten_phu_tung: 'Old Part', loai_san_pham: 'phu_tung', quantity: 1 },
    ]));

    axiosClient.get.mockResolvedValue({ cart_data: [] });
    axiosClient.post.mockResolvedValue({ message: 'Cart updated successfully.', cart_data: [] });

    const store = useCartStore();
    expect(store.items).toHaveLength(2);

    await store.fetchFromCloud();

    expect(axiosClient.post).toHaveBeenCalledWith('/client/profile/cart', {
      cart_data: expect.any(Array),
    });
    expect(store.items).toHaveLength(0);
    expect(JSON.parse(localStorage.getItem('jpm_cart'))).toEqual([]);
  });

  it('prunes orphaned guest localStorage items via validateLocalCart', async () => {
    localStorage.setItem('jpm_cart', JSON.stringify([
      { id: 3, ma_phu_tung: 'FT1P', ten_phu_tung: 'Old Product', loai_san_pham: 'san_pham', quantity: 1 },
    ]));

    axiosClient.post.mockResolvedValue({ cart_data: [] });

    const store = useCartStore();
    expect(store.items).toHaveLength(1);

    await store.validateLocalCart();

    expect(axiosClient.post).toHaveBeenCalledWith('/public/cart/validate', {
      cart_data: expect.any(Array),
    });
    expect(store.items).toHaveLength(0);
    expect(JSON.parse(localStorage.getItem('jpm_cart'))).toEqual([]);
  });
});
