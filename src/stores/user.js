import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { loadState } from '@nextcloud/initial-state'
import { getCurrentUser } from '@nextcloud/auth'

const HRM_ADMIN_GROUP = 'HRM Admin'

export const useUserStore = defineStore('user', () => {
	const user = ref(null)
	const loading = ref(false)

	const isAdmin = computed(() => {
		if (user.value?.isAdmin) {
			return true
		}
		const groups = user.value?.groups || []
		return groups.includes('admin')
	})

	const isHrAdmin = computed(() => {
		if (isAdmin.value) {
			return true
		}
		const groups = user.value?.groups || []
		return groups.includes(HRM_ADMIN_GROUP)
	})

	const canEdit = computed(() => isHrAdmin.value)

	/**
	 * Load current user details from Nextcloud initial state,
	 * window.OC.currentUser, or @nextcloud/auth fallback.
	 */
	function fetchUser() {
		loading.value = true
		try {
			const initial = loadState('hrm', 'user', null)
			if (initial) {
				user.value = initial
				return
			}

			if (window.OC?.currentUser) {
				user.value = {
					uid: window.OC.currentUser.uid,
					displayName: window.OC.currentUser.displayName,
					isAdmin: window.OC.currentUser.isAdmin || false,
					groups: window.OC.currentUser.groups || [],
				}
				return
			}

			const current = getCurrentUser()
			if (current) {
				user.value = {
					uid: current.uid,
					displayName: current.displayName,
					isAdmin: current.isAdmin || false,
					groups: [],
				}
			}
		} finally {
			loading.value = false
		}
	}

	return {
		user,
		loading,
		isAdmin,
		isHrAdmin,
		canEdit,
		fetchUser,
	}
})
