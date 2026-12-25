<template>
	<div class="hrm-view">
		<h1>{{ t('Authorities') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton v-if="userStore.canEdit" type="primary" @click="openCreate">
				{{ t('Add authority') }}
			</NcButton>
		</div>

		<EntityTable
			:items="authorityStore.items"
			:columns="columns"
			:loading="authorityStore.loading"
			:actions="tableActions"
			@row-click="openEdit"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'authority-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="authorityStore.loading"
				@submit="saveAuthority"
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
const authorityStore = createEntityStore('authorities', '/authority')()
const cityStore = createEntityStore('cities', '/city')()

const formModel = ref({})

const columns = [
	{ key: 'title', label: t('Name') },
	{ key: 'title_ar', label: t('Arabic name') },
	{ key: 'type', label: t('Type') },
	{ key: 'oc_hr_city_id', label: t('City'), format: item => cityTitle(item.oc_hr_city_id) },
]

const tableActions = userStore.canEdit
	? [{ id: 'edit', label: t('Edit') }, { id: 'delete', label: t('Delete') }]
	: []

const cityOptions = computed(() =>
	cityStore.items.map(city => ({ value: city.id, label: city.title }))
)

const typeOptions = [
	{ value: 'mainland', label: t('Mainland') },
	{ value: 'freezone', label: t('Freezone') },
	{ value: 'offshore', label: t('Offshore') },
	{ value: 'freezone_offshore', label: t('Freezone & Offshore') },
]

const formFields = computed(() => [
	{ key: 'oc_hr_city_id', label: t('City'), type: 'select', options: cityOptions.value },
	{ key: 'title', label: t('Name'), type: 'text' },
	{ key: 'title_ar', label: t('Arabic name'), type: 'text' },
	{ key: 'type', label: t('Type'), type: 'select', options: typeOptions },
])

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit authority') : t('New authority')
)

onMounted(() => {
	cityStore.fetchAll()
	authorityStore.fetchAll()
})

function cityTitle(cityId) {
	const city = cityStore.items.find(c => c.id === cityId)
	return city?.title || cityId || ''
}

function openCreate() {
	formModel.value = {}
	uiStore.openPanel('authority-form')
}

function openEdit(item) {
	formModel.value = { ...item }
	uiStore.openPanel('authority-form')
}

function closePanel() {
	uiStore.closePanel()
}

async function saveAuthority() {
	const payload = { ...formModel.value }
	try {
		if (payload.id) {
			await authorityStore.update(payload.id, payload)
		} else {
			await authorityStore.create(payload)
		}
	} catch (err) {
		alert(err.message || t('Saving failed'))
		return
	}
	closePanel()
	authorityStore.fetchAll()
}

async function removeAuthority(item) {
	if (!confirm(t('Are you sure?'))) return
	await authorityStore.remove(item.id)
	authorityStore.fetchAll()
}

function onAction({ action, item }) {
	if (action === 'edit') {
		openEdit(item)
	} else if (action === 'delete') {
		removeAuthority(item)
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
