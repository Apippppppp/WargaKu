import { defineStore } from 'pinia';
import { ref } from 'vue';
import { api } from '@/lib/api';

export const useAuthStore = defineStore('auth', () => {
  // Akun DEMO: hanya untuk tombol "Akun demo" di halaman login dan pengalih peran saat presentasi.
  // Isinya mengikuti data contoh di wargaku_database.sql. Verifikasi sandi tetap dilakukan server (Laravel).
  const users = [
    { id: 1, name: 'Budi Santoso', email: 'budi@demo.id', password: 'demo123', role: 'RESIDENT_HEAD', roleLabel: 'Kepala Keluarga' },
    { id: 2, name: 'Siti Aminah', email: 'siti@demo.id', password: 'demo123', role: 'RESIDENT_MEMBER', roleLabel: 'Anggota Keluarga' },
    { id: 3, name: 'Pak Hendra', email: 'hendra@demo.id', password: 'demo123', role: 'TREASURER', roleLabel: 'Bendahara RT 03' },
    { id: 4, name: 'Pak Bambang', email: 'bambang@demo.id', password: 'demo123', role: 'RT_ADMIN', roleLabel: 'Ketua RT 03' },
    { id: 5, name: 'Pak Gunawan', email: 'gunawan@demo.id', password: 'demo123', role: 'RW_ADMIN', roleLabel: 'Ketua RW 07' },
    { id: 6, name: 'Super Admin', email: 'super@wargaku.id', password: 'admin123', role: 'PLATFORM_ADMIN', roleLabel: 'Platform Administrator' },
  ];

  const currentUser = ref(null);
  const ready = ref(false);

  const getDashboardPath = (role = currentUser.value?.role) => {
    switch (role) {
      case 'PLATFORM_ADMIN':
        return '/platform';
      case 'RT_ADMIN':
      case 'RW_ADMIN':
        return '/pengurus';
      case 'TREASURER':
        return '/keuangan';
      case 'RESIDENT_HEAD':
      case 'RESIDENT_MEMBER':
      default:
        return '/warga';
    }
  };

  /** Pulihkan sesi dari server (cookie Laravel) saat halaman dibuka/di-refresh. */
  async function init() {
    if (ready.value) return;
    try {
      currentUser.value = await api.get('/me');
    } catch {
      currentUser.value = null;
    }
    ready.value = true;
  }

  async function login(identifier, password) {
    const user = await api.post('/login', { identifier: String(identifier ?? '').trim(), password });
    currentUser.value = user;
    return user;
  }

  async function logout() {
    try {
      await api.post('/logout');
    } finally {
      currentUser.value = null;
    }
  }

  /** Pengalih peran demo: login ulang sebagai akun demo lain. */
  async function switchUserRole(userId) {
    const demo = users.find((u) => u.id === userId);
    if (!demo) return null;
    return login(demo.email, demo.password);
  }

  function hasPermission(permission) {
    return currentUser.value?.permissions?.includes(permission) ?? false;
  }

  return { users, currentUser, ready, getDashboardPath, init, login, logout, switchUserRole, hasPermission };
});
