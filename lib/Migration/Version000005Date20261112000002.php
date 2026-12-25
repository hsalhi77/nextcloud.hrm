<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Add country FK to hr_city.
 */
class Version000005Date20261112000002 extends SimpleMigrationStep {

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('hr_city')) {
			$table = $schema->getTable('hr_city');

			if (!$table->hasColumn('oc_hr_country_id')) {
				$table->addColumn('oc_hr_country_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);

				if ($schema->hasTable('hr_country')) {
					$table->addForeignKeyConstraint(
						$schema->getTable('hr_country'),
						['oc_hr_country_id'],
						['id'],
						[],
						'hr_city_country_fk'
					);
				}
			}
		}

		return $schema;
	}
}
