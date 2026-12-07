<?php

declare(strict_types=1);

namespace DevCraft\Modules\Connections\Ajax;

use DevCraft\Core\Http\AjaxRequest;
use DevCraft\Core\Http\Attribute\AccessRole;
use DevCraft\Core\Http\JsonResponse;
use DevCraft\Core\Exception\JsonResponseException;
use DevCraft\Core\Interfaces\AjaxHandlerInterface;
use DevCraft\Core\Interfaces\ResponseInterface;
use DevCraft\Modules\Connections\Services\CollectionService;
use DevCraft\Modules\Connections\Support\AjaxFail;
use Throwable;

/**
 * Порядок сборок.
 */
#[AccessRole(AccessRole::MOD)]
final class ReorderCollectionsHandler implements AjaxHandlerInterface {

	public function handle(AjaxRequest $request): ResponseInterface {
		try {
			$ids = $request->data['ids'] ?? [];

			if(!is_array($ids)) {
				$ids = [];
			}

			(new CollectionService())->reorder(array_map('intval', $ids));

			return JsonResponse::toast(__('Порядок сборок сохранён'));
		} catch(JsonResponseException $e) {
			return $e->response();
		} catch(Throwable $e) {
			return AjaxFail::fromThrowable($e);
		}
	}

}
