<?php

declare(strict_types=1);

namespace DevCraft\Modules\Connections\Ajax;

use DevCraft\Core\Http\AjaxRequest;
use DevCraft\Core\Http\Attribute\AccessRole;
use DevCraft\Core\Http\JsonResponse;
use DevCraft\Core\Exception\JsonResponseException;
use DevCraft\Core\Interfaces\AjaxHandlerInterface;
use DevCraft\Core\Interfaces\ResponseInterface;
use DevCraft\Modules\Connections\Services\CollectionTypeService;
use DevCraft\Modules\Connections\Support\AjaxFail;
use Throwable;

/**
 * CRUD категорий сборок.
 */
#[AccessRole(AccessRole::MOD)]
final class CollectionTypesHandler implements AjaxHandlerInterface {

	public function handle(AjaxRequest $request): ResponseInterface {
		try {
			$service = new CollectionTypeService();
			$action  = (string) ($request->data['action'] ?? 'list');

			return match($action) {
				'list' => JsonResponse::ok(['items' => $service->list()]),
				'create' => JsonResponse::toast(__('Категория создана'), [
					'id'   => ($type = $service->create(
						(string) ($request->data['name'] ?? ''),
						isset($request->data['slug']) ? (string) $request->data['slug'] : null,
					))->id(),
					'name' => $type->name,
					'slug' => $type->slug,
				]),
				'update' => $this->update($service, $request),
				'delete' => $this->delete($service, $request),
				'reorder' => $this->reorder($service, $request),
				default => JsonResponse::fail(__('Ошибка'), __('Неизвестное действие'), 'error', 400),
			};
		} catch(JsonResponseException $e) {
			return $e->response();
		} catch(Throwable $e) {
			return AjaxFail::fromThrowable($e);
		}
	}

	private function update(CollectionTypeService $service, AjaxRequest $request): ResponseInterface {
		$id   = (int) ($request->data['id'] ?? 0);
		$type = $service->repo()->findOneById($id);

		if($type === null) {
			return JsonResponse::fail(__('Ошибка'), __('Категория сборки не найдена'), 'error', 404);
		}

		$service->update(
			$type,
			(string) ($request->data['name'] ?? ''),
			array_key_exists('slug', $request->data) ? (string) $request->data['slug'] : null,
		);

		return JsonResponse::toast(__('Категория сохранена'), [
			'id'   => $type->id(),
			'name' => $type->name,
			'slug' => $type->slug,
		]);
	}

	private function delete(CollectionTypeService $service, AjaxRequest $request): ResponseInterface {
		$id   = (int) ($request->data['id'] ?? 0);
		$type = $service->repo()->findOneById($id);

		if($type === null) {
			return JsonResponse::fail(__('Ошибка'), __('Категория сборки не найдена'), 'error', 404);
		}

		$service->delete($type);

		return JsonResponse::toast(__('Категория удалена'));
	}

	private function reorder(CollectionTypeService $service, AjaxRequest $request): ResponseInterface {
		$ids = $request->data['ids'] ?? [];

		if(!is_array($ids)) {
			$ids = [];
		}

		$service->reorder(array_map('intval', $ids));

		return JsonResponse::toast(__('Порядок категорий сохранён'));
	}

}
