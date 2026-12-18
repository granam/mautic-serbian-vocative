<?php

declare(strict_types=1);

namespace MauticPlugin\GranamSerbianVocativeBundle\Library;

/**
 * The vocative of Serbian names, in Latin or Cyrillic: Petar → Petre, Марко Јанковић → Марко Јанковићу.
 * Listed names take the vocative of Startit, others the rules of lunmark/vokativ; see LICENSE.
 * Only the ending changes, in the script and letter case of the word.
 *
 * @phpstan-type Names array<string, array{string|null, 'm'|'f'|'mf'|null}>
 * @phpstan-type Word array{word: string, offset: int, key: string, role: self::NAME|self::ADDRESS|self::ADJECTIVE|self::TITLE|self::KEPT, gender: Gender|null, nominative: string, vocative: string|null, omitsDiacritics: bool, isCyrillic: bool}
 */
class SerbianName
{
    private const WORD = '~\p{L}[\p{L}\p{M}]*~u';

    /** Greetings, conjunctions and plurals stay and give no gender */
    private const UNCHANGED_WORDS = [
        'dobar', 'dobro', 'jutro', 'vece', 'zdravo', 'pozdrav', 'cao', 'hej', 'dobrodosli', 'dobrodosla',
        'dobrodosao', 'srdacan', 'srdacno', 'i', 'ili', 'dame', 'gospodo', 'kolege', 'prijatelji', 'postovane', 'drage',
        'cenjene', 'uvazene',
    ];

    /** Titles stay and give no gender; like initials, they make a word in -ic after them a family name, dr Petrovic */
    private const TITLES = ['dr', 'mr', 'ing', 'inz', 'prof', 'doc', 'dipl', 'mag', 'sc', 'msc', 'med', 'spec', 'gosp'];

    /** They stay, and tell the gender only when no name does (Draga is a name of women too) */
    private const ADJECTIVES = [
        'postovani' => Gender::Masculine, 'dragi' => Gender::Masculine, 'cenjeni' => Gender::Masculine,
        'uvazeni' => Gender::Masculine, 'postovana' => Gender::Feminine, 'draga' => Gender::Feminine,
        'cenjena' => Gender::Feminine, 'uvazena' => Gender::Feminine,
    ];

    /** g. Petrović, gđo Petrović, g-din Petrović */
    private const ABBREVIATIONS = [
        'g' => Gender::Masculine, 'gdin' => Gender::Masculine, 'gdja' => Gender::Feminine, 'gdjo' => Gender::Feminine,
        'gdjica' => Gender::Feminine, 'gdjice' => Gender::Feminine,
    ];

    private const NAME = 'name';
    private const ADDRESS = 'address';
    private const ADJECTIVE = 'adjective';
    private const TITLE = 'title';
    private const KEPT = 'kept';

    /** Nominative, or the vocative itself, → [vocative, gender] */
    private const WORDS_OF_ADDRESS = [
        'gospodin' => ['gospodine', Gender::Masculine],
        'gospođa' => ['gospođo', Gender::Feminine],
        'gospođica' => ['gospođice', Gender::Feminine],
        'gospoda' => ['gospodo', null],
        'kolega' => ['kolega', Gender::Masculine],
        'koleginica' => ['koleginice', Gender::Feminine],
        'prijatelj' => ['prijatelju', Gender::Masculine],
        'prijateljica' => ['prijateljice', Gender::Feminine],
        'kupac' => ['kupče', Gender::Masculine],
        'kupkinja' => ['kupkinjo', Gender::Feminine],
        'klijent' => ['klijente', Gender::Masculine],
        'klijentkinja' => ['klijentkinjo', Gender::Feminine],
        'korisnik' => ['korisniče', Gender::Masculine],
        'korisnica' => ['korisnice', Gender::Feminine],
        'čitalac' => ['čitaoče', Gender::Masculine],
        'čitatelj' => ['čitatelju', Gender::Masculine],
        'čitateljka' => ['čitateljko', Gender::Feminine],
        'posetilac' => ['posetioče', Gender::Masculine],
        'posetiteljka' => ['posetiteljko', Gender::Feminine],
        'član' => ['člane', Gender::Masculine],
        'članica' => ['članice', Gender::Feminine],
        'partner' => ['partneru', Gender::Masculine],
        'partnerka' => ['partnerko', Gender::Feminine],
        'pretplatnik' => ['pretplatniče', Gender::Masculine],
        'pretplatnica' => ['pretplatnice', Gender::Feminine],
        'učesnik' => ['učesniče', Gender::Masculine],
        'učesnica' => ['učesnice', Gender::Feminine],
        'saradnik' => ['saradniče', Gender::Masculine],
        'saradnica' => ['saradnice', Gender::Feminine],
        'drug' => ['druže', Gender::Masculine],
        'drugarica' => ['drugarice', Gender::Feminine],
        'gost' => ['goste', Gender::Masculine],
        'gošća' => ['gošćo', Gender::Feminine],
    ];

    /** Letters Serbian Latin does not use, and clusters it never writes: Wendy, Patrick, John, Smith */
    /** Serbian Latin and the Montenegrin ś and ź */
    private const FOREIGN_LETTER = '~[^a-pr-vzčćđšžśź]~u';
    private const FOREIGN_CLUSTER = '~ck|th|ph|sh|gh|ch|hn|(\p{L})\1~u';

    /** As a given name they stay; every other word in -ic is a family name in -ić written without the diacritic, Petrovic */
    private const GIVEN_NAMES_IN_IC = [
        'eric', 'dominic', 'cedric', 'ludovic', 'frederic', 'alaric', 'roderic', 'patric', 'emeric', 'aymeric', 'ulric',
        'henric', 'elric', 'godric', 'aric', 'ric', 'vic', 'nic',
    ];

    private const CYRILLIC_TO_LATIN = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'ђ' => 'đ', 'е' => 'e', 'ж' => 'ž', 'з' => 'z',
        'и' => 'i', 'ј' => 'j', 'к' => 'k', 'л' => 'l', 'љ' => 'lj', 'м' => 'm', 'н' => 'n', 'њ' => 'nj', 'о' => 'o',
        'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'ћ' => 'ć', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c',
        'ч' => 'č', 'џ' => 'dž', 'ш' => 'š',
    ];

    private const DIACRITICS = ['đ' => 'dj', 'č' => 'c', 'ć' => 'c', 'š' => 's', 'ž' => 'z'];

    /** Letters written as a letter and a combining mark, and the capital eth which looks like Đ */
    private const EQUIVALENT_LETTERS = [
        "c\u{030C}" => 'č', "c\u{0301}" => 'ć', "s\u{030C}" => 'š', "z\u{030C}" => 'ž',
        "C\u{030C}" => 'Č', "C\u{0301}" => 'Ć', "S\u{030C}" => 'Š', "Z\u{030C}" => 'Ž', 'Ð' => 'Đ',
    ];

    /** @var Names|null */
    private static ?array $names = null;

    /** @var array<string, string>|null folded spelling → the listed spelling with diacritics */
    private static ?array $spellingsWithDiacritics = null;

    /** @var array<string, array<'m'|'f', true>>|null folded vocative of a listed name → genders of the name */
    private static ?array $vocativeGenders = null;

    /** @var array<string, string>|null */
    private static ?array $wordsOfAddressByFoldedSpelling = null;

    /**
     * @throws \InvalidArgumentException
     */
    public function vocative(string $name): string
    {
        $name = $this->normalize($name);
        $words = $this->words($name);
        $gender = $this->genderOf($words);
        $givenName = $this->givenNameIndex($words);
        $vocative = '';
        $end = 0;
        foreach ($words as $index => $word) {
            $vocative .= \substr($name, $end, $word['offset'] - $end);
            $end = $word['offset'] + \strlen($word['word']);
            if ($word['role'] !== self::NAME) {
                $vocative .= $word['vocative'] === null
                    ? $word['word']
                    : $this->withEnding($word['word'], $word['nominative'], $word['vocative'], $word['omitsDiacritics']);
                continue;
            }
            $vocative .= $this->nameVocative($word['word'], $word['key'], $gender, $index === $givenName);
        }

        return $vocative . \substr($name, $end);
    }

    /**
     * A word of address tells the gender best, then a listed name (a family name in -ić only when there is nothing else),
     * then an adjective such as Poštovana, then the ending of the first name.
     *
     * @throws \InvalidArgumentException
     */
    public function gender(string $name): ?Gender
    {
        return $this->genderOf($this->words($this->normalize($name)));
    }

    /**
     * @param list<Word> $words
     */
    private function genderOf(array $words): ?Gender
    {
        $adjectiveGender = null;
        foreach ($words as $word) {
            if ($word['role'] === self::NAME) {
                continue;
            }
            if ($word['role'] === self::ADJECTIVE) {
                $adjectiveGender ??= $word['gender'];
            } elseif ($word['gender'] !== null) {
                return $word['gender'];
            }
        }
        $givenName = $this->givenNameIndex($words);
        if ($givenName === null) {
            return null;
        }
        $firstName = $words[$givenName]['key'];
        if ($adjectiveGender !== null && $this->isFamilyName($firstName)) {
            // Startit lists Savić as a name of men, Poštovana Savić is a woman
            return $adjectiveGender;
        }
        // only the given name decides, else Dijana Novak would be a man by the listed name Novak
        $listedName = $this->listedName($firstName, $words[$givenName]['isCyrillic']);
        $listedGender = $listedName === null ? $this->vocativeGender($firstName) : $listedName[1];
        if ($listedGender === 'm' || $listedGender === 'f') {
            return $listedGender === 'm' ? Gender::Masculine : Gender::Feminine;
        }
        if ($adjectiveGender !== null) {
            return $adjectiveGender;
        }
        if ($listedGender === 'mf' || $this->isForeign($firstName)) {
            return null;
        }

        return match (true) {
            \str_ends_with($firstName, 'a'), \str_ends_with($firstName, 'ice') => Gender::Feminine,
            // the vocative of a family name, Petroviću
            \preg_match('~(?:[^aiu]|[^aeiou]u)$~u', $firstName) === 1 => Gender::Masculine,
            default => null,
        };
    }

    /**
     * @param list<Word> $words
     * @return int|null the first name which is not a family name in -ić, else the first name
     */
    private function givenNameIndex(array $words): ?int
    {
        $first = null;
        foreach ($words as $index => $word) {
            if ($word['role'] !== self::NAME) {
                continue;
            }
            if (!$this->isFamilyName($word['key'])) {
                return $index;
            }
            $first ??= $index;
        }

        return $first;
    }

    private function isFamilyName(string $key): bool
    {
        return \preg_match('~i[cć]u?$~u', $key) === 1 && !\in_array($key, self::GIVEN_NAMES_IN_IC, true);
    }

    /**
     * @return list<Word>
     */
    private function words(string $name): array
    {
        \preg_match_all(self::WORD, $name, $matches, \PREG_OFFSET_CAPTURE);
        $words = [];
        $hasName = false;
        $abbreviation = null;
        foreach ($matches[0] as [$word, $offset]) {
            $key = $this->latin(\mb_strtolower($word, 'UTF-8'));
            $folded = $this->fold($key);
            $next = \substr($name, $offset + \strlen($word), 1);
            $role = self::KEPT;
            $gender = null;
            $nominative = $key;
            $vocative = null;
            $omitsDiacritics = false;
            $wordOfAddress = $this->wordOfAddress($key);
            $previous = $words === [] ? null : $this->fold($words[\count($words) - 1]['key']);
            if ($abbreviation !== null) {
                // the second part of g-din or г-ђа
                $gender = $hasName ? null : self::ABBREVIATIONS[$abbreviation . $folded] ?? null;
                $abbreviation = null;
            } elseif (isset(self::ABBREVIATIONS[$folded])) {
                $abbreviation = $next === '-' ? $folded : null;
                $gender = $hasName || $abbreviation !== null ? null : self::ABBREVIATIONS[$folded];
            } elseif (\mb_strlen($word, 'UTF-8') === 1
                || $next === '.' && (\in_array($folded, ['lj', 'nj', 'dz', 'dj'], true)
                    || \preg_match('~\G\.\s*\p{L}~u', $name, offset: $offset + \strlen($word)) === 1)
                || \in_array($folded, self::TITLES, true)
            ) {
                // an initial or an abbreviation before another word stays, Petar M. Petrović, dr med. Ana
                $role = self::TITLE;
            } elseif (\in_array($folded, self::UNCHANGED_WORDS, true)
                || $folded === 'dan' && $previous === 'dobar'
                || \in_array($folded, ['dosli', 'dosla', 'dosao', 'dosle'], true) && $previous === 'dobro'
            ) {
                // stays
            } elseif (isset(self::ADJECTIVES[$folded])) {
                $role = self::ADJECTIVE;
                $gender = self::ADJECTIVES[$folded];
            } elseif ($wordOfAddress !== null) {
                $role = self::ADDRESS;
                [$vocative, $gender, $omitsDiacritics, $nominative] = $wordOfAddress;
            } else {
                $role = self::NAME;
                $hasName = true;
            }
            $words[] = [
                'word' => $word,
                'offset' => $offset,
                'key' => $key,
                'role' => $role,
                'gender' => $gender,
                'nominative' => $nominative,
                'vocative' => $vocative,
                'omitsDiacritics' => $omitsDiacritics,
                'isCyrillic' => \preg_match('~\p{Cyrillic}~u', $word) === 1,
            ];
        }

        $others = \array_filter($words, static fn(array $word): bool => $word['role'] !== self::TITLE);
        $only = \count($others) === 1 ? \array_key_first($others) : null;
        if ($only !== null && $words[$only]['role'] === self::ADJECTIVE
            && $this->listedName($words[$only]['key'], $words[$only]['isCyrillic']) !== null
        ) {
            // a name field with only Draga holds a name, not an adjective
            $words[$only]['role'] = self::NAME;
            $words[$only]['gender'] = null;
        }

        return $words;
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function normalize(string $name): string
    {
        if (!\mb_check_encoding($name, 'UTF-8')) {
            throw new \InvalidArgumentException('The name is not valid UTF-8: ' . \bin2hex($name));
        }

        return \strtr($name, self::EQUIVALENT_LETTERS);
    }

    private function nameVocative(string $word, string $key, ?Gender $gender, bool $isFirstName): string
    {
        $isCyrillic = \preg_match('~\p{Cyrillic}~u', $word) === 1;
        $listedName = $this->listedName($key, $isCyrillic);
        $isFamilyNameToKeep = !$isFirstName && $gender !== Gender::Masculine;
        // a woman's name ending in a consonant, Karmen, or a man's name of a woman, her family name, gospođa Soko
        if ($isFamilyNameToKeep
            || $gender === Gender::Feminine
            && (\preg_match('~[^aeiou]$~u', $key) === 1 || $listedName !== null && $listedName[1] === 'm')
        ) {
            return $word;
        }
        if ($listedName !== null && $listedName[0] !== null) {
            return $this->withEnding($word, $listedName[3], $listedName[0], $listedName[2]);
        }
        if ($this->isForeign($key) || $isFirstName && \in_array($key, self::GIVEN_NAMES_IN_IC, true)) {
            return $word;
        }
        $vocative = $this->ruleVocative($key, $isCyrillic);

        return $vocative === $key ? $word : $this->withEnding($word, $key, $vocative, false);
    }

    /**
     * @param bool $isCyrillic Cyrillic writes ц and ћ apart, so its -иц is no -ић without the diacritic
     */
    private function ruleVocative(string $word, bool $isCyrillic = false): string
    {
        return match (true) {
            \str_ends_with($word, 'ica') => \substr($word, 0, -1) . 'e',
            \preg_match('~[aeiou]$~u', $word) === 1 => $word,
            !$isCyrillic && \str_ends_with($word, 'ic') => $word . 'u',
            // the a of Pivac or Novak may drop or not, and -ar takes -e or -u
            \preg_match('~(?:a[ck]|[ae]r)$~u', $word) === 1 => $word,
            \str_ends_with($word, 'k') => \substr($word, 0, -1) . 'če',
            \str_ends_with($word, 'g') => \substr($word, 0, -1) . 'že',
            \str_ends_with($word, 'h') => \substr($word, 0, -1) . 'še',
            \str_ends_with($word, 'c') => \substr($word, 0, -1) . 'če',
            \preg_match('~[ćđžjčš]$~u', $word) === 1 => $word . 'u',
            default => $word . 'e',
        };
    }

    /**
     * Writes over the word only what the vocative changes in the nominative, in the script and letter case of the word;
     * the writer's own letters before it stay, Vucić → Vuciću, Golec → Goleče.
     *
     * @param string $nominative lower case Latin, written as the word folds
     * @param string $vocative lower case Latin
     */
    private function withEnding(string $word, string $nominative, string $vocative, bool $omitsDiacritics): string
    {
        $letters = \mb_str_split($word, 1, 'UTF-8');
        $nominativeLetters = \mb_str_split($nominative, 1, 'UTF-8');
        $vocativeLetters = \mb_str_split($vocative, 1, 'UTF-8');
        $stemLength = 0;
        $maximum = \min(\count($nominativeLetters), \count($vocativeLetters));
        while ($stemLength < $maximum && $nominativeLetters[$stemLength] === $vocativeLetters[$stemLength]) {
            $stemLength++;
        }
        $writtenBoundaries = $this->boundaries(\array_map(fn(string $letter): string => $this->latin(\mb_strtolower($letter, 'UTF-8')), $letters));
        $vocativeBoundaries = $this->boundaries($vocativeLetters);
        $sharedLength = \min(
            \strlen($this->fold(\implode('', \array_slice($vocativeLetters, 0, $stemLength)))),
            \strlen($this->fold($this->latin(\mb_strtolower($word, 'UTF-8')))),
        );
        // a letter is kept or replaced only whole, đ and dj included
        while (!isset($writtenBoundaries[$sharedLength], $vocativeBoundaries[$sharedLength])) {
            $sharedLength--;
        }
        $kept = \implode('', \array_slice($letters, 0, $writtenBoundaries[$sharedLength]));
        $ending = \implode('', \array_slice($vocativeLetters, $vocativeBoundaries[$sharedLength]));
        if ($omitsDiacritics) {
            $ending = $this->fold($ending);
        }
        if (\preg_match('~\p{Cyrillic}~u', $word) === 1) {
            $ending = $this->cyrillic($ending);
        }
        if (\mb_strlen($word, 'UTF-8') > 1 && \mb_strtoupper($word, 'UTF-8') === $word) {
            $ending = \mb_strtoupper($ending, 'UTF-8');
        } elseif ($kept === '' && \mb_strtolower($word, 'UTF-8') !== $word) {
            $ending = \mb_convert_case($ending, \MB_CASE_TITLE, 'UTF-8');
        }

        return $kept . $ending;
    }

    /**
     * @param list<string> $latinLetters
     * @return array<int, int> length of the folded letters so far → count of the letters
     */
    private function boundaries(array $latinLetters): array
    {
        $boundaries = [0 => 0];
        $length = 0;
        foreach ($latinLetters as $index => $letter) {
            $length += \strlen($this->fold($letter));
            $boundaries[$length] = $index + 1;
        }

        return $boundaries;
    }

    /**
     * A Latin word without diacritics is taken for the listed spelling with them, Dusan for Dušan, Grubac for Grubač.
     *
     * @return array{string|null, 'm'|'f'|'mf'|null, bool, string}|null vocative, gender, whether the word leaves out
     *     the diacritics of the listed spelling, the listed spelling
     */
    private function listedName(string $key, bool $isCyrillic = false): ?array
    {
        $names = $this->names();
        $folded = $this->fold($key);
        $spelling = self::$spellingsWithDiacritics[$folded] ?? null;
        if (!$isCyrillic && $folded === $key && $spelling !== null
            && ($names[$spelling][0] !== null || !isset($names[$key]))
        ) {
            return [$names[$spelling][0], $names[$spelling][1], true, $spelling];
        }
        // Cyrillic has letters of its own for c and ć, Мица is not Мића
        $spelling = isset($names[$key]) ? $key : ($isCyrillic ? null : $spelling);
        if ($spelling === null) {
            return null;
        }

        return [$names[$spelling][0], $names[$spelling][1], false, $spelling];
    }

    /**
     * @return array{string, Gender|null, bool, string}|null vocative, gender, whether the word leaves out the diacritics
     *     of the listed spelling, the listed spelling
     */
    private function wordOfAddress(string $key): ?array
    {
        if (self::$wordsOfAddressByFoldedSpelling === null) {
            self::$wordsOfAddressByFoldedSpelling = [];
            foreach (self::WORDS_OF_ADDRESS as $nominative => [$vocative]) {
                self::$wordsOfAddressByFoldedSpelling[$this->fold($nominative)] = $nominative;
                self::$wordsOfAddressByFoldedSpelling[$this->fold($vocative)] = $nominative;
            }
        }
        $nominative = self::$wordsOfAddressByFoldedSpelling[$this->fold($key)] ?? null;
        if ($nominative === null) {
            return null;
        }
        [$vocative, $gender] = self::WORDS_OF_ADDRESS[$nominative];
        $spelling = $this->fold($key) === $this->fold($vocative) ? $vocative : $nominative;
        $omitsDiacritics = $this->fold($key) === $key && $this->fold($spelling) !== $spelling;

        return [$vocative, $gender, $omitsDiacritics, $spelling];
    }

    /**
     * @return 'm'|'f'|'mf'|null the gender of the listed names this is the vocative of: Milice, Nado
     */
    private function vocativeGender(string $key): ?string
    {
        $this->names();
        $genders = self::$vocativeGenders[$this->fold($key)] ?? [];

        return match (\count($genders)) {
            0 => null,
            1 => \array_key_first($genders),
            default => 'mf',
        };
    }

    /**
     * A family name in -ić is Serbian whatever its letters, in -ic whatever its clusters, Racković, but Frédéric is foreign.
     */
    private function isForeign(string $key): bool
    {
        return \preg_match('~iću?$~u', $key) !== 1
            && (\preg_match(self::FOREIGN_LETTER, $key) === 1
                || !$this->isFamilyName($key) && \preg_match(self::FOREIGN_CLUSTER, $key) === 1);
    }

    /**
     * @return Names
     */
    private function names(): array
    {
        if (self::$names === null) {
            /** @var array{names: Names} $data */
            $data = require __DIR__ . '/data/names.php';
            self::$names = $data['names'];
            self::$spellingsWithDiacritics = [];
            self::$vocativeGenders = [];
            foreach (self::$names as $spelling => [$vocative, $gender]) {
                $folded = $this->fold($spelling);
                if ($folded !== $spelling) {
                    self::$spellingsWithDiacritics[$folded] ??= $spelling;
                }
                // a name listed with a gender only gets the vocative of the rules, Jurica → Jurice
                $vocative ??= $this->ruleVocative($spelling);
                $gender ??= \str_ends_with($spelling, 'a') ? 'f' : null;
                if ($gender !== null && $this->fold($vocative) !== $folded) {
                    foreach (\str_split($gender) as $letter) {
                        self::$vocativeGenders[$this->fold($vocative)][$letter] = true;
                    }
                }
            }
        }

        return self::$names;
    }

    private function latin(string $lowerCaseWord): string
    {
        return \strtr($lowerCaseWord, self::CYRILLIC_TO_LATIN);
    }

    private function cyrillic(string $lowerCaseLatin): string
    {
        return \strtr($lowerCaseLatin, \array_flip(self::CYRILLIC_TO_LATIN));
    }

    private function fold(string $lowerCaseLatin): string
    {
        return \strtr($lowerCaseLatin, self::DIACRITICS);
    }
}
