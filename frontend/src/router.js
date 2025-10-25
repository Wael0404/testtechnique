import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from './composables/useAuth.js'

// Import components
import Login from './components/Login.vue'
import Register from './components/Register.vue'
import InvoiceList from './components/InvoiceList.vue'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: Login,
    meta: { requiresGuest: true }
  },
  {
    path: '/register',
    name: 'Register',
    component: Register,
    meta: { requiresGuest: true }
  },
  {
    path: '/',
    name: 'Home',
    component: InvoiceList,
    meta: { requiresAuth: true }
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/login'
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

// Navigation guards
router.beforeEach((to, from, next) => {
  console.log('Router guard: navigating to', to.path)
  
  // Check authentication status from localStorage
  const token = localStorage.getItem('auth_token')
  const user = localStorage.getItem('user')
  const isAuthenticated = !!(token && user)
  
  console.log('Auth status:', { token: !!token, user: !!user, isAuthenticated })
  
  // Always redirect to login if not authenticated and trying to access protected route
  if (to.meta.requiresAuth && !isAuthenticated) {
    console.log('Redirecting to login - not authenticated')
    next('/login')
    return
  }
  
  // Redirect to home if authenticated and trying to access guest-only routes
  if (to.meta.requiresGuest && isAuthenticated) {
    console.log('Redirecting to home - already authenticated')
    next('/')
    return
  }
  
  console.log('Allowing navigation to', to.path)
  next()
})

export default router
