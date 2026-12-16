<?php

declare(strict_types=1);

namespace WPCompat\PHPStan\Tests;

use WPCompat\PHPStan\Rules\SinceVersionRule;

/**
 * @extends \PHPStan\Testing\RuleTestCase<\WPCompat\PHPStan\Rules\SinceVersionRule>
 */
class WPVersionCompareTest extends \PHPStan\Testing\RuleTestCase {
	protected function getRule(): \PHPStan\Rules\Rule {
		return new SinceVersionRule(
			'6.0',
			null,
			self::createReflectionProvider()
		);
	}

	public function testRule(): void {
		$this->analyse(
			[
				__DIR__ . '/data/WPVersionCompare.php',
			],
			[
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					14,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					19,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					26,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					31,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					40,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					49,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					58,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					67,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					76,
				],
				[
					'WP_Block_Bindings_Registry::get_instance() is only available since WordPress version 6.5.0.',
					81,
				],
				[
					"Key \$args['label'] of register_meta() is only available since WordPress version 6.7.0.",
					86,
				],
			]
		);
	}

	public function testFileEarlyExit(): void {
		$this->analyse(
			[
				__DIR__ . '/data/WPVersionCompareFileEarlyExit.php',
			],
			[
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					20,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					26,
				],
				[
					'get_template_hierarchy() is only available since WordPress version 6.1.0.',
					33,
				],
			]
		);
	}

	/**
	 * @return list<string>
	 */
	public static function getAdditionalConfigFiles(): array {
		return [
			dirname( __DIR__ ) . '/tests.neon',
		];
	}
}
