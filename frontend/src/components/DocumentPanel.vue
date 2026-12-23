<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue'
import { errorText, getDocument } from '../api'
import type { PassageLink, SourceDocument } from '../api'
import DocumentSection from './DocumentSection.vue'

const props = defineProps<{ link: PassageLink; quote: string | null }>()
defineEmits<{ close: [] }>()

const source = ref<SourceDocument | null>(null)
const error = ref('')
const heading = ref<HTMLElement | null>(null)
const body = ref<HTMLElement | null>(null)

async function show() {
  const slug = props.link.document
  error.value = ''
  if (source.value?.slug !== slug) {
    source.value = null
    try {
      const loaded = await getDocument(slug)
      if (props.link.document !== slug) return // another document was opened meanwhile
      source.value = loaded
    } catch (reason) {
      if (props.link.document === slug) error.value = errorText(reason)
      return
    }
  }
  await nextTick()
  const target = body.value?.querySelector('mark') ?? body.value?.querySelector('.cited')
  target?.scrollIntoView({ block: 'nearest' })
}

onMounted(() => {
  heading.value?.focus({ preventScroll: true })
  void show()
})
watch(() => [props.link, props.quote], () => {
  heading.value?.focus({ preventScroll: true })
  void show()
})
</script>

<template>
  <aside class="document-panel" aria-labelledby="document-title" @keydown.esc="$emit('close')">
    <header>
      <h2 id="document-title" ref="heading" tabindex="-1">{{ link.title }}</h2>
      <button type="button" @click="$emit('close')">Close</button>
    </header>

    <!-- The keyboard can scroll this area, so it takes focus. -->
    <div ref="body" class="document-body" tabindex="0" role="group" aria-label="Document text">
      <div v-if="error" class="notice error" role="alert">
        <p>{{ error }}</p>
        <button type="button" @click="show">Try again</button>
      </div>
      <p v-else-if="!source" class="loading" role="status">Opening the document.</p>
      <template v-else>
        <p v-if="source.note" class="hint">{{ source.note }}</p>
        <DocumentSection
          v-for="section in source.sections"
          :key="section.passage"
          :section="section"
          :cited="section.passage === link.passage"
          :quote="section.passage === link.passage ? quote : null"
        />
      </template>
    </div>
  </aside>
</template>
