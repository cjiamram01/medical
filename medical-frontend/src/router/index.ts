import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'Login',
      component: () => import('@/views/LoginView.vue'),
      meta: { public: true }
    },
    {
      path: '/',
      component: () => import('@/views/LayoutView.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '',          name: 'Dashboard',     component: () => import('@/views/DashboardView.vue') },
        { path: 'patients',  name: 'Patients',      component: () => import('@/views/PatientsView.vue') },
        { path: 'drugs',     name: 'Drugs',         component: () => import('@/views/DrugsView.vue') },
        { path: 'opd',          name: 'OPD',       component: () => import('@/views/OpdView.vue') },
        { path: 'opd/new',      name: 'OpdNew',    component: () => import('@/views/OpdDataView.vue') },
        { path: 'opd/:id/edit', name: 'OpdEdit',   component: () => import('@/views/OpdDataView.vue') },
        { path: 'suppliers', name: 'Suppliers',     component: () => import('@/views/SuppliersView.vue') },
        { path: 'notifications', name: 'Notifications', component: () => import('@/views/NotificationsView.vue') },
        { path: 'stock-in',      name: 'StockIn',       component: () => import('@/views/StockInView.vue') },
        { path: 'users',         name: 'Users',         component: () => import('@/views/AdminCreateView.vue') },
        { path: 'departments',   name: 'Departments',   component: () => import('@/views/DepartmentController.vue') }
      ]
    },
    { path: '/:pathMatch(.*)*', redirect: '/' }
  ]
})

router.beforeEach((to) => {
  const auth = useAuthStore()
  if (!to.meta.public && !auth.isAuthenticated) return '/login'
  if (to.path === '/login' && auth.isAuthenticated) return '/'
})

export default router
