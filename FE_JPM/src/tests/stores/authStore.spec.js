import { describe, it, expect, beforeEach } from 'vitest';
import { setActivePinia, createPinia } from 'pinia';
import { useAuthStore } from '@/stores/authStore';

describe('authStore actor roles and 1-way permission aliases', () => {
  beforeEach(() => {
    localStorage.clear();
    setActivePinia(createPinia());
  });

  it('distinguishes customer vs custom staff vs admin', () => {
    const store = useAuthStore();

    // Guest
    expect(store.isLoggedIn).toBe(false);
    expect(store.isStaffOrAdmin).toBe(false);
    expect(store.isAdmin).toBe(false);

    // Customer
    store.user = {
      id: 10,
      roles: ['customer'],
      permissions: [],
    };
    expect(store.isStaffOrAdmin).toBe(false);
    expect(store.isAdmin).toBe(false);

    // Custom Staff
    store.user = {
      id: 20,
      roles: ['Kho Write Only'],
      permissions: ['Cập nhật Tồn kho'],
    };
    expect(store.isStaffOrAdmin).toBe(true);
    expect(store.isAdmin).toBe(false);

    // Admin
    store.user = {
      id: 1,
      roles: ['admin'],
      permissions: [],
    };
    expect(store.isStaffOrAdmin).toBe(true);
    expect(store.isAdmin).toBe(true);
    expect(store.hasPermission('Quản lý Nhân sự')).toBe(true);
  });

  it('expands read permissions from module write permissions strictly 1-way', () => {
    const store = useAuthStore();

    store.user = {
      id: 21,
      roles: ['Sale Custom'],
      permissions: ['Duyệt Đơn hàng', 'Thêm Khách hàng', 'Cập nhật Tồn kho'],
    };

    // Write implies Read (1-way)
    expect(store.hasPermission('Xem Đơn hàng')).toBe(true);
    expect(store.hasPermission('Xem Khách hàng')).toBe(true);
    expect(store.hasPermission('Xem Tồn kho')).toBe(true);
    expect(store.hasPermission('Xem Thẻ kho')).toBe(true);

    // Read NEVER implies Write/Delete/Admin
    store.user = {
      id: 22,
      roles: ['Read Only Staff'],
      permissions: ['Xem Đơn hàng', 'Xem Tồn kho'],
    };

    expect(store.hasPermission('Xem Đơn hàng')).toBe(true);
    expect(store.hasPermission('Duyệt Đơn hàng')).toBe(false);
    expect(store.hasPermission('Xóa Đơn hàng')).toBe(false);
    expect(store.hasPermission('Cập nhật Tồn kho')).toBe(false);
    expect(store.hasPermission('Quản lý Nhân sự')).toBe(false);
  });
});
