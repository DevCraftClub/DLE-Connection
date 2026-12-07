<?php

declare(strict_types=1);

namespace DevCraft\Modules\Connections\Support;

use DevCraft\Core\Http\JsonResponse;
use DevCraft\Core\Interfaces\ResponseInterface;
use DevCraft\Core\Logging\LogGenerator;
use DevCraft\Modules\Connections\ConnectionsIdentity;
use Throwable;

/**
 * Единый AJAX-ответ при сбое: полный текст в журнал, клиенту — стабильная фраза.
 */
final class AjaxFail {

	/**
	 * @param string $clientMessage Пусто → «Не удалось выполнить запрос»
	 */
	public static function fromThrowable(Throwable $e, string $clientMessage = ''): ResponseInterface {
		LogGenerator::for(ConnectionsIdentity::MODULE)->log([
			'error' => $e->getMessage(),
			'class' => $e::class,
			'file'  => $e->getFile(),
			'line'  => $e->getLine(),
		], 'error');

		$message = $clientMessage !== ''
			? $clientMessage
			: __('Не удалось выполнить запрос');

		return JsonResponse::fail(__('Ошибка'), $message, 'error', 400);
	}

}
