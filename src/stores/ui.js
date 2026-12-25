import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useUiStore = defineStore('ui', () => {
	const sidebarOpen = ref(true)
	const currentPanel = ref(null)
	const currentView = ref('employees')

	function toggleSidebar() {
		sidebarOpen.value = !sidebarOpen.value
	}

	function openSidebar() {
		sidebarOpen.value = true
	}

	function closeSidebar() {
		sidebarOpen.value = false
	}

	function openPanel(panel) {
		currentPanel.value = panel
	}

	function closePanel() {
		currentPanel.value = null
	}

	function setView(view) {
		currentView.value = view
	}

	return {
		sidebarOpen,
		currentPanel,
		currentView,
		toggleSidebar,
		openSidebar,
		closeSidebar,
		openPanel,
		closePanel,
		setView,
	}
})
