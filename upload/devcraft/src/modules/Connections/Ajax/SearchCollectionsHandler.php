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
 * Поиск сборок по названию (форма новости / длинные списки).
 */
#[AccessRole(AccessRole::MOD)]
final class SearchCollectionsHandler implements AjaxHandlerInterface {

	public function handle(AjaxRequest $request): ResponseInterface {
		try {
			$query = (string) ($request->data['q'] ?? $request->data['query'] ?? '');
			$limit = (int) ($request->data['limit'] ?? 50);
			$items = (new CollectionService())->searchByTitle($query, $limit);

			return JsonResponse::ok([
				'items' => $items,
			]);
		} catch(JsonResponseException $e) {
			return $e->response();
		} catch(Throwable $e) {
			return AjaxFail::fromThrowable($e);
		}
	}

}
