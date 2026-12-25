import { createRouter, createWebHashHistory } from 'vue-router'
import { useUserStore } from '../stores/user.js'
import Home from '../views/Home.vue'

const routes = [
	{
		path: '/',
		name: 'home',
		component: Home,
	},
	{
		path: '/employees',
		name: 'employees',
		component: () => import('../views/Employees.vue'),
	},
	{
		path: '/departments',
		name: 'departments',
		component: () => import('../views/Departments.vue'),
	},
	{
		path: '/companies',
		name: 'companies',
		component: () => import('../views/Companies.vue'),
	},
	{
		path: '/cities',
		name: 'cities',
		meta: { adminOnly: true },
		component: () => import('../views/Cities.vue'),
	},
	{
		path: '/countries',
		name: 'countries',
		meta: { adminOnly: true },
		component: () => import('../views/Countries.vue'),
	},
	{
		path: '/authorities',
		name: 'authorities',
		meta: { adminOnly: true },
		component: () => import('../views/Authorities.vue'),
	},
	{
		path: '/leave',
		name: 'leave',
		component: () => import('../views/Leave.vue'),
	},
	{
		path: '/transfers',
		name: 'transfers',
		component: () => import('../views/Transfers.vue'),
	},
	{
		path: '/salary',
		name: 'salary',
		component: () => import('../views/Salary.vue'),
	},
	{
		path: '/documents',
		name: 'documents',
		component: () => import('../views/Documents.vue'),
	},
]

const router = createRouter({
	history: createWebHashHistory(),
	routes,
})

router.beforeEach((to) => {
	if (to.meta?.adminOnly) {
		const userStore = useUserStore()
		if (!userStore.user) {
			userStore.fetchUser()
		}
		if (!userStore.isAdmin) {
			return { name: 'home' }
		}
	}
	return true
})

export default router
