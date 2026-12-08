<script setup lang="ts">
import { ref } from 'vue';

defineProps<{
    id: string;
    name: string;
    autocomplete: string;
    modelValue: string;
    minlength?: number;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const visible = ref(false);

function updateValue(event: Event): void {
    if (event.target instanceof HTMLInputElement) {
        emit('update:modelValue', event.target.value);
    }
}
</script>

<template>
    <div class="auth-password">
        <input
            :id="id"
            :name="name"
            :type="visible ? 'text' : 'password'"
            :autocomplete="autocomplete"
            :minlength="minlength"
            :value="modelValue"
            required
            @input="updateValue"
        >
        <button
            class="auth-password-toggle"
            type="button"
            :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            :aria-controls="id"
            :aria-pressed="visible"
            @click="visible = !visible"
        >
            <svg v-if="!visible" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg v-else viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 3l18 18"></path>
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a14.7 14.7 0 0 1-3.1 3.8"></path>
                <path d="M6.6 6.6C3.9 8.3 2 12 2 12s3.6 7 10 7c1.1 0 2.1-.2 3-.5"></path>
            </svg>
        </button>
    </div>
</template>
