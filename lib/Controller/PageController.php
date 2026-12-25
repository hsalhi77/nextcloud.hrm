<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserSession;

class PageController extends Controller {
	private IUserSession $userSession;
	private IGroupManager $groupManager;
	private IInitialState $initialState;

	public function __construct(
		string $appName,
		IRequest $request,
		IUserSession $userSession,
		IGroupManager $groupManager,
		IInitialState $initialState
	) {
		parent::__construct($appName, $request);
		$this->userSession = $userSession;
		$this->groupManager = $groupManager;
		$this->initialState = $initialState;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function index(): TemplateResponse {
		$user = $this->userSession->getUser();
		if ($user !== null) {
			$groups = $this->groupManager->getUserGroupIds($user);
			$this->initialState->provideInitialState('user', [
				'uid' => $user->getUID(),
				'displayName' => $user->getDisplayName(),
				'isAdmin' => in_array('admin', $groups, true),
				'groups' => $groups,
			]);
		}

		return new TemplateResponse('hrm', 'index');
	}
}
