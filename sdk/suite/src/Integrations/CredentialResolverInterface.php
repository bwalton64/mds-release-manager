<?php
/**
 * Runtime credential adapter for shared integrations.
 *
 * @package MDS\SuiteSdk\Integrations
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Integrations;

/**
 * Resolves credentials from the runtime owner's isolated vault.
 */
interface CredentialResolverInterface {

	/**
	 * Resolve one credential value.
	 *
	 * @param string $provider Provider slug.
	 * @param string $field    Credential field.
	 * @return array{value: string, source: string}
	 */
	public function get( string $provider, string $field ): array;
}
