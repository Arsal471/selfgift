<?php

namespace App\Support;

/**
 * Draws a cartoon as an SVG picture, from the ground up: shoes, clothes, arms, head, hair.
 */
readonly class CartoonArt
{
    /** Browsers keep the pictures. Raise this when the drawing changes. */
    public const int VERSION = 2;

    public const array POSES = ['stand', 'wave', 'cheer', 'gift'];

    private const string INK = '#2b1d17';

    /**
     * How the whole person moves. A wave or a cheer comes right away and again every few
     * seconds. Someone who asked their device for less motion sees a still picture.
     */
    private const string MOTION = <<<'CSS'
        <style>@media (prefers-reduced-motion:no-preference){
        .head{transform-origin:120px 150px;animation:tilt 5s ease-in-out infinite}
        .eyes{transform-origin:120px 99px;animation:blink 4.3s 1s infinite}
        .wave{transform-origin:56px 190px;animation:wave 9s .5s infinite}
        .cheer{transform-origin:88px 186px;animation:cheer 6s ease-in-out infinite}
        .jump{transform-origin:120px 425px;animation:jump 6s ease-in-out infinite}
        .shadow{transform-origin:120px 425px;animation:shadow 6s ease-in-out infinite}
        @keyframes tilt{0%,100%{transform:rotate(-1.5deg)}50%{transform:rotate(2deg) translateY(1.5px)}}
        @keyframes blink{0%,94%,100%{transform:scaleY(1)}97%{transform:scaleY(.08)}}
        @keyframes wave{0%,30%,100%{transform:rotate(0)}3%,12%,21%{transform:rotate(-30deg)}7.5%,16.5%,25.5%{transform:rotate(8deg)}}
        @keyframes cheer{0%,32%,100%{transform:rotate(0)}4%,12%,20%,28%{transform:rotate(12deg)}8%,16%,24%{transform:rotate(-8deg)}}
        @keyframes jump{0%,10%,20%,30%,100%{transform:scale(1.02,.97)}5%,15%,25%{transform:translateY(-24px)}35%,95%{transform:none}}
        @keyframes shadow{0%,10%,20%,30%,100%{transform:none}5%,15%,25%{transform:scale(.75)}}
        }</style>
        CSS;

    /** @var array<string, string> */
    private array $is;

    public function __construct(Cartoon $cartoon)
    {
        $this->is = $cartoon->parts;
    }

    /**
     * The whole person, moving: waving, cheering, or waving with a gift in the other hand.
     */
    public function body(string $pose = 'stand'): string
    {
        $cheers = $pose === 'cheer';

        return $this->svg('0 0 240 440', self::MOTION
            .'<ellipse'.($cheers ? ' class="shadow"' : '').' cx="120" cy="425" rx="70" ry="8" fill="#000" opacity=".12"/>'
            .'<g'.($cheers ? ' class="jump"' : '').'>'.$this->person($pose).'</g>');
    }

    /**
     * Only the face, for small round pictures.
     */
    public function face(): string
    {
        return $this->svg('44 10 152 152', '<rect x="44" y="10" width="152" height="152" fill="#ffe4e6"/>'.$this->person('stand'));
    }

    /**
     * Only the place where a choice shows, for the pictures on its button.
     */
    public function closeUp(string $part): string
    {
        return match ($part) {
            'top' => $this->svg('45 145 150 215', $this->person('stand')),
            'bottom' => $this->svg('55 240 130 190', $this->person('stand')),
            'shoes' => $this->svg('60 350 120 80', $this->person('stand')),
            'build' => $this->body(),
            'hair', 'hat', 'beard', 'glasses' => $this->svg('44 4 152 170', $this->person('stand')),
            default => $this->svg('66 62 108 92', $this->person('stand')),
        };
    }

    public static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private function svg(string $box, string $content): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="'.$box.'">'.$content.'</svg>';
    }

    private function person(string $pose): string
    {
        $width = ['slim' => .88, 'medium' => 1, 'broad' => 1.14][$this->is['build']];

        return '<g class="head">'.$this->hairBehind().'</g>'
            .'<g transform="translate('.(120 - 120 * $width).') scale('.$width.' 1)">'
            .$this->shoes().$this->bottom().$this->arm(true, $pose === 'gift' ? 'wave' : $pose).$this->arm(false, $pose === 'wave' ? 'stand' : $pose)
            .$this->neck().$this->top()
            .($pose === 'gift' ? '<g transform="translate(12 0)">'.$this->gift().'</g>'.$this->arm(false, 'hold') : '')
            .'</g>'
            .'<g class="head">'.$this->head().'</g>';
    }

    private function shoes(): string
    {
        $color = $this->is['shoes_color'];
        $dark = $this->shade($color, .72);
        $skin = $this->is['skin'];

        return $this->pair(match ($this->is['shoes']) {
            'boots' => $this->path('M91 374h26v40q0 6-6 6H81q-6 0-6-6 0-8 9-11 7-3 7-10z', $color).$this->path('M75 414h42v3q0 4-5 4H80q-5 0-5-4z', $dark),
            'sandals' => $this->path('M93 390h22v26H80q-5 0-5-5 1-6 9-8 9-3 9-13z', $skin).$this->path('M74 414h43v3q0 4-5 4H79q-5 0-5-4z', $dark).$this->path('M84 402l10 13h-9l-6-10z', $color).$this->path('M93 392h23v6H93z', $color),
            default => $this->path('M91 394h26v20q0 6-6 6H81q-7 0-7-6 0-9 10-11 7-2 7-9z', $color).$this->path('M74 413h43v3q0 5-5 5H79q-5 0-5-5z', $color === '#f5f5f4' ? '#d6d3d1' : '#fff').$this->line('M88 402l6 4M92 398l6 4', $dark, 2),
        });
    }

    private function bottom(): string
    {
        $color = $this->is['bottom_color'];
        $dark = $this->shade($color, .8);
        $legs = $this->pair($this->path('M92 270h25l-1 130H94z', $this->is['skin']).$this->path('M112 270h5l-1 130h-6z', $this->shade($this->is['skin'], .86)));

        return $legs.match ($this->is['bottom']) {
            'joggers' => $this->pair($this->path('M84 256h37l-2 44-3 82q0 6-5 6H95q-5 0-6-6l-6-82z', $color).$this->path('M90 381h26v9q0 3-3 3H93q-3 0-3-3z', $dark).$this->line('M98 268l2 104', $this->shade($color, 1.35), 2.5)),
            'shalwar' => $this->pair($this->path('M82 256h39l-1 50q1 50-4 76-1 8-8 8H98q-7 0-10-8-10-40-7-82z', $color).$this->path('M92 384h23v9H92z', $dark).$this->line('M95 320q-1 34 4 56M108 316q1 30-1 58', $dark, 2)),
            'shorts' => $this->pair($this->path('M84 256h37l-2 46-1 32H86l-3-34z', $color).$this->path('M86 329h32v5H86z', $dark)),
            'skirt' => $this->path('M86 254h68l20 92q-54 16-108 0z', $color).$this->line('M104 268l-10 80M120 268v84M136 268l10 80', $dark, 2.5),
            default => $this->pair($this->path('M84 256h37l-2 46-2 98H91l-7-98z', $color).$this->path('M91 393h26v7H91z', $dark).$this->line('M88 268q8 2 11-8', $dark, 2)).$this->line('M120 262v36', $dark, 2.5),
        };
    }

    private function arm(bool $left, string $pose): string
    {
        [$upper, $fore, $hand] = match ($pose) {
            'cheer' => ['M88 186L60 158', 'L50 112', [49, 102]],
            'wave' => ['M88 186L56 190', 'L46 142', [45, 132]],
            'gift' => ['M88 186L68 226', '', null],
            'hold' => ['M70 228', 'L98 244', [104, 245]],
            default => ['M88 186L73 226', 'L77 262', [78, 270]],
        };

        $skin = $this->is['skin'];
        $sleeve = $this->sleeve();
        $long = in_array($this->is['top'], ['shirt', 'hoodie', 'jacket', 'kurta'], true) || $this->is['hat'] === 'hijab';
        $arm = $hand ? '<circle cx="'.$hand[0].'" cy="'.$hand[1].'" r="10.5" fill="'.$skin.'"/>' : '';

        if ($hand && in_array($pose, ['wave', 'cheer'], true)) {
            [$x, $y] = $hand;
            $arm .= $this->line("M{$x} {$y}l-7-11M{$x} {$y}l-1-14M{$x} {$y}l6-12M{$x} {$y}l12-3", $skin, 6);
        }

        if ($pose === 'hold') {
            $arm .= $this->line($upper.$fore, $long ? $sleeve : $skin, $long ? 22 : 16).'<circle cx="'.$hand[0].'" cy="'.$hand[1].'" r="9" fill="'.$skin.'"/>';
        } else {
            // The part below the elbow is on its own, so that it can wave.
            $elbow = str_replace('L', 'M', (string) strrchr($upper, 'L'));
            $arm = '<g'.($pose === 'wave' ? ' class="wave"' : '').'>'.$arm.$this->line($elbow.$fore, $long ? $sleeve : $skin, $long ? 23 : 16).'</g>'
                .$this->line($upper, $long ? $sleeve : $skin, $long ? 23 : 16);
            // A short sleeve ends above the elbow.
            $arm .= $long ? '' : $this->line(preg_replace_callback(
                '/L(\d+) (\d+)/', fn (array $to) => 'L'.round(88 + ($to[1] - 88) * .62).' '.round(186 + ($to[2] - 186) * .62), $upper,
            ) ?? $upper, $sleeve, 25);
        }

        $arm = $pose === 'cheer' ? '<g class="cheer">'.$arm.'</g>' : $arm;

        return $left ? $arm : $this->mirror($arm);
    }

    private function sleeve(): string
    {
        return $this->is['top'] === 'jacket' ? $this->is['top_color'] : $this->shade($this->is['top_color'], .9);
    }

    private function neck(): string
    {
        return $this->path('M107 136h26v30q0 10-13 10t-13-10z', $this->shade($this->is['skin'], .86));
    }

    private function top(): string
    {
        $color = $this->is['top_color'];
        $dark = $this->shade($color, .78);
        $light = $color === '#f5f5f4' ? '#be123c' : '#fff';
        $scoop = '<ellipse cx="120" cy="165" rx="14" ry="9" fill="'.$this->shade($this->is['skin'], .93).'"/>';
        $body = 'M106 163Q90 166 80 178q-3 6 0 14l6 18-1 58q35 7 70 0l-1-58 6-18q3-8 0-14-10-12-26-15-14 8-28 0z';
        $long = 'M106 163Q90 166 80 178q-3 6 0 14l6 24-7 118q41 9 82 0l-7-118 6-24q3-8 0-14-10-12-26-15-14 8-28 0z';
        $collar = $this->path('M106 160l14 14-10 9-10-17z', $this->shade($color, 1.12)).$this->path('M134 160l-14 14 10 9 10-17z', $this->shade($color, 1.12));

        return match ($this->is['top']) {
            'stripes' => $this->path($body, $color).$this->path('M83 200l3 10h68l3-10zM86 224v11h68v-11zM85 249v11h70v-11z', $light).$scoop,
            'shirt' => $this->path($body, $color).$scoop.$collar.$this->line('M120 178v90', $dark, 2).$this->dots([192, 212, 232, 252], $dark).$this->line('M134 200h13v14h-13z', $dark, 1.8),
            'hoodie' => $this->path($body, $color).$this->path('M92 168q4-14 28-14t28 14q-8 16-28 16t-28-16z', $dark).'<ellipse cx="120" cy="164" rx="16" ry="9" fill="'.$this->shade($this->is['skin'], .93).'"/>'
                .$this->line('M111 180v20M129 180v20', $light, 2.6).$this->path('M99 228h42l7 26H92z', $dark).$this->path('M85 262v6q35 7 70 0v-6q-35 7-70 0z', $dark),
            'jacket' => $this->path($body, $color === '#f5f5f4' ? '#6b7280' : '#f5f5f4').$scoop.$this->path('M104 162Q90 166 80 178q-3 6 0 14l6 18-1 58q12 3 24 3l3-70z', $color).$this->path('M136 162q14 4 24 16 3 6 0 14l-6 18 1 58q-12 3-24 3l-3-70z', $color)
                .$this->path('M104 160l10 44-20-20z', $dark).$this->path('M136 160l-10 44 20-20z', $dark).$this->line('M90 238h12M138 238h12', $dark, 2.5),
            'kurta' => $this->path($long, $color).$scoop.$this->line('M107 163q13 14 26 0', $light, 3).$this->line('M120 172v46', $light, 4).$this->dots([182, 194, 206], $dark).$this->line('M88 288l-4 46M152 288l4 46', $dark, 2.5),
            'dress' => $this->path('M106 163Q90 166 80 178q-3 6 0 14l10 42-24 112q54 16 108 0l-24-112 10-42q3-8 0-14-10-12-26-15-14 8-28 0z', $color).$scoop.$this->path('M90 230h60l1 8H89z', $dark).$this->line('M104 250l-10 96M120 250v102M136 250l10 96', $dark, 2.2),
            default => $this->path($body, $color).$scoop.$this->line('M106 164q14 18 28 0', $dark, 3).$this->line('M88 216q3 26 1 48', $dark, 2),
        };
    }

    private function gift(): string
    {
        return $this->path('M94 216h52v42q0 4-4 4H98q-4 0-4-4z', '#f59e0b').$this->path('M90 208h60v13H90z', '#fbbf24').$this->path('M115 208h10v54h-10z', '#fff')
            .$this->line('M120 207q-16 1-14-8 6-7 14 8 8-15 14-8 2 9-14 8', '#fff', 4);
    }

    private function head(): string
    {
        $skin = $this->is['skin'];
        $dark = $this->shade($skin, .86);
        $hidden = $this->is['hat'] === 'hijab';

        return ($hidden ? '' : '<circle cx="77" cy="102" r="9" fill="'.$skin.'"/><circle cx="163" cy="102" r="9" fill="'.$skin.'"/><circle cx="77" cy="102" r="4" fill="'.$dark.'"/><circle cx="163" cy="102" r="4" fill="'.$dark.'"/>')
            .$this->path('M77 88q0-44 43-44t43 44v12q0 24-14 37-13 12-29 12t-29-12Q77 124 77 100z', $skin)
            .($hidden ? '' : $this->beard())
            .'<g fill="#f43f5e" opacity=".16"><circle cx="93" cy="118" r="8"/><circle cx="147" cy="118" r="8"/></g>'
            .'<g class="eyes">'.$this->eyes().'</g>'.$this->brows()
            .$this->line('M118 104q-5 9-3 11 3 2 7 1', $this->shade($skin, .7), 2.6)
            .$this->mouth()
            .$this->glasses().$this->hair().$this->hat();
    }

    private function eyes(): string
    {
        $eye = fn (bool $lid) => '<ellipse cx="102" cy="98" rx="9" ry="10" fill="#fff"/><circle cx="103" cy="99" r="6.4" fill="'.$this->is['eye_color'].'"/><circle cx="103" cy="99" r="3.4" fill="#111"/><circle cx="105.500" cy="96" r="2" fill="#fff"/>'
            .($lid ? $this->path('M92 98q1-12 10-12t10 12z', $this->shade($this->is['skin'], .86)).$this->line('M92 98h20', self::INK, 2.6) : $this->line('M92 95q3-8 10-8t10 8', self::INK, 2.8));
        $closed = $this->line('M93 101q9-11 18 0', self::INK, 3.6);
        $other = fn (string $drawing) => $this->mirror($drawing);

        return match ($this->is['eyes']) {
            'lashes' => $this->pair($eye(false).$this->line('M93 93l-6-4M96 89l-4-6M101 87l-1-6', self::INK, 2.4)),
            'happy' => $this->pair($closed),
            'sleepy' => $this->pair($eye(true)),
            'wink' => $eye(false).$other($closed),
            default => $this->pair($eye(false)),
        };
    }

    private function brows(): string
    {
        $color = $this->is['hair_color'] === '#f4f4f5' ? '#c4c4c8' : $this->shade($this->is['hair_color'], .9);

        return $this->pair(match ($this->is['brows']) {
            'straight' => $this->line('M92 80h19', $color, 4),
            'raised' => $this->line('M91 79q8-10 20-5', $color, 3.6),
            'thick' => $this->line('M91 81q9-7 20-2', $color, 6.5),
            default => $this->line('M92 81q8-6 18-3', $color, 3.4),
        });
    }

    private function mouth(): string
    {
        $lip = $this->shade($this->is['skin'], .5);

        return match ($this->is['mouth']) {
            'grin' => $this->path('M103 124q17 5 34 0-2 15-17 15t-17-15z', '#fff').$this->line('M103 124q17 5 34 0-2 15-17 15t-17-15z', $lip, 2.4),
            'laugh' => $this->path('M102 122h36q0 20-18 20t-18-20z', '#7f1d1d').$this->path('M105 122h30l-1 5h-28z', '#fff').$this->path('M110 138q10-9 20 0-10 7-20 0z', '#fb7185'),
            'smirk' => $this->line('M108 130q14 4 23-5', $lip, 3.2),
            'calm' => $this->line('M110 129h20', $lip, 3.2),
            default => $this->line('M105 126q15 14 30 0', $lip, 3.4),
        };
    }

    private function beard(): string
    {
        $color = $this->is['hair_color'];
        $moustache = $this->path('M120 119q-12-3-19 6 10 2 19-1 9 3 19 1-7-9-19-6z', $color);
        // The jaw, with room left for the mouth.
        $jaw = 'M77 100q6 8 8 18 10 4 16 1 19-6 38 0 6 3 16-1 2-10 8-18';
        $gap = 'M103 124q17-4 34 0 0 15-17 15t-17-15z';

        return match ($this->is['beard']) {
            'stubble' => '<g opacity=".28">'.$this->path($jaw.' 0 24-14 37-13 12-29 12t-29-12Q77 124 77 100z', $color).'</g>',
            'moustache' => $moustache,
            'goatee' => $moustache.$this->path('M108 139q12 5 24 0 0 14-12 14t-12-14z', $color),
            'short' => $this->path($jaw.' 0 24-14 37-13 12-29 12t-29-12Q77 124 77 100z', $color).$this->path($gap, $this->is['skin']),
            'full' => $this->path($jaw.' 3 34-12 52-13 16-31 16t-31-16Q74 134 77 100z', $color).$this->path($gap, $this->is['skin']),
            default => '',
        };
    }

    private function hairBehind(): string
    {
        $color = $this->shade($this->is['hair_color'], .82);

        if ($this->is['hat'] === 'hijab') {
            return $this->path('M66 96q0-60 54-60t54 60q2 50 14 84-68 24-136 0 12-34 14-84z', $this->shade($this->is['hat_color'], .78));
        }

        return match ($this->is['hair']) {
            'afro' => $this->under() ? '<ellipse cx="120" cy="98" rx="62" ry="42" fill="'.$color.'"/>' : '<circle cx="120" cy="78" r="64" fill="'.$color.'"/>',
            'bob' => $this->path('M68 92q0-56 52-56t52 56l3 46q0 12-12 12H77q-12 0-12-12z', $color),
            'long' => $this->path('M68 92q0-56 52-56t52 56l6 112q-58 16-116 0z', $color),
            'wavy' => $this->path('M68 88q0-52 52-52t52 52q12 14 4 32 14 16 4 34 12 18 0 34 4 14-10 20H70q-14-6-10-20-12-16 0-34-10-18 4-34-8-18 4-32z', $color),
            'ponytail' => $this->path('M150 52q46 4 40 56-2 34 8 62-30-2-34-40-2-36-20-50z', $color),
            'bun' => $this->under() ? '' : '<circle cx="120" cy="30" r="20" fill="'.$color.'"/>',
            default => '',
        };
    }

    private function hair(): string
    {
        if ($this->is['hat'] === 'hijab') {
            return '';
        }

        $color = $this->is['hair_color'];
        $line = $this->shade($color, $color === '#1c1917' ? 1.9 : .8);
        $sides = $this->path('M75 98q-4-34 8-44h74q12 10 8 44-5-4-6-18l-4-10H85l-4 10q-1 14-6 18z', $color);

        if ($this->under()) {
            return $this->is['hair'] === 'bald' ? '' : $sides;
        }

        return match ($this->is['hair']) {
            'bald' => '',
            'buzz' => '<g opacity=".78">'.$this->path('M76 92q-4-52 44-52t44 52q-5-6-7-16-37-14-74 0-2 10-7 16z', $color).'</g>',
            'side' => $this->path('M74 98Q66 34 118 33q54-2 48 65-6-6-8-22-30-2-52-22-6 18-22 22-3 16-10 22z', $color).$this->line('M106 53q8-10 22-11', $line, 2.4),
            'quiff' => $this->path('M74 98q-6-36 8-48-4-24 34-26 44-4 50 24 6 12 0 50-6-6-8-24-36-10-74 0-3 18-10 24z', $color).$this->line('M94 50q8-14 30-15M112 54q8-10 26-10', $line, 2.4),
            'spiky' => $this->path('M74 98q-6-26 2-38l-8-12 16 0-2-18 17 10 5-18 14 14 12-16 7 18 17-9-1 17 16 1-8 13q8 14 3 38-6-6-8-22l-12-6-9 6-12-7-12 7-12-6-10 7-9-3q-2 18-8 24z', $color),
            'curly' => $this->circles([[80, 78, 12], [80, 60, 14], [94, 46, 15], [112, 38, 15], [130, 38, 15], [148, 47, 15], [160, 61, 14], [160, 78, 12], [104, 58, 12], [122, 56, 13], [140, 60, 12]], $color).$this->line('M90 50q6-7 12 0M116 44q6-7 12 0M140 52q6-6 11 2', $line, 2.4),
            'afro' => $this->circles([[78, 72, 13], [90, 58, 14], [106, 50, 14], [122, 48, 14], [138, 52, 14], [152, 60, 14], [162, 74, 12]], $color),
            'bob' => $this->path('M72 118q-10-84 48-84t48 84q-8-4-11-40-37-2-74-10-1 40-11 50z', $color).$this->line('M88 62q14 6 40 9', $line, 2.4),
            'long', 'ponytail' => $this->path('M73 104q-8-70 47-70t47 70q-8-6-10-26-26-4-37-24-11 20-37 24-2 20-10 26z', $color).$this->line('M120 54V38', $line, 2.4),
            'wavy' => $this->path('M72 112q-12-80 50-79 54 0 46 79-9-8-10-32-30-2-50-24-10 20-26 24-1 24-10 32z', $color).$this->line('M108 54q8-10 22-10', $line, 2.4),
            'bun' => $this->path('M74 98q-6-62 46-62t46 62q-6-6-8-22-38-26-76 0-2 16-8 22z', $color).$this->line('M100 60q8-12 18-20M140 60q-8-12-18-20', $line, 2.4),
            default => $this->path('M74 98q-8-38 8-50 12-16 42-15 48 1 42 65-6-6-8-22-6-8-10-10-32 8-58-4-8 6-8 14-2 16-8 22z', $color).$this->line('M96 50q12-8 28-7', $line, 2.4),
        };
    }

    /**
     * Whether something covers the top of the hair.
     */
    private function under(): bool
    {
        return $this->is['hat'] !== 'none';
    }

    private function hat(): string
    {
        $color = $this->is['hat_color'];
        $dark = $this->shade($color, .78);

        return match ($this->is['hat']) {
            'cap' => $this->path('M72 72q0-44 48-44t48 44q-48-12-96 0z', $color).$this->path('M78 70q42-14 84 0 22 4 24 14-34-8-66-8t-52 2q2-6 10-8z', $dark).$this->line('M120 28v36', $dark, 2).'<circle cx="120" cy="28" r="4" fill="'.$dark.'"/>',
            'beanie' => '<circle cx="120" cy="22" r="11" fill="'.$this->shade($color, 1.2).'"/>'.$this->path('M72 70q-2-46 48-46t48 46z', $color).$this->path('M69 62h102q4 0 4 5v8q0 5-5 5H70q-5 0-5-5v-8q0-5 4-5z', $dark).$this->line('M88 64v14M104 64v14M120 64v14M136 64v14M152 64v14', $color, 2.4),
            'topi' => $this->path('M76 66q-2-36 44-36t44 36q-44-12-88 0z', $color).$this->path('M75 68q0-10 3-13 42-12 84 0 3 3 3 13-45-13-90 0z', $dark).$this->line('M88 58l6-5 6 4 6-5 7 4 7-5 7 5 7-4 6 5 6-4 6 5', $this->shade($color, 1.3), 1.8),
            'hijab' => $this->path('M120 32q-54 0-54 62 0 34 14 54 6 26-4 40 44 22 88 0-10-14-4-40 14-20 14-54 0-62-54-62zm0 24q39 0 39 44 0 44-39 46-39-2-39-46 0-44 39-44z', $color, true)
                .$this->line('M86 150q34 26 72 4M80 172q44 22 82-6', $dark, 2.6).$this->line('M82 74q14-24 38-24t38 24', $dark, 2),
            default => '',
        };
    }

    private function glasses(): string
    {
        $frame = '#27272a';
        $arms = $this->line('M78 96h9M153 96h9M114 96q6-5 12 0', $frame, 3);

        return match ($this->is['glasses']) {
            'round' => '<g fill="#fff" fill-opacity=".18" stroke="'.$frame.'" stroke-width="3"><circle cx="101" cy="98" r="14"/><circle cx="139" cy="98" r="14"/></g>'.$arms,
            'square' => '<g fill="#fff" fill-opacity=".18" stroke="'.$frame.'" stroke-width="3.400"><rect x="86" y="86" width="29" height="23" rx="5"/><rect x="125" y="86" width="29" height="23" rx="5"/></g>'.$arms,
            'sun' => $this->pair($this->path('M85 88h31q1 23-15 23-15 0-16-23z', $frame).$this->line('M92 93l7 0', '#a1a1aa', 3)).$arms,
            default => '',
        };
    }

    /**
     * The same drawing on both sides.
     */
    private function pair(string $left): string
    {
        return $left.$this->mirror($left);
    }

    private function mirror(string $left): string
    {
        return '<g transform="translate(240) scale(-1 1)">'.$left.'</g>';
    }

    private function path(string $d, string $fill, bool $hole = false): string
    {
        return '<path d="'.$d.'" fill="'.$fill.'"'.($hole ? ' fill-rule="evenodd"' : '').'/>';
    }

    private function line(string $d, string $color, float $width): string
    {
        return '<path d="'.$d.'" fill="none" stroke="'.$color.'" stroke-width="'.$width.'" stroke-linecap="round" stroke-linejoin="round"/>';
    }

    /**
     * @param  list<array{int, int, int}>  $circles
     */
    private function circles(array $circles, string $fill): string
    {
        return '<g fill="'.$fill.'">'.implode('', array_map(fn (array $c) => "<circle cx=\"{$c[0]}\" cy=\"{$c[1]}\" r=\"{$c[2]}\"/>", $circles)).'</g>';
    }

    /**
     * @param  list<int>  $heights
     */
    private function dots(array $heights, string $fill): string
    {
        return $this->circles(array_map(fn (int $y) => [120, $y, 2], $heights), $fill);
    }

    /**
     * Darker below 1, lighter above it.
     */
    private function shade(string $hex, float $by): string
    {
        $mix = fn (int $part) => (int) round($by <= 1 ? $part * $by : min(255, $part + (255 - $part) * ($by - 1)));

        return '#'.implode('', array_map(fn (string $part) => sprintf('%02x', $mix((int) hexdec($part))), str_split(substr($hex, 1), 2)));
    }
}
