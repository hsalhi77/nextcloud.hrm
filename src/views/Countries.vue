<template>
	<div class="hrm-view">
		<h1>{{ t('Countries') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton v-if="userStore.canEdit" type="primary" @click="openCreate">
				{{ t('Add country') }}
			</NcButton>
			<NcButton v-if="userStore.isAdmin" type="secondary" :disabled="populating" @click="populateAll">
				{{ populating ? t('Adding…') : t('Add all countries') }}
			</NcButton>
		</div>

		<EntityTable
			:items="countryStore.items"
			:columns="columns"
			:loading="countryStore.loading"
			:actions="tableActions"
			@row-click="openEdit"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'country-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="countryStore.loading"
				@submit="saveCountry"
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
import { post } from '../services/api.js'
import { useUserStore } from '../stores/user.js'
import { useUiStore } from '../stores/ui.js'
import { t, n } from '../utils/l10n.js'

const userStore = useUserStore()
const uiStore = useUiStore()
const countryStore = createEntityStore('countries', '/country')()

const formModel = ref({})
const populating = ref(false)

const columns = [
	{ key: 'name', label: t('Name') },
]

const tableActions = userStore.canEdit
	? [{ id: 'edit', label: t('Edit') }, { id: 'delete', label: t('Delete') }]
	: []

const formFields = [
	{ key: 'name', label: t('Name'), type: 'text' },
]

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit country') : t('New country')
)

onMounted(() => {
	countryStore.fetchAll()
})

async function populateAll() {
	if (!confirm(t('This adds the full list of countries. Existing entries are skipped. Continue?'))) return
	populating.value = true
	try {
		const result = await post('/country/populate', {})
		const added = result?.added ?? 0
		alert(added > 0 ? n('{n} country added', '{n} countries added', added, { n: added }) : t('All countries already exist'))
	} catch (err) {
		alert(err.message || t('Adding failed'))
		return
	} finally {
		populating.value = false
	}
	countryStore.fetchAll()
}

function openCreate() {
	formModel.value = {}
	uiStore.openPanel('country-form')
}

function openEdit(item) {
	formModel.value = { ...item }
	uiStore.openPanel('country-form')
}

function closePanel() {
	uiStore.closePanel()
}

async function saveCountry() {
	const payload = { ...formModel.value }
	try {
		if (payload.id) {
			await countryStore.update(payload.id, payload)
		} else {
			await countryStore.create(payload)
		}
	} catch (err) {
		alert(err.message || t('Saving failed'))
		return
	}
	closePanel()
	countryStore.fetchAll()
}

async function removeCountry(item) {
	if (!confirm(t('Are you sure?'))) return
	await countryStore.remove(item.id)
	countryStore.fetchAll()
}

function onAction({ action, item }) {
	if (action === 'edit') {
		openEdit(item)
	} else if (action === 'delete') {
		removeCountry(item)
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
