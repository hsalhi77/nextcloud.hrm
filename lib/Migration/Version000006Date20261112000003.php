<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Make hr_city.oc_hr_country_id NOT NULL.
 */
class Version000006Date20261112000003 extends SimpleMigrationStep {

	public function __construct(
		private IDBConnection $connection,
	) {
	}

	public function preSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		// Remove rows that would violate the NOT NULL constraint.
		$this->connection->executeStatement(
			'DELETE FROM `*PREFIX*hr_city` WHERE `oc_hr_country_id` IS NULL'
		);
	}

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('hr_city')) {
			$table = $schema->getTable('hr_city');

			if ($table->hasColumn('oc_hr_country_id')) {
				$column = $table->getColumn('oc_hr_country_id');
				$column->setNotnull(true);
			}
		}

		return $schema;
	}
}
