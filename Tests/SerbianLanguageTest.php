<?php
namespace MauticPlugin\GranamSerbianVocativeBundle\Tests;

use MauticPlugin\GranamSerbianVocativeBundle\Core\Language\Gender;
use MauticPlugin\GranamSerbianVocativeBundle\SerbianLanguage;
use PHPUnit\Framework\TestCase;

class SerbianLanguageTest extends TestCase
{
    /**
     * @test
     * @dataProvider provideName
     */
    public function Name_is_converted(string $name, string $vocative, ?Gender $gender): void
    {
        $language = new SerbianLanguage();
        self::assertSame($vocative, $language->toVocative($name));
        self::assertSame($gender, $language->getGender($name));
    }

    /** @return array<array{string, string, Gender|null}> */
    public static function provideName(): array
    {
        return [
            ['Petar', 'Petre', Gender::Male],
            ['Miloš', 'Miloše', Gender::Male],
            ['Петар', 'Петре', Gender::Male],
            ['Marko Janković', 'Marko Jankoviću', Gender::Male],
            ['Ana Janković', 'Ana Janković', Gender::Female],
            ['Milica', 'Milice', Gender::Female],
            ['PETAR', 'PETRE', Gender::Male],
            ['Poštovana gospođa', 'Poštovana gospođo', Gender::Female],
            ['Saša', 'Saša', null],
            ['Petar M. Petrović', 'Petre M. Petroviću', Gender::Male],
            ['Tihana Savić', 'Tihana Savić', Gender::Female],
            ['John', 'John', null],
            'no letter, so the alias for an empty name is used' => ['123', '', null],
            ['-', '', null],
        ];
    }
}
