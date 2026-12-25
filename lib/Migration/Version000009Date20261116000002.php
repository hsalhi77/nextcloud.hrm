<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Restore soft-deleted authority LOV rows and remove test junk.
 *
 * All authority rows entered through the UI were accidentally soft-deleted
 * (isactive = 0). The data is intact, so reactivate it. Also hard-deletes
 * the temporary test rows created during API debugging.
 */
class Version000009Date20261116000002 extends SimpleMigrationStep {

	/** Titles of throwaway rows created while debugging the API. */
	private const TEST_TITLES = [
		'TestAuth',
		'T_mainland',
		'T_freezone',
		'T_offshore',
		'T_freezone_offshore',
		'IsActiveProbe',
	];

	public function __construct(
		private IDBConnection $connection,
	) {
	}

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		// Schema untouched — data migration only.
		return null;
	}

	public function postSchemaChange(IOutput $output, \Closure $schemaClosure, array $options): void {
		$qb = $this->connection->getQueryBuilder();

		// Hard-delete test junk.
		$qb->delete('hr_authoritylov')
			->where($qb->expr()->in('title', $qb->createNamedParameter(self::TEST_TITLES, IQueryBuilder::PARAM_STR_ARRAY)));
		$deleted = $qb->executeStatement();
		if ($deleted > 0) {
			$output->info("Deleted $deleted test authority rows.");
		}

		// Reactivate everything else that was soft-deleted.
		$qb = $this->connection->getQueryBuilder();
		$qb->update('hr_authoritylov')
			->set('isactive', $qb->createNamedParameter(true, IQueryBuilder::PARAM_BOOL))
			->set('deleted', $qb->createNamedParameter(null, IQueryBuilder::PARAM_NULL))
			->where($qb->expr()->eq('isactive', $qb->createNamedParameter(false, IQueryBuilder::PARAM_BOOL)));
		$restored = $qb->executeStatement();
		$output->info("Reactivated $restored authority rows.");
	}
}
