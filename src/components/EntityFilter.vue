<template>
	<div class="hrm-entity-filter">
		<div v-for="filter in filters" :key="filter.key" class="hrm-entity-filter__field">
			<NcTextField
				v-if="filter.type === 'text'"
				:label="filter.label"
				:model-value="modelValue[filter.key] || ''"
				@update:model-value="updateFilter(filter.key, $event)" />
			<NcSelect
				v-else-if="filter.type === 'select'"
				label="label"
				:placeholder="filter.label"
				:options="filter.options"
				:model-value="selectedOption(filter)"
				@update:model-value="updateFilter(filter.key, $event?.value ?? null)" />
		</div>
		<div class="hrm-entity-filter__actions">
			<NcButton type="primary" @click="$emit('apply')">
				{{ t('Apply') }}
			</NcButton>
			<NcButton type="tertiary" @click="reset">
				{{ t('Reset') }}
			</NcButton>
		</div>
	</div>
</template>

<script setup>
import NcTextField from '@nextcloud/vue/components/NcTextField'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcButton from '@nextcloud/vue/components/NcButton'
import { t } from '../utils/l10n.js'

const props = defineProps({
	filters: {
		type: Array,
		default: () => [],
	},
	modelValue: {
		type: Object,
		default: () => ({}),
	},
})

const emit = defineEmits(['update:modelValue', 'apply'])

function selectedOption(filter) {
	const value = props.modelValue[filter.key]
	return filter.options?.find(option => option.value === value) || null
}

function updateFilter(key, value) {
	emit('update:modelValue', {
		...props.modelValue,
		[key]: value,
	})
}

function reset() {
	const empty = {}
	props.filters.forEach(filter => {
		empty[filter.key] = null
	})
	emit('update:modelValue', empty)
	emit('apply')
}
</script>

<style scoped>
.hrm-entity-filter {
	display: flex;
	flex-wrap: wrap;
	gap: 12px;
	align-items: flex-end;
	margin-bottom: 16px;
}

.hrm-entity-filter__field {
	min-width: 180px;
	flex: 1;
}

.hrm-entity-filter__actions {
	display: flex;
	gap: 8px;
}
</style>
