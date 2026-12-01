<template>
  <div class="min-h-screen bg-[var(--bg)] flex items-center justify-center p-4">
    <div class="w-full max-w-md">
      <!-- Brand -->
      <div class="text-center mb-8">
        <div class="w-14 h-14 rounded-2xl bg-[var(--blue)] flex items-center justify-center text-white font-bold font-heading text-2xl mx-auto mb-4">
          W
        </div>
        <h1 class="font-heading font-bold text-2xl text-[var(--ink)]">WargaKu</h1>
        <p class="text-xs text-[var(--muted)] mt-1">Portal Pengelolaan Lingkungan</p>
      </div>

      <!-- Login Card -->
      <div class="bg-white rounded-2xl border border-[var(--line)] p-6 shadow-sm">
        <h2 class="font-heading font-bold text-lg text-[var(--ink)] mb-6">Masuk</h2>

        <form @submit.prevent="submit" novalidate>
          <div class="space-y-4">
            <div>
              <label for="identifier" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                Email / Username
              </label>
              <input
                id="identifier"
                v-model.trim="identifier"
                type="text"
                autocomplete="username"
                placeholder="nama@wargaku.id atau username"
                class="w-full px-3 py-2.5 rounded-xl border border-[var(--line)] bg-white text-sm text-[var(--ink)] placeholder:text-[var(--muted)] focus:outline-none focus:border-[var(--blue)] focus:ring-2 focus:ring-[var(--blue)]/20"
              />
            </div>

            <div>
              <label for="password" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                Kata Sandi
              </label>
              <div class="relative">
                <input
                  id="password"
                  v-model="password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="current-password"
                  placeholder="Masukkan kata sandi"
                  class="w-full px-3 py-2.5 pr-11 rounded-xl border border-[var(--line)] bg-white text-sm text-[var(--ink)] placeholder:text-[var(--muted)] focus:outline-none focus:border-[var(--blue)] focus:ring-2 focus:ring-[var(--blue)]/20"
                />
                <button
                  type="button"
                  @click="showPassword = !showPassword"
                  class="absolute right-2 top-1/2 -translate-y-1/2 p-1.5 rounded-lg text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] cursor-pointer"
                  :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                >
                  <svg v-if="!showPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                  <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                  </svg>
                </button>
              </div>
            </div>

            <p
              v-if="error"
              class="text-xs text-[var(--danger)] bg-[var(--danger-bg)] border border-[var(--danger)]/30 rounded-lg px-3 py-2"
              role="alert"
            >
              {{ error }}
            </p>

            <button
              type="submit"
              :disabled="loading"
              class="w-full py-2.5 rounded-xl bg-[var(--blue)] text-white text-sm font-semibold hover:opacity-90 transition-opacity cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
            >
              {{ loading ? 'Memeriksa…' : 'Masuk' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Demo accounts -->
      <div class="bg-white rounded-2xl border border-[var(--line)] mt-4 overflow-hidden">
        <button
          type="button"
          @click="showAccounts = !showAccounts"
          class="w-full flex items-center justify-between px-4 py-3 text-xs font-semibold text-[var(--ink)] hover:bg-[var(--surface-2)] cursor-pointer"
          :aria-expanded="showAccounts"
        >
          <span>Akun demo (klik untuk mengisi)</span>
          <svg class="w-4 h-4 text-[var(--muted)] transition-transform" :class="{ 'rotate-180': showAccounts }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </button>
        <div v-if="showAccounts" class="border-t border-[var(--line)] divide-y divide-[var(--line)]">
          <button
            v-for="user in authStore.users"
            :key="user.id"
            type="button"
            @click="fill(user)"
            class="w-full text-left px-4 py-2.5 hover:bg-[var(--tint)] transition-colors cursor-pointer"
          >
            <div class="text-xs font-semibold text-[var(--ink)]">{{ user.roleLabel }}</div>
            <div class="text-[11px] text-[var(--muted)] font-mono mt-0.5">
              {{ user.email }} · {{ user.password }}
            </div>
          </button>
        </div>
      </div>

      <p class="text-[10px] text-center text-[var(--muted)] mt-6">
        Demo tanpa data nyata. Semua pembayaran adalah simulasi.
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const router = useRouter();
const authStore = useAuthStore();

const identifier = ref('');
const password = ref('');
const error = ref('');
const showPassword = ref(false);
const showAccounts = ref(false);
const loading = ref(false);

function fill(user) {
  identifier.value = user.email;
  password.value = user.password;
  error.value = '';
}

function submit() {
  error.value = '';
  if (!identifier.value || !password.value) {
    error.value = 'Email/username dan kata sandi wajib diisi.';
    return;
  }

  loading.value = true;
  const user = authStore.login(identifier.value, password.value);
  loading.value = false;

  if (!user) {
    error.value = 'Email/username atau kata sandi salah.';
    password.value = '';
    return;
  }

  router.push(authStore.getDashboardPath(user.role));
}
</script>
