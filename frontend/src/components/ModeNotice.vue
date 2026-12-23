<script setup lang="ts">
import type { Status } from '../api'

defineProps<{ status: Status }>()
</script>

<template>
  <p v-if="status.mode === 'recorded'" class="notice recorded" data-test="recorded-notice">
    <strong>Recorded answers.</strong>
    You see recorded answers of a local model ({{ status.model }}). The model does not run now, so
    only questions that were recorded have an answer.
  </p>
  <p v-else class="hint">
    Live answers from {{ status.model }} ({{ status.provider }}, {{ status.paid ? 'paid' : 'free' }}).
  </p>
</template>
