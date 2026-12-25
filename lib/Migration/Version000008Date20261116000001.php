<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Drop the legacy hr_companies.city varchar column (replaced by oc_hr_city_id FK).
 */
class Version000008Date20261116000001 extends SimpleMigrationStep {

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('hr_companies')) {
			$table = $schema->getTable('hr_companies');

			if ($table->hasColumn('city')) {
				$table->dropColumn('city');
			}
		}

		return $schema;
	}
}
