<template>
	<div class="hrm-view">
		<h1>{{ t('Leave') }}</h1>

		<div class="hrm-view__toolbar">
			<NcButton v-if="userStore.canEdit" type="primary" @click="openCreate">
				{{ t('Add leave') }}
			</NcButton>
		</div>

		<EntityTable
			:items="leaveStore.items"
			:columns="columns"
			:loading="leaveStore.loading"
			:actions="tableActions"
			@row-click="openEdit"
			@action="onAction" />

		<SlidePanel
			:title="panelTitle"
			:open="uiStore.currentPanel === 'leave-form'"
			@close="closePanel">
			<EntityForm
				:fields="formFields"
				v-model="formModel"
				:submit-label="formModel.id ? t('Update') : t('Create')"
				:cancel-label="t('Cancel')"
				:loading="leaveStore.loading"
				@submit="saveLeave"
				@cancel="closePanel" />
		</SlidePanel>
	</div>
</template>

<script setup>
import { ref, computed } from 'vue'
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
const leaveStore = createEntityStore('leave', '/leave', {
	dateFields: ['from_date', 'to_date'],
})()

const formModel = ref({})

const columns = [
	{ key: 'from_date', label: t('From') },
	{ key: 'to_date', label: t('To') },
	{ key: 'number_of_days', label: t('Days') },
	{ key: 'destination', label: t('Destination') },
]

const tableActions = userStore.canEdit
	? [{ id: 'edit', label: t('Edit') }, { id: 'delete', label: t('Delete') }]
	: []

const ticketOptions = [
	{ value: 'annual', label: t('Annual') },
	{ value: 'bi_annual', label: t('Bi-annual') },
]

const formFields = [
	{ key: 'oc_hr_employee_id', label: t('Employee'), type: 'number' },
	{ key: 'destination', label: t('Destination'), type: 'text' },
	{ key: 'from_date', label: t('From'), type: 'date' },
	{ key: 'to_date', label: t('To'), type: 'date' },
	{ key: 'ticket', label: t('Ticket'), type: 'select', options: ticketOptions },
	{ key: 'btw', label: t('BTW'), type: 'text' },
]

const panelTitle = computed(() =>
	formModel.value.id ? t('Edit leave') : t('New leave')
)

function openCreate() {
	formModel.value = {}
	uiStore.openPanel('leave-form')
}

function openEdit(item) {
	formModel.value = { ...item }
	uiStore.openPanel('leave-form')
}

function closePanel() {
	uiStore.closePanel()
}

async function saveLeave() {
	const payload = { ...formModel.value }
	if (payload.id) {
		await leaveStore.update(payload.id, payload)
	} else {
		await leaveStore.create(payload)
	}
	closePanel()
}

async function removeLeave(item) {
	if (!confirm(t('Are you sure?'))) return
	await leaveStore.remove(item.id)
}

function onAction({ action, item }) {
	if (action === 'edit') {
		openEdit(item)
	} else if (action === 'delete') {
		removeLeave(item)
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
