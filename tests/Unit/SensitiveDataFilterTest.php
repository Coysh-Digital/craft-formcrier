<?php

namespace formcrier\craft\tests\Unit;

use formcrier\craft\support\SensitiveDataFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The fixture is copied from the Formcrier app (tests/Fixtures/sensitive-fields.json),
 * whose server-side filter is tested against the same cases.
 */
final class SensitiveDataFilterTest extends TestCase
{
    public static function cases(): iterable
    {
        $fixture = json_decode((string) file_get_contents(__DIR__ . '/../Fixtures/sensitive-fields.json'), true);
        foreach ($fixture['cases'] as $i => $case) {
            yield $i . ': ' . $case['key'] => [$case];
        }
    }

    #[DataProvider('cases')]
    public function testItMatchesTheServer(array $case): void
    {
        $allowed = SensitiveDataFilter::allowed(['key' => $case['key'], 'label' => $case['key'], 'type' => $case['type'], 'value' => $case['value']]);

        $this->assertSame(!$case['drop'], $allowed);
    }
}
