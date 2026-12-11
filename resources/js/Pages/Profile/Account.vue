<template>
    <div class="space-y-6 max-w-3xl mx-auto">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Mon Compte</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Gérez vos informations personnelles</p>
        </div>

        <div class="card p-6 space-y-6">
            <!-- Avatar -->
            <div class="flex items-center gap-5">
                <div class="relative">
                    <img
                        :src="previewUrl || profilePictureUrl"
                        :alt="userData.name"
                        class="w-20 h-20 rounded-full object-cover ring-4 ring-primary-100 dark:ring-primary-900/30"
                    />
                </div>
                <div>
                    <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ userData.last_name }} {{ userData.name }}</p>
                    <p class="text-sm text-primary-600 dark:text-primary-400">{{ roleLabel }}</p>
                    <AppImageDrop class="mt-2" :preview="false" label="Changer la photo" hint="PNG, JPG, WebP" @change="onFileChange" />
                </div>
            </div>

            <!-- Form -->
            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <AppInput v-model="form.last_name" label="Prénoms" required :error="form.errors.last_name" />
                    <AppInput v-model="form.name" label="Nom" required :error="form.errors.name" />
                    <AppInput v-model="form.email" label="Email" type="email" required :error="form.errors.email" />
                    <AppInput v-model="form.mobile_number" label="Téléphone" :error="form.errors.mobile_number" />
                    <AppInput v-model="form.address" label="Adresse" :error="form.errors.address" class="sm:col-span-2" />
                </div>

                <div class="flex justify-end pt-2">
                    <AppButton type="submit" :loading="form.processing">Enregistrer les modifications</AppButton>
                </div>
            </form>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { AppButton, AppInput, AppImageDrop } from '@/Components/UI';

interface UserData {
    id: number;
    name: string;
    last_name: string;
    email: string;
    mobile_number?: string;
    address?: string;
    profile_picture?: string;
    user_type: number;
}

const props = defineProps<{
    userData: UserData;
    profilePictureUrl: string;
}>();

const previewUrl = ref<string | null>(null);

const roleLabelMap: Record<number, string> = {
    0: 'Super Admin', 1: 'Administrateur', 2: 'Professeur', 3: 'Apprenant', 4: 'Parent',
};
const roleLabel = computed(() => roleLabelMap[props.userData.user_type] ?? 'Utilisateur');

const updateUrlMap: Record<number, string> = {
    0: '/superadmin/account',
    1: '/admin/account',
    2: '/teacher/account',
    3: '/student/account',
    4: '/parent/account',
};
const updateUrl = computed(() => updateUrlMap[props.userData.user_type] ?? '/admin/account');

const form = useForm({
    name:             props.userData.name,
    last_name:        props.userData.last_name,
    email:            props.userData.email,
    mobile_number:    props.userData.mobile_number ?? '',
    address:          props.userData.address ?? '',
    profile_picture:  null as File | null,
});

const onFileChange = (file: File | null) => {
    form.profile_picture = file as any;
    if (file) previewUrl.value = URL.createObjectURL(file);
};

const submitForm = () => {
    form.post(updateUrl.value, {
        forceFormData: true,
    });
};
</script>
