<template>
    <div class="space-y-6">
        <PageHeader title="Rapport de Présences" subtitle="Historique des Présences des apprenants" color="cyan">
            <template #icon>
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </template>
        </PageHeader>

        <div class="card overflow-hidden">
            <DataTable
                :columns="columns"
                :rows="attendance.data"
                row-key="id"
                export-filename="rapport-presences"
                :actions="tableActions"
                @action="handleAction"
            >
                <template #cell-student_name="{ row }">
                    {{ row.student_last_name }} {{ row.student_name }}
                </template>
                <template #cell-attendance_type="{ row }">
                    <AppBadge :variant="typeVariant(row.attendance_type as string | number)">
                        {{ typeLabel(row.attendance_type as string | number) }}
                    </AppBadge>
                </template>
                <template #cell-attendance_date="{ row }">
                    <span class="text-xs text-gray-500">{{ formatDate(row.attendance_date as string) }}</span>
                </template>
                <template #cell-created_at="{ row }">
                    <span class="text-xs text-gray-400">{{ formatDate(row.created_at as string) }}</span>
                </template>
            </DataTable>
        </div>

        <!-- Modal de confirmation de suppression -->
        <AppModal :model-value="confirmDelete.show" @update:model-value="v => !v && (confirmDelete.show = false)" title="Supprimer la présence" size="sm">
            <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                Cette action supprimera la présence de <strong>{{ confirmDelete.studentName }}</strong>
                du <strong>{{ confirmDelete.date }}</strong>.
                Vous pourrez ensuite la recréer depuis la saisie.
            </p>
            <template #footer>
                <AppButton variant="close" @click="confirmDelete.show = false">Annuler</AppButton>
                <AppButton variant="danger" :loading="deleting" @click="doDelete">Supprimer</AppButton>
            </template>
        </AppModal>
    </div>
</template>

<script setup lang="ts">
import { fmtDate } from '@/Utils/dateFormat';
import { ref, computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { PageHeader, AppBadge, DataTable, AppModal, AppButton } from '@/Components/UI';
import { useCan } from '@/Composables/useCan';

const { can } = useCan();

interface AttendanceRecord {
    id: number;
    student_name: string;
    student_last_name: string;
    class_name: string;
    attendance_type: string;
    attendance_date: string;
    created_at: string;
}

defineProps<{
    classes: { id: number; name: string }[];
    attendance: {
        data: AttendanceRecord[];
        total: number;
        from: number;
        to: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
}>();

const columns = [
    { key: 'student_name',    label: 'Apprenant' },
    { key: 'class_name',      label: 'Classe' },
    { key: 'attendance_type', label: 'Statut', exportFormat: (v: unknown) => {
        const legacyMap: Record<string, string> = { '1': 'present', '2': 'late', '3': 'absent', '4': 'half_day', '0': 'present' };
        const normalized = legacyMap[String(v ?? '').trim()] ?? String(v ?? '').trim();
        return { present: 'Présent', late: 'En retard', absent: 'Absent', half_day: 'Demi-journée' }[normalized] ?? String(v ?? '—');
    } },
    { key: 'attendance_date', label: 'Date de présence' },
    { key: 'created_at',      label: 'Créé le' },
];

const tableActions = computed(() => can('action.attendance.save') ? [
    {
        key: 'delete',
        label: 'Supprimer',
        icon: `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                       d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
               </svg>`,
        variant: 'danger' as const,
    },
] : []);

// ── Suppression ───────────────────────────────────────────────────────────────
const deleting = ref(false);
const confirmDelete = reactive({
    show:        false,
    id:          0,
    studentName: '',
    date:        '',
});

const handleAction = (key: string, row: Record<string, unknown>) => {
    if (key === 'delete') {
        confirmDelete.id          = row.id as number;
        confirmDelete.studentName = `${row.student_last_name} ${row.student_name}`;
        confirmDelete.date        = formatDate(row.attendance_date as string);
        confirmDelete.show        = true;
    }
};

const doDelete = async () => {
    deleting.value = true;
    const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
    try {
        const res = await fetch(`/admin/attendance/delete/${confirmDelete.id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        const data = await res.json();
        if (data.success) {
            confirmDelete.show = false;
            // Recharger la page pour rafraîchir le tableau
            router.reload({ only: ['attendance'] });
        }
    } finally {
        deleting.value = false;
    }
};

// ── Helpers ───────────────────────────────────────────────────────────────────
const normalizeType = (type: string | number): string => {
    const legacyMap: Record<string, string> = {
        '1': 'present', '2': 'late', '3': 'absent', '4': 'half_day', '0': 'present',
    };
    const str = String(type ?? '').trim();
    return legacyMap[str] ?? str;
};

const typeLabel = (type: string | number) => ({
    present:  'Présent',
    late:     'En retard',
    absent:   'Absent',
    half_day: 'Demi-journée',
}[normalizeType(type)] ?? String(type));

const typeVariant = (type: string | number): 'success' | 'warning' | 'danger' | 'info' => ({
    present:  'success',
    late:     'warning',
    absent:   'danger',
    half_day: 'info',
}[normalizeType(type)] as any ?? 'gray');

const formatDate = fmtDate;
</script>
