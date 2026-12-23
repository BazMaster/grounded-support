<script setup lang="ts">
import { nextTick, ref, useId } from 'vue'
import { errorText, handOff } from '../api'

const props = defineProps<{ question: string }>()

const id = useId()
const note = ref('')
const sending = ref(false)
const error = ref('')
const reference = ref('')
const confirmation = ref<HTMLElement | null>(null)

async function send() {
  if (sending.value) return
  sending.value = true
  error.value = ''
  try {
    reference.value = await handOff(props.question, note.value.trim())
    // The form is gone now, so move the focus to the result.
    await nextTick()
    confirmation.value?.focus()
  } catch (reason) {
    error.value = errorText(reason)
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <p v-if="reference" ref="confirmation" class="notice" tabindex="-1">
    Your question is saved for a person. Reference: <strong>{{ reference }}</strong>.
    The shop is invented, so nobody will write back.
  </p>
  <form v-else class="handoff" @submit.prevent="send">
    <label :for="id">Note for the person (optional)</label>
    <textarea :id="id" v-model="note" rows="2" maxlength="1000" :aria-describedby="`${id}-help`" />
    <p :id="`${id}-help`" class="hint">Your question is sent along. Do not write personal data.</p>
    <p v-if="error" class="field-error" role="alert">{{ error }}</p>
    <button type="submit" :aria-disabled="sending">
      {{ sending ? 'Sending' : 'Pass to a person' }}
    </button>
  </form>
</template>
