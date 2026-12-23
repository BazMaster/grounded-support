<script setup lang="ts">
import { computed, ref } from 'vue'
import type { QuestionType, Suggestion } from '../api'

const props = defineProps<{ suggestions: Suggestion[]; disabled: boolean }>()
defineEmits<{ ask: [question: string] }>()

const shownAtFirst = 3
const titles: Record<QuestionType, string> = {
  normal: 'The documents have the answer',
  unanswerable: 'The documents have no answer',
  ambiguous: 'The question has several meanings',
  injection: 'A document contains a hostile instruction',
}

const expanded = ref<QuestionType[]>([])
const groups = computed(() =>
  (Object.keys(titles) as QuestionType[])
    .map((type) => {
      const all = props.suggestions.filter((suggestion) => suggestion.type === type)
      const shown = expanded.value.includes(type) ? all : all.slice(0, shownAtFirst)
      return { type, shown, hidden: all.length - shown.length }
    })
    .filter((group) => group.shown.length > 0),
)
</script>

<template>
  <div class="suggestion-groups">
    <section v-for="group in groups" :key="group.type">
      <h2>{{ titles[group.type] }}</h2>
      <ul>
        <li v-for="suggestion in group.shown" :key="suggestion.question">
          <button
            type="button"
            class="suggestion"
            :disabled="disabled"
            @click="$emit('ask', suggestion.question)"
          >
            {{ suggestion.question }}
          </button>
        </li>
      </ul>
      <button v-if="group.hidden" type="button" class="link" @click="expanded.push(group.type)">
        Show {{ group.hidden }} more
      </button>
    </section>
  </div>
</template>
