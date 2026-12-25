<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Http\StreamFileResponse;
use OCA\Hrm\Service\AttachmentService;
use OCA\Hrm\Service\PermissionDeniedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Files\NotFoundException as FilesNotFoundException;
use OCP\IRequest;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class AttachmentController extends Controller {
	private AttachmentService $attachmentService;
	private IUserSession $userSession;
	private LoggerInterface $logger;

	public function __construct(
		string $appName,
		IRequest $request,
		AttachmentService $attachmentService,
		IUserSession $userSession,
		LoggerInterface $logger
	) {
		parent::__construct($appName, $request);
		$this->attachmentService = $attachmentService;
		$this->userSession = $userSession;
		$this->logger = $logger;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function list(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();

			$objectType = $params['object_type'] ?? '';
			$objectId = (int)($params['object_id'] ?? 0);
			$companyId = (int)($params['company_id'] ?? 0);

			if ($objectType === '' || $objectId <= 0 || $companyId <= 0) {
				throw new \InvalidArgumentException('object_type, object_id and company_id are required');
			}

			$attachments = $this->attachmentService->list($objectType, $objectId, $companyId, $user);
			return $this->serializeAttachments($attachments);
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function upload(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();

			$objectType = $params['object_type'] ?? '';
			$objectId = (int)($params['object_id'] ?? 0);
			$companyId = (int)($params['company_id'] ?? 0);

			if ($objectType === '' || $objectId <= 0 || $companyId <= 0) {
				throw new \InvalidArgumentException('object_type, object_id and company_id are required');
			}

			$uploadedFile = $this->request->getUploadedFile('file');
			if ($uploadedFile === null) {
				throw new \InvalidArgumentException('No file uploaded');
			}

			$error = (int)($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE);
			if ($error !== UPLOAD_ERR_OK) {
				throw new \InvalidArgumentException('File upload failed with error code ' . $error);
			}

			$tag = $params['tag'] ?? null;
			if (!is_string($tag) || trim($tag) === '') {
				$tag = null;
			} else {
				$tag = trim($tag);
			}

			$attachment = $this->attachmentService->store($objectType, $objectId, $companyId, $uploadedFile, $user, $tag);
			return $this->serializeAttachment($attachment);
		}, Http::STATUS_CREATED);
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function delete(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();
			$id = (int)($params['id'] ?? 0);

			if ($id <= 0) {
				throw new \InvalidArgumentException('Attachment id is required');
			}

			return ['deleted' => $this->attachmentService->delete($id, $user)];
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 * @param int $id
	 */
	public function file(int $id) {
		try {
			if (!$this->attachmentService->isAvailable()) {
				return new JSONResponse([
					'success' => false,
					'message' => 'Attachments require the Group Folders app',
				], Http::STATUS_SERVICE_UNAVAILABLE);
			}

			$data = $this->attachmentService->getFile($id, $this->getCurrentUser());
		} catch (PermissionDeniedException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => $e->getMessage(),
			], Http::STATUS_FORBIDDEN);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => 'Attachment not found',
			], Http::STATUS_NOT_FOUND);
		} catch (FilesNotFoundException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => 'Attachment file not found',
			], Http::STATUS_NOT_FOUND);
		} catch (\Throwable $e) {
			$this->logger->error('HRM attachment stream failed: ' . $e->getMessage(), [
				'app' => 'hrm',
				'attachmentId' => $id,
				'exceptionClass' => get_class($e),
			]);
			return new JSONResponse([
				'success' => false,
				'message' => 'Attachment unavailable',
			], Http::STATUS_INTERNAL_SERVER_ERROR);
		}

		$stream = $data['file']->fopen('r');
		if (!is_resource($stream)) {
			return new JSONResponse([
				'success' => false,
				'message' => 'Attachment unavailable',
			], Http::STATUS_INTERNAL_SERVER_ERROR);
		}

		return new StreamFileResponse(
			$stream,
			$data['size'],
			$data['mime'],
			md5((string)$data['file']->getId()),
			$this->request->getHeader('Range') ?: null,
			$this->request->getHeader('If-None-Match') ?: null,
			$this->request->getParam('download') === '1',
			$data['name']
		);
	}

	/**
	 * @return mixed
	 */
	private function handle(callable $callback, int $successStatus = Http::STATUS_OK) {
		try {
			if (!$this->attachmentService->isAvailable()) {
				return new JSONResponse([
					'success' => false,
					'message' => 'Attachments require the Group Folders app',
				], Http::STATUS_SERVICE_UNAVAILABLE);
			}

			$data = $callback();
			return new JSONResponse([
				'success' => true,
				'data' => $data,
			], $successStatus);
		} catch (\InvalidArgumentException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => $e->getMessage(),
			], Http::STATUS_BAD_REQUEST);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => 'Attachment not found',
			], Http::STATUS_NOT_FOUND);
		} catch (PermissionDeniedException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => $e->getMessage(),
			], Http::STATUS_FORBIDDEN);
		} catch (\Throwable $e) {
			$this->logger->error('HRM attachment request failed: ' . $e->getMessage(), [
				'app' => 'hrm',
				'exceptionClass' => get_class($e),
			]);
			return new JSONResponse([
				'success' => false,
				'message' => 'An unexpected error occurred',
			], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}

	private function getCurrentUser(): \OCP\IUser {
		$user = $this->userSession->getUser();
		if ($user === null) {
			throw new \RuntimeException('Not authenticated');
		}
		return $user;
	}

	private function getPayload(): array {
		$params = $this->request->getParams();

		if (!is_array($params)) {
			$params = [];
		}

		// Fallback for JSON payloads that are not automatically decoded.
		if (empty($params)) {
			$input = file_get_contents('php://input');
			$decoded = json_decode($input, true);
			if (is_array($decoded)) {
				$params = $decoded;
			}
		}

		return $params;
	}

	private function serializeAttachment(\OCA\Hrm\Db\Attachment $attachment): array {
		return [
			'id' => $attachment->getId(),
			'objectType' => $attachment->getObjectType(),
			'objectId' => $attachment->getObjectId(),
			'tag' => $attachment->getTag(),
			'fileId' => $attachment->getFileId(),
			'filePath' => $attachment->getFilePath(),
			'fileName' => $attachment->getFileName(),
			'mimeType' => $attachment->getMimeType(),
			'size' => $attachment->getSize(),
			'createdBy' => $attachment->getCreatedBy(),
			'created' => $attachment->getCreated()?->format(\DateTime::ATOM),
			'updated' => $attachment->getUpdated()?->format(\DateTime::ATOM),
			'deleted' => $attachment->getDeleted()?->format(\DateTime::ATOM),
			'isactive' => $attachment->getIsactive(),
		];
	}

	/**
	 * @param \OCA\Hrm\Db\Attachment[] $attachments
	 */
	private function serializeAttachments(array $attachments): array {
		return array_map([$this, 'serializeAttachment'], $attachments);
	}
}
