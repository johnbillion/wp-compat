<?php declare(strict_types = 1);

namespace WPCompat\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;
use function array_merge;
use function array_pop;
use function count;
use function spl_object_id;

final class MethodExistsVisitor extends NodeVisitorAbstract {


	public const ATTRIBUTE_NAME = 'in_method_exists';

	/**
	 * Guards keyed by the object ID of the node they cover.
	 *
	 * @var array<int, non-empty-list<array{Node\Expr, Node\Scalar\String_}>>
	 */
	private $guardedNodes = [];

	/**
	 * @var list<non-empty-list<array{Node\Expr, Node\Scalar\String_}>>
	 */
	private $guardStack = [];

	public function beforeTraverse( array $nodes ): ?array {
		$this->guardedNodes = [];
		$this->guardStack = [];

		return null;
	}

	public function enterNode( Node $node ): ?Node {
		if ( isset( $this->guardedNodes[ spl_object_id( $node ) ] ) ) {
			$this->guardStack[] = $this->guardedNodes[ spl_object_id( $node ) ];
		}

		// Mark only the parts of the tree that run when the method_exists() condition is true.
		if ( $node instanceof Node\Stmt\If_ ) {
			$this->markGuarded( $node->stmts, self::getGuards( $node->cond ) );
		} elseif ( $node instanceof Node\Expr\BinaryOp\BooleanAnd || $node instanceof Node\Expr\BinaryOp\LogicalAnd ) {
			$this->markGuarded( [ $node->right ], self::getGuards( $node->left ) );
		} elseif ( $node instanceof Node\Expr\Ternary && $node->if !== null ) {
			$this->markGuarded( [ $node->if ], self::getGuards( $node->cond ) );
		}

		if ( $node instanceof Node\Expr\CallLike && $this->guardStack !== [] ) {
			$node->setAttribute( self::ATTRIBUTE_NAME, array_merge( ...$this->guardStack ) );
		}

		return null;
	}

	public function leaveNode( Node $node ) {
		if ( isset( $this->guardedNodes[ spl_object_id( $node ) ] ) ) {
			array_pop( $this->guardStack );
		}

		return null;
	}

	/**
	 * @param array<Node> $nodes
	 * @param list<array{Node\Expr, Node\Scalar\String_}> $guards
	 */
	private function markGuarded( array $nodes, array $guards ): void {
		if ( $guards === [] ) {
			return;
		}

		foreach ( $nodes as $node ) {
			$this->guardedNodes[ spl_object_id( $node ) ] = $guards;
		}
	}

	/**
	 * Returns the method_exists() checks that must all be true for the expression to be true.
	 *
	 * @return list<array{Node\Expr, Node\Scalar\String_}>
	 */
	private static function getGuards( Node\Expr $expr ): array {
		if ( $expr instanceof Node\Expr\BinaryOp\BooleanAnd || $expr instanceof Node\Expr\BinaryOp\LogicalAnd ) {
			return array_merge( self::getGuards( $expr->left ), self::getGuards( $expr->right ) );
		}

		if (
			! $expr instanceof Node\Expr\FuncCall
			|| ! $expr->name instanceof Node\Name
			|| $expr->isFirstClassCallable()
			|| $expr->name->toLowerString() !== 'method_exists'
		) {
			return [];
		}

		$args = $expr->getArgs();
		if ( count( $args ) < 2 || ! $args[1]->value instanceof Node\Scalar\String_ ) {
			return [];
		}

		return [
			[ $args[0]->value, $args[1]->value ],
		];
	}
}
