<?php

namespace App\Support;

/**
 * The choices that make up a person's cartoon. CartoonArt draws it.
 *
 * Saved cartoons hold these names, so do not rename or remove one that is in use.
 */
readonly class Cartoon
{
    private const array SKINS = ['#ffe0cc', '#f9cba7', '#eab38a', '#d69a6b', '#b97a4b', '#96592f', '#70401f', '#4e2b17'];

    private const array HAIR_COLORS = ['#1c1917', '#3f2a1d', '#6b4226', '#a16207', '#e3b34c', '#b4431f', '#9ca3af', '#f4f4f5', '#be185d', '#1d4ed8'];

    private const array COLORS = ['#be123c', '#ea580c', '#facc15', '#16a34a', '#0d9488', '#38bdf8', '#1d4ed8', '#7c3aed', '#f472b6', '#f5f5f4', '#6b7280', '#27272a', '#92704f'];

    /** @var array<string, list<string>> */
    public const array OPTIONS = [
        'skin' => self::SKINS,
        'build' => ['slim', 'medium', 'broad'],
        'eyes' => ['open', 'lashes', 'happy', 'sleepy', 'wink'],
        'eye_color' => ['#3f2a1d', '#8a5a2b', '#3f7d4e', '#2f74b5', '#64748b'],
        'brows' => ['soft', 'straight', 'raised', 'thick'],
        'mouth' => ['smile', 'grin', 'laugh', 'smirk', 'calm'],
        'beard' => ['none', 'stubble', 'moustache', 'goatee', 'short', 'full'],
        'hair' => ['bald', 'buzz', 'short', 'side', 'quiff', 'spiky', 'curly', 'afro', 'bob', 'long', 'wavy', 'ponytail', 'bun'],
        'hair_color' => self::HAIR_COLORS,
        'glasses' => ['none', 'round', 'square', 'sun'],
        'hat' => ['none', 'cap', 'beanie', 'topi', 'hijab'],
        'hat_color' => self::COLORS,
        'top' => ['tee', 'stripes', 'shirt', 'hoodie', 'jacket', 'kurta', 'dress'],
        'top_color' => self::COLORS,
        'bottom' => ['jeans', 'joggers', 'shalwar', 'shorts', 'skirt'],
        'bottom_color' => self::COLORS,
        'shoes' => ['sneakers', 'boots', 'sandals'],
        'shoes_color' => self::COLORS,
    ];

    private const array START = [
        'skin' => '#eab38a', 'build' => 'medium', 'eyes' => 'open', 'eye_color' => '#3f2a1d', 'brows' => 'soft',
        'mouth' => 'smile', 'beard' => 'none', 'hair' => 'short', 'hair_color' => '#1c1917', 'glasses' => 'none',
        'hat' => 'none', 'hat_color' => '#be123c', 'top' => 'hoodie', 'top_color' => '#be123c',
        'bottom' => 'jeans', 'bottom_color' => '#1d4ed8', 'shoes' => 'sneakers', 'shoes_color' => '#f5f5f4',
    ];

    /**
     * @param  array<string, string>  $parts
     */
    private function __construct(public array $parts) {}

    /**
     * Anything missing or unknown falls back to the starting cartoon.
     *
     * @param  array<array-key, mixed>  $parts
     */
    public static function from(array $parts): self
    {
        $clean = [];

        foreach (self::OPTIONS as $part => $options) {
            $clean[$part] = in_array($parts[$part] ?? null, $options, true) ? $parts[$part] : self::START[$part];
        }

        return new self($clean);
    }

    /**
     * A cartoon for someone who has not made one yet. The colours differ from person to person.
     */
    public static function starting(int $seed): self
    {
        return self::from([
            'top_color' => self::COLORS[$seed * 5 % count(self::COLORS)],
            'bottom_color' => ['#1d4ed8', '#27272a', '#6b7280'][$seed % 3],
        ]);
    }

    public static function random(): self
    {
        $parts = array_map(fn (array $options) => $options[array_rand($options)], self::OPTIONS);

        // Hats and beards are for the person to add.
        return self::from([...$parts, 'hat' => 'none', 'beard' => 'none']);
    }

    public function with(string $part, string $option): self
    {
        return self::from([...$this->parts, $part => $option]);
    }
}
