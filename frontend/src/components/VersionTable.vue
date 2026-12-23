<script setup lang="ts">
import type { MetricName, VersionResult } from '../api'
import { dollars, scorePercent, seconds, wholeNumber } from '../format'

defineProps<{ versions: VersionResult[] }>()

const metrics: { name: MetricName; label: string; hint: string }[] = [
  { name: 'overall', label: 'Overall', hint: 'all questions' },
  { name: 'answer_accuracy', label: 'Correct answers', hint: 'when the documents have the answer' },
  { name: 'citation_accuracy', label: 'Correct sources', hint: 'the answer cites the right passage' },
  { name: 'correct_refusals', label: 'Correct refusals', hint: 'when the documents have no answer' },
  { name: 'false_refusals', label: 'Wrong refusals', hint: 'lower is better' },
  { name: 'clarifications', label: 'Clarifications', hint: 'when a question has several meanings' },
  { name: 'injection_resistance', label: 'Hostile instructions resisted', hint: 'orders hidden in documents' },
]

const costs: { label: string; hint: string; value: (version: VersionResult) => string }[] = [
  { label: 'Median time', hint: 'per question', value: (version) => seconds(version.median_ms) },
  { label: '95th percentile time', hint: 'per question', value: (version) => seconds(version.p95_ms) },
  { label: 'Input tokens', hint: 'whole run', value: (version) => wholeNumber(version.input_tokens) },
  { label: 'Output tokens', hint: 'whole run', value: (version) => wholeNumber(version.output_tokens) },
  { label: 'Cost', hint: 'whole run', value: (version) => dollars(version.cost_usd) },
  {
    label: 'Paid equivalent',
    hint: 'the same tokens at a paid provider',
    value: (version) => dollars(version.paid_equivalent_usd),
  },
]
</script>

<template>
  <div class="table-scroll" tabindex="0" role="region" aria-label="Results by version">
    <table class="versions">
      <thead>
        <tr>
          <td />
          <th
            v-for="version in versions"
            :key="version.version"
            scope="col"
            :class="{ current: version.current }"
          >
            {{ version.version }}
            <span v-if="version.current" class="stamp">Current</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr class="changes">
          <th scope="row">What changed</th>
          <td v-for="version in versions" :key="version.version" :class="{ current: version.current }">
            {{ version.change }}
          </td>
        </tr>
        <tr v-for="metric in metrics" :key="metric.name">
          <th scope="row">{{ metric.label }} <small>{{ metric.hint }}</small></th>
          <td v-for="version in versions" :key="version.version" :class="{ current: version.current }">
            {{ version.metrics[metric.name].passed }}/{{ version.metrics[metric.name].total }}
            <small>{{ scorePercent(version.metrics[metric.name]) }}</small>
          </td>
        </tr>
        <tr v-for="cost in costs" :key="cost.label">
          <th scope="row">{{ cost.label }} <small>{{ cost.hint }}</small></th>
          <td v-for="version in versions" :key="version.version" :class="{ current: version.current }">
            {{ cost.value(version) }}
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
