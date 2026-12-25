<?php

declare(strict_types=1);

namespace OCA\Hrm\Setup;

use OCA\Hrm\Service\AppSetupService;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

class AppSetup implements IRepairStep {
	private AppSetupService $appSetupService;

	public function __construct(AppSetupService $appSetupService) {
		$this->appSetupService = $appSetupService;
	}

	public function getName(): string {
		return 'Create HRM Admin group';
	}

	public function run(IOutput $output): void {
		$this->appSetupService->ensureHrAdminGroup();
		$output->info('HRM Admin group is ready');
	}
}
