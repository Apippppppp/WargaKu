import { defineStore } from 'pinia';
import { ref } from 'vue';
import { api } from '@/lib/api';
import { periodToRaw } from '@/lib/format';
import { useAuthStore } from './auth';
import { useScopeStore } from './scope';

// Data tidak lagi tiruan: semua diambil dari Laravel lewat AJAX/JSON.
// Nama state & bentuk datanya sama dengan versi lama, jadi halaman Vue tidak perlu berubah.
const methodCode = (label) => {
  const l = String(label || '').toLowerCase();
  if (l.includes('online') || l.includes('qris')) return 'ONLINE';
  if (l.includes('tunai')) return 'TUNAI';
  return 'TRANSFER';
};

export const useDataStore = defineStore('data', () => {
  const bills = ref([]);
  const pendingPayments = ref([]);
  const transactionHistory = ref([]);
  const households = ref([]);
  const envVerifications = ref([]);
  const activeEnvs = ref([]);
  const announcements = ref([]);
  const activities = ref([]);
  const auditLogs = ref([]);
  const members = ref([]);
  const feeTypes = ref([]);
  const rtRecap = ref([]);
  const financeSummary = ref({ totalIssued: 0, totalReceived: 0, totalUnpaid: 0 });
  const platformConfig = ref({ platformName: 'WargaKu', contactEmail: '', simulatedMode: true, adminFee: 0 });

  const loading = ref(false);
  const error = ref('');
  let seq = 0; // mencegah respons lama menimpa respons baru saat wilayah/periode cepat berganti

  function jobsFor(role, my, q) {
    const scoped = { lingkungan_id: q.lingkungan_id };
    const get = (path, params, setter) =>
      api.get(path, params).then((v) => {
        if (my === seq) setter(v);
      });

    const J = {
      bills: () => get('/bills', scoped, (v) => (bills.value = v)),
      transactions: () => get('/transactions', scoped, (v) => (transactionHistory.value = v)),
      announcements: () => get('/announcements', scoped, (v) => (announcements.value = v)),
      members: () => get('/members', {}, (v) => (members.value = v)),
      pending: () => get('/payments/pending', scoped, (v) => (pendingPayments.value = v)),
      finance: () => get('/finance-summary', q, (v) => (financeSummary.value = v)),
      households: () => get('/households', scoped, (v) => (households.value = v)),
      activities: () => get('/activities', scoped, (v) => (activities.value = v)),
      audit: () => get('/audit-logs', scoped, (v) => (auditLogs.value = v)),
      feeTypes: () => get('/fee-types', scoped, (v) => (feeTypes.value = v)),
      rtRecap: () => get('/rt-recap', { period: q.period }, (v) => (rtRecap.value = v)),
      envPending: () => get('/environments', { status: 'PENDING' }, (v) => (envVerifications.value = v)),
      envActive: () => get('/environments', { status: 'VERIFIED' }, (v) => (activeEnvs.value = v)),
      config: () => get('/platform-config', {}, (v) => (platformConfig.value = v)),
    };

    const plan = {
      RESIDENT_HEAD: ['bills', 'transactions', 'announcements', 'members'],
      RESIDENT_MEMBER: ['bills', 'transactions', 'announcements', 'members'],
      TREASURER: ['pending', 'transactions', 'bills', 'finance', 'households'],
      RT_ADMIN: ['households', 'bills', 'finance', 'announcements', 'activities', 'audit', 'feeTypes'],
      RW_ADMIN: ['households', 'bills', 'finance', 'announcements', 'activities', 'audit', 'feeTypes', 'rtRecap'],
      PLATFORM_ADMIN: ['envPending', 'envActive', 'audit', 'config'],
    }[role] || [];

    return plan.map((name) => J[name]());
  }

  /** Muat ulang semua data sesuai peran akun, wilayah, dan periode yang sedang dipilih. */
  async function refresh(silent = false) {
    const auth = useAuthStore();
    const scope = useScopeStore();
    const user = auth.currentUser;
    if (!user) return;

    const my = ++seq;
    if (!silent) loading.value = true;
    error.value = '';
    try {
      await scope.ensureScopes(user.id);
      const results = await Promise.allSettled(jobsFor(user.role, my, scope.query()));
      const failed = results.find((r) => r.status === 'rejected');
      if (failed && my === seq) error.value = failed.reason?.message || 'Gagal memuat data.';
    } catch (e) {
      if (my === seq) error.value = e.message || 'Gagal memuat data.';
    } finally {
      if (my === seq) loading.value = false;
    }
  }

  function reset() {
    seq++;
    [bills, pendingPayments, transactionHistory, households, envVerifications, activeEnvs, announcements, activities, auditLogs, members, feeTypes, rtRecap].forEach((r) => (r.value = []));
    financeSummary.value = { totalIssued: 0, totalReceived: 0, totalUnpaid: 0 };
    error.value = '';
    useScopeStore().reset();
  }

  // ---- Aksi (semua async: melempar ApiError bila server menolak) ----
  async function mutate(promise) {
    const res = await promise;
    await refresh(true);
    return res;
  }

  const scopeId = () => useScopeStore().selectedScope?.id || undefined;

  const confirmPayment = (paymentId) => mutate(api.post(`/payments/${paymentId}/confirm`));
  const rejectPayment = (paymentId, reason) => mutate(api.post(`/payments/${paymentId}/reject`, { reason }));
  const submitResidentPayment = ({ billId, amount, method }) =>
    mutate(api.post('/payments', { billId, amount, method: methodCode(method) }));
  const recordCashPayment = ({ billId, amount }) => mutate(api.post('/payments/cash', { billId, amount, method: 'TUNAI' }));

  const generateBills = ({ feeType, period }) =>
    mutate(api.post('/bills/issue', { feeType, period: periodToRaw(period) || period, lingkungan_id: scopeId() }));

  const createAnnouncement = (form) =>
    mutate(api.post('/announcements', {
      title: form.title,
      date: form.date || null,
      location: form.location || null,
      category: form.category,
      body: form.body || null,
      lingkungan_id: scopeId(),
    }));

  const createActivity = (form) =>
    mutate(api.post('/activities', {
      name: form.name,
      startAt: form.startAt,
      location: form.location || null,
      pic: form.pic || null,
      lingkungan_id: scopeId(),
    }));

  const saveFeeTypes = (list) =>
    mutate(Promise.all(list.map((f) => api.put(`/fee-types/${f.id}`, { amount: Number(f.amount), dueDate: Number(f.dueDate) }))));

  const inviteMember = ({ name, email }) => mutate(api.post('/members/invite', { name, email }));

  const verifyEnvironment = (envId, status, reason = '') =>
    mutate(api.post(`/environments/${envId}/verify`, { status, reason: reason || null }));

  const savePlatformConfig = (cfg) => mutate(api.put('/platform-config', cfg));

  return {
    bills, pendingPayments, transactionHistory, households, envVerifications, activeEnvs, announcements,
    activities, auditLogs, members, feeTypes, rtRecap, financeSummary, platformConfig,
    loading, error,
    refresh, reset,
    confirmPayment, rejectPayment, submitResidentPayment, recordCashPayment, generateBills,
    createAnnouncement, createActivity, saveFeeTypes, inviteMember, verifyEnvironment, savePlatformConfig,
  };
});
