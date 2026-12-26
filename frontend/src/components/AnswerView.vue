<script setup lang="ts">
import { computed, ref } from 'vue'
import type { Answer, PassageLink, Suggestion } from '../api'
import { seconds } from '../format'
import HandoffForm from './HandoffForm.vue'

const props = defineProps<{ answer: Answer; suggestions: Suggestion[]; busy: boolean }>()
defineEmits<{ source: [link: PassageLink]; ask: [question: string] }>()

// Statements that use the same quote share one number.
const sourceKeys = computed(() => [
  ...new Set(props.answer.statements.map(({ citation }) => citation.passage + '\n' + citation.quote)),
])
const numbered = computed(() =>
  props.answer.statements.map((statement) => ({
    ...statement,
    number: sourceKeys.value.indexOf(statement.citation.passage + '\n' + statement.citation.quote) + 1,
  })),
)

const otherQuestions = computed(() =>
  props.suggestions.filter((suggestion) => suggestion.type === 'normal').slice(0, 3),
)

const copyStatus = ref('')

async function copyAnswer() {
  copyStatus.value = ''
  const statements = numbered.value.map((statement) => `${statement.text} [${statement.number}]`)
  const sources = new Map<number, string>()
  for (const statement of numbered.value) {
    sources.set(statement.number, `${statement.citation.title}: ${statement.citation.heading}`)
  }
  const text = [
    ...statements,
    '',
    'Sources',
    ...Array.from(sources, ([number, title]) => `[${number}] ${title}`),
  ].join('\n')

  try {
    await navigator.clipboard.writeText(text)
    copyStatus.value = 'Answer copied.'
  } catch {
    copyStatus.value = 'Could not copy the answer.'
  }
}
</script>

<template>
  <ul v-if="answer.outcome === 'answer'" class="statements">
    <li v-for="(statement, index) in numbered" :key="index">
      <p>{{ statement.text }}</p>
      <button type="button" class="source" @click="$emit('source', statement.citation)">
        <span class="visually-hidden">Source </span>
        <span class="source-number">{{ statement.number }}</span>
        {{ statement.citation.title }}: {{ statement.citation.heading }}
      </button>
    </li>
  </ul>

  <template v-else>
    <p v-if="answer.outcome === 'not_recorded'">
      <strong>There is no recorded answer for this question.</strong>
      This demo replays stored answers and does not run a model.
    </p>
    <p v-else-if="answer.message">{{ answer.message }}</p>

    <div v-if="answer.options.length" class="options">
      <p v-if="answer.outcome === 'not_recorded'">These passages have similar words:</p>
      <ul>
        <li v-for="option in answer.options" :key="option.passage">
          <button type="button" class="source" @click="$emit('source', option)">
            {{ option.title }}: {{ option.heading }}
          </button>
        </li>
      </ul>
    </div>

    <div v-if="answer.outcome === 'not_recorded' && otherQuestions.length">
      <p>These questions have a recorded answer:</p>
      <ul class="plain-list">
        <li v-for="suggestion in otherQuestions" :key="suggestion.question">
          <button
            type="button"
            class="suggestion"
            :disabled="busy"
            @click="$emit('ask', suggestion.question)"
          >
            {{ suggestion.question }}
          </button>
        </li>
      </ul>
    </div>
  </template>

  <div v-if="answer.outcome === 'answer'">
    <button type="button" class="copy" @click="copyAnswer">Copy</button>
    <span role="status">{{ copyStatus }}</span>
  </div>

  <HandoffForm v-if="answer.handoff" :question="answer.question" />

  <p v-if="answer.outcome !== 'not_recorded'" class="origin">
    <template v-if="answer.duration_ms === null">No model was called for this reply.</template>
    <template v-else-if="answer.recorded">
      <span class="stamp">Recorded</span>
      {{ answer.model }}, took {{ seconds(answer.duration_ms) }} when it was recorded
    </template>
    <template v-else>{{ answer.model }}, {{ seconds(answer.duration_ms) }}</template>
  </p>
</template>
