<?php

namespace Database\Seeders;

/**
 * Draws simple, original placeholder artwork for the demo catalogue so a fresh install looks alive.
 * Replace these with real mockup renders through the admin or an import.
 */
class MockupArt
{
    private const PALETTES = [
        [[244, 239, 230], [226, 215, 198], [166, 124, 55]],
        [[232, 238, 233], [205, 220, 210], [31, 58, 47]],
        [[240, 234, 238], [222, 208, 216], [122, 62, 84]],
        [[233, 237, 244], [208, 217, 232], [44, 66, 110]],
        [[245, 236, 228], [233, 212, 194], [176, 84, 52]],
        [[238, 238, 234], [214, 214, 206], [38, 38, 34]],
    ];

    public static function draw(string $shape, int $seed): \GdImage
    {
        [$w, $h] = [1600, 1200];
        $im = imagecreatetruecolor($w, $h);
        imageantialias($im, true);
        [$bgA, $bgB, $accent] = self::PALETTES[$seed % count(self::PALETTES)];

        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            imageline($im, 0, $y, $w, $y, imagecolorallocate($im, (int) ($bgA[0] + ($bgB[0] - $bgA[0]) * $t), (int) ($bgA[1] + ($bgB[1] - $bgA[1]) * $t), (int) ($bgA[2] + ($bgB[2] - $bgA[2]) * $t)));
        }
        // Floor shadow
        for ($i = 0; $i < 40; $i++) {
            imagefilledellipse($im, 800, 960, 760 - $i * 12, 110 - $i * 2, imagecolorallocatealpha($im, 30, 25, 15, 124));
        }

        $c = fn (array $rgb, float $k = 1.0) => imagecolorallocate($im, (int) min(255, $rgb[0] * $k), (int) min(255, $rgb[1] * $k), (int) min(255, $rgb[2] * $k));
        $light = $seed % 2 === 0 ? [250, 247, 240] : [200, 164, 110];
        $body = $seed % 3 === 0 ? $accent : $light;
        $mark = $body === $accent ? [250, 247, 240] : $accent;
        $poly = fn (array $pts, int $col) => imagefilledpolygon($im, $pts, $col);

        switch ($shape) {
            case 'box':
                $poly([800, 330, 1180, 470, 800, 610, 420, 470], $c($body, 1.06));
                $poly([420, 470, 800, 610, 800, 960, 420, 800], $c($body, 0.93));
                $poly([800, 610, 1180, 470, 1180, 800, 800, 960], $c($body, 0.8));
                $poly([520, 600, 700, 668, 700, 760, 520, 690], $c($mark));
                break;
            case 'mailer':
                $poly([760, 420, 1260, 520, 860, 640, 360, 540], $c($body, 1.05));
                $poly([360, 540, 860, 640, 860, 900, 360, 780], $c($body, 0.92));
                $poly([860, 640, 1260, 520, 1260, 770, 860, 900], $c($body, 0.8));
                $poly([760, 420, 1260, 520, 1220, 300, 740, 210], $c($body, 1.12));
                $poly([470, 640, 650, 680, 650, 760, 470, 716], $c($mark));
                break;
            case 'pouch':
                $poly([560, 300, 1040, 300, 1090, 920, 800, 960, 510, 920], $c($body));
                imagefilledrectangle($im, 560, 270, 1040, 320, $c($body, 0.85));
                imagefilledellipse($im, 800, 620, 240, 240, $c($mark));
                imagefilledrectangle($im, 690, 790, 910, 812, $c($mark));
                break;
            case 'bottle':
                imagefilledrectangle($im, 745, 220, 855, 300, $c($accent, 0.7));
                imagefilledrectangle($im, 760, 300, 840, 400, $c($body, 0.95));
                imagefilledellipse($im, 800, 470, 300, 220, $c($body));
                imagefilledrectangle($im, 650, 470, 950, 940, $c($body));
                imagefilledellipse($im, 800, 940, 300, 50, $c($body, 0.9));
                imagefilledrectangle($im, 650, 580, 950, 820, $c($mark));
                imagefilledrectangle($im, 650, 470, 700, 940, $c($body, 0.88));
                break;
            case 'jar':
                imagefilledrectangle($im, 600, 400, 1000, 480, $c($accent, 0.7));
                imagefilledellipse($im, 800, 400, 400, 70, $c($accent, 0.85));
                imagefilledrectangle($im, 580, 480, 1020, 930, $c($body));
                imagefilledellipse($im, 800, 930, 440, 70, $c($body, 0.9));
                imagefilledrectangle($im, 580, 600, 1020, 820, $c($mark));
                break;
            case 'can':
                imagefilledrectangle($im, 640, 300, 960, 940, $c($body));
                imagefilledellipse($im, 800, 940, 320, 60, $c($body, 0.9));
                imagefilledellipse($im, 800, 300, 320, 60, $c([200, 200, 196]));
                imagefilledellipse($im, 800, 298, 250, 40, $c([170, 170, 166]));
                imagefilledrectangle($im, 640, 470, 960, 760, $c($mark));
                imagefilledrectangle($im, 640, 300, 690, 940, $c($body, 0.86));
                break;
            case 'tube':
                $poly([690, 240, 910, 240, 940, 860, 660, 860], $c($body));
                imagefilledrectangle($im, 690, 215, 910, 250, $c($body, 0.85));
                imagefilledrectangle($im, 720, 860, 880, 960, $c($accent, 0.7));
                imagefilledrectangle($im, 710, 430, 890, 660, $c($mark));
                break;
            case 'bag':
                imagesetthickness($im, 14);
                imagearc($im, 800, 360, 260, 280, 180, 360, $c($accent, 0.7));
                imagesetthickness($im, 1);
                $poly([540, 360, 1060, 360, 1100, 950, 500, 950], $c($body));
                $poly([1060, 360, 1130, 400, 1160, 930, 1100, 950], $c($body, 0.82));
                imagefilledellipse($im, 790, 650, 220, 220, $c($mark));
                break;
            case 'cup':
                imagefilledellipse($im, 800, 330, 470, 80, $c([250, 248, 244]));
                imagefilledrectangle($im, 565, 330, 1035, 372, $c([240, 237, 230]));
                $poly([590, 372, 1010, 372, 950, 950, 650, 950], $c($body));
                $poly([610, 560, 990, 560, 968, 760, 632, 760], $c($mark));
                break;
            case 'label':
                imagefilledrectangle($im, 470, 380, 1130, 840, $c([252, 250, 246]));
                imagefilledrectangle($im, 500, 410, 1100, 810, $c($body));
                imagefilledellipse($im, 800, 560, 170, 170, $c($mark));
                imagefilledrectangle($im, 650, 690, 950, 712, $c($mark));
                imagefilledrectangle($im, 700, 736, 900, 752, $c($mark));
                break;
            case 'shirt':
                $poly([600, 300, 720, 270, 800, 330, 880, 270, 1000, 300, 1180, 430, 1090, 550, 1000, 490, 1000, 950, 600, 950, 600, 490, 510, 550, 420, 430], $c($body));
                imagefilledrectangle($im, 700, 520, 900, 690, $c($mark));
                break;
            default: // screen
                imagefilledrectangle($im, 420, 330, 1180, 820, $c([34, 34, 32]));
                imagefilledrectangle($im, 446, 356, 1154, 794, $c($body));
                imagefilledrectangle($im, 520, 430, 860, 470, $c($mark));
                imagefilledrectangle($im, 520, 500, 1080, 520, $c($mark, 1.1));
                imagefilledrectangle($im, 520, 545, 1000, 565, $c($mark, 1.1));
                $poly([720, 820, 880, 820, 920, 950, 680, 950], $c([60, 60, 56]));
        }

        return $im;
    }
}
