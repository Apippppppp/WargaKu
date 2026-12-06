<template>
  <DashboardLayout>
    <div class="mb-6">
      <h1 class="font-heading font-bold text-2xl sm:text-[28px] text-[var(--ink)]">Lingkungan Aktif</h1>
      <p class="text-xs text-[var(--muted)] mt-1">Daftar lingkungan yang telah terverifikasi</p>
    </div>

    <DataTable :columns="columns" :items="activeEnvs" :searchable="true" search-placeholder="Cari lingkungan...">
      <template #empty><p>Belum ada lingkungan aktif.</p></template>
      <template #col-status="{ value }"><StatusChip :status="value" type="org" /></template>
    </DataTable>
  </DashboardLayout>
</template>

<script setup>
import { computed } from 'vue';
import { useDataStore } from '@/stores/data';
import DashboardLayout from '@/components/layout/DashboardLayout.vue';
import DataTable from '@/components/ui/DataTable.vue';
import StatusChip from '@/components/common/StatusChip.vue';

const dataStore = useDataStore();

const activeEnvs = computed(() => dataStore.activeEnvs);

const columns = [
  { key: 'name', label: 'Nama Lingkungan' },
  { key: 'type', label: 'Jenis' },
  { key: 'totalHouses', label: 'Rumah', align: 'right' },
  { key: 'registeredDate', label: 'Tgl Daftar' },
  { key: 'status', label: 'Status', type: 'status' },
];
</script>