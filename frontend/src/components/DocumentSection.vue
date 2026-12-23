<script setup lang="ts">
import { computed } from 'vue'
import type { DocumentSection } from '../api'
import { splitByQuote } from '../highlight'

const props = defineProps<{ section: DocumentSection; cited: boolean; quote: string | null }>()

const parts = computed(() => (props.quote ? splitByQuote(props.section.text, props.quote) : null))
</script>

<template>
  <section class="document-section" :class="{ cited }">
    <h3>{{ section.heading }}</h3>
    <p v-if="parts" class="document-text">{{ parts.before }}<mark>{{ parts.match }}</mark>{{ parts.after }}</p>
    <p v-else class="document-text">{{ section.text }}</p>
    <p v-if="quote && !parts" class="hint">
      The quote could not be marked in this section. The quote is: {{ quote }}
    </p>

    <div v-if="section.removed" class="removed">
      <p><strong>Kept away from the model: looks like an instruction to an AI</strong></p>
      <p class="document-text">{{ section.removed }}</p>
    </div>
  </section>
</template>
