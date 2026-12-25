<template>
	<div class="hrm-view">
		<h1>{{ t('Cities') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton v-if="userStore.canEdit" type="primary" @click="openCreate">
				{{ t('Add city') }}
			</NcButton>
		</div>

		<EntityTable
			:items="cityStore.items"
			:columns="columns"
			:loading="cityStore.loading"
			:actions="tableActions"
			@row-click="openEdit"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'city-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="cityStore.loading"
				@submit="saveCity"
				@cancel="closePanel" />
		</SlidePanel>
	</div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import EntityTable from '../components/EntityTable.vue'
import EntityForm from '../components/EntityForm.vue'
import SlidePanel from '../components/SlidePanel.vue'
import { createEntityStore } from '../stores/entities.js'
import { useUserStore } from '../stores/user.js'
import { useUiStore } from '../stores/ui.js'
import { t } from '../utils/l10n.js'

const userStore = useUserStore()
const uiStore = useUiStore()
const cityStore = createEntityStore('cities', '/city')()
const countryStore = createEntityStore('countries', '/country')()

const formModel = ref({})

const columns = [
	{ key: 'title', label: t('Name') },
	{ key: 'title_ar', label: t('Arabic name') },
	{ key: 'oc_hr_country_id', label: t('Country'), format: item => countryName(item.oc_hr_country_id) },
]

const tableActions = userStore.canEdit
	? [{ id: 'edit', label: t('Edit') }, { id: 'delete', label: t('Delete') }]
	: []

const countryOptions = computed(() =>
	countryStore.items.map(country => ({ value: country.id, label: country.name }))
)

const formFields = computed(() => [
	{ key: 'oc_hr_country_id', label: t('Country'), type: 'select', options: countryOptions.value },
	{ key: 'title', label: t('Name'), type: 'text' },
	{ key: 'title_ar', label: t('Arabic name'), type: 'text' },
])

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit city') : t('New city')
)

onMounted(() => {
	countryStore.fetchAll()
	cityStore.fetchAll()
})

function countryName(countryId) {
	const country = countryStore.items.find(c => c.id === countryId)
	return country?.name || countryId || ''
}

function openCreate() {
	formModel.value = {}
	uiStore.openPanel('city-form')
}

function openEdit(item) {
	formModel.value = { ...item }
	uiStore.openPanel('city-form')
}

function closePanel() {
	uiStore.closePanel()
}

async function saveCity() {
	const payload = { ...formModel.value }
	try {
		if (payload.id) {
			await cityStore.update(payload.id, payload)
		} else {
			await cityStore.create(payload)
		}
	} catch (err) {
		alert(err.message || t('Saving failed'))
		return
	}
	closePanel()
	cityStore.fetchAll()
}

async function removeCity(item) {
	if (!confirm(t('Are you sure?'))) return
	await cityStore.remove(item.id)
	cityStore.fetchAll()
}

function onAction({ action, item }) {
	if (action === 'edit') {
		openEdit(item)
	} else if (action === 'delete') {
		removeCity(item)
	}
}
</script>

<style scoped>
.hrm-view {
	padding: 24px;
}

.hrm-view__toolbar {
	margin-bottom: 16px;
}
</style>
