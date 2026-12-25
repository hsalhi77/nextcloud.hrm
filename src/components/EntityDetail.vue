<template>
	<div class="hrm-entity-detail">
		<div v-if="$slots.actions" class="hrm-entity-detail__actions">
			<slot name="actions" />
		</div>

		<div class="hrm-entity-detail__tabs" role="tablist">
			<button
				v-for="tab in tabs"
				:key="tab.id"
				class="hrm-entity-detail__tab"
				:class="{ 'hrm-entity-detail__tab--active': activeTab === tab.id }"
				:aria-selected="activeTab === tab.id"
				role="tab"
				@click="$emit('update:activeTab', tab.id)">
				{{ tab.label }}
			</button>
		</div>

		<div class="hrm-entity-detail__content">
			<slot :name="activeTab" />
		</div>
	</div>
</template>

<script setup>
defineProps({
	title: {
		type: String,
		default: '',
	},
	tabs: {
		type: Array,
		default: () => [],
	},
	activeTab: {
		type: String,
		default: '',
	},
})

defineEmits(['update:activeTab'])
</script>

<style scoped>
.hrm-entity-detail {
	display: flex;
	flex-direction: column;
	gap: 12px;
}

.hrm-entity-detail__actions {
	display: flex;
	justify-content: flex-end;
	gap: 8px;
}

.hrm-entity-detail__tabs {
	display: flex;
	gap: 4px;
	border-bottom: 1px solid var(--color-border, #ededed);
}

.hrm-entity-detail__tab {
	padding: 10px 16px;
	background: transparent;
	border: none;
	border-bottom: 2px solid transparent;
	cursor: pointer;
	color: var(--color-main-text, #000);
}

.hrm-entity-detail__tab--active {
	border-bottom-color: var(--color-primary-element, #006aa3);
	font-weight: 600;
}

.hrm-entity-detail__content {
	padding-top: 8px;
}
</style>
