<?php

declare(strict_types=1);

namespace DevCraft\Modules\Connections\Ajax;

use DevCraft\Core\Http\AjaxRequest;
use DevCraft\Core\Http\Attribute\AccessRole;
use DevCraft\Core\Http\JsonResponse;
use DevCraft\Core\Exception\JsonResponseException;
use DevCraft\Core\Interfaces\AjaxHandlerInterface;
use DevCraft\Core\Interfaces\ResponseInterface;
use DevCraft\Modules\Connections\Services\NewsLookupService;
use DevCraft\Modules\Connections\Services\TreeViewService;
use DevCraft\Modules\Connections\Support\AjaxFail;
use Throwable;

/**
 * Поиск новостей для добавления в сборку.
 */
#[AccessRole(AccessRole::MOD)]
final class SearchNewsHandler implements AjaxHandlerInterface {

	public function handle(AjaxRequest $request): ResponseInterface {
		try {
			$query = (string) ($request->data['q'] ?? $request->data['query'] ?? '');
			$limit = (int) ($request->data['limit'] ?? 20);
			$items = NewsLookupService::search($query, $limit);

			return JsonResponse::ok([
				'items' => $items,
				'html'  => (new TreeViewService())->renderSearchResults($items),
			]);
		} catch(JsonResponseException $e) {
			return $e->response();
		} catch(Throwable $e) {
			return AjaxFail::fromThrowable($e);
		}
	}

}
