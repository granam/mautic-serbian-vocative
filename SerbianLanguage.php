<?php
namespace MauticPlugin\GranamSerbianVocativeBundle;

use MauticPlugin\GranamSerbianVocativeBundle\Core\Language\Gender;
use MauticPlugin\GranamSerbianVocativeBundle\Core\Language\Language;
use MauticPlugin\GranamSerbianVocativeBundle\Library\Gender as SerbianGender;
use MauticPlugin\GranamSerbianVocativeBundle\Library\SerbianName;

class SerbianLanguage implements Language
{
    private readonly SerbianName $serbianName;

    public function __construct()
    {
        $this->serbianName = new SerbianName();
    }

    public function toVocative(string $name): string
    {
        return \preg_match('~\p{L}~u', $name) === 1 ? $this->serbianName->vocative($name) : '';
    }

    public function getGender(string $name): ?Gender
    {
        return match ($this->serbianName->gender($name)) {
            SerbianGender::Masculine => Gender::Male,
            SerbianGender::Feminine => Gender::Female,
            null => null,
        };
    }
}
