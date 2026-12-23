<script setup lang="ts">
import type { Failure } from '../api'

defineProps<{ failures: Failure[] }>()
</script>

<template>
  <p v-if="failures.length === 0">
    No failures on these questions. That does not mean that it never fails.
  </p>
  <ul v-else class="failures">
    <li v-for="failure in failures" :key="failure.id">
      <p><strong>{{ failure.question }}</strong></p>
      <p>{{ failure.reason }}</p>
      <p class="hint">
        {{ failure.id }}, {{ failure.type }}. Expected: {{ failure.expected }}. Got: {{ failure.outcome }}.
      </p>
    </li>
  </ul>
</template>
