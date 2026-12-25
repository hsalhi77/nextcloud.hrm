<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Transfer>
 */
class TransferMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'hr_transfers', Transfer::class);
	}

	public function find(int $id): Transfer {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_transfers')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_transfers')
			->orderBy('effective_date', 'DESC');
		return $this->findEntities($qb);
	}

	public function findByEmployee(int $employeeId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_transfers')
			->where($qb->expr()->eq('oc_hr_employee_id', $qb->createNamedParameter($employeeId, IQueryBuilder::PARAM_INT)))
			->orderBy('effective_date', 'DESC');
		return $this->findEntities($qb);
	}
}
