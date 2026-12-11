<template>
    <div class="min-h-screen w-full flex items-center justify-center p-0 lg:p-6 transition-colors duration-300"
         :style="{ background: isDark ? '#0b0a18' : '#ebe9fb' }">

        <div class="relative w-full lg:max-w-[1440px] lg:min-h-[720px] lg:h-[calc(100vh-3rem)] lg:max-h-[860px] flex overflow-hidden lg:rounded-[2.5rem] shadow-2xl"
             :style="{ background: leftBg }">

            <!-- ═════════ PANNEAU GAUCHE (sombre) ═════════ -->
            <aside class="hidden lg:flex flex-col relative flex-1 overflow-hidden text-white">

                <!-- Fond personnalisé (image / vidéo) si configuré -->
                <div v-if="bgType === 'image' && bgValue" class="absolute inset-0 bg-cover bg-center"
                     :style="{ backgroundImage: `url(${bgValue})` }" />
                <video v-else-if="bgType === 'video' && bgValue" autoplay loop muted playsinline
                       class="absolute inset-0 w-full h-full object-cover">
                    <source :src="bgValue" />
                </video>
                <div class="absolute inset-0" :style="{ background: hasCustomBg ? bgOverlay : defaultOverlay }" />

                <!-- Cercles décoratifs -->
                <div class="absolute left-1/2 top-[26%] -translate-x-1/2 -translate-y-1/2 pointer-events-none">
                    <div class="w-[340px] h-[340px] rounded-full border border-white/10" />
                    <div class="absolute inset-[50px] rounded-full border border-white/10" />
                </div>

                <!-- Marque + pastille -->
                <div class="relative z-10 flex items-center justify-between px-10 pt-9">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 place-items-center overflow-hidden rounded-xl bg-gradient-to-br from-primary-400 to-primary-600 shadow-lg shadow-primary-600/40">
                            <img v-if="logoUrl" :src="logoUrl" alt="" class="h-full w-full object-cover" />
                            <svg v-else class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>
                        </span>
                        <span class="text-[15px] font-semibold tracking-tight text-white">{{ appName }}</span>
                    </div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-medium text-white/90 backdrop-blur">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>Données en temps réel
                    </span>
                </div>

                <h1 class="relative z-10 mt-10 px-10 text-5xl xl:text-[3.4rem] font-bold leading-[1.05] tracking-tight" style="color:#ffffff;">
                    Pilotez votre établissement avec
                    <span class="bg-gradient-to-r from-primary-300 via-fuchsia-300 to-amber-200 bg-clip-text text-transparent">intelligence.</span>
                </h1>
                <p class="relative z-10 mt-5 max-w-md px-10 text-[15px] leading-relaxed" style="color: rgba(255,255,255,0.7);">
                    Notes, bulletins, présences et finances réunis sur une seule plateforme, pour suivre vos élèves au quotidien.
                </p>

                <!-- Slider d'images (géré depuis les paramètres super admin) -->
                <div v-if="slides.length" class="relative z-10 mt-6 flex-1 min-h-0 flex">
                    <LoginSlider :slides="slides" />
                </div>

                <!-- Illustration 3D (repli si aucune image configurée) -->
                <div v-else class="relative z-10 mt-auto flex justify-center items-end flex-1 min-h-0 pb-0">
                    <!-- halo -->
                    <div class="absolute bottom-0 w-[420px] h-[420px] rounded-full blur-3xl opacity-60 pointer-events-none"
                         style="background: radial-gradient(circle, rgba(139,74,227,0.55), transparent 70%);" />
                    <div class="absolute bottom-10 w-[300px] h-[300px] rounded-full pointer-events-none"
                         style="background: linear-gradient(180deg, rgba(139,74,227,0.35), rgba(91,79,212,0.10)); border:1px solid rgba(255,255,255,0.10);" />
                    <img :src="illustration" alt="" draggable="false"
                         class="relative max-h-[430px] w-auto max-w-[78%] object-contain select-none drop-shadow-[0_25px_40px_rgba(0,0,0,0.45)]" />

                    <!-- Pastilles flottantes -->
                    <div class="absolute left-10 bottom-40 rounded-2xl px-3.5 py-2.5 backdrop-blur-md"
                         style="background: rgba(255,255,255,0.10); border:1px solid rgba(255,255,255,0.15);">
                        <div class="text-[10px]" style="color:rgba(255,255,255,0.6);">Présences</div>
                        <div class="text-base font-semibold" style="color:#fff;">94,2 %</div>
                    </div>
                    <div class="absolute right-10 bottom-60 rounded-2xl px-3.5 py-2.5 backdrop-blur-md"
                         style="background: rgba(255,255,255,0.10); border:1px solid rgba(255,255,255,0.15);">
                        <div class="text-[10px]" style="color:rgba(255,255,255,0.6);">Apprenants</div>
                        <div class="text-base font-semibold" style="color:#fff;">1 248</div>
                    </div>
                </div>
                <div class="relative z-10 border-t border-white/10 px-10 py-4 text-xs" style="color: rgba(255,255,255,0.65);">
                    Travail — Discipline — Réussite
                </div>
            </aside>

            <!-- ═════════ PANNEAU DROIT (formulaire) ═════════ -->
            <main class="relative flex flex-col w-full lg:w-[54%] lg:flex-none lg:rounded-l-[2.5rem] transition-colors duration-300"
                  :style="{ background: isDark ? '#2A1450' : '#ffffff', boxShadow: isDark ? '-1px 0 0 rgba(139,74,227,0.25)' : 'none' }">

                <!-- En-tête : logo + bascule thème -->
                <header class="flex items-center justify-between px-8 sm:px-12 pt-8">
                    <div class="flex items-center gap-2.5">
                        <img v-if="logoUrl" :src="logoUrl" alt="Logo" class="w-9 h-9 object-contain" />
                        <span v-else class="w-8 h-8 rounded-full" style="border:5px solid #8B4AE3;border-right-color:#c9c5fb;" />
                        <span class="text-lg font-semibold tracking-tight" :style="{ color: isDark ? '#f3f2ff' : '#1e1b4b' }">
                            {{ appName }}
                        </span>
                    </div>
                    <button @click="toggleDark()" type="button" :title="isDark ? 'Mode clair' : 'Mode sombre'"
                            class="w-9 h-9 rounded-full flex items-center justify-center transition-colors outline-none focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400"
                            :style="toggleBtnStyle">
                        <svg v-if="isDark" class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        <svg v-else class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                        </svg>
                    </button>
                </header>

                <!-- Contenu de la page -->
                <div class="flex-1 flex items-center justify-center px-6 sm:px-10 py-10 overflow-y-auto">
                    <div class="w-full max-w-[30rem]">
                        <slot />
                    </div>
                </div>

                <footer class="px-8 sm:px-12 pb-7 text-xs flex flex-col items-center justify-center gap-1 text-center"
                        :style="{ color: isDark ? '#7c79a8' : '#9b98b8' }">
                    <span>© {{ new Date().getFullYear() }} {{ appName }}</span>
                    <span v-if="bgLabel && bgLabel !== appName" class="opacity-80">{{ bgLabel }}</span>
                </footer>
            </main>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

withDefaults(defineProps<{ illustration?: string }>(), {
    illustration: '/images/login.png',
});
import { usePage } from '@inertiajs/vue3';
import LoginSlider from '@/Components/Shared/LoginSlider.vue';
import { useDark, useToggle } from '@vueuse/core';

const isDark     = useDark();
const toggleDark = useToggle(isDark);

const page    = usePage();
const appName = computed(() => (page.props as any).settings?.school_name || 'School Management System');
const logoUrl = computed(() => (page.props as any).settings?.logo_url ?? null);

const slides   = computed(() => ((page.props as any).loginSlides ?? []) as any[]);

const authBg    = computed(() => (page.props as any).settings?.auth_background ?? null);
const bgType    = computed(() => authBg.value?.type    ?? 'gradient');
const bgValue   = computed(() => authBg.value?.value   ?? null);
const bgLabel   = computed(() => authBg.value?.label   ?? null);
const bgOverlay = computed(() => authBg.value?.overlay ?? 'rgba(0,0,0,0.45)');
const hasCustomBg = computed(() => ['image', 'video'].includes(bgType.value) && !!bgValue.value);

// Panneau sombre teinté de la couleur principale (#8B4AE3)
const leftBg = '#190B2E';
const defaultOverlay =
    'radial-gradient(circle at 30% 20%, rgba(139,74,227,0.28), transparent 55%), ' +
    'radial-gradient(circle at 80% 90%, rgba(91,79,212,0.30), transparent 50%)';


const toggleBtnStyle = computed(() => ({
    background: isDark.value ? 'rgba(139,74,227,0.15)' : 'rgba(139,74,227,0.08)',
    border:     isDark.value ? '1px solid rgba(139,74,227,0.30)' : '1px solid rgba(139,74,227,0.18)',
}));
</script>
