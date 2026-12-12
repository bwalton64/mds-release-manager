<?php
/**
 * Shared integration runtime context.
 *
 * @package MDS\SuiteSdk\Integrations
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Integrations;

/**
 * Executes integration work with an explicit runtime-owned credential resolver.
 */
final class IntegrationRuntime {

	/**
	 * Active runtime credential adapter.
	 *
	 * @var CredentialResolverInterface|null
	 */
	private static ?CredentialResolverInterface $resolver = null;

	/**
	 * Execute a callback in an isolated provider credential context.
	 *
	 * @param CredentialResolverInterface $resolver Runtime credential adapter.
	 * @param callable                    $callback Work to execute.
	 * @return mixed
	 */
	public static function with_resolver( CredentialResolverInterface $resolver, callable $callback ) {
		$previous       = self::$resolver;
		self::$resolver = $resolver;
		try {
			return call_user_func( $callback );
		} finally {
			self::$resolver = $previous;
		}
	}

	/**
	 * Resolve a credential from the active runtime context.
	 *
	 * @param string $provider Provider slug.
	 * @param string $field    Field key.
	 * @return array{value: string, source: string}|null
	 */
	public static function resolve( string $provider, string $field ): ?array {
		return null !== self::$resolver ? self::$resolver->get( $provider, $field ) : null;
	}
}
