<template>
    <div class="relative z-10 w-full h-full flex flex-col items-center min-h-0"
         @mouseenter="paused = true" @mouseleave="paused = false">
        <!-- Images -->
        <div class="relative flex-1 w-full min-h-0">
            <div class="absolute bottom-0 left-1/2 -translate-x-1/2 w-[420px] h-[420px] rounded-full blur-3xl opacity-60 pointer-events-none"
                 style="background: radial-gradient(circle, rgba(139,74,227,0.55), transparent 70%);" />
            <img v-for="(s, i) in slides" :key="s.id" :src="s.url" :alt="s.title ?? ''" draggable="false"
                 :class="['absolute inset-0 m-auto max-h-full max-w-[84%] object-contain select-none drop-shadow-[0_25px_40px_rgba(0,0,0,0.45)] transition-all duration-[1400ms] ease-out',
                          i === current ? 'opacity-100 translate-y-0 scale-100' : 'opacity-0 translate-y-6 scale-95 pointer-events-none']" />
        </div>

        <!-- Légende + points -->
        <div class="relative w-full px-10 pt-4 pb-8 text-center">
            <Transition mode="out-in" enter-active-class="transition duration-700 ease-out" enter-from-class="opacity-0 translate-y-2"
                        leave-active-class="transition duration-300" leave-to-class="opacity-0">
                <div :key="current" class="min-h-[3.2rem]">
                    <p v-if="active?.title" class="text-lg font-semibold text-white">{{ active.title }}</p>
                    <p v-if="active?.subtitle" class="mt-0.5 text-sm" style="color: rgba(255,255,255,0.65);">{{ active.subtitle }}</p>
                </div>
            </Transition>
            <div v-if="slides.length > 1" class="mt-4 flex items-center justify-center gap-2">
                <button v-for="(s, i) in slides" :key="s.id" type="button" :aria-label="`Image ${i + 1}`"
                        :class="['h-2 rounded-full transition-all duration-500', i === current ? 'w-7 bg-white' : 'w-2 bg-white/35 hover:bg-white/60']"
                        @click="go(i)" />
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

export interface LoginSlide { id: string; title?: string | null; subtitle?: string | null; url: string }

const props = withDefaults(defineProps<{ slides: LoginSlide[]; interval?: number }>(), { interval: 5000 });

const current = ref(0);
const paused = ref(false);
let timer: ReturnType<typeof setInterval> | null = null;

const active = computed(() => props.slides[current.value]);

const go = (i: number) => { current.value = i; };
const next = () => { if (!paused.value && props.slides.length > 1) current.value = (current.value + 1) % props.slides.length; };

const start = () => { stop(); timer = setInterval(next, props.interval); };
const stop = () => { if (timer) clearInterval(timer); timer = null; };

onMounted(() => {
    // Pré-charge les images pour éviter un flash au premier passage
    props.slides.forEach(s => { const i = new Image(); i.src = s.url; });
    start();
});
onBeforeUnmount(stop);
watch(() => props.slides.length, () => { if (current.value >= props.slides.length) current.value = 0; });
</script>
