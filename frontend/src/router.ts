import { createRouter, createWebHistory } from 'vue-router'
import ChatPage from './pages/ChatPage.vue'
import QualityPage from './pages/QualityPage.vue'

export const router = createRouter({
  history: createWebHistory('/'),
  routes: [
    { path: '/', component: ChatPage, meta: { title: 'Ask' } },
    { path: '/quality', component: QualityPage, meta: { title: 'Measured quality' } },
    { path: '/:unknown(.*)*', redirect: '/' },
  ],
  scrollBehavior: (_to, _from, savedPosition) => savedPosition ?? { top: 0 },
})

router.afterEach((to) => {
  document.title = `${String(to.meta.title)} - Grounded Support`
})
