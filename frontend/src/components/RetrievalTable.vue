<script setup lang="ts">
import type { RetrievalResult } from '../api'
import { percent } from '../format'

defineProps<{ results: RetrievalResult[] }>()
</script>

<template>
  <div class="table-scroll" tabindex="0" role="region" aria-label="Search results by mode">
    <table class="retrieval">
      <thead>
        <tr>
          <th scope="col">Search mode</th>
          <th scope="col">Recall</th>
          <th scope="col">MRR</th>
          <th scope="col">Questions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="result in results" :key="`${result.mode}-${result.k}`">
          <th scope="row">{{ result.mode }}</th>
          <td>{{ percent(result.recall) }} <small>in the top {{ result.k }}</small></td>
          <td>{{ result.mrr.toFixed(2) }}</td>
          <td>{{ result.questions }}</td>
        </tr>
      </tbody>
    </table>
  </div>
  <p class="hint">
    Recall: how often the right passage is among the first results. MRR: how near the top it is,
    where 1 means always first.
  </p>
</template>
