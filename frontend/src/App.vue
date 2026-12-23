<script setup lang="ts">
import { RouterLink, RouterView } from 'vue-router'
</script>

<template>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header">
    <div class="brand">
      <strong>Quillmoss Garden Supply</strong>
      <span>Support desk of an invented shop</span>
    </div>
    <nav aria-label="Main">
      <RouterLink to="/">Ask</RouterLink>
      <RouterLink to="/quality">Measured quality</RouterLink>
    </nav>
  </header>
  <main id="main" tabindex="-1">
    <!-- Keep the questions while the visitor looks at the quality page. -->
    <RouterView v-slot="{ Component }">
      <KeepAlive include="ChatPage">
        <component :is="Component" />
      </KeepAlive>
    </RouterView>
  </main>
</template>
