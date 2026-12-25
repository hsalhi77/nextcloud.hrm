<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Rename tables that were incorrectly created with a duplicated prefix.
 *
 * The initial migrations used logical names starting with "oc_hr_", which Nextcloud
 * prefixed again to "oc_oc_hr_" on installations with the default "oc_" table prefix.
 * This migration renames them to the correct logical "hr_" names.
 */
class Version000003Date20261112000000 extends SimpleMigrationStep {

	private const RENAME_MAP = [
		'oc_hr_city' => 'hr_city',
		'oc_hr_authoritylov' => 'hr_authoritylov',
		'oc_hr_country' => 'hr_country',
		'oc_hr_companies' => 'hr_companies',
		'oc_hr_departments' => 'hr_departments',
		'oc_hr_employee' => 'hr_employee',
		'oc_hr_attachment' => 'hr_attachment',
		'oc_hr_document' => 'hr_document',
		'oc_hr_leave' => 'hr_leave',
		'oc_hr_transfers' => 'hr_transfers',
		'oc_hr_salary' => 'hr_salary',
		'oc_hr_acl' => 'hr_acl',
	];

	public function __construct(
		private IDBConnection $connection,
	) {
	}

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		// Schema changes are applied manually in postSchemaChange because
		// ISchemaWrapper does not expose a renameTable() method.
		return null;
	}

	public function postSchemaChange(IOutput $output, \Closure $schemaClosure, array $options): void {
		$prefix = $options['tablePrefix'] ?? '';
		$platform = $this->connection->getDatabasePlatform();

		foreach (self::RENAME_MAP as $oldLogical => $newLogical) {
			$oldExists = $this->connection->tableExists($oldLogical);
			$newExists = $this->connection->tableExists($newLogical);

			if (!$oldExists) {
				// Already renamed or never created with the duplicated prefix.
				continue;
			}

			if ($newExists) {
				$output->warning("Cannot rename {$oldLogical} to {$newLogical}: target table already exists.");
				continue;
			}

			$oldActual = $prefix . $oldLogical;
			$newActual = $prefix . $newLogical;

			foreach ($platform->getRenameTableSQL($oldActual, $newActual) as $sql) {
				$this->connection->executeStatement($sql);
			}

			$output->info("Renamed table {$oldActual} to {$newActual}.");
		}
	}
}
