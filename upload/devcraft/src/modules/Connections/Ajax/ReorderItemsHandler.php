<?php

declare(strict_types=1);

namespace DevCraft\Modules\Connections\Ajax;

use DevCraft\Core\Http\AjaxRequest;
use DevCraft\Core\Http\Attribute\AccessRole;
use DevCraft\Core\Http\JsonResponse;
use DevCraft\Core\Exception\JsonResponseException;
use DevCraft\Core\Interfaces\AjaxHandlerInterface;
use DevCraft\Core\Interfaces\ResponseInterface;
use DevCraft\Modules\Connections\Services\ItemService;
use DevCraft\Modules\Connections\Support\AjaxFail;
use DevCraft\Modules\Connections\Support\AutomationHostBridge;
use Throwable;

/**
 * Порядок / перенос элементов между сборками.
 */
#[AccessRole(AccessRole::MOD)]
final class ReorderItemsHandler implements AjaxHandlerInterface {

	public function handle(AjaxRequest $request): ResponseInterface {
		try {
			$rows = $request->data['items'] ?? [];

			if(!is_array($rows)) {
				$rows = [];
			}

			$normalized = [];

			foreach($rows as $row) {
				if(!is_array($row)) {
					continue;
				}

				$normalized[] = [
					'id'            => (int) ($row['id'] ?? 0),
					'collection_id' => (int) ($row['collection_id'] ?? 0),
				];
			}

			$touched = (new ItemService())->reorder($normalized);

			$response = JsonResponse::toast(__('Порядок элементов сохранён'));

			// DevCraft ConnectionsAutomation: start
			$response = AutomationHostBridge::afterMembershipSavedMany($touched, $response);
			// DevCraft ConnectionsAutomation: end

			return $response;
		} catch(JsonResponseException $e) {
			return $e->response();
		} catch(Throwable $e) {
			return AjaxFail::fromThrowable($e);
		}
	}

}
