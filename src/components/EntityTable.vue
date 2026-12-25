<template>
	<div class="hrm-entity-table">
		<div v-if="searchable" class="hrm-entity-table__toolbar">
			<NcTextField
				:model-value="searchQuery"
				:label="t('Search')"
				:show-trailing-button="true"
				trailing-button-icon="close"
				@update:model-value="$emit('update:searchQuery', $event)"
				@trailing-button-click="$emit('update:searchQuery', '')" />
		</div>

		<NcLoadingIcon v-if="loading" class="hrm-entity-table__loading" :size="32" />

		<table v-else class="hrm-entity-table__table">
			<thead>
				<tr>
					<th
						v-for="column in columns"
						:key="column.key"
						:class="{ 'hrm-entity-table__sortable': column.sortable }"
						@click="column.sortable && toggleSort(column.key)">
						{{ column.label }}
						<span v-if="sortKey === column.key">{{ sortOrder === 'asc' ? '▲' : '▼' }}</span>
					</th>
					<th v-if="actions.length" class="hrm-entity-table__actions-header">
						{{ t('Actions') }}
					</th>
				</tr>
			</thead>
			<tbody>
				<tr
					v-for="item in filteredItems"
					:key="item.id"
					class="hrm-entity-table__row"
					@click="$emit('row-click', item)">
					<td v-for="column in columns" :key="column.key">
						<slot :name="`cell-${column.key}`" :item="item" :value="formatValue(item, column)">
							{{ formatValue(item, column) }}
						</slot>
					</td>
					<td v-if="actions.length" class="hrm-entity-table__actions">
						<button
							v-for="action in actions"
							:key="action.id"
							:aria-label="action.label"
							@click.stop="$emit('action', { action: action.id, item })">
							{{ action.label }}
						</button>
					</td>
				</tr>
				<tr v-if="!filteredItems.length">
					<td :colspan="totalColumns" class="hrm-entity-table__empty">
						{{ t('No records found') }}
					</td>
				</tr>
			</tbody>
		</table>
	</div>
</template>

<script setup>
import { computed, ref } from 'vue'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import { t } from '../utils/l10n.js'

const props = defineProps({
	items: {
		type: Array,
		default: () => [],
	},
	columns: {
		type: Array,
		default: () => [],
	},
	loading: {
		type: Boolean,
		default: false,
	},
	actions: {
		type: Array,
		default: () => [],
	},
	searchQuery: {
		type: String,
		default: '',
	},
	searchable: {
		type: Boolean,
		default: true,
	},
})

const emit = defineEmits(['row-click', 'action', 'update:searchQuery'])

const sortKey = ref('')
const sortOrder = ref('asc')

function toggleSort(key) {
	if (sortKey.value === key) {
		sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc'
	} else {
		sortKey.value = key
		sortOrder.value = 'asc'
	}
}

const filteredItems = computed(() => {
	let result = [...props.items]

	const query = props.searchQuery.trim().toLowerCase()
	if (query) {
		result = result.filter(item =>
			props.columns.some(column => {
				const value = getValue(item, column)
				return String(value).toLowerCase().includes(query)
			})
		)
	}

	if (sortKey.value) {
		result.sort((a, b) => {
			const aVal = getValue(a, props.columns.find(c => c.key === sortKey.value))
			const bVal = getValue(b, props.columns.find(c => c.key === sortKey.value))
			if (aVal < bVal) return sortOrder.value === 'asc' ? -1 : 1
			if (aVal > bVal) return sortOrder.value === 'asc' ? 1 : -1
			return 0
		})
	}

	return result
})

const totalColumns = computed(() => props.columns.length + (props.actions.length ? 1 : 0))

function getValue(item, column) {
	if (!column) return ''
	if (typeof column.format === 'function') {
		return column.format(item)
	}
	return item[column.key]
}

function formatValue(item, column) {
	const value = getValue(item, column)
	if (value === null || value === undefined) return ''
	return value
}
</script>

<style scoped>
.hrm-entity-table {
	width: 100%;
}

.hrm-entity-table__toolbar {
	margin-bottom: 12px;
	max-width: 320px;
}

.hrm-entity-table__loading {
	display: block;
	margin: 24px auto;
}

.hrm-entity-table__table {
	width: 100%;
	border-collapse: collapse;
}

.hrm-entity-table__table th,
.hrm-entity-table__table td {
	padding: 12px;
	text-align: left;
	border-bottom: 1px solid var(--color-border, #ededed);
}

.hrm-entity-table__table th {
	font-weight: 600;
	background: var(--color-background-hover, #f5f5f5);
}

.hrm-entity-table__sortable {
	cursor: pointer;
	user-select: none;
}

.hrm-entity-table__row {
	cursor: pointer;
}

.hrm-entity-table__row:hover {
	background: var(--color-background-hover, #f5f5f5);
}

.hrm-entity-table__actions {
	white-space: nowrap;
}

.hrm-entity-table__actions button {
	margin-inline-end: 8px;
	background: transparent;
	border: none;
	color: var(--color-primary-element, #006aa3);
	cursor: pointer;
}

.hrm-entity-table__empty {
	text-align: center;
	padding: 24px;
	color: var(--color-text-maxcontrast, #767676);
}
</style>
