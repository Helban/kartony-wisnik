<?php

declare(strict_types=1);

namespace KartonyWisnik\CartonFinder;

/** An open carton seen from above at an angle. All drawings share one scale, so a list of them shows which one is bigger. */
final class CartonDrawing
{
    private const FLAP_SHARE = 0.315;
    private const PIXELS_PER_CM = 0.8;
    private const SMALLEST_PIXELS = 26;
    private const MARGIN = 2;

    /** @return array{width: int, view_box: string, faces: list<array{class: string, points: string}>} */
    public static function of(Dimensions $carton): array
    {
        $length = $carton->length;
        $width = $carton->width;
        $height = $carton->height;
        $flap = $width * self::FLAP_SHARE;
        $corners = [
            'inside-back' => [[0, 0, 0], [$length, 0, 0], [$length, 0, $height], [0, 0, $height]],
            'inside-left' => [[0, 0, 0], [0, $width, 0], [0, $width, $height], [0, 0, $height]],
            'floor' => [[0, 0, 0], [$length, 0, 0], [$length, $width, 0], [0, $width, 0]],
            'flap-back' => [[0, 0, $height], [$length, 0, $height], [$length, -$flap, $height + $flap], [0, -$flap, $height + $flap]],
            'flap-left' => [[0, 0, $height], [0, $width, $height], [-$flap, $width, $height + $flap], [-$flap, 0, $height + $flap]],
            'front' => [[0, $width, 0], [$length, $width, 0], [$length, $width, $height], [0, $width, $height]],
            'side' => [[$length, 0, 0], [$length, $width, 0], [$length, $width, $height], [$length, 0, $height]],
        ];

        $faces = [];
        $across = [];
        $down = [];
        foreach ($corners as $name => $face) {
            $points = array_map(self::project(...), $face);
            $across = [...$across, ...array_column($points, 0)];
            $down = [...$down, ...array_column($points, 1)];
            $faces[] = [
                'class' => $name,
                'points' => implode(' ', array_map(static fn (array $point): string => sprintf('%.2F,%.2F', ...$point), $points)),
            ];
        }

        return [
            'width' => (int) round(self::SMALLEST_PIXELS + $length * self::PIXELS_PER_CM),
            'view_box' => sprintf(
                '%.2F %.2F %.2F %.2F',
                min($across) - self::MARGIN,
                min($down) - self::MARGIN,
                max($across) - min($across) + 2 * self::MARGIN,
                max($down) - min($down) + 2 * self::MARGIN,
            ),
            'faces' => $faces,
        ];
    }

    /**
     * @param array{float, float, float} $corner
     *
     * @return array{float, float}
     */
    private static function project(array $corner): array
    {
        [$x, $y, $z] = $corner;

        return [($x - $y) * cos(M_PI / 6), ($x + $y) / 2 - $z];
    }
}
