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
use DevCraft\Modules\Connections\Services\ItemService;
use DevCraft\Modules\Connections\Services\NewsLookupService;
use DevCraft\Modules\Connections\Support\AutomationHostBridge;
use DevCraft\Modules\Connections\Support\AjaxFail;
use Throwable;

/**
 * Создание / переименование сборки.
 */
#[AccessRole(AccessRole::MOD)]
final class SaveCollectionHandler implements AjaxHandlerInterface {

	public function handle(AjaxRequest $request): ResponseInterface {
		try {
			$service     = new CollectionService();
			$id          = (int) ($request->data['id'] ?? 0);
			$title       = (string) ($request->data['title'] ?? '');
			$description = array_key_exists('description', $request->data)
				? (string) $request->data['description']
				: null;
			$typeId      = array_key_exists('type_id', $request->data)
				? (int) $request->data['type_id']
				: null;
			$isSequential = array_key_exists('is_sequential', $request->data)
				? !empty($request->data['is_sequential'])
				: null;
			$membershipChanged = false;

			if($id > 0) {
				$collection = $service->collectionsRepo()->findOneById($id);

				if($collection === null) {
					return JsonResponse::fail(__('Ошибка'), __('Сборка не найдена'), 'error', 404);
				}

				$service->update($collection, $title, $description, $typeId, $isSequential);
			} else {
				$newsId = (int) ($request->data['news_id'] ?? 0);

				if($newsId <= 0) {
					return JsonResponse::fail(
						__('Ошибка'),
						__('Выберите новость, от которой создаётся сборка'),
						'error',
						400,
					);
				}

				if(!NewsLookupService::exists($newsId)) {
					return JsonResponse::fail(__('Ошибка'), __('Новость не найдена'), 'error', 404);
				}

				$collection = $service->create(
					$title,
					$description,
					$typeId ?? 0,
					$isSequential ?? true,
				);
				(new ItemService($service))->add($collection->id(), $newsId);
				$membershipChanged = true;
			}

			$response = JsonResponse::toast(__('Сборка сохранена'), [
				'id'             => $collection->id(),
				'title'          => $collection->title,
				'type_id'        => $collection->type_id,
				'is_sequential'  => $collection->is_sequential,
			]);

			// DevCraft ConnectionsAutomation: start
			if($membershipChanged || $typeId !== null) {
				$response = AutomationHostBridge::afterMembershipSaved($collection->id(), $response);
			}
			// DevCraft ConnectionsAutomation: end

			return $response;
		} catch(JsonResponseException $e) {
			return $e->response();
		} catch(Throwable $e) {
			return AjaxFail::fromThrowable($e);
		}
	}

}
