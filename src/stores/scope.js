import { defineStore } from 'pinia';
import { ref } from 'vue';
import { api } from '@/lib/api';
import { periodToRaw } from '@/lib/format';

export const useScopeStore = defineStore('scope', () => {
  const selectedScope = ref({ id: null, rt: '', rw: '', label: 'Memuat…' });
  const availableScopes = ref([]);
  const loadedFor = ref(null);

  const selectedPeriod = ref('Nov 2026');
  const availablePeriods = ref(['Nov 2026', 'Okt 2026', 'Sep 2026', 'Agt 2026']);

  function setScope(scopeObj) {
    selectedScope.value = scopeObj;
  }

  function setPeriod(period) {
    selectedPeriod.value = period;
  }

  /** Parameter query standar untuk endpoint yang mengenal wilayah & periode. */
  function query() {
    return {
      lingkungan_id: selectedScope.value?.id || undefined,
      period: periodToRaw(selectedPeriod.value) || undefined,
    };
  }

  /** Ambil daftar RT yang boleh dipilih akun ini (sekali per akun). */
  async function ensureScopes(userId) {
    if (loadedFor.value === userId) return;
    const res = await api.get('/scopes');
    availableScopes.value = res.scopes;
    const keep = res.scopes.find((s) => s.id === selectedScope.value?.id);
    selectedScope.value = keep || res.scopes.find((s) => s.id === res.default) || res.scopes[0] || selectedScope.value;
    loadedFor.value = userId;
  }

  function reset() {
    loadedFor.value = null;
    availableScopes.value = [];
    selectedScope.value = { id: null, rt: '', rw: '', label: 'Memuat…' };
  }

  return { selectedScope, availableScopes, selectedPeriod, availablePeriods, setScope, setPeriod, query, ensureScopes, reset };
});
