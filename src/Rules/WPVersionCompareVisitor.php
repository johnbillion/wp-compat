<?php declare(strict_types = 1);

namespace WPCompat\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

/**
 * Records the WordPress version that code is guarded on by WP-CLI's `wp_version_compare()`.
 *
 * Code is considered guarded when it's inside the matching branch of an `if` statement, or
 * when it follows an `if` statement that exits early on older versions of WordPress.
 */
final class WPVersionCompareVisitor extends NodeVisitorAbstract {
	public const ATTRIBUTE_NAME = 'wpcompat_wp_version';

	private const FUNCTION_NAMES = [
		'wp_cli\\utils\\wp_version_compare',
		'wp_version_compare',
	];

	/**
	 * Operators that mean the version is at least the one given when the comparison is true.
	 */
	private const AT_LEAST_OPERATORS = [ '>=', 'ge', '>', 'gt', '==', 'eq' ];

	/**
	 * Operators that mean the version is at least the one given when the comparison is false.
	 */
	private const BELOW_OPERATORS = [ '<', 'lt', '<=', 'le' ];

	/**
	 * @var list<string>
	 */
	private $versionStack = [];

	/**
	 * Names aren't resolved yet when this visitor runs, so namespaces and imports are tracked here.
	 *
	 * @var string
	 */
	private $namespace = '';

	/**
	 * @var array<string, string>
	 */
	private $classAliases = [];

	/**
	 * @var array<string, string>
	 */
	private $functionAliases = [];

	/**
	 * @param Node[] $nodes
	 */
	public function beforeTraverse( array $nodes ): ?array {
		$this->versionStack = [];
		$this->namespace = '';
		$this->collectUses( $nodes );

		return null;
	}

	public function enterNode( Node $node ): ?Node {
		if ( $node instanceof Node\Stmt\Namespace_ ) {
			$this->namespace = $node->name !== null ? $node->name->toLowerString() : '';
			$this->collectUses( $node->stmts );
		}

		$version = $node->getAttribute( self::ATTRIBUTE_NAME . '_guard' );
		if ( is_string( $version ) ) {
			$this->versionStack[] = $version;
		}

		if ( $node instanceof Node\Stmt\If_ ) {
			$this->markBranches( $node );
		}

		if ( property_exists( $node, 'stmts' ) && is_array( $node->stmts ) ) {
			$this->markStatementsAfterEarlyExit( $node->stmts, $node instanceof Node\Stmt\Namespace_ );
		}

		if ( $node instanceof Node\Expr\CallLike && $this->versionStack !== [] ) {
			$node->setAttribute( self::ATTRIBUTE_NAME, self::highest( $this->versionStack ) );
		}

		return null;
	}

	public function leaveNode( Node $node ) {
		if ( is_string( $node->getAttribute( self::ATTRIBUTE_NAME . '_guard' ) ) ) {
			array_pop( $this->versionStack );
		}

		return null;
	}

	private function markBranches( Node\Stmt\If_ $node ): void {
		$ifVersion = $this->getVersionWhen( $node->cond, true );
		if ( $ifVersion !== null ) {
			self::markStatements( $node->stmts, $ifVersion );
		}

		$elseVersion = $this->getVersionWhen( $node->cond, false );
		if ( $elseVersion === null ) {
			return;
		}

		foreach ( $node->elseifs as $elseif ) {
			self::markStatements( $elseif->stmts, $elseVersion );
		}

		if ( $node->else !== null ) {
			self::markStatements( $node->else->stmts, $elseVersion );
		}
	}

	/**
	 * @param Node\Stmt[] $stmts
	 */
	private function markStatementsAfterEarlyExit( array $stmts, bool $isFileScope ): void {
		$version = null;

		foreach ( $stmts as $stmt ) {
			// PHP declares functions and classes at file scope when the file is compiled, so
			// they exist and can be called from elsewhere even when the file returns early.
			$isHoisted = $isFileScope && ( $stmt instanceof Node\Stmt\Function_ || $stmt instanceof Node\Stmt\ClassLike );

			if ( $version !== null && ! $isHoisted ) {
				self::markStatements( [ $stmt ], $version );
			}

			if (
				$stmt instanceof Node\Stmt\If_
				&& $stmt->elseifs === []
				&& $stmt->else === null
				&& self::exitsEarly( $stmt->stmts )
			) {
				$exitVersion = $this->getVersionWhen( $stmt->cond, false );
				if ( $exitVersion !== null && ( $version === null || version_compare( $exitVersion, $version, '>' ) ) ) {
					$version = $exitVersion;
				}
			}
		}
	}

	/**
	 * @param Node[] $stmts
	 */
	private static function markStatements( array $stmts, string $version ): void {
		foreach ( $stmts as $stmt ) {
			$existing = $stmt->getAttribute( self::ATTRIBUTE_NAME . '_guard' );
			if ( is_string( $existing ) && version_compare( $existing, $version, '>=' ) ) {
				continue;
			}

			$stmt->setAttribute( self::ATTRIBUTE_NAME . '_guard', $version );
		}
	}

	/**
	 * Returns the minimum WordPress version implied by the condition evaluating to the given result.
	 */
	private function getVersionWhen( Node\Expr $cond, bool $result ): ?string {
		if ( $cond instanceof Node\Expr\BooleanNot ) {
			return $this->getVersionWhen( $cond->expr, ! $result );
		}

		// Both sides of `&&` are true when it's true, and either side of `||` is false when it's false.
		if (
			( $result && ( $cond instanceof Node\Expr\BinaryOp\BooleanAnd || $cond instanceof Node\Expr\BinaryOp\LogicalAnd ) )
			|| ( ! $result && ( $cond instanceof Node\Expr\BinaryOp\BooleanOr || $cond instanceof Node\Expr\BinaryOp\LogicalOr ) )
		) {
			$left = $this->getVersionWhen( $cond->left, $result );
			$right = $this->getVersionWhen( $cond->right, $result );

			if ( $left === null || $right === null ) {
				return $left ?? $right;
			}

			return version_compare( $left, $right, '>' ) ? $left : $right;
		}

		$comparison = $this->getComparison( $cond );
		if ( $comparison === null ) {
			return null;
		}

		[ $version, $operator ] = $comparison;
		$operators = $result ? self::AT_LEAST_OPERATORS : self::BELOW_OPERATORS;

		return in_array( $operator, $operators, true ) ? $version : null;
	}

	/**
	 * @return array{string, string}|null
	 */
	private function getComparison( Node\Expr $expr ): ?array {
		if ( ! $expr instanceof Node\Expr\FuncCall || ! $expr->name instanceof Node\Name || $expr->isFirstClassCallable() ) {
			return null;
		}

		if ( array_intersect( $this->resolveFunctionNames( $expr->name ), self::FUNCTION_NAMES ) === [] ) {
			return null;
		}

		$args = $expr->getArgs();
		if (
			count( $args ) < 2
			|| ! $args[0]->value instanceof Node\Scalar\String_
			|| ! $args[1]->value instanceof Node\Scalar\String_
		) {
			return null;
		}

		return [
			str_replace( '-src', '', $args[0]->value->value ),
			strtolower( $args[1]->value->value ),
		];
	}

	/**
	 * @param Node[] $stmts
	 */
	private function collectUses( array $stmts ): void {
		$this->classAliases = [];
		$this->functionAliases = [];

		foreach ( $stmts as $stmt ) {
			if ( $stmt instanceof Node\Stmt\Use_ ) {
				$prefix = '';
				$type = $stmt->type;
			} elseif ( $stmt instanceof Node\Stmt\GroupUse ) {
				$prefix = $stmt->prefix->toLowerString() . '\\';
				$type = $stmt->type;
			} else {
				continue;
			}

			foreach ( $stmt->uses as $use ) {
				$useType = $type === Node\Stmt\Use_::TYPE_UNKNOWN ? $use->type : $type;
				$alias = $use->getAlias()->toLowerString();
				$name = $prefix . $use->name->toLowerString();

				if ( $useType === Node\Stmt\Use_::TYPE_NORMAL ) {
					$this->classAliases[ $alias ] = $name;
				} elseif ( $useType === Node\Stmt\Use_::TYPE_FUNCTION ) {
					$this->functionAliases[ $alias ] = $name;
				}
			}
		}
	}

	/**
	 * Returns the names that a function call could resolve to, lowercased.
	 *
	 * @return list<string>
	 */
	private function resolveFunctionNames( Node\Name $name ): array {
		if ( $name instanceof Node\Name\FullyQualified ) {
			return [ $name->toLowerString() ];
		}

		$parts = explode( '\\', $name->toLowerString() );
		$first = $parts[0];

		if ( count( $parts ) > 1 ) {
			if ( isset( $this->classAliases[ $first ] ) ) {
				$parts[0] = $this->classAliases[ $first ];
				return [ implode( '\\', $parts ) ];
			}

			return [ ltrim( $this->namespace . '\\' . $name->toLowerString(), '\\' ) ];
		}

		if ( isset( $this->functionAliases[ $first ] ) ) {
			return [ $this->functionAliases[ $first ] ];
		}

		// Unqualified function names fall back to the global namespace.
		return array_values( array_unique( [ ltrim( $this->namespace . '\\' . $first, '\\' ), $first ] ) );
	}

	/**
	 * @param Node\Stmt[] $stmts
	 */
	private static function exitsEarly( array $stmts ): bool {
		$last = end( $stmts );

		if ( $last === false ) {
			return false;
		}

		// `Stmt\Throw_` only exists in php-parser 4, which PHPStan 1.x uses.
		if ( $last instanceof Node\Stmt\Return_ || get_class( $last ) === 'PhpParser\\Node\\Stmt\\Throw_' ) {
			return true;
		}

		if ( ! $last instanceof Node\Stmt\Expression ) {
			return false;
		}

		$expr = $last->expr;

		if ( $expr instanceof Node\Expr\Exit_ || $expr instanceof Node\Expr\Throw_ ) {
			return true;
		}

		if (
			$expr instanceof Node\Expr\StaticCall
			&& $expr->class instanceof Node\Name
			&& strtolower( ltrim( $expr->class->toString(), '\\' ) ) === 'wp_cli'
			&& $expr->name instanceof Node\Identifier
			&& $expr->name->toLowerString() === 'error'
		) {
			return self::wpCliErrorExits( $expr );
		}

		return false;
	}

	/**
	 * `WP_CLI::error()` exits when its `$exit` argument is true or an integer of 1 or more.
	 * Any value that can't be determined statically is treated as not exiting.
	 */
	private static function wpCliErrorExits( Node\Expr\StaticCall $call ): bool {
		$exit = null;

		foreach ( $call->getArgs() as $position => $arg ) {
			if ( $arg->unpack ) {
				return false;
			}

			if ( $arg->name !== null ? $arg->name->toLowerString() === 'exit' : $position === 1 ) {
				$exit = $arg->value;
				break;
			}
		}

		if ( $exit === null ) {
			return true;
		}

		if ( $exit instanceof Node\Expr\ConstFetch ) {
			return $exit->name->toLowerString() === 'true';
		}

		// `LNumber` was renamed to `Int_` in php-parser 5, which PHPStan 2.x uses.
		if ( $exit instanceof Node\Scalar && property_exists( $exit, 'value' ) && is_int( $exit->value ) ) {
			return $exit->value >= 1;
		}

		return false;
	}

	/**
	 * @param non-empty-list<string> $versions
	 */
	private static function highest( array $versions ): string {
		$highest = $versions[0];

		foreach ( $versions as $version ) {
			if ( version_compare( $version, $highest, '>' ) ) {
				$highest = $version;
			}
		}

		return $highest;
	}
}
