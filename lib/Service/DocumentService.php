<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\Document;
use OCA\Hrm\Db\DocumentMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IUser;

class DocumentService {
	private DocumentMapper $documentMapper;
	private EmployeeService $employeeService;
	private CompanyService $companyService;
	private PermissionService $permissionService;

	private const ALLOWED_EMPLOYEE_TYPES = ['contract', 'passport', 'visa', 'id', 'labor_card', 'emirates_id', 'other'];
	private const ALLOWED_COMPANY_TYPES = ['moa', 'coi', 'labor_card', 'immigration_card', 'resolution', 'trade_license', 'other'];

	public function __construct(
		DocumentMapper $documentMapper,
		EmployeeService $employeeService,
		CompanyService $companyService,
		PermissionService $permissionService
	) {
		$this->documentMapper = $documentMapper;
		$this->employeeService = $employeeService;
		$this->companyService = $companyService;
		$this->permissionService = $permissionService;
	}

	/**
	 * Return active documents for an employee the user can access.
	 *
	 * @return Document[]
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function findByEmployee(int $employeeId, IUser $user): array {
		if ($employeeId <= 0) {
			throw new \InvalidArgumentException('Employee id is required');
		}

		$this->employeeService->find($employeeId, $user);

		return $this->filterActive($this->documentMapper->findByEmployee($employeeId));
	}

	/**
	 * Return all active documents across companies. Editors see everything;
	 * other users only see documents of companies they can access.
	 *
	 * @return Document[]
	 */
	public function findAll(IUser $user): array {
		$documents = $this->filterActive($this->documentMapper->findAll());

		if ($this->permissionService->canEdit($user)) {
			return $documents;
		}

		$accessibleIds = [];
		foreach ($this->companyService->findAllAccessible($user) as $company) {
			$accessibleIds[$company->getId()] = true;
		}

		return array_values(array_filter(
			$documents,
			function (Document $document) use ($accessibleIds): bool {
				$companyId = $document->getOcHrCompanyId();
				if ($companyId === null && $document->getOcHrEmployeeId() !== null) {
					// Legacy employee document without a company id — resolve via employee.
					try {
						$companyId = $this->employeeService
							->find($document->getOcHrEmployeeId(), $user)
							->getOcHrCompaniesId();
					} catch (\Throwable $e) {
						return false;
					}
				}
				return $companyId !== null && isset($accessibleIds[$companyId]);
			}
		));
	}

	/**
	 * Return active documents for a company the user can access.
	 *
	 * @return Document[]
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function findByCompany(int $companyId, IUser $user): array {
		if ($companyId <= 0) {
			throw new \InvalidArgumentException('Company id is required');
		}

		$this->companyService->find($companyId, $user);

		return $this->filterActive($this->documentMapper->findByCompany($companyId));
	}

	/**
	 * Fetch a single active document if the user can access its owner
	 * (employee or company).
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function find(int $id, IUser $user): Document {
		$document = $this->documentMapper->find($id);

		if (!$document->getIsactive()) {
			throw new DoesNotExistException('Document not found');
		}

		$this->assertDocumentAccess($document, $user);

		return $document;
	}

	/**
	 * Create a new document for an employee.
	 *
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 * @throws DoesNotExistException
	 */
	public function create(array $data, IUser $user): Document {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$employeeId = $this->getOptionalInt($data, 'oc_hr_employee_id');
		$companyId = $this->getOptionalInt($data, 'oc_hr_company_id');

		if ($employeeId === null && $companyId === null) {
			throw new \InvalidArgumentException('Employee id or company id is required');
		}

		if ($employeeId !== null) {
			$employee = $this->employeeService->find($employeeId, $user);
			// Employee documents always belong to the employee's company —
			// ignore any company id sent alongside the employee id.
			$companyId = $employee->getOcHrCompaniesId();
		} elseif ($companyId !== null) {
			$this->companyService->find($companyId, $user);
		}

		$document = new Document();
		$document->setOcHrEmployeeId($employeeId);
		$document->setOcHrCompanyId($companyId);
		$document->setType($this->validateType($data, $employeeId !== null ? self::ALLOWED_EMPLOYEE_TYPES : self::ALLOWED_COMPANY_TYPES));
		$document->setDetails($this->getOptionalString($data, 'details'));
		$document->setIssueDate($this->getOptionalDate($data, 'issue_date'));
		$document->setExpiryDate($this->getOptionalDate($data, 'expiry_date'));
		$document->setRemarks($this->getOptionalString($data, 'remarks'));
		$document->setAttachmentId($this->getOptionalInt($data, 'attachment_id'));
		$document->setIsactive(true);

		return $this->documentMapper->insert($document);
	}

	/**
	 * Update a document.
	 *
	 * @throws DoesNotExistException
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 */
	public function update(int $id, array $data, IUser $user): Document {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$document = $this->find($id, $user);

		if (array_key_exists('oc_hr_employee_id', $data)) {
			$employeeId = $this->getOptionalInt($data, 'oc_hr_employee_id');
			if ($employeeId !== $document->getOcHrEmployeeId()) {
				if ($employeeId !== null) {
					$this->employeeService->find($employeeId, $user);
				}
				$document->setOcHrEmployeeId($employeeId);
			}
		}

		if (array_key_exists('oc_hr_company_id', $data)) {
			$companyId = $this->getOptionalInt($data, 'oc_hr_company_id');
			if ($companyId !== $document->getOcHrCompanyId()) {
				if ($companyId !== null) {
					$this->companyService->find($companyId, $user);
				}
				$document->setOcHrCompanyId($companyId);
			}
		}

		if (array_key_exists('type', $data)) {
			$allowed = $document->getOcHrEmployeeId() !== null ? self::ALLOWED_EMPLOYEE_TYPES : self::ALLOWED_COMPANY_TYPES;
			$document->setType($this->validateType($data, $allowed));
		}

		if (array_key_exists('details', $data)) {
			$document->setDetails($this->getOptionalString($data, 'details'));
		}

		if (array_key_exists('issue_date', $data)) {
			$document->setIssueDate($this->getOptionalDate($data, 'issue_date'));
		}

		if (array_key_exists('expiry_date', $data)) {
			$document->setExpiryDate($this->getOptionalDate($data, 'expiry_date'));
		}

		if (array_key_exists('remarks', $data)) {
			$document->setRemarks($this->getOptionalString($data, 'remarks'));
		}

		if (array_key_exists('attachment_id', $data)) {
			$document->setAttachmentId($this->getOptionalInt($data, 'attachment_id'));
		}

		$document->setUpdated(new \DateTime());

		return $this->documentMapper->update($document);
	}

	/**
	 * Soft-delete a document.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		// Fetch directly (not via find()) so documents whose owning
		// company/employee was deleted can still be removed.
		$document = $this->documentMapper->find($id);
		if (!$document->getIsactive()) {
			throw new DoesNotExistException('Document not found');
		}

		$document->setIsactive(false);
		$document->setDeleted(new \DateTime());
		$document->setUpdated(new \DateTime());
		$this->documentMapper->update($document);

		return true;
	}

	/**
	 * Verify the user can access the document's owner (employee or company).
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	private function assertDocumentAccess(Document $document, IUser $user): void {
		if ($document->getOcHrEmployeeId() !== null) {
			$this->employeeService->find($document->getOcHrEmployeeId(), $user);
			return;
		}

		if ($document->getOcHrCompanyId() !== null) {
			$this->companyService->find($document->getOcHrCompanyId(), $user);
			return;
		}

		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}
	}

	/**
	 * @param Document[] $documents
	 * @return Document[]
	 */
	private function filterActive(array $documents): array {
		return array_values(array_filter(
			$documents,
			static function (Document $document): bool {
				return $document->getIsactive();
			}
		));
	}

	/**
	 * Validate and return the document type.
	 *
	 * @throws \InvalidArgumentException
	 */
	/**
	 * Validate and return the document type against the allowed list for
	 * the document's owner kind (employee or company).
	 *
	 * @param string[] $allowed
	 * @throws \InvalidArgumentException
	 */
	private function validateType(array $data, array $allowed): string {
		if (empty($data['type']) || !is_string($data['type'])) {
			throw new \InvalidArgumentException('Document type is required');
		}

		$type = $data['type'];
		if (!in_array($type, $allowed, true)) {
			throw new \InvalidArgumentException('Invalid document type');
		}

		return $type;
	}

	/**
	 * Return an optional integer field, treating 0 as null.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function getOptionalInt(array $data, string $key): ?int {
		if (!array_key_exists($key, $data) || $data[$key] === null) {
			return null;
		}

		if (!is_numeric($data[$key])) {
			throw new \InvalidArgumentException($key . ' must be a number');
		}

		$value = (int)$data[$key];
		return $value === 0 ? null : $value;
	}

	/**
	 * Return an optional string field, normalizing empty strings to null.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function getOptionalString(array $data, string $key): ?string {
		if (!array_key_exists($key, $data) || $data[$key] === null) {
			return null;
		}

		if (!is_string($data[$key])) {
			throw new \InvalidArgumentException($key . ' must be a string');
		}

		$value = trim($data[$key]);
		return $value === '' ? null : $value;
	}

	/**
	 * Parse an optional date field into a DateTime.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function getOptionalDate(array $data, string $key): ?\DateTime {
		if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
			return null;
		}

		$value = $data[$key];
		if ($value instanceof \DateTime) {
			return $value;
		}

		if (!is_string($value)) {
			throw new \InvalidArgumentException($key . ' must be a valid date');
		}

		$date = \DateTime::createFromFormat('Y-m-d', $value);
		if ($date === false || $date->format('Y-m-d') !== $value) {
			throw new \InvalidArgumentException($key . ' must be a valid date (Y-m-d)');
		}

		return $date;
	}
}
