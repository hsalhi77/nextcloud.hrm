<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Department>
 */
class DepartmentMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'hr_departments', Department::class);
	}

	public function find(int $id): Department {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_departments')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_departments')
			->orderBy('title', 'ASC');
		return $this->findEntities($qb);
	}

	public function findByCompany(int $companyId, bool $activeOnly = true): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_departments')
			->where($qb->expr()->eq('oc_hr_companies_id', $qb->createNamedParameter($companyId, IQueryBuilder::PARAM_INT)))
			->orderBy('title', 'ASC');

		if ($activeOnly) {
			$qb->andWhere($qb->expr()->eq('isactive', $qb->createNamedParameter(true, IQueryBuilder::PARAM_BOOL)));
		}

		return $this->findEntities($qb);
	}
}
