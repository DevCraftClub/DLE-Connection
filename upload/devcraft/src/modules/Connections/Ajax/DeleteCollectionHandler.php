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
 * Удаление сборки.
 */
#[AccessRole(AccessRole::MOD)]
final class DeleteCollectionHandler implements AjaxHandlerInterface {

	public function handle(AjaxRequest $request): ResponseInterface {
		try {
			$service    = new CollectionService();
			$id         = (int) ($request->data['id'] ?? 0);
			$collection = $service->collectionsRepo()->findOneById($id);

			if($collection === null) {
				return JsonResponse::fail(__('Ошибка'), __('Сборка не найдена'), 'error', 404);
			}

			$service->delete($collection);

			return JsonResponse::toast(__('Сборка удалена'));
		} catch(JsonResponseException $e) {
			return $e->response();
		} catch(Throwable $e) {
			return AjaxFail::fromThrowable($e);
		}
	}

}
