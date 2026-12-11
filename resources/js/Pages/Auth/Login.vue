<template>
    <GuestLayout>

        <!-- Pastille sécurité -->
        <span class="mb-5 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium"
              :style="{ background: isDark ? 'rgba(16,185,129,0.12)' : '#ecfdf5', color: isDark ? '#6ee7b7' : '#047857', border: isDark ? '1px solid rgba(16,185,129,0.25)' : '1px solid #a7f3d0' }">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            Connexion sécurisée
        </span>

        <!-- En-tête -->
        <div class="mb-7">
            <h2 class="mb-2 text-4xl font-bold tracking-tight transition-colors duration-300"
                :style="{ color: isDark ? '#f3f2ff' : '#1e1b4b' }">
                Bon retour parmi nous
            </h2>
            <p class="text-sm transition-colors duration-300"
               :style="{ color: isDark ? '#9d96f5' : '#7c79a8' }">
                Choisissez votre profil puis connectez-vous à votre espace.
            </p>
        </div>

        <!-- Onglets de rôle -->
        <div role="tablist" aria-label="Rôle de connexion"
             class="mb-6 grid grid-cols-5 gap-1 rounded-2xl p-1 transition-colors duration-300"
             :style="{ background: isDark ? 'rgba(139,74,227,0.12)' : '#f1f0fd' }">
            <button v-for="r in roles" :key="r.value" type="button" role="tab"
                    :aria-selected="form.role === r.value" :data-role="r.value"
                    @click="form.role = r.value"
                    class="flex flex-col items-center gap-1 rounded-xl px-1 py-2 text-[11px] font-semibold transition-all duration-200 outline-none focus-visible:ring-2 focus-visible:ring-primary-400"
                    :style="tabStyle(form.role === r.value)">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" v-html="r.icon"></svg>
                <span class="truncate">{{ r.label }}</span>
            </button>
        </div>

        <!-- Alerte erreur flash -->
        <AppAlert v-if="flash.error" variant="danger" :message="flash.error" class="mb-5" />

        <!-- Formulaire email + mot de passe -->
        <form @submit.prevent="submit" class="space-y-4">

            <!-- Email -->
            <div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-4 h-4" :style="{ color: isDark ? '#8B4AE3' : '#9d96f5' }"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <input
                        v-model="form.email"
                        type="email"
                        placeholder="Adresse e-mail"
                        required
                        autocomplete="email"
                        class="w-full pl-11 pr-4 py-3.5 rounded-2xl text-sm outline-none transition-all duration-200 focus:ring-2 focus:ring-violet-500"
                        :class="form.errors.email ? 'ring-2 ring-red-500' : ''"
                        :style="inputStyle"
                    />
                </div>
                <p v-if="form.errors.email" class="mt-1 text-xs text-red-500">{{ form.errors.email }}</p>
            </div>

            <!-- Mot de passe -->
            <div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-4 h-4" :style="{ color: isDark ? '#8B4AE3' : '#9d96f5' }"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                    </div>
                    <input
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        placeholder="Mot de passe"
                        required
                        autocomplete="current-password"
                        class="w-full pl-11 pr-12 py-3.5 rounded-2xl text-sm outline-none transition-all duration-200 focus:ring-2 focus:ring-violet-500"
                        :class="form.errors.password ? 'ring-2 ring-red-500' : ''"
                        :style="inputStyle"
                    />
                    <button type="button"
                            @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center transition-colors"
                            :style="{ color: isDark ? '#9d96f5' : '#8B4AE3' }">
                        <svg v-if="showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
                <p v-if="form.errors.password" class="mt-1 text-xs text-red-500">{{ form.errors.password }}</p>
            </div>

            <!-- Rester connecté + mot de passe oublié -->
            <div class="flex items-center justify-between">
                <label class="flex cursor-pointer items-center gap-2 text-sm" :style="{ color: isDark ? '#c4c0f5' : '#4b4876' }">
                    <input v-model="form.remember" type="checkbox" class="peer sr-only" />
                    <span class="relative h-5 w-9 rounded-full bg-gray-300 transition-colors peer-checked:bg-primary-600 peer-focus-visible:ring-2 peer-focus-visible:ring-primary-400 after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                    Rester connecté
                </label>
                <a href="/forgot_password" class="text-sm font-semibold hover:opacity-80" style="color:#8B4AE3;">Mot de passe oublié ?</a>
            </div>

            <!-- Bouton connexion -->
            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3.5 px-4 rounded-2xl font-bold text-sm text-white transition-all duration-200 mt-2 flex items-center justify-center gap-2 hover:opacity-90 active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed"
                style="background: linear-gradient(135deg,#8f89f6 0%,#8B4AE3 45%,#5b4fd4 100%); box-shadow: 0 8px 24px rgba(139,74,227,0.40);"
            >
                <svg v-if="form.processing" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                <span>{{ form.processing ? 'Connexion en cours...' : currentRole.cta }}</span>
                <svg v-if="!form.processing" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </button>
        </form>

        <!-- Séparateur + connexion sociale -->
        <!-- Séparateur -->
        <div class="flex items-center gap-3 mt-6 mb-4">
            <div class="flex-1 h-px transition-colors duration-300"
                 :style="{ background: isDark ? '#4c1d95' : '#e0ddfc' }"/>
            <span class="text-xs font-medium px-2 transition-colors duration-300"
                  :style="{ color: isDark ? '#9d96f5' : '#8B4AE3' }">
                ou continuer avec
            </span>
            <div class="flex-1 h-px transition-colors duration-300"
                 :style="{ background: isDark ? '#4c1d95' : '#e0ddfc' }"/>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <a href="/auth/google" class="flex items-center justify-center gap-2 rounded-2xl py-3 text-sm font-medium transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400" :style="socialIconStyle">
                <svg class="h-5 w-5" viewBox="0 0 24 24">
                    <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                    <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                    <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                    <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                </svg>
                <span :style="{ color: isDark ? '#ede9fe' : '#1e1b4b' }">Google</span>
            </a>
            <a href="/auth/facebook" class="flex items-center justify-center gap-2 rounded-2xl py-3 text-sm font-medium transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-400" :style="socialIconStyle">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="#1877F2"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                <span :style="{ color: isDark ? '#ede9fe' : '#1e1b4b' }">Facebook</span>
            </a>
        </div>

        <!-- Information sécurité -->
        <div class="mt-6 flex items-start gap-3 rounded-2xl p-4 text-xs leading-relaxed"
             :style="{ background: isDark ? 'rgba(139,74,227,0.08)' : '#faf8ff', border: isDark ? '1px solid rgba(139,74,227,0.2)' : '1px solid #ede9fe', color: isDark ? '#c4c0f5' : '#5b5880' }">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/></svg>
            <div>
                <p class="mb-0.5 text-[13px] font-semibold" :style="{ color: isDark ? '#f3f2ff' : '#1e1b4b' }">Les données de vos élèves sont protégées</p>
                Connexion chiffrée, mots de passe hachés, sessions chiffrées et limitation des tentatives de connexion.
            </div>
        </div>

    </GuestLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { useDark } from '@vueuse/core';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { AppAlert } from '@/Components/UI';
import type { PageProps } from '@/types';

defineOptions({ layout: null });

const isDark = useDark();
const page   = usePage<PageProps>();
const flash  = computed(() => page.props.flash);
const showPassword = ref(false);

const ICON = {
    shield: '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
    school: '<path d="m4 6 8-4 8 4"/><path d="M18 10v11M6 10v11M2 21h20M10 21v-5h4v5"/>',
    screen: '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
    people: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
    cap: '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
};
const roles = [
    { value: 'super_admin', label: 'Administration', icon: ICON.shield, cta: "Se connecter à l'Administration" },
    { value: 'admin',       label: 'École',          icon: ICON.school, cta: "Se connecter à l'École" },
    { value: 'teacher',     label: 'Enseignant',     icon: ICON.screen, cta: 'Se connecter en tant qu\'Enseignant' },
    { value: 'parent',      label: 'Parent',         icon: ICON.people, cta: 'Se connecter en tant que Parent' },
    { value: 'student',     label: 'Apprenant',      icon: ICON.cap,    cta: 'Se connecter en tant qu\'Apprenant' },
];

const form = useForm({ email: '', password: '', role: 'admin', remember: false });
const currentRole = computed(() => roles.find(r => r.value === form.role) ?? roles[1]);

const tabStyle = (active: boolean) => active
    ? { background: isDark.value ? '#8B4AE3' : '#8B4AE3', color: '#ffffff', boxShadow: '0 6px 16px rgba(139,74,227,0.35)' }
    : { background: 'transparent', color: isDark.value ? '#a9a6d8' : '#6b6894' };
const submit = () => {
    form.post('/login', { onFinish: () => form.reset('password') });
};

// Input adaptatif — violet cohérent avec le reste de l'app
const inputStyle = computed(() => ({
    background: isDark.value ? 'rgba(139,74,227,0.10)' : '#ffffff',
    color:      isDark.value ? '#ede9fe'                : '#1e1b4b',
    border:     isDark.value ? '1px solid rgba(139,74,227,0.22)' : '1px solid #ddd6fe',
}));

// Icônes sociales rondes — cercle subtil violet
const socialIconStyle = computed(() => ({
    background: isDark.value ? 'rgba(139,74,227,0.10)' : '#faf8ff',
    border:     isDark.value ? '1px solid rgba(139,74,227,0.18)' : '1px solid #e9d5ff',
    boxShadow:  isDark.value ? 'none' : '0 1px 4px rgba(139,74,227,0.07)',
}));
</script>
