<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Leave>
 */
class LeaveMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'hr_leave', Leave::class);
	}

	public function find(int $id): Leave {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_leave')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_leave')
			->orderBy('from_date', 'DESC');
		return $this->findEntities($qb);
	}

	public function findByEmployee(int $employeeId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_leave')
			->where($qb->expr()->eq('oc_hr_employee_id', $qb->createNamedParameter($employeeId, IQueryBuilder::PARAM_INT)))
			->orderBy('from_date', 'DESC');
		return $this->findEntities($qb);
	}
}
