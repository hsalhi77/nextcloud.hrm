<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\Attachment;
use OCA\Hrm\Db\AttachmentMapper;
use OCA\Hrm\Db\CompanyMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\IUser;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class AttachmentService {
	private AttachmentMapper $attachmentMapper;
	private CompanyMapper $companyMapper;
	private EmployeeService $employeeService;
	private DocumentService $documentService;
	private PermissionService $permissionService;
	private IUserSession $userSession;
	private LoggerInterface $logger;
	private IRootFolder $rootFolder;
	private ?\OCA\GroupFolders\Folder\FolderManager $folderManager = null;

	private const GROUP_PREFIX = 'HRM Company ';

	public function __construct(
		AttachmentMapper $attachmentMapper,
		CompanyMapper $companyMapper,
		EmployeeService $employeeService,
		DocumentService $documentService,
		PermissionService $permissionService,
		IUserSession $userSession,
		LoggerInterface $logger,
		IRootFolder $rootFolder,
		$folderManager = null
	) {
		$this->attachmentMapper = $attachmentMapper;
		$this->companyMapper = $companyMapper;
		$this->employeeService = $employeeService;
		$this->documentService = $documentService;
		$this->permissionService = $permissionService;
		$this->userSession = $userSession;
		$this->logger = $logger;
		$this->rootFolder = $rootFolder;

		if ($folderManager instanceof \OCA\GroupFolders\Folder\FolderManager) {
			$this->folderManager = $folderManager;
		} elseif (class_exists(\OCA\GroupFolders\Folder\FolderManager::class)) {
			try {
				$this->folderManager = \OCP\Server::get(\OCA\GroupFolders\Folder\FolderManager::class);
			} catch (\Throwable $e) {
				$this->logger->warning('HRM: Could not resolve Group Folders FolderManager: ' . $e->getMessage(), ['app' => 'hrm']);
			}
		}
	}

	/**
	 * Check whether the Group Folders app is available.
	 */
	public function isAvailable(): bool {
		return $this->folderManager !== null;
	}

	/**
	 * List attachments for a given object.
	 *
	 * @return Attachment[]
	 */
	public function list(string $objectType, int $objectId, int $companyId, IUser $user): array {
		$this->assertAvailable();
		$this->assertCompanyAccess($user, $companyId);
		$this->assertObjectBelongsToCompany($objectType, $objectId, $companyId, $user);

		return $this->attachmentMapper->findByObject($objectType, $objectId);
	}

	/**
	 * Store an uploaded file in the company group folder.
	 */
	public function store(string $objectType, int $objectId, int $companyId, array $file, IUser $user, ?string $tag = null): Attachment {
		$this->assertAvailable();
		$this->assertCompanyAccess($user, $companyId);
		$this->assertCanEdit($user);
		$this->assertObjectBelongsToCompany($objectType, $objectId, $companyId, $user);

		$tmpName = $file['tmp_name'] ?? '';
		$originalName = $file['name'] ?? '';
		$error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);

		if ($error !== UPLOAD_ERR_OK || $tmpName === '' || !is_uploaded_file($tmpName)) {
			throw new \InvalidArgumentException('File upload failed');
		}

		$size = filesize($tmpName);
		if ($size === false || $size === 0) {
			throw new \InvalidArgumentException('Uploaded file is empty');
		}

		$company = $this->companyMapper->find($companyId);
		// Each company has its own group folder mounted at HRM/<title>,
		// so the object path goes directly inside it — no per-company subfolder.
		$folderSegment = $this->sanitizeFolderSegment($this->extractTitleFromGid($company->getGid()));
		$relativePath = 'HRM/' . $folderSegment . '/' . $this->sanitizeFolderSegment($objectType) . '/' . $objectId;
		$filename = $this->sanitizeFileName($originalName);

		$userFolder = $this->rootFolder->getUserFolder($user->getUID());
		$folder = $this->getOrCreateSubFolder($userFolder, $relativePath);

		$uniqueFilename = $this->makeUniqueFilename($folder, $filename);
		$fileNode = $folder->newFile($uniqueFilename);

		$stream = fopen($tmpName, 'rb');
		if ($stream === false) {
			throw new \RuntimeException('Failed to read uploaded file');
		}
		try {
			$fileNode->putContent($stream);
		} finally {
			if (is_resource($stream)) {
				fclose($stream);
			}
		}

		$attachment = new Attachment();
		$attachment->setObjectType($objectType);
		$attachment->setObjectId($objectId);
		$attachment->setTag($tag);
		$attachment->setFileId($fileNode->getId());
		$attachment->setFilePath($relativePath . '/' . $uniqueFilename);
		$attachment->setFileName($originalName);
		$attachment->setMimeType($file['type'] ?: $this->detectMime($uniqueFilename));
		$attachment->setSize($fileNode->getSize());
		$attachment->setCreatedBy($user->getUID());
		$attachment->setIsactive(true);

		return $this->attachmentMapper->insert($attachment);
	}

	/**
	 * Delete an attachment and its stored file.
	 */
	public function delete(int $id, IUser $user): bool {
		$this->assertAvailable();
		$this->assertCanEdit($user);

		$attachment = $this->attachmentMapper->find($id);

		$companyId = $this->resolveCompanyId($attachment, $user);
		if ($companyId !== null) {
			$this->assertCompanyAccess($user, $companyId);
		}

		$this->deleteStoredFile($attachment, $user);
		$this->attachmentMapper->delete($attachment);

		return true;
	}

	/**
	 * Resolve an attachment's stored file for streaming.
	 *
	 * @return array{file: File, size: int, mime: string, name: string}
	 */
	public function getFile(int $id, IUser $user): array {
		$this->assertAvailable();

		$attachment = $this->attachmentMapper->find($id);

		$companyId = $this->resolveCompanyId($attachment, $user);
		if ($companyId !== null) {
			$this->assertCompanyAccess($user, $companyId);
		} elseif (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Company not accessible');
		}

		$userFolder = $this->rootFolder->getUserFolder($user->getUID());
		$node = $userFolder->get($attachment->getFilePath() ?? '');
		if (!$node instanceof File) {
			throw new NotFoundException('Attachment file not found');
		}

		return [
			'file' => $node,
			'size' => $node->getSize(),
			'mime' => $attachment->getMimeType() ?: $this->detectMime($attachment->getFileName() ?? ''),
			'name' => $attachment->getFileName() ?: basename($attachment->getFilePath() ?? ''),
		];
	}

	/**
	 * Throw if Group Folders is not available.
	 */
	private function assertAvailable(): void {
		if (!$this->isAvailable()) {
			throw new \RuntimeException('Attachments require the Group Folders app');
		}
	}

	/**
	 * Throw if the referenced object does not belong to the given company.
	 *
	 * Supports object_type 'employee' and 'document'. Other object types are
	 * accepted only when the caller has edit permission for the company.
	 */
	private function assertObjectBelongsToCompany(string $objectType, int $objectId, int $companyId, IUser $user): void {
		if ($objectType === 'employee') {
			$employee = $this->employeeService->find($objectId, $user);
			if ($employee->getOcHrCompaniesId() !== $companyId) {
				throw new PermissionDeniedException('Employee does not belong to the company');
			}
			return;
		}

		if ($objectType === 'document') {
			$document = $this->documentService->find($objectId, $user);
			$ownerCompanyId = $document->getOcHrCompanyId();
			if ($ownerCompanyId === null) {
				$ownerCompanyId = $this->employeeService
					->find($document->getOcHrEmployeeId(), $user)
					->getOcHrCompaniesId();
			}
			if ($ownerCompanyId !== $companyId) {
				throw new PermissionDeniedException('Document does not belong to the company');
			}
			return;
		}

		// For other object types, require edit permission as a safeguard.
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}
	}

	/**
	 * Throw if the user cannot access the company.
	 */
	private function assertCompanyAccess(IUser $user, int $companyId): void {
		if (!$this->permissionService->canAccessCompany($user, $companyId)) {
			throw new PermissionDeniedException('Company not accessible');
		}
	}

	/**
	 * Throw if the user cannot edit HRM records.
	 */
	private function assertCanEdit(IUser $user): void {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}
	}

	/**
	 * Extract the company title from a Nextcloud group id.
	 */
	private function extractTitleFromGid(string $gid): string {
		if (str_starts_with($gid, self::GROUP_PREFIX)) {
			return substr($gid, strlen(self::GROUP_PREFIX));
		}
		return $gid;
	}

	/**
	 * Sanitize a string for use as a folder name.
	 */
	private function sanitizeFolderSegment(string $name): string {
		$clean = preg_replace('/[\/:?"<>|\\\\]/', '', trim($name));
		return $clean ?: 'Company';
	}

	/**
	 * Sanitize a file name.
	 */
	private function sanitizeFileName(string $name): string {
		$name = basename($name);
		$name = preg_replace('/[\/:?"<>|\\\\]/', '', $name);
		return $name ?: 'unnamed';
	}

	/**
	 * Generate a unique file name inside the given folder.
	 */
	private function makeUniqueFilename(Folder $folder, string $filename): string {
		if (!$folder->nodeExists($filename)) {
			return $filename;
		}

		$info = pathinfo($filename);
		$base = $info['filename'];
		$ext = isset($info['extension']) ? '.' . $info['extension'] : '';
		$suffix = 1;

		do {
			$candidate = $base . ' (' . $suffix . ')' . $ext;
			$suffix++;
		} while ($folder->nodeExists($candidate));

		return $candidate;
	}

	/**
	 * Get or create a nested folder path relative to a parent folder.
	 */
	private function getOrCreateSubFolder(Folder $parent, string $relativePath): Folder {
		$parts = array_filter(explode('/', $relativePath), fn ($p) => $p !== '');
		$current = $parent;

		foreach ($parts as $part) {
			if ($current->nodeExists($part)) {
				$node = $current->get($part);
				if (!$node instanceof Folder) {
					throw new \RuntimeException('Path exists but is not a folder: ' . $part);
				}
				$current = $node;
			} else {
				$current = $current->newFolder($part);
			}
		}

		return $current;
	}

	/**
	 * Delete the stored file for an attachment.
	 */
	private function deleteStoredFile(Attachment $attachment, IUser $user): void {
		$filePath = $attachment->getFilePath();
		if ($filePath === null || $filePath === '') {
			return;
		}

		try {
			$userFolder = $this->rootFolder->getUserFolder($user->getUID());
			$node = $userFolder->get($filePath);
			if ($node instanceof File && $node->isDeletable()) {
				$node->delete();
			}
		} catch (NotFoundException $e) {
			$this->logger->warning('HRM: Attachment file not found for deletion: ' . $filePath, ['app' => 'hrm']);
		}
	}

	/**
	 * Resolve the company an attachment belongs to from its linked object.
	 *
	 * Current paths are HRM/{companyTitle}/{objectType}/{objectId}/{filename};
	 * legacy paths contain a company_{id} segment — both resolve correctly
	 * from the object rather than by parsing the path.
	 *
	 * Also verifies the user can access the object itself.
	 */
	private function resolveCompanyId(Attachment $attachment, IUser $user): ?int {
		try {
			if ($attachment->getObjectType() === 'employee') {
				return $this->employeeService->find($attachment->getObjectId(), $user)->getOcHrCompaniesId();
			}

			if ($attachment->getObjectType() === 'document') {
				$document = $this->documentService->find($attachment->getObjectId(), $user);
				if ($document->getOcHrCompanyId() !== null) {
					return $document->getOcHrCompanyId();
				}
				if ($document->getOcHrEmployeeId() !== null) {
					return $this->employeeService->find($document->getOcHrEmployeeId(), $user)->getOcHrCompaniesId();
				}
				return null;
			}
		} catch (DoesNotExistException $e) {
			// Linked object was deleted; fall back to the legacy path format.
			return $this->resolveCompanyIdFromPath($attachment->getFilePath() ?? '');
		}

		if ($attachment->getObjectType() === 'company') {
			return $attachment->getObjectId();
		}

		return null;
	}

	/**
	 * Legacy path format: HRM/{companyTitle}/company_{companyId}/...
	 */
	private function resolveCompanyIdFromPath(string $filePath): ?int {
		$parts = explode('/', trim($filePath, '/'));
		if (count($parts) < 3 || $parts[0] !== 'HRM') {
			return null;
		}

		if (preg_match('/^company_(\d+)$/', $parts[2], $m) === 1) {
			return (int)$m[1];
		}

		return null;
	}

	/**
	 * Resolve a previewable MIME type from a stored filename's extension.
	 */
	private function detectMime(string $filename): string {
		$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		$map = [
			'jpg' => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png' => 'image/png',
			'gif' => 'image/gif',
			'webp' => 'image/webp',
			'bmp' => 'image/bmp',
			'svg' => 'image/svg+xml',
			'pdf' => 'application/pdf',
		];
		return $map[$ext] ?? 'application/octet-stream';
	}
}
