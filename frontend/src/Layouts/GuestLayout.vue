<script setup lang="ts">
defineProps<{
    title?: string;
}>();
</script>

<template>
    <div class="min-h-screen flex flex-col justify-center items-center bg-slate-100 px-4 py-8">
        <div class="w-full max-w-md bg-white rounded-xl shadow-sm border border-slate-200 p-8">
            <div class="mb-6 text-center">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ title ?? 'Fitness King Moonwalk' }}
                </h1>
                <p class="mt-1 text-xs text-slate-500">
                    324 Stafford St., Moonwalk Village, Parañaque · (02) 834 9117
                </p>
            </div>
            <slot />
        </div>
    </div>
</template>
