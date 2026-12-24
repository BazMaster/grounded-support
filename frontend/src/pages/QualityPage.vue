<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { ApiError, errorText, getQuality, getQualityHistory } from '../api'
import type { QualityReport } from '../api'
import FailureList from '../components/FailureList.vue'
import RetrievalTable from '../components/RetrievalTable.vue'
import VersionTable from '../components/VersionTable.vue'

const report = ref<QualityReport | null>(null)
const history = ref<QualityReport | null>(null)
const error = ref('')
const noReport = ref(false)
const current = computed(() => report.value?.versions.find((version) => version.current))

async function load() {
  error.value = ''
  try {
    report.value = await getQuality()
  } catch (reason) {
    if (reason instanceof ApiError && reason.status === 404) noReport.value = true
    else error.value = errorText(reason)
  }
}

// The page is useful without the history, so its failure is not shown as an error.
async function loadHistory() {
  history.value = await getQualityHistory().catch(() => null)
}
onMounted(() => {
  void load()
  void loadHistory()
})
</script>

<template>
  <div class="quality-page">
    <h1>Measured quality</h1>

    <div v-if="error" class="notice error" role="alert">
      <p>{{ error }}</p>
      <button type="button" @click="load">Try again</button>
    </div>
    <p v-else-if="noReport" class="notice">
      There is no quality report yet. It appears here after the question set has been run.
    </p>
    <p v-else-if="!report" class="loading" role="status">Loading the report.</p>

    <template v-else>
      <p class="lead">
        {{ report.questions }} questions that were written before the last change and never used for
        tuning, scored by fixed rules on <time>{{ report.generated_at }}</time>.
      </p>
      <div class="notice">
        <p><strong>How to read these numbers</strong></p>
        <ul>
          <li>These are recorded answers of {{ report.model }}. Hardware: {{ report.hardware }}.</li>
          <li>A check on recordings cannot notice changes in the model itself.</li>
          <li>The totals are small: one question more or less moves a percentage a lot.</li>
          <li>Times depend on how warm the computer was. Do not compare versions by them.</li>
        </ul>
      </div>

      <h2>Finding the right passage</h2>
      <p>Search is measured on its own, before any model writes an answer.</p>
      <RetrievalTable :results="report.retrieval" />

      <h2>The current version and the one released before it</h2>
      <p>
        The first row says what changed. The current version also has the changes of the versions
        between these two, see the last table.
      </p>
      <VersionTable :versions="report.versions" />

      <h2>What {{ current?.version ?? 'the current version' }} still gets wrong</h2>
      <FailureList :failures="report.failures" />

      <template v-if="history">
        <h2>All versions on the older questions</h2>
        <p>
          {{ history.questions }} questions, hardware: {{ history.hardware }}. Weak results stay in the
          table. The versions after v6 were tuned on these questions, so trust the first table more.
        </p>
        <VersionTable :versions="history.versions" />
      </template>
    </template>
  </div>
</template>
