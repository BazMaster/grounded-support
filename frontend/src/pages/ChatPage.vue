<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { ask, errorText, getStatus, getSuggestions } from '../api'
import type { Citation, PassageLink, Status, Suggestion } from '../api'
import type { Entry } from '../entry'
import ConversationEntry from '../components/ConversationEntry.vue'
import DocumentPanel from '../components/DocumentPanel.vue'
import ModeNotice from '../components/ModeNotice.vue'
import SuggestionList from '../components/SuggestionList.vue'

const status = ref<Status | null>(null)
const statusError = ref('')
const suggestions = ref<Suggestion[]>([])
const suggestionsFailed = ref(false)

const question = ref('')
const questionError = ref('')
const entries = ref<Entry[]>([]) // newest first
const announcement = ref('') // read aloud by screen readers
const busy = computed(() => entries.value.some((entry) => entry.state === 'loading'))

const openSource = ref<{ link: PassageLink; quote: string | null } | null>(null)
let openedFrom: Element | null = null

onMounted(async () => {
  getSuggestions().then(
    (list) => (suggestions.value = list),
    () => (suggestionsFailed.value = true),
  )
  try {
    status.value = await getStatus()
  } catch (error) {
    statusError.value = errorText(error)
  }
})

function submitForm() {
  const text = question.value.trim()
  if (busy.value) return
  if (text.length < 3) {
    questionError.value = 'Write a question of at least 3 characters.'
    return
  }
  question.value = ''
  void addQuestion(text)
}

async function askSuggestion(text: string) {
  if (busy.value) return
  const finished = addQuestion(text)
  // The pressed button may disappear, so move the focus to the new question.
  await nextTick()
  document.getElementById(`question-${entries.value[0]?.id}`)?.focus()
  await finished
}

function addQuestion(text: string) {
  questionError.value = ''
  entries.value.unshift({ id: entries.value.length + 1, question: text, state: 'loading' })
  return load(entries.value[0]!)
}

async function load(entry: Entry) {
  entry.state = 'loading'
  announcement.value = 'Looking in the documents.'
  try {
    const answer = await ask(entry.question)
    entry.answer = answer
    entry.state = 'done'
    announcement.value =
      answer.outcome === 'answer'
        ? `Answer: ${answer.statements.map((statement) => statement.text).join(' ')}`
        : (answer.message ?? 'The reply is ready.')
  } catch (error) {
    entry.error = errorText(error)
    entry.state = 'failed'
    announcement.value = entry.error
  }
}

function showSource(link: PassageLink | Citation) {
  openedFrom = document.activeElement
  openSource.value = { link, quote: 'quote' in link ? link.quote : null }
}

async function closeSource() {
  openSource.value = null
  await nextTick()
  if (openedFrom instanceof HTMLElement) openedFrom.focus()
}
</script>

<template>
  <div class="chat-page" :class="{ 'with-panel': openSource }">
    <div class="chat">
      <h1>Ask the support desk</h1>
      <p class="lead">
        Every statement comes with the passage it was taken from. If the shop's documents do not
        have the answer, the assistant says so.
      </p>

      <ModeNotice v-if="status" :status="status" />
      <p v-if="statusError" class="notice error" role="alert">{{ statusError }}</p>

      <form class="question-form" novalidate @submit.prevent="submitForm">
        <label for="question">Your question</label>
        <div class="question-row">
          <input
            id="question"
            v-model="question"
            maxlength="500"
            autocomplete="off"
            :aria-invalid="questionError !== ''"
            aria-describedby="question-help"
          >
          <button type="submit" class="primary" :aria-disabled="busy">Ask</button>
        </div>
        <p id="question-help" :class="questionError ? 'field-error' : 'hint'">
          {{ questionError || 'Each question stands alone: the assistant does not remember earlier ones.' }}
        </p>
      </form>

      <p class="visually-hidden" aria-live="polite">{{ announcement }}</p>

      <p v-if="suggestionsFailed" class="hint">The suggested questions could not be loaded.</p>
      <!-- The key closes the list once, when the first question is asked. -->
      <details
        v-if="suggestions.length"
        :key="entries.length ? 'closed' : 'open'"
        class="suggestions"
        :open="entries.length === 0"
      >
        <summary>Questions to try</summary>
        <SuggestionList :suggestions="suggestions" :disabled="busy" @ask="askSuggestion" />
      </details>

      <section v-if="entries.length" aria-label="Your questions, newest first">
        <ConversationEntry
          v-for="entry in entries"
          :key="entry.id"
          :entry="entry"
          :suggestions="suggestions"
          :busy="busy"
          @source="showSource"
          @ask="askSuggestion"
          @retry="load(entry)"
        />
      </section>
    </div>

    <DocumentPanel
      v-if="openSource"
      :link="openSource.link"
      :quote="openSource.quote"
      @close="closeSource"
    />
  </div>
</template>
