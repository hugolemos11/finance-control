<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="custom-btn custom-btn-secondary w-full"
    >
        <slot />
    </button>
</template>
