<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\AppInfo\Application;
use OCP\IGroupManager;
use Psr\Log\LoggerInterface;

class AppSetupService {
	private IGroupManager $groupManager;
	private LoggerInterface $logger;

	public function __construct(IGroupManager $groupManager, LoggerInterface $logger) {
		$this->groupManager = $groupManager;
		$this->logger = $logger;
	}

	/**
	 * Ensure the global HRM Admin group exists.
	 */
	public function ensureHrAdminGroup(): void {
		$groupId = Application::HR_ADMIN_GROUP;

		if ($this->groupManager->groupExists($groupId)) {
			$this->logger->debug('HRM Admin group already exists');
			return;
		}

		$group = $this->groupManager->createGroup($groupId);
		if ($group !== null) {
			$this->logger->info('Created HRM Admin group');
		} else {
			$this->logger->warning('Could not create HRM Admin group');
		}
	}
}
