<template>
	<div class="hrm-attachments">
		<div class="hrm-attachments__top">
			<h3>{{ t('Attachments') }}</h3>

			<div class="hrm-attachments__upload">
				<div class="hrm-attachments__upload-tag">
					<NcTextField
						v-model="uploadTag"
						:label="t('Tag')"
						:show-trailing-button="false" />
				</div>
				<NcButton v-if="!uploading" type="secondary" @click="triggerFilePicker">
					{{ t('Upload attachment') }}
				</NcButton>
				<div v-else class="hrm-attachments__upload-progress">
					<NcLoadingIcon :size="20" />
					<span>{{ t('Uploading...') }}</span>
				</div>
				<input
					ref="fileInput"
					type="file"
					class="hidden"
					@change="onFileSelected">
			</div>

			<div class="hrm-attachments__list-container">
				<div v-if="loading" class="hrm-attachments__loading">
					<NcLoadingIcon :size="24" />
				</div>

				<div v-else-if="attachments.length" class="hrm-attachments__list">
					<div v-for="att in attachments"
						:key="att.id"
						class="hrm-attachments__row"
						:class="{ 'hrm-attachments__row--selected': att.id === selectedAttachmentId }"
						@click="selectAttachment(att)">
						<ChevronRight :size="18" class="hrm-attachments__arrow" />
						<span class="hrm-attachments__name">{{ att.fileName }}</span>
						<span v-if="att.tag" class="hrm-attachments__tag-badge">{{ att.tag }}</span>
						<span class="hrm-attachments__size">{{ formatFileSize(att.size) }}</span>
						<button
							v-if="userStore.canEdit"
							type="button"
							class="hrm-attachments__delete"
							:title="t('Delete attachment')"
							:aria-label="t('Delete attachment')"
							@click.stop="deleteAttachment(att)">
							&times;
						</button>
					</div>
				</div>

				<div v-else class="hrm-attachments__empty">
					{{ t('No attachments yet') }}
				</div>
			</div>
		</div>

		<div class="hrm-attachments__preview">
			<template v-if="previewKind === 'image'">
				<img v-if="!previewImageError"
					:src="previewUrl"
					:alt="selectedAttachment?.fileName || ''"
					class="hrm-attachments__preview-image"
					@error="previewImageError = true">
				<div v-else class="hrm-attachments__preview-empty">
					{{ t('No preview available') }}
				</div>
			</template>
			<iframe v-else-if="previewKind === 'pdf'"
				:src="previewUrl + '#view=FitH'"
				class="hrm-attachments__preview-pdf"
				:title="selectedAttachment?.fileName || t('Attachment preview')" />
			<div v-else class="hrm-attachments__preview-empty">
				{{ t('No preview available') }}
			</div>
			<button
				v-if="selectedAttachment && userStore.canEdit"
				type="button"
				class="hrm-attachments__preview-delete"
				:title="t('Delete attachment')"
				:aria-label="t('Delete attachment')"
				@click="deleteAttachment(selectedAttachment)">
				&times;
			</button>
			<a v-if="downloadUrl"
				:href="downloadUrl"
				:download="downloadFileName"
				class="hrm-attachments__preview-download"
				:title="t('Download file')">
				<Download :size="20" />
			</a>
		</div>
	</div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import ChevronRight from 'vue-material-design-icons/ChevronRight.vue'
import Download from 'vue-material-design-icons/Download.vue'
import { post, postForm, appUrl } from '../services/api.js'
import { useUserStore } from '../stores/user.js'
import { t } from '../utils/l10n.js'

const props = defineProps({
	objectType: {
		type: String,
		required: true,
	},
	objectId: {
		type: Number,
		required: true,
	},
	companyId: {
		type: Number,
		required: true,
	},
})

const userStore = useUserStore()

const attachments = ref([])
const loading = ref(false)
const uploading = ref(false)
const uploadTag = ref('')
const selectedAttachmentId = ref(null)
const previewImageError = ref(false)
const fileInput = ref(null)

const selectedAttachment = computed(() => {
	if (!selectedAttachmentId.value) return null
	return attachments.value.find(a => a.id === selectedAttachmentId.value) || null
})

const previewUrl = computed(() => {
	if (!selectedAttachmentId.value) return ''
	return appUrl(`/attachment/${selectedAttachmentId.value}/file`)
})

const downloadUrl = computed(() => {
	if (!previewUrl.value) return ''
	return previewUrl.value + '?download=1'
})

const downloadFileName = computed(() => {
	return selectedAttachment.value?.fileName || 'download'
})

const previewKind = computed(() => {
	return previewKindFor(selectedAttachment.value?.fileName)
})

watch(() => props.objectId, () => {
	if (props.objectId > 0) {
		fetchAttachments()
	} else {
		attachments.value = []
		selectedAttachmentId.value = null
	}
}, { immediate: true })

async function fetchAttachments() {
	loading.value = true
	try {
		const data = await post('/attachment/list', {
			object_type: props.objectType,
			object_id: props.objectId,
			company_id: props.companyId,
		})
		attachments.value = Array.isArray(data) ? data : []
		selectFirstAttachment()
	} catch (err) {
		alert(err.message || t('Failed to load attachments'))
	} finally {
		loading.value = false
	}
}

function selectFirstAttachment() {
	previewImageError.value = false
	if (!attachments.value.length) {
		selectedAttachmentId.value = null
		return
	}
	if (!attachments.value.some(a => a.id === selectedAttachmentId.value)) {
		selectedAttachmentId.value = attachments.value[0].id
	}
}

function selectAttachment(att) {
	previewImageError.value = false
	selectedAttachmentId.value = att.id
}

function previewKindFor(name) {
	const ext = String(name || '').split('.').pop().toLowerCase()
	const images = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg']
	if (images.includes(ext)) return 'image'
	if (ext === 'pdf') return 'pdf'
	return null
}

function triggerFilePicker() {
	fileInput.value?.click()
}

async function onFileSelected(event) {
	const file = event.target.files?.[0]
	if (!file) return

	const formData = new FormData()
	formData.append('object_type', props.objectType)
	formData.append('object_id', String(props.objectId))
	formData.append('company_id', String(props.companyId))
	if (uploadTag.value.trim() !== '') {
		formData.append('tag', uploadTag.value.trim())
	}
	formData.append('file', file)

	uploading.value = true
	try {
		await postForm('/attachment/upload', formData)
		await fetchAttachments()
	} catch (err) {
		alert(err.message || t('Upload failed'))
	} finally {
		uploading.value = false
		uploadTag.value = ''
		event.target.value = ''
	}
}

async function deleteAttachment(att) {
	if (!confirm(t('Delete this attachment?'))) return
	try {
		await post('/attachment/delete', { id: att.id })
		await fetchAttachments()
	} catch (err) {
		alert(err.message || t('Delete failed'))
	}
}

function formatFileSize(bytes) {
	if (!bytes) return ''
	if (bytes < 1024) return bytes + ' B'
	if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB'
	return (bytes / 1048576).toFixed(1) + ' MB'
}
</script>

<style scoped>
.hrm-attachments {
	flex: 1;
	min-height: 0;
	display: flex;
	flex-direction: column;
}

.hrm-attachments__top {
	flex: 1;
	min-height: 0;
	display: flex;
	flex-direction: column;
}

.hrm-attachments__top h3 {
	margin: 0 0 8px;
	font-size: 15px;
}

.hrm-attachments__preview {
	flex: 0 0 45%;
	min-height: 0;
	margin-top: 8px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	background: var(--color-background-hover);
	display: flex;
	align-items: center;
	justify-content: center;
	overflow: hidden;
	position: relative;
}

.hrm-attachments__preview-download {
	position: absolute;
	top: 6px;
	right: 6px;
	display: flex;
	align-items: center;
	justify-content: center;
	width: 32px;
	height: 32px;
	border-radius: var(--border-radius);
	color: var(--color-main-text);
	background: var(--color-main-background);
	box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
	text-decoration: none;
	transition: background 0.15s, color 0.15s;
}

.hrm-attachments__preview-download:hover {
	background: var(--color-background-hover);
	color: var(--color-primary-element);
}

.hrm-attachments__preview-delete {
	position: absolute;
	top: 6px;
	left: 6px;
	display: flex;
	align-items: center;
	justify-content: center;
	width: 32px;
	height: 32px;
	border: none;
	border-radius: var(--border-radius);
	color: var(--color-error);
	background: var(--color-main-background);
	box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
	font-size: 20px;
	font-weight: bold;
	line-height: 1;
	cursor: pointer;
	transition: background 0.15s, color 0.15s;
	padding: 0;
}

.hrm-attachments__preview-delete:hover,
.hrm-attachments__preview-delete:focus {
	background: var(--color-background-hover);
}

.hrm-attachments__preview-image {
	width: 100%;
	height: 100%;
	object-fit: contain;
}

.hrm-attachments__preview-pdf {
	width: 100%;
	height: 100%;
	border: none;
}

.hrm-attachments__preview-empty {
	color: var(--color-text-maxcontrast);
	font-size: 13px;
	padding: 16px;
}

.hrm-attachments__list-container {
	flex: 1;
	min-height: 0;
	overflow-y: auto;
}

.hrm-attachments__list {
	display: flex;
	flex-direction: column;
	gap: 4px;
}

.hrm-attachments__row {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 8px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	font-size: 13px;
	cursor: pointer;
}

.hrm-attachments__row--selected {
	border-color: var(--color-primary-element);
	background: rgba(var(--color-primary-element-rgb), 0.08);
}

.hrm-attachments__arrow {
	flex-shrink: 0;
	color: var(--color-text-maxcontrast);
	transition: transform 0.15s, color 0.15s;
}

.hrm-attachments__row--selected .hrm-attachments__arrow {
	transform: rotate(90deg);
	color: var(--color-primary-element);
}

.hrm-attachments__name {
	flex: 1;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.hrm-attachments__size {
	color: var(--color-text-maxcontrast);
	font-size: 12px;
	white-space: nowrap;
}

.hrm-attachments__delete {
	display: flex;
	align-items: center;
	justify-content: center;
	width: 28px;
	height: 28px;
	border: none;
	border-radius: 50%;
	background: var(--color-main-background);
	color: var(--color-error);
	box-shadow: var(--color-box-shadow);
	cursor: pointer;
	font-size: 20px;
	font-weight: bold;
	line-height: 1;
	padding: 0;
	flex-shrink: 0;
}

.hrm-attachments__delete:hover,
.hrm-attachments__delete:focus {
	background: var(--color-background-hover);
}

.hrm-attachments__tag-badge {
	font-size: 11px;
	color: var(--color-primary-element);
	background: rgba(var(--color-primary-element-rgb), 0.08);
	padding: 2px 6px;
	border-radius: 4px;
	white-space: nowrap;
}

.hrm-attachments__upload {
	flex-shrink: 0;
	margin-bottom: 12px;
}

.hrm-attachments__upload-tag {
	margin-bottom: 8px;
	max-width: 240px;
}

.hrm-attachments__upload-progress {
	display: flex;
	align-items: center;
	gap: 8px;
	color: var(--color-text-maxcontrast);
	font-size: 13px;
}

.hrm-attachments__loading {
	display: flex;
	justify-content: center;
	padding: 24px;
}

.hrm-attachments__empty {
	color: var(--color-text-maxcontrast);
	font-size: 13px;
	padding: 16px;
}

.hidden {
	display: none;
}
</style>
