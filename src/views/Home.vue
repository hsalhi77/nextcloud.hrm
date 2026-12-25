<template>
	<div class="hrm-home">
		<h2>{{ t('hrm', 'Human Resources') }}</h2>
		<p>{{ t('hrm', 'Select a company to get started.') }}</p>
	</div>
</template>

<script setup>
import { translate as t } from '@nextcloud/l10n'
</script>

<style scoped>
.hrm-home {
	padding: 24px;
}
</style>
