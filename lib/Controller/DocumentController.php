<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Db\Document;
use OCA\Hrm\Service\DocumentService;
use OCA\Hrm\Service\PermissionDeniedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class DocumentController extends Controller {
	private DocumentService $documentService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		DocumentService $documentService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->documentService = $documentService;
		$this->userSession = $userSession;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getAll(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();
			$employeeId = (int)($params['employee_id'] ?? 0);
			$companyId = (int)($params['company_id'] ?? 0);
			$all = ($params['all'] ?? '0') === '1' || $params['all'] === 1 || $params['all'] === true;

			if ($all) {
				return $this->serializeDocuments($this->documentService->findAll($user));
			}

			if ($employeeId <= 0 && $companyId <= 0) {
				throw new \InvalidArgumentException('Employee id or company id is required');
			}

			$documents = $employeeId > 0
				? $this->documentService->findByEmployee($employeeId, $user)
				: $this->documentService->findByCompany($companyId, $user);

			return $this->serializeDocuments($documents);
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function show(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();
			$id = (int)($params['id'] ?? 0);

			if ($id <= 0) {
				throw new \InvalidArgumentException('Document id is required');
			}

			return $this->serializeDocument($this->documentService->find($id, $user));
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function create(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();

			$document = $this->documentService->create(
				$this->mapDocumentData($params),
				$user
			);

			return $this->serializeDocument($document);
		}, Http::STATUS_CREATED);
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function update(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();
			$id = (int)($params['id'] ?? 0);

			if ($id <= 0) {
				throw new \InvalidArgumentException('Document id is required');
			}

			$document = $this->documentService->update(
				$id,
				$this->mapDocumentData($params),
				$user
			);

			return $this->serializeDocument($document);
		});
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
				throw new \InvalidArgumentException('Document id is required');
			}

			$this->documentService->delete($id, $user);
			return ['deleted' => true];
		});
	}

	/**
	 * @return mixed
	 */
	private function handle(callable $callback, int $successStatus = Http::STATUS_OK) {
		try {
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
				'message' => 'Document not found',
			], Http::STATUS_NOT_FOUND);
		} catch (PermissionDeniedException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => $e->getMessage(),
			], Http::STATUS_FORBIDDEN);
		} catch (\Throwable $e) {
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

	/**
	 * Map frontend payload keys to the data keys expected by the service.
	 * Only keys present in the input are included so that partial updates work.
	 */
	private function mapDocumentData(array $params): array {
		$map = [
			'oc_hr_employee_id' => ['oc_hr_employee_id', 'employee_id'],
			'oc_hr_company_id' => ['oc_hr_company_id', 'company_id'],
			'type' => ['type'],
			'details' => ['details'],
			'issue_date' => ['issue_date'],
			'expiry_date' => ['expiry_date'],
			'remarks' => ['remarks'],
			'attachment_id' => ['attachment_id'],
		];

		return $this->buildMappedData($params, $map);
	}

	/**
	 * Build a data array containing only keys present in the input params.
	 * @param array<string, string[]> $map
	 */
	private function buildMappedData(array $params, array $map): array {
		$data = [];
		foreach ($map as $dataKey => $inputKeys) {
			foreach ($inputKeys as $inputKey) {
				if (array_key_exists($inputKey, $params)) {
					$data[$dataKey] = $params[$inputKey];
					break;
				}
			}
		}
		return $data;
	}

	private function serializeDocument(Document $document): array {
		return [
			'id' => $document->getId(),
			'oc_hr_employee_id' => $document->getOcHrEmployeeId(),
			'oc_hr_company_id' => $document->getOcHrCompanyId(),
			'type' => $document->getType(),
			'details' => $document->getDetails(),
			'issue_date' => $this->formatDate($document->getIssueDate()),
			'expiry_date' => $this->formatDate($document->getExpiryDate()),
			'remarks' => $document->getRemarks(),
			'attachment_id' => $document->getAttachmentId(),
			'created' => $this->formatDate($document->getCreated()),
			'updated' => $this->formatDate($document->getUpdated()),
			'deleted' => $this->formatDate($document->getDeleted()),
			'isactive' => $document->getIsactive(),
		];
	}

	/**
	 * @param Document[] $documents
	 */
	private function serializeDocuments(array $documents): array {
		return array_map([$this, 'serializeDocument'], $documents);
	}

	private function formatDate(?\DateTime $date): ?string {
		return $date === null ? null : $date->format('Y-m-d');
	}
}
