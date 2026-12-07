<?php

declare(strict_types=1);

namespace DevCraft\Modules\Connections\Support;

use DevCraft\Core\Http\JsonResponse;
use DevCraft\Core\Interfaces\ResponseInterface;
use DevCraft\Core\Logging\LogGenerator;
use DevCraft\Modules\Connections\ConnectionsIdentity;

/**
 * Мост к сателлиту ConnectionsAutomation (мягкая зависимость через register).
 *
 * // DevCraft ConnectionsAutomation: host bridge
 */
final class AutomationHostBridge {

	/** @var class-string|null */
	private static ?string $gateClass = null;

	/** @var class-string|null */
	private static ?string $hookClass = null;

	/**
	 * Регистрация классов сателлита (вызывать из манифеста Automations).
	 *
	 * @param class-string $gateClass Класс с isEnabled(): bool
	 * @param class-string $hookClass Класс с onCollectionMembershipSaved(int): array
	 */
	public static function register(string $gateClass, string $hookClass): void {
		self::$gateClass = $gateClass;
		self::$hookClass = $hookClass;
	}

	/**
	 * Хук для одной сборки (обёртка над пакетным слиянием).
	 */
	public static function afterMembershipSaved(int $collectionId, ResponseInterface $response): ResponseInterface {
		if($collectionId <= 0) {
			return $response;
		}

		return self::afterMembershipSavedMany([$collectionId], $response);
	}

	/**
	 * Хуки для нескольких сборок без перезаписи плоских ключей.
	 *
	 * В `data`: `automation_by_collection[id]` — полный ответ по сборке;
	 * top-level `automation_conflict` / `rules` / … — для одной сборки или OR-конфликта.
	 *
	 * @param list<int> $collectionIds
	 */
	public static function afterMembershipSavedMany(array $collectionIds, ResponseInterface $response): ResponseInterface {
		// DevCraft ConnectionsAutomation: start
		$ids = [];

		foreach($collectionIds as $id) {
			$id = (int) $id;

			if($id > 0) {
				$ids[$id] = true;
			}
		}

		if($ids === [] || !($response instanceof JsonResponse)) {
			return $response;
		}

		$byCollection = [];
		$anyConflict  = false;
		$topLevel     = [];

		foreach(array_keys($ids) as $collectionId) {
			$extra = self::runMembershipHook($collectionId);

			if($extra === []) {
				continue;
			}

			$byCollection[$collectionId] = $extra;

			if(!empty($extra['automation_conflict'])) {
				$anyConflict = true;

				if($topLevel === []) {
					$topLevel = $extra;
				}
			} elseif($topLevel === []) {
				$topLevel = $extra;
			}
		}

		if($byCollection === []) {
			return $response;
		}

		if($topLevel === []) {
			$topLevel = (array) reset($byCollection);
		}

		$merged = array_merge($topLevel, [
			'automation_conflict'     => $anyConflict || !empty($topLevel['automation_conflict']),
			'automation_by_collection'=> $byCollection,
		]);

		return $response->withData($merged);
		// DevCraft ConnectionsAutomation: end
	}

	public static function isEnabled(): bool {
		// DevCraft ConnectionsAutomation: start
		$gateClass = self::$gateClass;

		return $gateClass !== null
			&& class_exists($gateClass)
			&& $gateClass::isEnabled();
		// DevCraft ConnectionsAutomation: end
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function runMembershipHook(int $collectionId): array {
		$gateClass = self::$gateClass;
		$hookClass = self::$hookClass;

		if($gateClass === null || $hookClass === null
			|| !class_exists($gateClass) || !class_exists($hookClass)) {
			return [];
		}

		if(!$gateClass::isEnabled()) {
			return [];
		}

		try {
			/** @var object $hook */
			$hook = new $hookClass();

			$extra = $hook->onCollectionMembershipSaved($collectionId);
		} catch(\Throwable $e) {
			LogGenerator::for(ConnectionsIdentity::MODULE)->log([
				'error'         => $e->getMessage(),
				'hook'          => 'onCollectionMembershipSaved',
				'collection_id' => $collectionId,
			], 'error');

			return [];
		}

		return is_array($extra) ? $extra : [];
	}

}
