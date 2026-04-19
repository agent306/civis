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

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
</script>

<template>
    <Head title="Import Voters" />
    <div class="max-w-lg mx-auto space-y-3">
        <!-- Header -->
        <div>
            <h1 class="text-[14px] font-semibold text-ink-primary">Import Voters</h1>
            <p class="text-[11px] text-ink-tertiary mt-0.5">Upload CSV or Excel files to import voter records</p>
        </div>

        <form @submit.prevent="submit" class="space-y-3">
            <!-- Drop Zone -->
            <div
                @dragover.prevent="dragOver = true"
                @dragleave.prevent="dragOver = false"
                @drop.prevent="handleDrop"
                :class="[
                    'border border-dashed rounded-[4px] p-6 text-center transition-colors cursor-pointer',
                    dragOver ? 'border-accent bg-accent-muted' : 'border-border-emphasis hover:border-ink-muted',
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
                <div class="space-y-2">
                    <div class="inline-flex items-center justify-center w-10 h-10 rounded-[4px] bg-surface-elevated border border-border-default">
                        <FileSpreadsheet v-if="fileName" class="w-5 h-5 text-accent" />
                        <Upload v-else class="w-5 h-5 text-ink-tertiary" />
                    </div>
                    <div>
                        <p v-if="fileName" class="text-[13px] font-medium text-ink-primary font-mono">{{ fileName }}</p>
                        <p v-if="fileName && form.file" class="text-[10px] text-ink-muted font-mono mt-0.5">
                            {{ formatFileSize(form.file.size) }}
                        </p>
                        <p v-if="!fileName" class="text-[12px] text-ink-secondary">
                            Drop a file here or <span class="text-accent">browse</span>
                        </p>
                        <p class="text-[10px] text-ink-muted mt-1">CSV, XLSX, XLS — max 50MB</p>
                    </div>
                </div>
            </div>

            <!-- Error -->
            <div v-if="form.errors.file" class="flex items-center gap-2 text-[12px] text-destructive px-1">
                <AlertCircle class="w-3.5 h-3.5 shrink-0" />
                {{ form.errors.file }}
            </div>

            <!-- Submit -->
            <button
                type="submit"
                :disabled="!form.file || form.processing"
                :class="[
                    'w-full py-2.5 rounded-[4px] font-medium text-[13px] transition-colors min-h-[44px]',
                    form.file && !form.processing
                        ? 'bg-accent text-surface-base hover:bg-accent-hover active:scale-[0.99]'
                        : 'bg-surface-elevated text-ink-muted cursor-not-allowed',
                ]"
            >
                {{ form.processing ? 'Importing...' : 'Import File' }}
            </button>
        </form>
    </div>
</template>
