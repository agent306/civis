<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Upload, FileSpreadsheet, AlertCircle } from 'lucide-vue-next';
import { ref } from 'vue';

defineOptions({ layout: AppLayout });

const form = useForm({
    file: null as File | null,
});

const dragOver = ref(false);
const fileName = ref('');

function handleFileChange(event: Event) {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (file) {
        form.file = file;
        fileName.value = file.name;
    }
}

function handleDrop(event: DragEvent) {
    dragOver.value = false;
    const file = event.dataTransfer?.files?.[0];
    if (file) {
        form.file = file;
        fileName.value = file.name;
    }
}

function submit() {
    if (!form.file) return;
    form.post('/import', {
        forceFormData: true,
    });
}
</script>

<template>
    <Head title="Import Voters" />
    <div class="space-y-6">
        <h1 class="text-lg font-semibold text-ink-primary">Import Voters</h1>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Drop Zone -->
            <div
                @dragover.prevent="dragOver = true"
                @dragleave.prevent="dragOver = false"
                @drop.prevent="handleDrop"
                :class="[
                    'border-2 border-dashed rounded-xl p-8 text-center transition-all cursor-pointer',
                    dragOver ? 'border-accent bg-accent/5' : 'border-border-default hover:border-border-emphasis',
                    form.errors.file ? 'border-destructive' : '',
                ]"
                @click="($refs.fileInput as HTMLInputElement)?.click()"
            >
                <input
                    ref="fileInput"
                    type="file"
                    accept=".csv,.xlsx,.xls"
                    @change="handleFileChange"
                    class="hidden"
                />
                <div class="space-y-3">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-surface-elevated">
                        <FileSpreadsheet v-if="fileName" class="w-6 h-6 text-accent" />
                        <Upload v-else class="w-6 h-6 text-ink-tertiary" />
                    </div>
                    <div>
                        <p v-if="fileName" class="text-sm font-medium text-ink-primary">{{ fileName }}</p>
                        <p v-else class="text-sm text-ink-secondary">
                            Drop a file here or <span class="text-accent">browse</span>
                        </p>
                        <p class="text-xs text-ink-muted mt-1">Supports CSV, XLSX, XLS (max 50MB)</p>
                    </div>
                </div>
            </div>

            <div v-if="form.errors.file" class="flex items-center gap-2 text-sm text-destructive">
                <AlertCircle class="w-4 h-4" />
                {{ form.errors.file }}
            </div>

            <button
                type="submit"
                :disabled="!form.file || form.processing"
                :class="[
                    'w-full py-3.5 rounded-xl font-medium text-sm transition-all min-h-[44px]',
                    form.file && !form.processing
                        ? 'bg-accent text-surface-base hover:bg-accent-hover active:scale-[0.98]'
                        : 'bg-surface-elevated text-ink-muted cursor-not-allowed',
                ]"
            >
                {{ form.processing ? 'Importing...' : 'Import File' }}
            </button>
        </form>
    </div>
</template>
