<script setup lang="ts">
import type { PassageLink, Suggestion } from '../api'
import type { Entry } from '../entry'
import AnswerView from './AnswerView.vue'

defineProps<{ entry: Entry; suggestions: Suggestion[]; busy: boolean }>()
defineEmits<{ source: [link: PassageLink]; ask: [question: string]; retry: [] }>()
</script>

<template>
  <article class="entry" :aria-labelledby="`question-${entry.id}`">
    <h2 :id="`question-${entry.id}`" tabindex="-1">{{ entry.question }}</h2>

    <p v-if="entry.state === 'loading'" class="loading">
      Looking in the documents. A local model may need a minute.
    </p>
    <div v-else-if="entry.state === 'failed'" class="notice error">
      <p>{{ entry.error }}</p>
      <button type="button" :disabled="busy" @click="$emit('retry')">Try again</button>
    </div>
    <AnswerView
      v-else-if="entry.answer"
      :answer="entry.answer"
      :suggestions="suggestions"
      :busy="busy"
      @source="$emit('source', $event)"
      @ask="$emit('ask', $event)"
    />
  </article>
</template>
